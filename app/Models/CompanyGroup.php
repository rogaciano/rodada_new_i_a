<?php

namespace App\Models;

use App\Support\GeneratesPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CompanyGroup extends Model
{
    use GeneratesPublicUuid, HasFactory;

    protected $fillable = [
        'uuid',
        'legacy_team_id',
        'event_edition_id',
        'primary_company_id',
        'primary_person_id',
        'name',
        'slug',
        'team_type',
        'is_default',
        'expected_business_volume',
        'historical_business_volume',
        'external_payload',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'expected_business_volume' => 'decimal:2',
            'historical_business_volume' => 'decimal:2',
            'external_payload' => 'array',
        ];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(EventEdition::class, 'event_edition_id');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_group_companies')
            ->withTimestamps();
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'company_group_people')
            ->withPivot(['participant_status_id', 'is_present', 'badge_code', 'rfid_tag', 'notes'])
            ->withTimestamps();
    }
}
