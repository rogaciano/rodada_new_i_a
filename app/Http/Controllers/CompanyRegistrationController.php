<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyPerson;
use App\Models\EventEdition;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class CompanyRegistrationController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $selectedCompany = null;
        $selectedPerson = null;
        $companyPeople = collect();
        $isFresh = $request->boolean('fresh');

        if (! $isFresh && Schema::hasTable('companies')) {
            $companyId = (int) $request->integer('company_id');
            $cnpj = preg_replace('/\D+/', '', (string) $request->string('cnpj'));

            $selectedCompany = Company::query()
                ->with(['groups' => fn ($query) => $query->with('edition:id,name,year')])
                ->when($companyId > 0, fn ($query) => $query->where('id', $companyId))
                ->when($companyId <= 0 && $cnpj !== '', fn ($query) => $query->where('cnpj', $cnpj))
                ->first();

            if ($selectedCompany) {
                $companyPeople = CompanyPerson::query()
                    ->with('person')
                    ->where('company_id', $selectedCompany->id)
                    ->orderByDesc('is_primary')
                    ->orderBy('id')
                    ->get();
            }
        }

        if (! $isFresh && Schema::hasTable('people')) {
            $personId = (int) $request->integer('person_id');
            $cpf = preg_replace('/\D+/', '', (string) $request->string('cpf'));

            $selectedPerson = Person::query()
                ->when($personId > 0, fn ($query) => $query->where('id', $personId))
                ->when($personId <= 0 && $cpf !== '', fn ($query) => $query->where('cpf', $cpf))
                ->first();
        }

        if (! Schema::hasTable('event_editions')) {
            return Inertia::render('Companies/RegistrationDesk', [
                'activeEdition' => null,
                'recentCompanies' => [],
                'selectedCompany' => $selectedCompany ? [
                    'id' => $selectedCompany->id,
                    'cnpj' => $selectedCompany->cnpj,
                    'legal_name' => $selectedCompany->legal_name,
                    'trade_name' => $selectedCompany->trade_name,
                    'email' => $selectedCompany->email,
                    'phone' => $selectedCompany->phone,
                    'zip_code' => $selectedCompany->zip_code,
                    'street' => $selectedCompany->street,
                    'number' => $selectedCompany->number,
                    'complement' => $selectedCompany->complement,
                    'neighborhood' => $selectedCompany->neighborhood,
                    'city' => $selectedCompany->city,
                    'state' => $selectedCompany->state,
                    'type' => $selectedCompany->type,
                    'external_partners' => $selectedCompany->external_partners,
                    'groups' => $selectedCompany->groups->map(fn ($group) => [
                        'id' => $group->id,
                        'name' => $group->name,
                        'edition' => $group->edition ? $group->edition->name.' / '.$group->edition->year : null,
                    ])->values(),
                ] : null,
                'selectedPerson' => $selectedPerson ? [
                    'id' => $selectedPerson->id,
                    'cpf' => $selectedPerson->cpf,
                    'name' => $selectedPerson->name,
                    'email' => $selectedPerson->email,
                    'phone' => $selectedPerson->phone,
                    'zip_code' => $selectedPerson->zip_code,
                    'street' => $selectedPerson->street,
                    'number' => $selectedPerson->number,
                    'complement' => $selectedPerson->complement,
                    'neighborhood' => $selectedPerson->neighborhood,
                    'city' => $selectedPerson->city,
                    'state' => $selectedPerson->state,
                ] : null,
                'companyPeople' => $companyPeople->map(fn (CompanyPerson $companyPerson) => [
                    'company_person_id' => $companyPerson->id,
                    'id' => $companyPerson->person?->id,
                    'name' => $companyPerson->person?->name,
                    'cpf' => $companyPerson->person?->cpf,
                    'email' => $companyPerson->person?->email,
                    'phone' => $companyPerson->person?->phone,
                    'is_primary' => $companyPerson->is_primary,
                    'participates_in_round' => $companyPerson->participates_in_round,
                ])->filter(fn (array $person) => $person['id'] !== null)->values(),
            ]);
        }

        $activeEdition = EventEdition::query()
            ->with('companyGroups')
            ->where('is_active', true)
            ->latest('year')
            ->first();

        return Inertia::render('Companies/RegistrationDesk', [
            'activeEdition' => $activeEdition ? [
                'id' => $activeEdition->id,
                'name' => $activeEdition->name,
                'year' => $activeEdition->year,
                'defaultGroup' => $activeEdition->companyGroups->firstWhere('is_default', true)?->name,
            ] : null,
            'recentCompanies' => Company::query()
                ->latest()
                ->limit(5)
                ->get(['id', 'cnpj', 'legal_name', 'trade_name', 'type', 'updated_at'])
                ->map(fn (Company $company) => [
                    'id' => $company->id,
                    'cnpj' => $company->cnpj,
                    'legal_name' => $company->legal_name,
                    'trade_name' => $company->trade_name,
                    'type' => $company->type,
                    'updated_at' => $company->updated_at?->format('d/m/Y H:i'),
                ]),
            'selectedCompany' => $selectedCompany ? [
                'id' => $selectedCompany->id,
                'cnpj' => $selectedCompany->cnpj,
                'legal_name' => $selectedCompany->legal_name,
                'trade_name' => $selectedCompany->trade_name,
                'email' => $selectedCompany->email,
                'phone' => $selectedCompany->phone,
                'zip_code' => $selectedCompany->zip_code,
                'street' => $selectedCompany->street,
                'number' => $selectedCompany->number,
                'complement' => $selectedCompany->complement,
                'neighborhood' => $selectedCompany->neighborhood,
                'city' => $selectedCompany->city,
                'state' => $selectedCompany->state,
                'type' => $selectedCompany->type,
                'external_partners' => $selectedCompany->external_partners,
                'groups' => $selectedCompany->groups->map(fn ($group) => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'edition' => $group->edition ? $group->edition->name.' / '.$group->edition->year : null,
                ])->values(),
            ] : null,
            'selectedPerson' => $selectedPerson ? [
                'id' => $selectedPerson->id,
                'cpf' => $selectedPerson->cpf,
                'name' => $selectedPerson->name,
                'email' => $selectedPerson->email,
                'phone' => $selectedPerson->phone,
                'zip_code' => $selectedPerson->zip_code,
                'street' => $selectedPerson->street,
                'number' => $selectedPerson->number,
                'complement' => $selectedPerson->complement,
                'neighborhood' => $selectedPerson->neighborhood,
                'city' => $selectedPerson->city,
                'state' => $selectedPerson->state,
            ] : null,
            'companyPeople' => $companyPeople->map(fn (CompanyPerson $companyPerson) => [
                'company_person_id' => $companyPerson->id,
                'id' => $companyPerson->person?->id,
                'name' => $companyPerson->person?->name,
                'cpf' => $companyPerson->person?->cpf,
                'email' => $companyPerson->person?->email,
                'phone' => $companyPerson->person?->phone,
                'is_primary' => $companyPerson->is_primary,
                'participates_in_round' => $companyPerson->participates_in_round,
            ])->filter(fn (array $person) => $person['id'] !== null)->values(),
        ]);
    }
}
