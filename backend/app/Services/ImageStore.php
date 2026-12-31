<?php

namespace App\Services;

use App\Models\Gallery;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Zugriff auf den bestehenden Ordner images/. Originale werden nie veraendert. */
class ImageStore
{
    private const THUMB_WIDTH = 640;

    public function disk(): Filesystem
    {
        return Storage::disk('images');
    }

    public function available(): bool
    {
        return is_dir((string) config('filesystems.disks.images.root'));
    }

    public function url(string $path): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        return rtrim((string) config('filesystems.disks.images.url'), '/').'/'.$encoded;
    }

    public function thumbUrl(string $path): string
    {
        return $this->url($this->disk()->exists('_thumbs/'.$path) ? '_thumbs/'.$path : $path);
    }

    /** @return list<string> Bildpfade eines Ordners in natuerlicher Reihenfolge */
    public function imagesIn(string $folder): array
    {
        $files = array_filter($this->disk()->files($folder), fn (string $file): bool => in_array(
            strtolower(pathinfo($file, PATHINFO_EXTENSION)), config('cms.image_extensions'), true,
        ));
        natcasesort($files);

        return array_values($files);
    }

    /** Gleicht eine Galerie mit ihrem Ordner ab. Bildtexte und Reihenfolge vorhandener Bilder bleiben. */
    public function syncGallery(Gallery $gallery): int
    {
        $files = $this->imagesIn($gallery->path);
        $known = $gallery->images()->pluck('path')->all();
        $gallery->images()->whereNotIn('path', $files)->delete();
        $position = (int) $gallery->images()->max('position');
        foreach (array_diff($files, $known) as $file) {
            $gallery->images()->create(['path' => $file, 'position' => ++$position]);
        }

        return count($files);
    }

    /** Legt ein Vorschaubild unter images/_thumbs/ an. */
    public function makeThumb(string $path): bool
    {
        $target = '_thumbs/'.$path;
        if ($this->disk()->exists($target) || ! $this->disk()->exists($path)) {
            return false;
        }
        try {
            $source = @imagecreatefromstring((string) $this->disk()->get($path));
            if ($source === false || imagesx($source) <= self::THUMB_WIDTH) {
                return false;
            }
            $source = $this->orient($source, $path);
            $thumb = imagescale($source, min(self::THUMB_WIDTH, imagesx($source)));
            imagesavealpha($thumb, true);
            ob_start();
            match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'png' => imagepng($thumb),
                'gif' => imagegif($thumb),
                'webp' => imagewebp($thumb, null, 82),
                default => imagejpeg($thumb, null, 82),
            };

            return $this->disk()->put($target, (string) ob_get_clean());
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function orient(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data') || ! preg_match('~\.jpe?g$~i', $path)) {
            return $image;
        }
        $exif = @exif_read_data($this->disk()->path($path));
        $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}
