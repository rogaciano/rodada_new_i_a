<?php

namespace App\Http\Controllers;

use App\Models\CompanyGroup;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class AdminGroupShowController extends Controller
{
    public function __invoke(CompanyGroup $group): Response
    {
        $group->load([
            'edition:id,name,year',
            'companies' => fn ($query) => $query->orderByRaw('COALESCE(trade_name, legal_name) asc'),
            'people' => fn ($query) => $query->orderBy('name'),
        ]);

        $invitation = Arr::get($group->external_payload, 'legacy_invitation', []);
        $invitationStatus = Arr::get($group->external_payload, 'legacy_invitation_status', []);

        return Inertia::render('Admin/Groups/Show', [
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'slug' => $group->slug,
                'legacy_team_id' => $group->legacy_team_id,
                'team_type' => $group->team_type,
                'edition' => $group->edition ? [
                    'id' => $group->edition->id,
                    'name' => $group->edition->name,
                    'year' => $group->edition->year,
                ] : null,
                'primary_company_id' => $group->primary_company_id,
                'primary_person_id' => $group->primary_person_id,
                'expected_business_volume' => $group->expected_business_volume,
                'historical_business_volume' => $group->historical_business_volume,
                'companies_count' => $group->companies->count(),
                'people_count' => $group->people->count(),
                'legacy_invitation' => [
                    'id_convite' => Arr::get($invitation, 'id_convite'),
                    'id_evento' => Arr::get($invitation, 'id_evento'),
                    'id_convites_status' => Arr::get($invitation, 'id_convites_status'),
                    'id_participante_representante' => Arr::get($invitation, 'id_participante_representante'),
                    'id_gerente_contas' => Arr::get($invitation, 'id_gerente_contas'),
                    'status_descricao' => Arr::get($invitationStatus, 'descricao'),
                    'status_inserir_no_evento' => Arr::get($invitationStatus, 'inserir_no_evento'),
                ],
                'companies' => $group->companies->map(fn ($company) => [
                    'id' => $company->id,
                    'cnpj' => $company->cnpj,
                    'legal_name' => $company->legal_name,
                    'trade_name' => $company->trade_name,
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'city' => $company->city,
                    'state' => $company->state,
                    'is_primary' => $group->primary_company_id === $company->id,
                ])->values(),
                'people' => $group->people->map(fn ($person) => [
                    'id' => $person->id,
                    'cpf' => $person->cpf,
                    'name' => $person->name,
                    'email' => $person->email,
                    'phone' => $person->phone,
                    'city' => $person->city,
                    'state' => $person->state,
                    'is_primary' => $group->primary_person_id === $person->id,
                    'is_representative' => str_contains((string) $person->pivot->notes, 'legacy_special_member:representante'),
                    'is_account_manager' => str_contains((string) $person->pivot->notes, 'legacy_group_account_manager'),
                    'participant_status_id' => $person->pivot->participant_status_id,
                    'badge_code' => $person->pivot->badge_code,
                    'notes' => $person->pivot->notes,
                ])->values(),
            ],
        ]);
    }
}
