<?php

namespace App\Models;

use App\Support\GeneratesPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use GeneratesPublicUuid, HasFactory;

    protected $fillable = [
        'uuid',
        'cnpj',
        'legal_name',
        'trade_name',
        'email',
        'phone',
        'type',
        'zip_code',
        'street',
        'number',
        'complement',
        'neighborhood',
        'city',
        'state',
        'source',
        'external_payload',
        'external_partners',
    ];

    protected function casts(): array
    {
        return [
            'external_payload' => 'array',
            'external_partners' => 'array',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(CompanyGroup::class, 'company_group_companies')
            ->withTimestamps();
    }

    public function people(): HasMany
    {
        return $this->hasMany(CompanyPerson::class);
    }
}
