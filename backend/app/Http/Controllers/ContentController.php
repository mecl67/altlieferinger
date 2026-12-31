<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Overview;
use App\Models\Setting;
use App\Services\Presenter;
use App\Services\UrlResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ContentController
{
    public function __construct(private Presenter $present, private UrlResolver $urls) {}

    public function resolve(Request $request): JsonResponse
    {
        if ($legacyId = $request->integer('legacyId')) {
            $article = $this->urls->legacyId($legacyId);
            $hit = $article ? ['type' => 'redirect', 'to' => $article->urlPath()] : null;
        } else {
            $hit = $this->urls->resolve((string) $request->query('path', ''));
        }
        abort_if($hit === null, 404);

        return match ($hit['type']) {
            'redirect' => response()->json($hit),
            'article' => response()->json(['type' => 'article', 'data' => $this->present->article($hit['model'])]),
            'gallery' => response()->json(['type' => 'gallery', 'data' => $this->present->gallery($hit['model'])]),
            'event' => response()->json(['type' => 'event', 'data' => $this->present->event($hit['model'])]),
            default => response()->json(['type' => 'overview', 'data' => $this->overview($hit['model'], $request)]),
        };
    }

    /** @return array<string, mixed> */
    private function overview(Overview $o, Request $request): array
    {
        $items = match ($o->type) {
            'events' => $this->eventLists(),
            'galleries' => $this->page($this->galleryQuery(), $o->per_page, $this->present->galleryCard(...)),
            default => $this->page($this->articleQuery($o->category), $o->per_page, $this->present->articleCard(...)),
        };

        return ['title' => $o->title, 'url' => '/'.$o->path, 'type' => $o->type, 'intro' => $o->intro,
            'metaDescription' => $o->meta_description, ...$items];
    }

    private function articleQuery(?Category $category = null)
    {
        return Article::listed()->with(['category', 'introMedia', 'fullMedia'])
            ->when($category, fn ($q) => $q->inCategory($category))->orderByDesc('published_at')->orderByDesc('id');
    }

    private function galleryQuery()
    {
        return Gallery::with('images')->has('images')->where('is_published', true)->orderByDesc('taken_on')->orderByDesc('id');
    }

    /** @return array<string, mixed> */
    private function page($query, int $perPage, callable $map): array
    {
        $page = $query->paginate(min(max($perPage, 1), 100));

        return ['items' => array_map($map, $page->items()),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()]];
    }

    /** @return array<string, mixed> */
    private function eventLists(): array
    {
        $base = fn () => Event::with(['media', 'eventCategory'])->where('is_published', true);

        return ['upcoming' => $base()->upcoming()->orderBy('starts_at')->get()->map($this->present->event(...))->all(),
            'past' => $base()->past()->orderByDesc('starts_at')->limit(200)->get()->map($this->present->event(...))->all()];
    }

    public function site(): JsonResponse
    {
        return response()->json(['settings' => Setting::pluck('value', 'key'),
            'menus' => ['main' => $this->present->menu('main'), 'footer' => $this->present->menu('footer')]]);
    }

    public function menu(string $key): JsonResponse
    {
        return response()->json($this->present->menu($key));
    }

    public function overviews(): JsonResponse
    {
        return response()->json(Overview::where('is_published', true)->get(['id', 'title', 'path', 'type']));
    }

    public function categories(): JsonResponse
    {
        return response()->json(Category::orderBy('path')->get(['id', 'legacy_id', 'parent_id', 'title', 'slug', 'path']));
    }

    public function authors(): JsonResponse
    {
        return response()->json(Author::orderBy('display_name')->get(['id', 'display_name', 'bio']));
    }

    public function articles(Request $request): JsonResponse
    {
        $category = $request->filled('category') ? Category::where('path', $request->query('category'))->firstOrFail() : null;

        return response()->json($this->page($this->articleQuery($category), $request->integer('per_page', 12), $this->present->articleCard(...)));
    }

    public function article(int $id): JsonResponse
    {
        return response()->json($this->present->article(Article::reachable()->findOrFail($id)));
    }

    public function legacyArticle(int $legacyId): JsonResponse
    {
        $article = $this->urls->legacyId($legacyId);
        abort_if($article === null, 404);

        return response()->json($this->present->article($article));
    }

    public function galleries(Request $request): JsonResponse
    {
        return response()->json($this->page($this->galleryQuery(), $request->integer('per_page', 24), $this->present->galleryCard(...)));
    }

    public function gallery(int $id): JsonResponse
    {
        return response()->json($this->present->gallery(Gallery::with('images')->where('is_published', true)->findOrFail($id)));
    }

    public function events(): JsonResponse
    {
        return response()->json($this->eventLists());
    }

    public function event(int $id): JsonResponse
    {
        return response()->json($this->present->event(Event::where('is_published', true)->findOrFail($id)));
    }

    public function sitemap(): JsonResponse
    {
        return response()->json(['/',
            ...Overview::where('is_published', true)->pluck('path')->map(fn ($p) => '/'.$p),
            ...Article::reachable()->with('category')->get()->map(fn (Article $a) => $a->urlPath()),
            ...Gallery::where('is_published', true)->has('images')->get()->map(fn (Gallery $g) => $g->urlPath()),
            ...Event::where('is_published', true)->get()->map(fn (Event $e) => $e->urlPath())]);
    }

    /** Kalender-Abo fuer Handy, Outlook usw. */
    public function ics(): Response
    {
        $escape = fn (?string $s) => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'],
            html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $utc = fn ($date) => $date->copy()->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Altlieferinger//Termine//DE', 'X-WR-CALNAME:Altlieferinger'];
        foreach (Event::where('is_published', true)->where('starts_at', '>=', now()->subYear())->orderBy('starts_at')->get() as $e) {
            array_push($lines, 'BEGIN:VEVENT', "UID:termin-{$e->id}@altlieferinger.at", 'DTSTAMP:'.$utc($e->updated_at),
                'DTSTART:'.$utc($e->starts_at), 'DTEND:'.$utc($e->ends_at ?? $e->starts_at->copy()->addHours(2)),
                'SUMMARY:'.$escape($e->name), 'LOCATION:'.$escape($e->location), 'DESCRIPTION:'.$escape($e->description),
                'URL:'.config('cms.frontend_url').$e->urlPath(), 'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';
        // Zeilen nach RFC 5545 auf 75 Byte umbrechen, ohne Umlaute zu zerteilen.
        $fold = function (string $line): string {
            $out = '';
            while (strlen($line) > 73) {
                $part = mb_strcut($line, 0, 73, 'UTF-8');
                $out .= $part."\r\n ";
                $line = substr($line, strlen($part));
            }

            return $out.$line;
        };

        return response(implode("\r\n", array_map($fold, $lines))."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }
}
