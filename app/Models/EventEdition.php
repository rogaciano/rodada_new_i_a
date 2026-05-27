<?php

namespace App\Models;

use App\Support\GeneratesPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventEdition extends Model
{
    use GeneratesPublicUuid, HasFactory;

    protected $fillable = [
        'uuid',
        'legacy_event_id',
        'event_id',
        'name',
        'edition_code',
        'year',
        'venue',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function companyGroups(): HasMany
    {
        return $this->hasMany(CompanyGroup::class);
    }
}
