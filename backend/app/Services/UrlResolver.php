<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\LegacyMapping;
use App\Models\Overview;
use App\Models\Redirect;

/** Ordnet einem Frontend-Pfad seinen Inhalt oder eine Weiterleitung zu. */
class UrlResolver
{
    /** @return array{type: string, model?: mixed, to?: string}|null */
    public function resolve(string $path): ?array
    {
        $path = trim($path, '/');
        if ($overview = Overview::where('path', $path)->where('is_published', true)->first()) {
            return ['type' => 'overview', 'model' => $overview];
        }
        if ($to = Redirect::where('from_path', $path)->value('to_path')) {
            return $this->redirect($to);
        }

        $segments = explode('/', $path);
        $last = end($segments);
        $newId = preg_match('~^(.+)-(\d+)$~', $last, $m) ? (int) $m[2] : 0;

        if (count($segments) === 2 && in_array($segments[0], ['galerien', 'termine'], true)) {
            $model = $segments[0] === 'galerien' ? Gallery::class : Event::class;
            $item = $newId ? $model::where('is_published', true)->find($newId) : null;
            if ($item) {
                return $this->canonical($segments[0] === 'galerien' ? 'gallery' : 'event', $item, $path);
            }
        }

        // Alt: <legacyId>-<slug>. Der exakte Slug entscheidet, denn "47-altlieferingertag-2005"
        // sieht auch wie eine neue Adresse mit der ID 2005 aus.
        $legacyId = preg_match('~^(\d+)-(.+)$~', $last, $m) ? (int) $m[1] : 0;
        $mapping = $legacyId ? LegacyMapping::where('entity', 'article')->where('legacy_id', $legacyId)->first() : null;
        $legacy = $mapping ? $this->article((int) $mapping->target_id) : null;
        if ($legacy && $mapping->legacy_slug === $m[2]) {
            return $this->redirect($legacy->urlPath());
        }

        $article = $newId ? $this->article($newId) : null;
        if ($article && '/'.$path === $article->urlPath()) {
            return ['type' => 'article', 'model' => $article];
        }
        // Abweichende Slugs: ein einzelnes Segment ist eine alte Adresse, sonst zaehlt die neue ID.
        $target = count($segments) === 1 ? ($legacy ?? $article) : ($article ?? $legacy);
        if ($target) {
            return $this->redirect($target->urlPath());
        }

        $category = Category::where('path', $path)->first();
        $overview = $category ? Overview::where('category_id', $category->id)->where('is_published', true)->first() : null;

        return $overview ? $this->redirect('/'.$overview->path) : null;
    }

    /** index.php?option=com_content&view=article&id=22 */
    public function legacyId(int $legacyId): ?Article
    {
        $id = LegacyMapping::where('entity', 'article')->where('legacy_id', $legacyId)->value('target_id');

        return $id ? $this->article((int) $id) : null;
    }

    private function article(int $id): ?Article
    {
        return Article::reachable()->with(['category', 'authors', 'introMedia', 'fullMedia'])->find($id);
    }

    private function canonical(string $type, Gallery|Event $model, string $path): array
    {
        return $model->urlPath() === '/'.$path ? ['type' => $type, 'model' => $model] : $this->redirect($model->urlPath());
    }

    /** @return array{type: string, to: string} */
    private function redirect(string $to): array
    {
        return ['type' => 'redirect', 'to' => $to];
    }
}
