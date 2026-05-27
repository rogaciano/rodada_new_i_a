<?php

namespace App\Http\Controllers;

use App\Models\CompanyGroup;
use App\Models\EventEdition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AdminGroupIndexController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->string('search')),
            'edition' => trim((string) $request->string('edition')),
        ];

        if (! Schema::hasTable('company_groups')) {
            return Inertia::render('Admin/Groups/Index', [
                'filters' => $filters,
                'groups' => [
                    'data' => [],
                    'links' => [],
                    'current_page' => 1,
                    'from' => null,
                    'last_page' => 1,
                    'path' => $request->url(),
                    'per_page' => 15,
                    'to' => null,
                    'total' => 0,
                ],
                'stats' => [
                    'total' => 0,
                    'with_primary_company' => 0,
                    'with_primary_person' => 0,
                    'with_people' => 0,
                ],
                'filterOptions' => [
                    'editions' => [],
                ],
            ]);
        }

        $query = CompanyGroup::query()
            ->withCount(['companies', 'people'])
            ->with([
                'edition:id,name,year',
                'companies:id,cnpj,legal_name,trade_name',
                'people:id,cpf,name,email',
            ]);

        $query->when($filters['search'] !== '', function (Builder $builder) use ($filters) {
            $search = $filters['search'];

            $builder->where(function (Builder $searchQuery) use ($search) {
                $searchQuery->where('company_groups.name', 'like', '%'.$search.'%')
                    ->orWhere('company_groups.slug', 'like', '%'.$search.'%')
                    ->orWhere('company_groups.legacy_team_id', 'like', '%'.$search.'%')
                    ->orWhereHas('companies', function (Builder $companyQuery) use ($search) {
                        $companyQuery->where('companies.cnpj', 'like', '%'.$search.'%')
                            ->orWhere('companies.legal_name', 'like', '%'.$search.'%')
                            ->orWhere('companies.trade_name', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('people', function (Builder $personQuery) use ($search) {
                        $personQuery->where('people.cpf', 'like', '%'.$search.'%')
                            ->orWhere('people.name', 'like', '%'.$search.'%')
                            ->orWhere('people.email', 'like', '%'.$search.'%');
                    });
            });
        });

        $query->when($filters['edition'] !== '', fn (Builder $builder) => $builder->where('company_groups.event_edition_id', (int) $filters['edition']));

        $groups = $query
            ->orderBy('company_groups.name')
            ->paginate(15)
            ->withQueryString()
            ->through(function (CompanyGroup $group) {
                $companies = $group->companies
                    ->take(3)
                    ->map(fn ($company) => [
                        'id' => $company->id,
                        'name' => $company->trade_name ?: $company->legal_name,
                        'trade_name' => $company->trade_name,
                        'legal_name' => $company->legal_name,
                        'cnpj' => $company->cnpj,
                    ])
                    ->values();

                $people = $group->people
                    ->take(3)
                    ->map(fn ($person) => [
                        'id' => $person->id,
                        'name' => $person->name,
                        'cpf' => $person->cpf,
                        'email' => $person->email,
                    ])
                    ->values();

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'slug' => $group->slug,
                    'legacy_team_id' => $group->legacy_team_id,
                    'edition' => $group->edition ? $group->edition->name.' / '.$group->edition->year : null,
                    'companies_count' => $group->companies_count,
                    'people_count' => $group->people_count,
                    'companies' => $companies,
                    'people' => $people,
                    'updated_at' => $group->updated_at?->format('d/m/Y H:i'),
                ];
            });

        return Inertia::render('Admin/Groups/Index', [
            'filters' => $filters,
            'groups' => $groups,
            'stats' => [
                'total' => CompanyGroup::count(),
                'with_primary_company' => CompanyGroup::query()->whereNotNull('primary_company_id')->count(),
                'with_primary_person' => CompanyGroup::query()->whereNotNull('primary_person_id')->count(),
                'with_people' => CompanyGroup::query()->has('people')->count(),
            ],
            'filterOptions' => [
                'editions' => EventEdition::query()->orderByDesc('year')->get(['id', 'name', 'year'])->map(fn (EventEdition $edition) => [
                    'id' => $edition->id,
                    'label' => $edition->name.' / '.$edition->year,
                ])->values(),
            ],
        ]);
    }
}
