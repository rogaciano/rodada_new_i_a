<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\EventEdition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AdminCompanyIndexController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->string('search')),
            'type' => trim((string) $request->string('type')),
            'edition' => trim((string) $request->string('edition')),
            'state' => trim((string) $request->string('state')),
        ];

        if (! Schema::hasTable('companies')) {
            return Inertia::render('Admin/Companies/Index', [
                'filters' => $filters,
                'companies' => [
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
                    'sellers' => 0,
                    'buyers' => 0,
                    'with_people' => 0,
                ],
                'filterOptions' => [
                    'types' => [],
                    'states' => [],
                    'editions' => [],
                ],
            ]);
        }

        $query = Company::query()
            ->withCount(['people', 'groups'])
            ->with([
                'groups' => fn ($groupQuery) => $groupQuery
                    ->select('company_groups.id', 'company_groups.name', 'company_groups.slug', 'company_groups.event_edition_id')
                    ->with('edition:id,name,year'),
            ]);

        $query->when($filters['search'] !== '', function (Builder $builder) use ($filters) {
            $search = $filters['search'];

            $builder->where(function (Builder $searchQuery) use ($search) {
                $searchQuery->where('cnpj', 'like', '%'.$search.'%')
                    ->orWhere('legal_name', 'like', '%'.$search.'%')
                    ->orWhere('trade_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        });

        $query->when($filters['type'] !== '', fn (Builder $builder) => $builder->where('type', $filters['type']));
        $query->when($filters['state'] !== '', fn (Builder $builder) => $builder->where('state', $filters['state']));
        $query->when($filters['edition'] !== '', function (Builder $builder) use ($filters) {
            $builder->whereHas('groups', function (Builder $groupQuery) use ($filters) {
                $groupQuery->where('company_groups.event_edition_id', (int) $filters['edition']);
            });
        });

        $companies = $query
            ->orderByRaw('COALESCE(trade_name, legal_name) asc')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Company $company) {
                $groups = $company->groups
                    ->map(fn ($group) => [
                        'id' => $group->id,
                        'name' => $group->name,
                        'edition' => $group->edition ? $group->edition->name.' / '.$group->edition->year : null,
                    ])
                    ->values();

                return [
                    'id' => $company->id,
                    'cnpj' => $company->cnpj,
                    'legal_name' => $company->legal_name,
                    'trade_name' => $company->trade_name,
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'type' => $company->type,
                    'city' => $company->city,
                    'state' => $company->state,
                    'source' => $company->source,
                    'people_count' => $company->people_count,
                    'groups_count' => $company->groups_count,
                    'groups' => $groups,
                    'updated_at' => $company->updated_at?->format('d/m/Y H:i'),
                ];
            });

        return Inertia::render('Admin/Companies/Index', [
            'filters' => $filters,
            'companies' => $companies,
            'stats' => [
                'total' => Company::count(),
                'sellers' => Company::query()->where('type', 'seller')->count(),
                'buyers' => Company::query()->where('type', 'buyer')->count(),
                'with_people' => Company::query()->has('people')->count(),
            ],
            'filterOptions' => [
                'types' => Company::query()->select('type')->distinct()->orderBy('type')->pluck('type')->filter()->values(),
                'states' => Company::query()->select('state')->distinct()->orderBy('state')->pluck('state')->filter()->values(),
                'editions' => EventEdition::query()->orderByDesc('year')->get(['id', 'name', 'year'])->map(fn (EventEdition $edition) => [
                    'id' => $edition->id,
                    'label' => $edition->name.' / '.$edition->year,
                ])->values(),
            ],
        ]);
    }
}
