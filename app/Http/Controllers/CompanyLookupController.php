<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyPerson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class CompanyLookupController extends Controller
{
    public function __invoke(Request $request, string $cnpj): JsonResponse
    {
        $normalizedCnpj = preg_replace('/\D+/', '', $cnpj);

        if (strlen($normalizedCnpj) !== 14) {
            return response()->json([
                'message' => 'CNPJ inválido.',
            ], 422);
        }

        $response = Http::timeout(10)
            ->acceptJson()
            ->get("https://brasilapi.com.br/api/cnpj/v1/{$normalizedCnpj}");

        if ($response->failed() && $response->status() !== 404) {
            return response()->json([
                'message' => 'Não foi possível consultar o CNPJ agora.',
            ], 502);
        }

        $externalPayload = $response->status() === 404 ? [] : $response->json();

        $externalCompany = [
            'cnpj' => $normalizedCnpj,
            'legal_name' => $externalPayload['razao_social'] ?? null,
            'trade_name' => $externalPayload['nome_fantasia'] ?? null,
            'email' => $externalPayload['email'] ?? null,
            'phone' => $externalPayload['ddd_telefone_1'] ?? ($externalPayload['ddd_telefone_2'] ?? null),
            'zip_code' => isset($externalPayload['cep']) ? preg_replace('/\D+/', '', (string) $externalPayload['cep']) : null,
            'street' => trim(implode(', ', array_filter([
                $externalPayload['logradouro'] ?? null,
                $externalPayload['numero'] ?? null,
            ]))) ?: null,
            'number' => $externalPayload['numero'] ?? null,
            'complement' => $externalPayload['complemento'] ?? null,
            'neighborhood' => $externalPayload['bairro'] ?? null,
            'city' => $externalPayload['municipio'] ?? null,
            'state' => $externalPayload['uf'] ?? null,
            'company_type' => 'buyer',
            'source' => 'brasilapi',
        ];

        $externalPartners = collect($externalPayload['qsa'] ?? [])
            ->map(function ($partner) {
                $name = trim((string) ($partner['nome_socio'] ?? ''));

                if ($name === '') {
                    return null;
                }

                return [
                    'name' => $name,
                    'role' => $partner['qualificacao_socio'] ?? null,
                    'document' => isset($partner['cnpj_cpf_do_socio'])
                        ? preg_replace('/\D+/', '', (string) $partner['cnpj_cpf_do_socio'])
                        : null,
                    'normalized_name' => Str::of($name)
                        ->ascii()
                        ->lower()
                        ->replaceMatches('/[^a-z0-9]+/', ' ')
                        ->trim()
                        ->value(),
                ];
            })
            ->filter()
            ->values();

        $existingCompany = null;
        $companyPeople = [];

        if (Schema::hasTable('companies')) {
            $company = Company::query()
                ->with(['groups' => fn ($query) => $query->with('edition:id,name,year')])
                ->where('cnpj', $normalizedCnpj)
                ->first();

            if ($company) {
                if ($externalPartners->isNotEmpty() && Schema::hasColumn('companies', 'external_partners')) {
                    $company->forceFill([
                        'external_partners' => $externalPartners->map(fn (array $partner) => [
                            'name' => $partner['name'],
                            'role' => $partner['role'],
                            'document' => $partner['document'],
                            'source' => 'brasilapi',
                            'imported_at' => now()->toIso8601String(),
                        ])->all(),
                    ])->save();
                }

                $existingCompany = [
                    'id' => $company->id,
                    'cnpj' => $company->cnpj,
                    'legal_name' => $company->legal_name,
                    'trade_name' => $company->trade_name,
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'zip_code' => $company->zip_code,
                    'street' => $company->street,
                    'number' => $company->number,
                    'complement' => $company->complement,
                    'neighborhood' => $company->neighborhood,
                    'city' => $company->city,
                    'state' => $company->state,
                    'type' => $company->type,
                    'external_partners' => $company->external_partners,
                    'groups' => $company->groups->map(fn ($group) => [
                        'id' => $group->id,
                        'name' => $group->name,
                        'edition' => $group->edition ? $group->edition->name.' / '.$group->edition->year : null,
                    ])->values(),
                ];

                $companyPeople = CompanyPerson::query()
                    ->with('person')
                    ->where('company_id', $company->id)
                    ->orderByDesc('is_primary')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (CompanyPerson $companyPerson) => [
                        'company_person_id' => $companyPerson->id,
                        'id' => $companyPerson->person?->id,
                        'name' => $companyPerson->person?->name,
                        'cpf' => $companyPerson->person?->cpf,
                        'email' => $companyPerson->person?->email,
                        'phone' => $companyPerson->person?->phone,
                        'is_primary' => $companyPerson->is_primary,
                        'participates_in_round' => $companyPerson->participates_in_round,
                        'normalized_name' => $companyPerson->person?->name
                            ? Str::of($companyPerson->person->name)
                                ->ascii()
                                ->lower()
                                ->replaceMatches('/[^a-z0-9]+/', ' ')
                                ->trim()
                                ->value()
                            : null,
                    ])
                    ->filter(fn (array $person) => $person['id'] !== null)
                    ->values()
                    ->all();
            }
        }

        $companyPeopleCollection = collect($companyPeople);
        $matchedPartnerNames = $externalPartners
            ->filter(fn (array $partner) => $partner['normalized_name'] !== '')
            ->pluck('normalized_name');

        $partnerAlerts = [
            'external_only' => $externalPartners
                ->filter(fn (array $partner) => $partner['normalized_name'] !== '' && ! $companyPeopleCollection->contains(fn (array $person) => $person['normalized_name'] === $partner['normalized_name']))
                ->values()
                ->all(),
            'database_only' => $companyPeopleCollection
                ->filter(fn (array $person) => ($person['normalized_name'] ?? '') !== '' && ! $matchedPartnerNames->contains($person['normalized_name']))
                ->values()
                ->map(fn (array $person) => [
                    'id' => $person['id'],
                    'name' => $person['name'],
                    'cpf' => $person['cpf'],
                ])
                ->all(),
        ];

        if ($existingCompany === null && $externalPayload === []) {
            return response()->json([
                'message' => 'CNPJ não encontrado nem na base externa nem no banco.',
            ], 404);
        }

        return response()->json([
            'cnpj' => $normalizedCnpj,
            'external_company' => $externalCompany,
            'existing_company' => $existingCompany,
            'merged_company' => [
                'cnpj' => $normalizedCnpj,
                'legal_name' => $externalCompany['legal_name'] ?: ($existingCompany['legal_name'] ?? null),
                'trade_name' => $externalCompany['trade_name'] ?: ($existingCompany['trade_name'] ?? null),
                'email' => $externalCompany['email'] ?: ($existingCompany['email'] ?? null),
                'phone' => $externalCompany['phone'] ?: ($existingCompany['phone'] ?? null),
                'zip_code' => $externalCompany['zip_code'] ?: ($existingCompany['zip_code'] ?? null),
                'street' => $externalCompany['street'] ?: ($existingCompany['street'] ?? null),
                'number' => $externalCompany['number'] ?: ($existingCompany['number'] ?? null),
                'complement' => $externalCompany['complement'] ?: ($existingCompany['complement'] ?? null),
                'neighborhood' => $externalCompany['neighborhood'] ?: ($existingCompany['neighborhood'] ?? null),
                'city' => $externalCompany['city'] ?: ($existingCompany['city'] ?? null),
                'state' => $externalCompany['state'] ?: ($existingCompany['state'] ?? null),
                'company_type' => $existingCompany['type'] ?? $externalCompany['company_type'],
            ],
            'company_people' => $companyPeople,
            'external_partners' => $externalPartners->map(fn (array $partner) => [
                'name' => $partner['name'],
                'role' => $partner['role'],
                'document' => $partner['document'],
            ])->all(),
            'partner_alerts' => $partnerAlerts,
            'has_external_data' => $externalPayload !== [],
            'has_existing_company' => $existingCompany !== null,
        ]);
    }
}
