<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (Category $category): void {
            $parent = $category->parent_id ? static::find($category->parent_id) : null;
            $category->path = ($parent ? $parent->path.'/' : '').$category->slug;
        });

        // Neuer Pfad: Uebersicht umziehen, alten Pfad weiterleiten, Unterkategorien nachziehen.
        static::updated(function (Category $category): void {
            if (! $category->wasChanged('path')) {
                return;
            }
            $old = $category->getOriginal('path');
            $moved = Overview::where('path', $old)->where('category_id', $category->id)
                ->update(['path' => $category->path]);
            if ($moved) {
                Redirect::where('from_path', $category->path)->delete();
                Redirect::updateOrCreate(['from_path' => $old], ['to_path' => '/'.$category->path]);
            }
            $category->children()->get()->each(fn (Category $child) => $child->save());
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /** @return list<int> diese Kategorie und alle Unterkategorien */
    public function treeIds(): array
    {
        return static::query()->where('id', $this->id)
            ->orWhere('path', 'like', addcslashes((string) $this->path, '%_\\').'/%')
            ->pluck('id')->all();
    }
}
