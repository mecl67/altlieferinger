<?php

namespace Tests\Feature;

use App\Filament\Pages\EventCalendar;
use App\Filament\Resources as R;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ruft jede Seite der Redaktionsoberflaeche einmal auf. */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function user(bool $admin): User
    {
        return User::create(['name' => 'Test', 'email' => 'test@example.org', 'password' => 'geheimes-passwort', 'is_admin' => $admin]);
    }

    public function test_all_pages_open(): void
    {
        $this->actingAs($this->user(true));
        $this->get(EventCalendar::getUrl())->assertOk();
        foreach ([R\ArticleResource::class, R\EventResource::class, R\GalleryResource::class, R\MenuResource::class] as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();
            $this->get($resource::getUrl('create'))->assertOk();
        }
        foreach ([R\AuthorResource::class, R\CategoryResource::class, R\OverviewResource::class, R\MediaResource::class,
            R\RedirectResource::class, R\SettingResource::class, R\UserResource::class] as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();
        }
        $category = Category::create(['title' => 'News', 'slug' => 'news']);
        $article = Article::create(['title' => 'A', 'slug' => 'a', 'category_id' => $category->id, 'body_format' => 'html']);
        $this->get(R\ArticleResource::getUrl('edit', ['record' => $article]))->assertOk();
    }

    public function test_editors_cannot_manage_users(): void
    {
        $this->actingAs($this->user(false))->get(R\UserResource::getUrl('index'))->assertForbidden();
    }
}
