<?php

use App\Support\LegacyRegistrationImporter;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('legacy:inspect-companies', function () {
    try {
        $totalCompanies = DB::connection('legacy_mysql')->table('empresas')->count();
        $totalParticipants = DB::connection('legacy_mysql')->table('participantes')->count();

        $this->info('Conexão legada disponível.');
        $this->line("Empresas no legado: {$totalCompanies}");
        $this->line("Participantes no legado: {$totalParticipants}");
        $this->newLine();
        $this->comment('Próximo passo: criar commands específicas de importação por domínio (locations, companies, people, events).');
    } catch (Throwable $exception) {
        $this->error('Falha ao acessar a conexão legada.');
        $this->line($exception->getMessage());
    }
})->purpose('Valida a conexão legacy_mysql e inspeciona dados base do legado.');

Artisan::command('legacy:import-registrations', function () {
    try {
        $summary = app(LegacyRegistrationImporter::class)
            ->onProgress(function (string $message): void {
                $this->line($message);
            })
            ->import();

        $this->info('Importação do legado concluída.');
        foreach ($summary as $label => $count) {
            $this->line("{$label}: {$count}");
        }
    } catch (Throwable $exception) {
        $this->error('Falha ao importar registros do legado.');
        $this->line($exception->getMessage());

        throw $exception;
    }
})->purpose('Importa empresas, participantes, equipes e vínculos do legado para o novo schema.');

Artisan::command('legacy:refresh-registrations', function () {
    $this->warn('Executando reset do banco novo e importação completa do legado...');

    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->line(Artisan::output());

    $summary = app(LegacyRegistrationImporter::class)
        ->onProgress(function (string $message): void {
            $this->line($message);
        })
        ->import();

    $this->info('Refresh completo finalizado.');
    foreach ($summary as $label => $count) {
        $this->line("{$label}: {$count}");
    }
})->purpose('Recria o banco novo do zero e reimporta os dados de cadastro do legado.');
