<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $guarded = [];

    protected $attributes = ['is_published' => true];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Event $event): void {
            $event->slug = $event->slug ?: (Str::slug($event->name, '-', 'de') ?: 'termin');
        });
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function eventCategory(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class);
    }

    public function reportArticle(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'report_article_id');
    }

    /** Laufend oder kuenftig. Ohne Ende gilt ein Termin bis Tagesende. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('ends_at', '>=', now())
            ->orWhere(fn (Builder $d) => $d->whereNull('ends_at')->where('starts_at', '>=', today())));
    }

    public function scopePast(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('ends_at', '<', now())
            ->orWhere(fn (Builder $d) => $d->whereNull('ends_at')->where('starts_at', '<', today())));
    }

    public function isPast(): bool
    {
        return ($this->ends_at ?? $this->starts_at->copy()->endOfDay())->isPast();
    }

    public function urlPath(): string
    {
        return '/termine/'.$this->slug.'-'.$this->id;
    }
}
