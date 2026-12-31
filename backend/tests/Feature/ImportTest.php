<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Event;
use App\Models\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $root = sys_get_temp_dir().'/altlieferinger-test-images';
        @mkdir($root.'/Tage/2005', 0777, true);
        touch($root.'/Tage/2005/b10.jpg');
        touch($root.'/Tage/2005/b2.jpg');
        config(['filesystems.disks.images.root' => $root]);
    }

    private function import(array $options = []): void
    {
        $this->artisan('joomla:import', ['--source' => base_path('tests/Fixtures/export.json'), ...$options])->assertSuccessful();
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->import(['--dry-run' => true]);
        $this->assertSame(0, Article::count());
    }

    public function test_import_sets_ids_links_and_galleries(): void
    {
        $this->import();
        $africa = Article::where('legacy_id', 22)->firstOrFail();
        $day = Article::where('legacy_id', 47)->firstOrFail();

        // MySQL vergibt die IDs fortlaufend; nach einem Tabellen-Reset kann der Startwert hoeher liegen.
        $this->assertGreaterThanOrEqual(1000, $africa->id);
        $this->assertSame($africa->id + 1, $day->id);

        $this->assertStringContainsString('href="/archiv/texte/ein-jahr-in-afrika-'.$africa->id.'"', $day->intro_html);
        $this->assertStringContainsString('href="images/a.pdf"', $day->body_html);

        $gallery = Gallery::with('images')->firstOrFail();
        $this->assertStringContainsString("[[galerie:{$gallery->id}]]", $day->body_html);
        $this->assertSame(['Tage/2005/b2.jpg', 'Tage/2005/b10.jpg'], $gallery->images->pluck('path')->all());
    }

    public function test_old_urls_redirect_to_canonical_url(): void
    {
        $this->import();
        $day = Article::where('legacy_id', 47)->firstOrFail();
        $url = '/news/altlieferingertag-2005-'.$day->id;

        foreach (['47-altlieferingertag-2005', 'news/47-altlieferingertag-2005', '47-anderer-titel', 'falsch/altlieferingertag-2005-'.$day->id] as $path) {
            $this->getJson('/api/v1/resolve?path='.$path)->assertOk()->assertExactJson(['type' => 'redirect', 'to' => $url]);
        }
        $this->getJson('/api/v1/resolve?legacyId=47')->assertJsonPath('to', $url);
        $this->getJson('/api/v1/resolve?path='.ltrim($url, '/'))->assertJsonPath('type', 'article');
        $this->getJson('/api/v1/resolve?path=gibt-es-nicht')->assertNotFound();
        $this->getJson('/api/v1/articles/'.$day->id)->assertOk()->assertDontSee('geheim@example.org');
    }

    public function test_second_import_keeps_cms_changes(): void
    {
        $this->import();
        $africa = Article::where('legacy_id', 22)->firstOrFail();
        $africa->update(['title' => 'Im CMS bearbeitet']);

        $this->import();
        $this->assertSame(2, Article::count());
        $this->assertSame('Im CMS bearbeitet', $africa->fresh()->title);

        $this->import(['--force' => true]);
        $this->assertSame('Ein Jahr in Afrika', $africa->fresh()->title);
        $this->assertSame($africa->id, Article::where('legacy_id', 22)->value('id'));
    }

    public function test_events_are_split_into_upcoming_and_past(): void
    {
        Event::create(['name' => 'Alt', 'starts_at' => now()->subWeek()]);
        Event::create(['name' => 'Neu', 'starts_at' => now()->addWeek()]);
        $this->getJson('/api/v1/events')->assertOk()
            ->assertJsonPath('upcoming.0.name', 'Neu')->assertJsonPath('past.0.name', 'Alt')
            ->assertJsonPath('past.0.vergangen', true);
        $this->get('/api/v1/events.ics')->assertOk()->assertSee('BEGIN:VEVENT');
    }
}
