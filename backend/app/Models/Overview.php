<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Overview extends Model
{
    public const TYPES = ['category' => 'Artikel einer Kategorie', 'galleries' => 'Galerien', 'events' => 'Termine'];

    protected $guarded = [];

    protected $attributes = ['type' => 'category', 'per_page' => 12, 'is_published' => true];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Overview $overview): void {
            $overview->path = trim((string) $overview->path, '/');
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
