<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    public const TYPES = ['overview' => 'Übersichtsseite', 'article' => 'Artikel', 'url' => 'Externer Link (Ausnahme)'];

    protected $guarded = [];

    protected $attributes = ['type' => 'overview'];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (MenuItem $item): void {
            if ($item->parent_id) {
                $item->menu_id = static::whereKey($item->parent_id)->value('menu_id');
            }
            // Nur das zum Typ passende Ziel behalten.
            $item->overview_id = $item->type === 'overview' ? $item->overview_id : null;
            $item->article_id = $item->type === 'article' ? $item->article_id : null;
            $item->url = $item->type === 'url' ? $item->url : null;
        });
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('position');
    }

    public function overview(): BelongsTo
    {
        return $this->belongsTo(Overview::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** Ziel oder null, wenn es nicht oeffentlich ist. */
    public function target(): ?string
    {
        return match ($this->type) {
            'overview' => $this->overview?->is_published ? '/'.$this->overview->path : null,
            'article' => $this->article_id && Article::reachable()->whereKey($this->article_id)->exists()
                ? $this->article->urlPath() : null,
            default => $this->url,
        };
    }
}
