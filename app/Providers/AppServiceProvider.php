<?php

namespace App\Providers;

use App\Models\CompanyGroup;
use App\Models\EventEdition;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        EventEdition::created(function (EventEdition $edition): void {
            $edition->companyGroups()->firstOrCreate(
                ['slug' => 'grupo-padrao'],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => 'Grupo Padrão',
                    'is_default' => true,
                ],
            );
        });
    }
}
