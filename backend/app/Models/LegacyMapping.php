<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyMapping extends Model
{
    protected $guarded = [];

    public static function remember(string $entity, int $legacyId, int $targetId, ?string $slug = null): void
    {
        static::updateOrCreate(
            ['entity' => $entity, 'legacy_id' => $legacyId],
            ['target_id' => $targetId, 'legacy_slug' => $slug],
        );
    }
}
