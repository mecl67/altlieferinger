<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Gallery extends Model
{
    protected $guarded = [];

    protected $attributes = ['is_published' => true];

    protected function casts(): array
    {
        return ['taken_on' => 'date', 'is_published' => 'boolean', 'legacy_options' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (Gallery $gallery): void {
            $gallery->slug = $gallery->slug ?: (Str::slug($gallery->title, '-', 'de') ?: 'galerie');
            $gallery->path = trim((string) $gallery->path, '/');
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->orderBy('position')->orderBy('id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function urlPath(): string
    {
        return '/galerien/'.$this->slug.'-'.$this->id;
    }
}
