<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;

/** Baut die JSON-Ausgabe der API. E-Mail-Adressen und Benutzernamen der Autoren bleiben intern. */
class Presenter
{
    public function __construct(private ImageStore $images) {}

    /** @return array<string, mixed>|null */
    public function media(?Media $media): ?array
    {
        return $media ? ['url' => $this->images->url($media->path), 'thumb' => $this->images->thumbUrl($media->path),
            'alt' => (string) $media->alt, 'caption' => $media->caption] : null;
    }

    /** @return array<string, mixed> */
    public function articleCard(Article $a): array
    {
        $text = html_entity_decode(strip_tags((string) preg_replace(['~<!--.*?-->~s', '~\[\[galerie:\d+\]\]~', '~<(br|/p|/h\d|/li)\b[^>]*>~i'],
            ['', '', ' $0'], $a->intro_html ?: (string) $a->body_html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [
            'id' => $a->id, 'legacyId' => $a->legacy_id, 'title' => $a->title, 'slug' => $a->slug,
            'url' => $a->urlPath(), 'publishedAt' => $a->published_at?->toIso8601String(),
            'excerpt' => str(trim((string) preg_replace('~\s+~u', ' ', $text)))->limit(180, ' …')->toString(),
            'category' => ['id' => $a->category->id, 'title' => $a->category->title, 'path' => $a->category->path],
            'image' => $this->media($a->introMedia ?? $a->fullMedia),
        ];
    }

    /** @return array<string, mixed> */
    public function article(Article $a): array
    {
        preg_match_all('~\[\[galerie:(\d+)\]\]~', $a->intro_html.$a->body_html, $m);
        $galleries = Gallery::with('images')->where('is_published', true)->findMany(array_unique($m[1]));

        return [...$this->articleCard($a),
            'status' => $a->status, 'updatedAt' => $a->updated_at?->toIso8601String(),
            'introHtml' => $this->unwrap((string) $a->intro_html), 'bodyHtml' => $this->unwrap((string) $a->body_html),
            'fullImage' => $this->media($a->fullMedia ?? $a->introMedia),
            'authors' => $a->authors->map(fn ($x) => ['id' => $x->id, 'name' => $x->display_name, 'bio' => $x->bio])->all(),
            'categories' => $a->extraCategories->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'path' => $c->path])->all(),
            'seo' => ['title' => $a->meta_title, 'description' => $a->meta_description, 'keywords' => $a->meta_keywords],
            'galleries' => $galleries->mapWithKeys(fn (Gallery $g) => [$g->id => $this->gallery($g)])->all() ?: (object) [],
        ];
    }

    /** Ein Absatz, der nur eine Galerie enthaelt, wird fuer gueltiges HTML aufgeloest. */
    private function unwrap(string $html): string
    {
        $space = '(?:\s|&nbsp;|\x{00A0}|<br\s*/?>)*';

        return (string) preg_replace(
            "~<p\\b[^>]*>{$space}(?:<span\\b[^>]*>{$space})?(\\[\\[galerie:\\d+\\]\\]){$space}(?:</span>{$space})?</p>~iu", '$1', $html,
        );
    }

    /** @return array<string, mixed> */
    public function galleryCard(Gallery $g): array
    {
        $cover = $g->images->first();

        return ['id' => $g->id, 'title' => $g->title, 'url' => $g->urlPath(), 'description' => $g->description,
            'date' => $g->taken_on?->toDateString(), 'count' => $g->images->count(),
            'cover' => $cover ? $this->images->thumbUrl($cover->path) : null];
    }

    /** @return array<string, mixed> */
    public function gallery(Gallery $g): array
    {
        $article = $g->article_id ? Article::reachable()->with('category')->find($g->article_id) : null;

        return [...$this->galleryCard($g),
            'article' => $article ? ['title' => $article->title, 'url' => $article->urlPath()] : null,
            'images' => $g->images->map(fn ($i) => ['url' => $this->images->url($i->path),
                'thumb' => $this->images->thumbUrl($i->path), 'caption' => $i->caption])->all()];
    }

    /** @return array<string, mixed> */
    public function event(Event $e): array
    {
        $report = $e->report_article_id ? Article::reachable()->with('category')->find($e->report_article_id) : null;

        return ['id' => $e->id, 'name' => $e->name, 'url' => $e->urlPath(), 'ort' => $e->location,
            'beginnzeit' => $e->starts_at->toIso8601String(), 'ende' => $e->ends_at?->toIso8601String(),
            'bild' => $this->media($e->media), 'kategorie' => $e->eventCategory?->name,
            'kontakt' => $e->contact, 'beschreibung' => $e->description,
            'nachbericht' => $report?->urlPath() ?? $e->report_url, 'vergangen' => $e->isPast()];
    }

    /** @return list<array<string, mixed>> */
    public function menu(string $key): array
    {
        $menu = Menu::where('key', $key)->with('rootItems.children')->first();

        return $menu ? $this->items($menu->rootItems) : [];
    }

    private function items(iterable $items): array
    {
        return collect($items)->map(fn (MenuItem $i) => ['label' => $i->label, 'url' => $i->target(), 'newTab' => $i->new_tab,
            'children' => $i->parent_id ? [] : $this->items($i->children)])
            ->filter(fn (array $i) => $i['url'] !== null)->values()->all();
    }
}
