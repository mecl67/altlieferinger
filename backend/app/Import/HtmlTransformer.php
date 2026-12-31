<?php

namespace App\Import;

use Closure;

/**
 * Wandelt Joomla-HTML um, ohne vorhandene Tags anzutasten. Bewusst ohne Framework-Abhaengigkeit.
 */
final class HtmlTransformer
{
    /**
     * @param  Closure(string $path, array<string, string> $options): int  $gallery  liefert die Galerie-ID
     * @param  Closure(array<string, mixed> $query): ?string  $link  liefert den neuen Pfad oder null
     */
    public function __construct(private Closure $gallery, private Closure $link) {}

    public function transform(string $html): string
    {
        return $this->links($this->galleries($html));
    }

    /** {gallery}pfad,sort=1{/gallery} => [[galerie:ID]] */
    private function galleries(string $html): string
    {
        return (string) preg_replace_callback('~\{gallery\}(.*?)\{/gallery\}~is', function (array $m): string {
            [$path, $options] = self::parseGallery($m[1]);

            return $path === '' ? $m[0] : '[[galerie:'.($this->gallery)($path, $options).']]';
        }, $html);
    }

    /** @return array{string, array<string, string>} */
    public static function parseGallery(string $content): array
    {
        $parts = explode(',', html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $path = trim(str_replace('\\', '/', (string) array_shift($parts)), " \t\r\n/\u{A0}");
        $path = (string) preg_replace('~^images/~i', '', $path);
        if (in_array('..', explode('/', $path), true)) {
            $path = '';
        }
        $options = [];
        foreach ($parts as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $options[strtolower(trim($key))] = trim($value);
        }

        return [$path, $options];
    }

    /** Nur Links auf index.php werden ersetzt; images/... und externe Links bleiben gleich. */
    private function links(string $html): string
    {
        $pattern = '~(\bhref\s*=\s*)(["\'])((?:https?://(?:www\.)?altlieferinger\.at)?/?index\.php(?:[?#][^"\']*)?)\2~i';

        return (string) preg_replace_callback($pattern, function (array $m): string {
            $url = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $target = ($this->link)($query);
            if ($target === null) {
                return $m[0];
            }
            $fragment = parse_url($url, PHP_URL_FRAGMENT);
            $target .= $fragment ? '#'.$fragment : '';

            return $m[1].$m[2].htmlspecialchars($target, ENT_QUOTES).$m[2];
        }, $html);
    }
}
