<?php

namespace App\Import;

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\LegacyMapping;
use App\Models\Media;
use App\Services\ImageStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JoomlaImporter
{
    private ImportReport $report;

    /** @var array<int, string> alte Artikel-ID => neuer Pfad */
    private array $articlePaths = [];

    /** @var array<int, string> alte Kategorie-ID => neuer Pfad */
    private array $categoryPaths = [];

    public function __construct(private ImageStore $images, private SiteSetup $setup) {}

    /** @param list<array<string, mixed>> $records */
    public function run(array $records, bool $dryRun = false, bool $force = false): ImportReport
    {
        $this->report = new ImportReport;
        $this->articlePaths = $this->categoryPaths = [];
        if (! $this->images->available()) {
            $this->report->warn('Bilderordner (MEDIA_ROOT) nicht gefunden: Galerien bleiben leer.');
        }

        $records = array_values(array_filter($records, function ($record): bool {
            $valid = is_array($record) && (int) ($record['legacyId'] ?? 0) > 0 && filled($record['title'] ?? null);
            if (! $valid) {
                $this->report->count('ungueltige Datensaetze');
            }

            return $valid;
        }));
        usort($records, fn (array $a, array $b): int => $a['legacyId'] <=> $b['legacyId']);

        DB::beginTransaction();
        try {
            // Durchlauf 1 legt alle IDs an, damit Durchlauf 2 jeden Link aufloesen kann.
            $pairs = [];
            foreach ($records as $record) {
                $pairs[] = [$record, $this->shell($record)];
            }
            foreach ($pairs as [$record, $article]) {
                $this->articlePaths[(int) $record['legacyId']] = $article->urlPath();
            }
            foreach ($pairs as [$record, $article]) {
                $this->fill($record, $article, $force);
            }
            $this->setup->run($this->report);
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            // Ein Rollback gibt verbrauchte IDs nicht frei; MySQL hebt den Wert selbst auf max(id)+1 an.
            if (DB::getDriverName() === 'mysql' && DB::transactionLevel() === 0) {
                DB::statement('ALTER TABLE articles AUTO_INCREMENT = '.(int) config('cms.article_id_start'));
            }
        }

        return $this->report;
    }

    /** @param array<string, mixed> $record */
    private function shell(array $record): Article
    {
        $category = $this->category((array) ($record['category'] ?? []));
        $slug = $this->slug($record);
        $article = Article::with('category')->where('legacy_id', $record['legacyId'])->first();

        if (! $article) {
            $article = new Article(['legacy_id' => $record['legacyId'], 'title' => $record['title'], 'slug' => $slug]);
            $article->category()->associate($category);
            $article->body_format = 'html';
            $start = (int) config('cms.article_id_start');
            if ((int) Article::max('id') < $start) {
                $article->id = $start;
            }
            $article->save();
            $this->report->count('Artikel neu');
        }
        LegacyMapping::remember('article', (int) $record['legacyId'], $article->id, $slug);

        return $article;
    }

    /** @param array<string, mixed> $record */
    private function fill(array $record, Article $article, bool $force): void
    {
        $edited = $article->import_checksum && $article->import_checksum !== $article->contentChecksum();
        if ($edited && ! $force) {
            $this->report->count('Artikel uebersprungen (im CMS bearbeitet)');

            return;
        }
        $known = (bool) $article->import_checksum;

        $transformer = new HtmlTransformer(
            fn (string $path, array $options): int => $this->gallery($path, $options, $record),
            fn (array $query): ?string => $this->link($query, (int) $record['legacyId']),
        );
        $images = (array) ($record['imagesMeta'] ?? []);
        $dates = (array) ($record['dates'] ?? []);
        $category = $this->category((array) ($record['category'] ?? []));

        $article->timestamps = false;
        $article->fill([
            'title' => $record['title'],
            'slug' => $this->slug($record),
            'status' => $this->status($record),
            'language' => $record['language'] ?? '*',
            'intro_html' => $transformer->transform((string) ($record['introHtml'] ?? '')),
            'body_html' => $transformer->transform((string) ($record['bodyHtml'] ?? '')),
            'intro_media_id' => $this->media($images, 'intro'),
            'full_media_id' => $this->media($images, 'fulltext'),
            'meta_description' => $record['seo']['metaDescription'] ?? null,
            'meta_keywords' => $record['seo']['metaKeywords'] ?? null,
            'published_at' => $this->date($dates['publishUp'] ?? null) ?? $this->date($dates['created'] ?? null),
            'created_at' => $this->date($dates['created'] ?? null) ?? now(),
            'updated_at' => $this->date($dates['modified'] ?? null) ?? now(),
        ]);
        $article->category()->associate($category);
        $article->import_checksum = $article->contentChecksum();
        $article->save();

        if ($author = $this->author((array) ($record['author'] ?? []))) {
            $article->authors()->sync([$author->id]);
        }
        if ($known) {
            $this->report->count('Artikel abgeglichen');
        }
    }

    /** @param array<string, mixed> $data */
    private function author(array $data): ?Author
    {
        $legacyId = (int) ($data['legacyUserId'] ?? 0);
        if (! $legacyId) {
            return null;
        }
        $author = Author::firstOrCreate(['legacy_id' => $legacyId], [
            'display_name' => $data['displayName'] ?? $data['username'] ?? 'Unbekannt',
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
        ]);
        if ($author->wasRecentlyCreated) {
            LegacyMapping::remember('author', $legacyId, $author->id, $author->username);
            $this->report->count('Autoren neu');
        }

        return $author;
    }

    /** @param array<string, mixed> $data */
    private function category(array $data): Category
    {
        $legacyId = (int) ($data['legacyId'] ?? 0);
        $path = trim((string) ($data['path'] ?? $data['slug'] ?? ''), '/') ?: 'allgemein';
        $category = $legacyId ? Category::where('legacy_id', $legacyId)->first() : null;

        if (! $category) {
            // Fehlende Oberkategorien aus dem Pfad ergaenzen.
            $parent = null;
            $walked = '';
            foreach (explode('/', $path) as $segment) {
                $walked = ltrim($walked.'/'.$segment, '/');
                $category = Category::firstOrCreate(['path' => $walked], [
                    'slug' => $segment, 'title' => Str::headline($segment), 'parent_id' => $parent?->id,
                ]);
                if ($category->wasRecentlyCreated) {
                    $this->report->count('Kategorien neu');
                }
                $parent = $category;
            }
            $category->update(['title' => $data['title'] ?? $category->title, 'legacy_id' => $legacyId ?: null]);
            if ($legacyId) {
                LegacyMapping::remember('category', $legacyId, $category->id, $category->slug);
            }
        }
        if ($legacyId) {
            $this->categoryPaths[$legacyId] = '/'.$category->path;
        }

        return $category;
    }

    /** @param array<string, mixed> $images */
    private function media(array $images, string $kind): ?int
    {
        $path = explode('#', trim((string) ($images['image_'.$kind] ?? '')))[0];
        if ($path === '') {
            return null;
        }
        $path = rawurldecode((string) preg_replace('~^/?images/~i', '', $path));
        if ($this->images->available() && ! $this->images->disk()->exists($path)) {
            $this->report->warn('Bild fehlt: images/'.$path);
        }
        $media = Media::firstOrCreate(['path' => $path], [
            'alt' => $images["image_{$kind}_alt"] ?? null,
            'caption' => $images["image_{$kind}_caption"] ?? null,
        ]);
        if ($media->wasRecentlyCreated) {
            $this->report->count('Bilder in Mediathek');
        }

        return $media->id;
    }

    /**
     * @param  array<string, string>  $options
     * @param  array<string, mixed>  $record
     */
    private function gallery(string $path, array $options, array $record): int
    {
        $gallery = Gallery::firstOrCreate(['path' => $path], [
            'title' => $record['title'],
            'article_id' => Article::where('legacy_id', $record['legacyId'])->value('id'),
            'taken_on' => $this->date($record['dates']['publishUp'] ?? null),
            'legacy_options' => $options ?: null,
        ]);
        if ($gallery->wasRecentlyCreated) {
            $this->report->count('Galerien neu');
        }
        if ($this->images->available()) {
            if (($found = $this->images->syncGallery($gallery)) === 0) {
                $this->report->warn("Galerie ohne Bilder: images/{$path} (Artikel {$record['legacyId']})");
            }
            if ($gallery->wasRecentlyCreated) {
                $this->report->count('Galeriebilder', $found);
            }
        }

        return $gallery->id;
    }

    /** @param array<string, mixed> $query */
    private function link(array $query, int $source): ?string
    {
        $id = (int) ($query['id'] ?? 0);
        $view = $query['view'] ?? '';
        $target = match (true) {
            $view === 'article' => $this->articlePaths[$id] ?? null,
            in_array($view, ['category', 'categories'], true) => $this->categoryPaths[$id] ?? null,
            isset($query['Itemid']) => $this->menuItem((int) $query['Itemid']),
            $query === [] => '/',
            default => null,
        };
        if ($target === null) {
            $this->report->count('Links offen');
            $this->report->warn("Artikel {$source}: Link index.php?".http_build_query($query).' nicht aufloesbar');
        } else {
            $this->report->count('Links umgeschrieben');
        }

        return $target;
    }

    private function menuItem(int $itemId): ?string
    {
        $target = config('cms.joomla.item_ids')[$itemId] ?? null;
        if ($target === null || ! str_starts_with($target, 'slug:')) {
            return $target;
        }
        $legacyId = LegacyMapping::where('entity', 'article')->where('legacy_slug', substr($target, 5))->value('legacy_id');

        return $legacyId ? ($this->articlePaths[$legacyId] ?? null) : null;
    }

    /** @param array<string, mixed> $record */
    private function slug(array $record): string
    {
        return (string) ($record['slug'] ?? '') ?: (Str::slug($record['title'], '-', 'de') ?: 'artikel');
    }

    /** @param array<string, mixed> $record */
    private function status(array $record): string
    {
        if (in_array((int) $record['legacyId'], config('cms.joomla.draft_ids'), true)) {
            $this->report->warn("Artikel {$record['legacyId']} \"{$record['title']}\" als Entwurf importiert (JOOMLA_DRAFT_IDS)");

            return 'draft';
        }

        return match ((string) ($record['status'] ?? '')) {
            'published', '1' => 'published',
            'archived', '2' => 'archived',
            default => 'draft',
        };
    }

    /** Joomla speichert Zeiten in UTC. */
    private function date(?string $value): ?Carbon
    {
        return ! $value || str_starts_with($value, '0000')
            ? null : Carbon::parse($value, 'UTC')->setTimezone(config('app.timezone'));
    }
}
