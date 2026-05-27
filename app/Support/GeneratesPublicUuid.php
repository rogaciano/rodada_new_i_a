<?php

namespace App\Support;

use Illuminate\Support\Str;

trait GeneratesPublicUuid
{
    protected static function bootGeneratesPublicUuid(): void
    {
        static::creating(function ($model): void {
            if (blank($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }
}
