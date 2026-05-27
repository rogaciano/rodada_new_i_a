<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyGroup;
use App\Models\EventEdition;
use App\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        if (! Schema::hasTable('event_editions')) {
            return Inertia::render('Dashboard', [
                'stats' => [
                    'companies' => 0,
                    'people' => 0,
                    'groups' => 0,
                    'editionCompanies' => 0,
                    'editionPeople' => 0,
                    'companyPeople' => 0,
                ],
                'activeEdition' => null,
                'highlights' => [
                    'topStates' => [],
                    'recentCompanies' => [],
                ],
            ]);
        }

        $activeEdition = EventEdition::query()
            ->with('event', 'companyGroups')
            ->where('is_active', true)
            ->latest('year')
            ->first();

        return Inertia::render('Dashboard', [
            'stats' => [
                'companies' => Company::count(),
                'people' => Person::count(),
                'groups' => CompanyGroup::count(),
                'editionCompanies' => DB::table('event_edition_companies')->count(),
                'editionPeople' => DB::table('event_edition_people')->count(),
                'companyPeople' => DB::table('company_people')->count(),
            ],
            'activeEdition' => $activeEdition ? [
                'id' => $activeEdition->id,
                'name' => $activeEdition->name,
                'event' => $activeEdition->event?->name,
                'year' => $activeEdition->year,
                'defaultGroup' => $activeEdition->companyGroups->firstWhere('is_default', true)?->name,
            ] : null,
            'highlights' => [
                'topStates' => Company::query()
                    ->select('state', DB::raw('count(*) as total'))
                    ->whereNotNull('state')
                    ->groupBy('state')
                    ->orderByDesc('total')
                    ->limit(5)
                    ->get()
                    ->map(fn ($row) => [
                        'state' => $row->state,
                        'total' => $row->total,
                    ]),
                'recentCompanies' => Company::query()
                    ->latest('updated_at')
                    ->limit(5)
                    ->get(['id', 'trade_name', 'legal_name', 'cnpj', 'updated_at'])
                    ->map(fn (Company $company) => [
                        'id' => $company->id,
                        'name' => $company->trade_name ?: $company->legal_name,
                        'cnpj' => $company->cnpj,
                        'updated_at' => $company->updated_at?->format('d/m/Y H:i'),
                    ]),
            ],
        ]);
    }
}
