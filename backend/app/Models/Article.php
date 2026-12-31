<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    public const STATUSES = ['draft' => 'Entwurf', 'published' => 'Veröffentlicht', 'archived' => 'Archiviert'];

    protected $guarded = [];

    protected $attributes = ['status' => 'draft', 'body_format' => 'rich', 'language' => '*'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function extraCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'article_category');
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class);
    }

    public function introMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'intro_media_id');
    }

    public function fullMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'full_media_id');
    }

    /** Oeffentlich erreichbar, auch archivierte Artikel. */
    public function scopeReachable(Builder $query): void
    {
        $query->whereIn('status', ['published', 'archived'])
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** In Listen sichtbar. */
    public function scopeListed(Builder $query): void
    {
        $query->reachable()->where('status', 'published');
    }

    public function scopeInCategory(Builder $query, Category $category): void
    {
        $ids = $category->treeIds();
        $query->where(fn (Builder $q) => $q->whereIn('category_id', $ids)
            ->orWhereHas('extraCategories', fn (Builder $c) => $c->whereIn('categories.id', $ids)));
    }

    /** Kanonische URL: /kategorie/slug-id */
    public function urlPath(): string
    {
        return '/'.$this->category->path.'/'.$this->slug.'-'.$this->id;
    }

    /** Pruefsumme, um im CMS bearbeitete Artikel bei erneutem Import zu erkennen. */
    public function contentChecksum(): string
    {
        return sha1((string) json_encode([
            $this->title, $this->slug, $this->status, (int) $this->category_id,
            (string) $this->intro_html, (string) $this->body_html,
            (int) $this->intro_media_id, (int) $this->full_media_id,
            (string) $this->meta_title, (string) $this->meta_description, (string) $this->meta_keywords,
        ]));
    }
}
