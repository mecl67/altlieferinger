<?php

namespace App\Import;

use App\Models\Article;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Overview;
use App\Models\Redirect;
use App\Models\Setting;

/** Legt nach dem ersten Import Uebersichten, Menues und Weiterleitungen an. Vorhandenes bleibt unveraendert. */
class SiteSetup
{
    public function run(ImportReport $report): void
    {
        $this->overviews();
        Redirect::firstOrCreate(['from_path' => 'events'], ['to_path' => '/termine']);

        $articles = [];
        foreach (config('cms.joomla.menu_articles') as $oldPath => [$label, $slug]) {
            $article = Article::with('category')->whereNotNull('legacy_id')->where('slug', $slug)->first()
                ?? Article::with('category')->whereNotNull('legacy_id')->where('slug', 'like', $slug.'%')->orderBy('id')->first();
            if ($article) {
                $articles[$oldPath] = [$label, $article];
                if (! Overview::where('path', $oldPath)->exists()) {
                    Redirect::firstOrCreate(['from_path' => $oldPath], ['to_path' => $article->urlPath()]);
                }
            } elseif (! Overview::where('path', $oldPath)->exists()) {
                $report->warn("Kein Artikel fuer den alten Menuepfad /{$oldPath} gefunden");
            }
        }

        if (! Menu::where('key', 'main')->exists()) {
            $this->mainMenu($articles);
        }
        if (! Menu::where('key', 'footer')->exists()) {
            $menu = Menu::create(['key' => 'footer', 'name' => 'Footer']);
            foreach (['verein/impressum-datenschutzerklaerung', 'verein/mitgliedschaft', 'verein/links'] as $i => $path) {
                $this->articleItem($menu, $articles[$path] ?? null, $i);
            }
            foreach ([
                'Facebook' => 'https://www.facebook.com/groups/7502483254/about/',
                'LinkedIn' => 'https://www.linkedin.com/groups/8798559/',
                'Herz-Jesu-Gymnasium' => 'https://www.herzjesugym.com/',
            ] as $label => $url) {
                MenuItem::create(['menu_id' => $menu->id, 'label' => $label, 'type' => 'url', 'url' => $url,
                    'new_tab' => true, 'position' => 10]);
            }
        }
        Setting::firstOrCreate(['key' => 'home_title'], ['label' => 'Startseite: Überschrift', 'value' => 'Einmal Liefering, immer Liefering.']);
        Setting::firstOrCreate(['key' => 'home_intro'], ['label' => 'Startseite: Einleitung',
            'value' => 'Neuigkeiten, Termine und Bilder für Alumni und Freunde des Privatgymnasiums der Herz-Jesu-Missionare.']);
    }

    private function overviews(): void
    {
        Overview::firstOrCreate(['path' => 'termine'], ['title' => 'Termine', 'type' => 'events']);
        Overview::firstOrCreate(['path' => 'galerien'], ['title' => 'Galerien', 'type' => 'galleries', 'per_page' => 24]);
        foreach (Category::whereNotIn('slug', ['uncategorised', 'allgemein'])->get() as $category) {
            // Die bisherige Seite /verein listet die Kategorie "Vereinstab".
            $isClub = $category->path === 'vereinstab';
            if (! Overview::where('category_id', $category->id)->exists()) {
                Overview::firstOrCreate(['path' => $isClub ? 'verein' : $category->path], [
                    'title' => $isClub ? 'Verein' : ($category->path === 'news' ? 'Neues' : $category->title),
                    'type' => 'category', 'category_id' => $category->id,
                ]);
            }
        }
    }

    /** @param array<string, array{string, Article}> $articles */
    private function mainMenu(array $articles): void
    {
        $menu = Menu::create(['key' => 'main', 'name' => 'Hauptmenü']);
        foreach (['news', 'termine', 'galerien'] as $i => $path) {
            $this->overviewItem($menu, $path, $i);
        }
        if (! $this->overviewItem($menu, 'ueber-uns', 3)) {
            $this->articleItem($menu, $articles['ueber-uns'] ?? null, 3);
        }
        $club = $this->overviewItem($menu, 'verein', 4);
        $position = 0;
        foreach ($articles as $path => $entry) {
            if ($club && str_starts_with($path, 'verein/')) {
                $this->articleItem($menu, $entry, $position++, $club->id);
            }
        }
    }

    private function overviewItem(Menu $menu, string $path, int $position): ?MenuItem
    {
        $overview = Overview::where('path', $path)->first();

        return $overview ? MenuItem::create(['menu_id' => $menu->id, 'label' => $overview->title, 'type' => 'overview',
            'overview_id' => $overview->id, 'position' => $position]) : null;
    }

    /** @param array{string, Article}|null $entry */
    private function articleItem(Menu $menu, ?array $entry, int $position, ?int $parentId = null): void
    {
        if ($entry) {
            MenuItem::create(['menu_id' => $menu->id, 'parent_id' => $parentId, 'label' => $entry[0], 'type' => 'article',
                'article_id' => $entry[1]->id, 'position' => $position]);
        }
    }
}
