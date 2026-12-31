<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500)->unique()->comment('relativ zu images/');
            $table->string('title')->nullable();
            $table->string('alt', 500)->nullable();
            $table->string('caption', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->string('display_name');
            $table->string('username')->nullable();
            $table->string('email')->nullable()->comment('intern, nie ueber die API');
            $table->text('bio')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('path', 500)->unique();
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 500);
            $table->string('slug')->index();
            $table->string('status', 20)->default('draft');
            $table->string('language', 10)->default('*');
            $table->dateTime('published_at')->nullable();
            $table->string('body_format', 10)->default('rich')->comment('rich | html');
            $table->longText('intro_html')->nullable();
            $table->longText('body_html')->nullable();
            $table->foreignId('intro_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('full_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();
            $table->char('import_checksum', 40)->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        // Neue Artikel-IDs beginnen bei 1000.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE articles AUTO_INCREMENT = '.(int) config('cms.article_id_start'));
        }

        Schema::create('article_author', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'author_id']);
        });

        // Weitere Kategorien; articles.category_id ist die Hauptkategorie und bestimmt die URL.
        Schema::create('article_category', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'category_id']);
        });

        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->string('slug');
            $table->string('path')->unique()->comment('Ordner relativ zu images/');
            $table->text('description')->nullable();
            $table->date('taken_on')->nullable();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->json('legacy_options')->nullable();
            $table->timestamps();
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_id')->constrained()->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('caption', 1000)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['gallery_id', 'path']);
        });

        Schema::create('event_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->string('location')->nullable()->comment('ort');
            $table->dateTime('starts_at')->index()->comment('beginnzeit');
            $table->dateTime('ends_at')->nullable()->comment('ende');
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('event_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contact', 500)->nullable()->comment('kontakt');
            $table->longText('description')->nullable()->comment('beschreibung');
            $table->foreignId('report_article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('report_url', 1000)->nullable()->comment('Nachbericht ausserhalb der Website');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('overviews', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('path', 500)->unique();
            $table->string('type', 20)->default('category')->comment('category | galleries | events');
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('intro')->nullable();
            $table->unsignedSmallInteger('per_page')->default(12);
            $table->string('meta_description', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('label');
            $table->string('type', 20)->default('overview')->comment('overview | article | url');
            $table->foreignId('overview_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('url', 1000)->nullable();
            $table->boolean('new_tab')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Lookup alte ID -> neue ID (article | category | author)
        Schema::create('legacy_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 20);
            $table->unsignedInteger('legacy_id');
            $table->unsignedBigInteger('target_id');
            $table->string('legacy_slug')->nullable();
            $table->timestamps();
            $table->unique(['entity', 'legacy_id']);
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 500)->unique()->comment('ohne fuehrenden Slash');
            $table->string('to_path', 1000);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['settings', 'redirects', 'legacy_mappings', 'menu_items', 'menus', 'overviews', 'events',
            'event_categories', 'gallery_images', 'galleries', 'article_category', 'article_author',
            'articles', 'categories', 'authors', 'media', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
};
