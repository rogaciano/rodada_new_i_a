<?php

namespace App\Models;

use App\Support\GeneratesPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    use GeneratesPublicUuid, HasFactory;

    protected $fillable = [
        'uuid',
        'cpf',
        'name',
        'email',
        'phone',
        'zip_code',
        'street',
        'number',
        'complement',
        'neighborhood',
        'city',
        'state',
        'is_present',
        'source',
        'external_payload',
    ];

    protected function casts(): array
    {
        return [
            'is_present' => 'boolean',
            'external_payload' => 'array',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(CompanyGroup::class, 'company_group_people')
            ->withTimestamps();
    }

    public function companies(): HasMany
    {
        return $this->hasMany(CompanyPerson::class);
    }
}
