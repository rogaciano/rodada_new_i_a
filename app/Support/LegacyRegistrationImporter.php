<?php

namespace App\Support;

use App\Models\Company;
use App\Models\CompanyGroup;
use App\Models\Event;
use App\Models\EventEdition;
use App\Models\Person;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Closure;

class LegacyRegistrationImporter
{
    private const TARGET_TABLES = [
        'event_edition_people',
        'event_edition_companies',
        'company_segments',
        'company_people',
        'company_group_people',
        'company_group_companies',
        'people',
        'companies',
        'company_groups',
        'event_editions',
        'events',
        'segments',
        'company_operating_modes',
        'company_categories',
        'participant_statuses',
        'participant_functions',
    ];

    private array $statusMap = [];
    private array $functionMap = [];
    private array $categoryMap = [];
    private array $operatingModeMap = [];
    private array $segmentMap = [];
    private array $eventEditionMap = [];
    private array $companyMap = [];
    private array $personMap = [];
    private array $groupMap = [];
    private ?int $baseEventId = null;
    private ?Closure $progressCallback = null;

    public function onProgress(callable $callback): self
    {
        $this->progressCallback = $callback;

        return $this;
    }

    private function reportProgress(string $message): void
    {
        ($this->progressCallback)?->__invoke($message);
    }

    public function resetTargetData(): void
    {
        DB::statement('TRUNCATE TABLE '.implode(', ', self::TARGET_TABLES).' RESTART IDENTITY CASCADE');
    }

    public function import(): array
    {
        return DB::transaction(function () {
            $this->reportProgress('Iniciando importação de catálogos...');
            $this->importCatalogs();
            $this->reportProgress('Catálogos importados.');

            $this->reportProgress('Importando eventos e edições...');
            $this->importEvents();
            $this->reportProgress('Eventos e edições importados.');

            $this->reportProgress('Importando empresas...');
            $this->importCompanies();
            $this->reportProgress('Empresas importadas.');

            $this->reportProgress('Importando participantes...');
            $this->importPeople();
            $this->reportProgress('Participantes importados.');

            $this->reportProgress('Importando vínculos empresa-participante...');
            $this->importCompanyPeople();
            $this->reportProgress('Vínculos empresa-participante importados.');

            $this->reportProgress('Importando vínculos por edição...');
            $this->importEditionCompanyLinks();
            $this->reportProgress('Vínculos de empresas por edição importados.');

            $this->reportProgress('Importando grupos e memberships...');
            $this->importGroupsAndMemberships();
            $this->reportProgress('Grupos e memberships importados.');

            $this->reportProgress('Importando participantes por edição...');
            $this->importEditionPeople();
            $this->reportProgress('Participantes por edição importados.');

            $summary = [
                'events' => Event::count(),
                'editions' => EventEdition::count(),
                'groups' => CompanyGroup::count(),
                'companies' => Company::count(),
                'people' => Person::count(),
                'company_people' => DB::table('company_people')->count(),
                'group_companies' => DB::table('company_group_companies')->count(),
                'group_people' => DB::table('company_group_people')->count(),
                'edition_companies' => DB::table('event_edition_companies')->count(),
                'edition_people' => DB::table('event_edition_people')->count(),
            ];

            $this->reportProgress('Resumo parcial: '.collect($summary)->map(fn ($count, $label) => $label.'='.$count)->implode(', '));

            return $summary;
        });
    }

    private function importCatalogs(): void
    {
        $this->functionMap = DB::connection('legacy_mysql')
            ->table('funcoes')
            ->orderBy('id_funcoes')
            ->get()
            ->mapWithKeys(function (object $row) {
                $name = $this->normalizeText($row->descricao) ?: 'Sem função';
                DB::table('participant_functions')->updateOrInsert([
                    'legacy_function_id' => $row->id_funcoes,
                ], [
                    'name' => $this->normalizeText($name),
                    'slug' => Str::slug($this->normalizeText($name)).'-'.$row->id_funcoes,
                    'is_active' => true,
                    'sort_order' => $row->id_funcoes,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $id = DB::table('participant_functions')
                    ->where('legacy_function_id', $row->id_funcoes)
                    ->value('id');

                return [$row->id_funcoes => $id];
            })
            ->all();

        $this->statusMap = DB::connection('legacy_mysql')
            ->table('situacao_participante')
            ->orderBy('id_situacao_participante')
            ->get()
            ->mapWithKeys(function (object $row) {
                $name = $this->normalizeText($row->descricao) ?: 'Sem situação';
                $parts = explode('-', $name, 2);
                $code = count($parts) > 1 ? trim($parts[0]) : null;
                DB::table('participant_statuses')->updateOrInsert([
                    'legacy_status_id' => $row->id_situacao_participante,
                ], [
                    'name' => $name,
                    'code' => $code,
                    'slug' => Str::slug($name).'-'.$row->id_situacao_participante,
                    'is_active' => (bool) ($row->ativo ?? 1),
                    'can_buy' => (bool) ($row->permite_comprar ?? 0),
                    'is_representative' => (bool) ($row->representante ?? 0),
                    'is_buyer' => (bool) ($row->comprador ?? 0),
                    'is_seller' => (bool) ($row->vendedor ?? 0),
                    'badge_start' => $row->cracha_ini,
                    'badge_end' => $row->cracha_fim,
                    'badge_current' => $row->cracha_atual,
                    'prints_badge' => (bool) ($row->imprime ?? 0),
                    'tracks_presence' => (bool) ($row->monitoramento ?? 0),
                    'sort_order' => $row->id_situacao_participante,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $id = DB::table('participant_statuses')
                    ->where('legacy_status_id', $row->id_situacao_participante)
                    ->value('id');

                return [$row->id_situacao_participante => $id];
            })
            ->all();

        $this->categoryMap = DB::connection('legacy_mysql')
            ->table('tipo_empresas')
            ->orderBy('ordem')
            ->get()
            ->mapWithKeys(function (object $row) {
                $name = $this->normalizeText($row->descricao) ?: 'Sem categoria';
                DB::table('company_categories')->updateOrInsert([
                    'legacy_code' => $row->id_tipo_empresas,
                ], [
                    'name' => $name,
                    'slug' => Str::slug($name).'-'.Str::lower((string) $row->id_tipo_empresas),
                    'sells' => (bool) ($row->vende ?? 0),
                    'sort_order' => $row->ordem ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $id = DB::table('company_categories')
                    ->where('legacy_code', $row->id_tipo_empresas)
                    ->value('id');

                return [(string) $row->id_tipo_empresas => $id];
            })
            ->all();

        $this->operatingModeMap = DB::connection('legacy_mysql')
            ->table('formas_atuacao')
            ->orderBy('id_forma_atuacao')
            ->get()
            ->mapWithKeys(function (object $row) {
                $name = $this->normalizeText($row->descricao) ?: 'Sem forma de atuação';
                DB::table('company_operating_modes')->updateOrInsert([
                    'legacy_operating_mode_id' => $row->id_forma_atuacao,
                ], [
                    'name' => $name,
                    'slug' => Str::slug($name).'-'.$row->id_forma_atuacao,
                    'sort_order' => $row->id_forma_atuacao,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $id = DB::table('company_operating_modes')
                    ->where('legacy_operating_mode_id', $row->id_forma_atuacao)
                    ->value('id');

                return [$row->id_forma_atuacao => $id];
            })
            ->all();

        $this->segmentMap = DB::connection('legacy_mysql')
            ->table('segmentos')
            ->orderBy('id_segmento')
            ->get()
            ->mapWithKeys(function (object $row) {
                $name = $this->normalizeText($row->descricao) ?: 'Sem segmento';
                DB::table('segments')->updateOrInsert([
                    'legacy_segment_id' => $row->id_segmento,
                ], [
                    'name' => $name,
                    'slug' => Str::slug($name).'-'.$row->id_segmento,
                    'color' => $this->normalizeText($row->cor),
                    'sort_order' => $row->id_segmento,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $id = DB::table('segments')
                    ->where('legacy_segment_id', $row->id_segmento)
                    ->value('id');

                return [$row->id_segmento => $id];
            })
            ->all();
    }

    private function importEvents(): void
    {
        $event = Event::query()->firstOrNew([
            'slug' => 'rodadas-de-negocios',
        ]);

        if (! $event->exists) {
            $event->uuid = (string) Str::uuid();
        }

        $event->fill([
            'name' => 'Rodadas de Negócios',
            'description' => 'Evento raiz importado do sistema legado para organizar edições da rodada.',
            'is_active' => true,
        ]);

        $event->save();

        $this->baseEventId = $event->id;

        $this->eventEditionMap = DB::connection('legacy_mysql')
            ->table('eventos')
            ->orderBy('id_evento')
            ->get()
            ->mapWithKeys(function (object $row) use ($event) {
                $year = is_numeric($row->ano) ? (int) $row->ano : (int) now()->year;
                $editionCode = $this->normalizeText($row->edicao) ?: (string) $row->id_evento;
                $edition = EventEdition::query()
                    ->where('legacy_event_id', $row->id_evento)
                    ->orWhere(function ($query) use ($event, $editionCode) {
                        $query->where('event_id', $event->id)
                            ->where('edition_code', $editionCode);
                    })
                    ->first();

                if (! $edition) {
                    $edition = new EventEdition();
                    $edition->uuid = (string) Str::uuid();
                    $edition->legacy_event_id = $row->id_evento;
                } elseif (! $edition->legacy_event_id) {
                    $edition->legacy_event_id = $row->id_evento;
                }

                $edition->fill([
                    'event_id' => $event->id,
                    'name' => $this->normalizeText($row->nome_evento) ?: 'Evento '.$row->id_evento,
                    'edition_code' => $editionCode,
                    'year' => $year,
                    'venue' => $this->normalizeText($row->local),
                    'is_active' => (bool) ($row->ativo ?? 0),
                ]);

                $edition->save();

                return [$row->id_evento => $edition->id];
            })
            ->all();
    }
    private function importCompanies(): void
    {
        $this->companyMap = DB::connection('legacy_mysql')
            ->table('empresas')
            ->orderBy('id_empresa')
            ->get()
            ->mapWithKeys(function (object $row) {
                $cnpj = $this->sanitizeDigits($row->cnpj, 14) ?: str_pad((string) $row->id_empresa, 14, '0', STR_PAD_LEFT);
                $company = Company::query()->firstOrNew(['cnpj' => $cnpj]);

                if (! $company->exists) {
                    $company->uuid = (string) Str::uuid();
                    $company->legacy_company_id = $row->id_empresa;
                }

                $company->fill([
                    'legal_name' => $this->normalizeText($row->razao_social) ?: 'Empresa '.$row->id_empresa,
                    'trade_name' => $this->normalizeText($row->nome_fantasia),
                    'state_registration' => $this->normalizeText($row->inscricao_estadual),
                    'email' => $this->normalizeText($row->email),
                    'website' => $this->normalizeText($row->site),
                    'phone' => $this->normalizeText($row->fone),
                    'type' => $this->resolveCompanyType($row->tipo),
                    'company_category_id' => $this->categoryMap[(string) $row->tipo] ?? null,
                    'company_operating_mode_id' => $this->operatingModeMap[$row->id_forma_atuacao] ?? null,
                    'primary_segment_id' => $this->segmentMap[$row->id_segmento] ?? null,
                    'zip_code' => $this->sanitizeDigits($row->cep, 8),
                    'street' => $this->normalizeText($row->rua),
                    'number' => null,
                    'complement' => $this->normalizeText($row->complemento),
                    'neighborhood' => $this->normalizeText($row->bairro),
                    'city' => $this->normalizeText($row->cidade),
                    'state' => $this->normalizeText($row->uf),
                    'main_activity_description' => $this->normalizeText($row->principal_atividade),
                    'cnae_code' => $this->normalizeText($row->cnae),
                    'capital_stock' => $row->capital_social,
                    'legal_nature' => $this->normalizeText($row->natureza_juridica),
                    'company_size' => $this->normalizeText($row->porte),
                    'registration_status' => $this->normalizeText($row->sintegra_situacao),
                    'establishment_type' => $this->normalizeText($row->sintegra_tipo),
                    'opened_at' => $row->data_abertura,
                    'is_active' => (bool) ($row->ativo ?? 1),
                    'notes' => $this->normalizeText($row->obs),
                    'source' => 'legacy_import',
                    'external_payload' => $this->normalizePayload([
                        'legacy_group_id' => $row->id_grupo_empresa,
                        'legacy_team_id' => $row->id_equipe_participante,
                        'api_webpic_empresa' => $this->normalizeText($row->api_webpic_empresa),
                        'api_webpic_token' => $this->normalizeText($row->api_webpic_token),
                        'socios' => $this->normalizeText($row->socios),
                    ]),
                ]);

                $company->save();

                if (isset($this->segmentMap[$row->id_segmento])) {
                    DB::table('company_segments')->updateOrInsert([
                        'company_id' => $company->id,
                        'segment_id' => $this->segmentMap[$row->id_segmento],
                    ], [
                        'is_primary' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                return [$row->id_empresa => $company->id];
            })
            ->all();
    }

    private function importPeople(): void
    {
        $this->personMap = DB::connection('legacy_mysql')
            ->table('participantes')
            ->orderBy('id_participante')
            ->get()
            ->mapWithKeys(function (object $row) {
                $cpf = $this->sanitizeDigits($row->cpf, 11);
                $document = $cpf ?: str_pad((string) $row->id_participante, 11, '0', STR_PAD_LEFT);
                $person = Person::query()->firstOrNew(['cpf' => $document]);

                if (! $person->exists) {
                    $person->uuid = (string) Str::uuid();
                    $person->legacy_participant_id = $row->id_participante;
                }

                $person->fill([
                    'identity_document' => $this->normalizeText($row->rg),
                    'name' => $this->normalizeText($row->nome) ?: 'Participante '.$row->id_participante,
                    'email' => $this->normalizeText($row->email),
                    'phone' => $this->normalizeText($row->fone),
                    'mobile_phone' => $this->normalizeText($row->celular),
                    'whatsapp' => $this->normalizeText($row->whatsapp),
                    'zip_code' => $this->sanitizeDigits($row->cep, 8),
                    'street' => $this->normalizeText($row->rua),
                    'number' => null,
                    'complement' => $this->normalizeText($row->complemento),
                    'neighborhood' => $this->normalizeText($row->bairro),
                    'city' => $this->normalizeText($row->cidade),
                    'state' => $this->normalizeText($row->uf),
                    'is_present' => false,
                    'is_blocked' => (bool) ($row->bloqueado ?? 0),
                    'birth_date' => $row->data_nascimento,
                    'gender' => $this->normalizeText($row->sexo),
                    'legacy_last_event_id' => $row->ultimo_evento,
                    'notes' => null,
                    'source' => 'legacy_import',
                    'external_payload' => $this->normalizePayload([
                        'legacy_status_id' => $row->id_situacao_participante,
                        'legacy_function_id' => $row->id_funcoes,
                        'legacy_event_id' => $row->id_evento,
                        'legacy_team_id' => $row->id_equipe_participantes_deletar,
                        'legacy_badge_number' => $row->num_cracha,
                        'legacy_location' => $this->normalizeText($row->localizacao),
                        'registered_at' => $row->data_cadastro,
                    ]),
                ]);

                $person->save();

                return [$row->id_participante => $person->id];
            })
            ->all();
    }

    private function importCompanyPeople(): void
    {
        $legacyParticipants = DB::connection('legacy_mysql')
            ->table('participantes')
            ->get()
            ->keyBy('id_participante');

        DB::connection('legacy_mysql')
            ->table('participantes_empresas')
            ->orderBy('id_empresa')
            ->orderBy('id_participante')
            ->get()
            ->each(function (object $row) use ($legacyParticipants) {
                $companyId = $this->companyMap[$row->id_empresa] ?? null;
                $personId = $this->personMap[$row->id_participante] ?? null;

                if (! $companyId || ! $personId) {
                    return;
                }

                $legacyParticipant = $legacyParticipants->get($row->id_participante);

                DB::table('company_people')->updateOrInsert(
                    [
                        'company_id' => $companyId,
                        'person_id' => $personId,
                    ],
                    [
                        'participant_function_id' => $this->functionMap[$legacyParticipant->id_funcoes] ?? null,
                        'is_primary' => (bool) ($row->principal ?? 0),
                        'participates_in_round' => (bool) ($row->participa_rodada ?? 0),
                        'legacy_badge_code' => $row->num_cracha ? (string) $row->num_cracha : null,
                        'notes' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            });
    }

    private function importEditionCompanyLinks(): void
    {
        DB::connection('legacy_mysql')
            ->table('eventos_empresas')
            ->orderBy('id_evento')
            ->orderBy('id_empresa')
            ->get()
            ->each(function (object $row) {
                $editionId = $this->eventEditionMap[$row->id_evento] ?? null;
                $companyId = $this->companyMap[$row->id_empresa] ?? null;

                if (! $editionId || ! $companyId) {
                    return;
                }

                DB::table('event_edition_companies')->updateOrInsert(
                    [
                        'event_edition_id' => $editionId,
                        'company_id' => $companyId,
                    ],
                    [
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            });
    }

    private function importGroupsAndMemberships(): void
    {
        $legacyTeams = DB::connection('legacy_mysql')
            ->table('equipe_participantes')
            ->get()
            ->keyBy('id_equipe_participantes');

        $legacyParticipants = DB::connection('legacy_mysql')
            ->table('participantes')
            ->get()
            ->keyBy('id_participante');

        $legacyInvitationStatuses = DB::connection('legacy_mysql')
            ->table('convites_status')
            ->get()
            ->keyBy('id_convites_status');

        $insertableInvitationStatusIds = $legacyInvitationStatuses
            ->filter(fn (object $row) => (int) ($row->inserir_no_evento ?? 0) === 1)
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        $participantCompanyLinks = DB::connection('legacy_mysql')
            ->table('participantes_empresas')
            ->orderBy('id_empresa')
            ->orderBy('id_participante')
            ->get();

        $participantIdsByLegacyCompany = [];
        $legacyCompanyIdsByParticipant = [];

        foreach ($participantCompanyLinks as $link) {
            $legacyCompanyId = (int) $link->id_empresa;
            $legacyParticipantId = (int) $link->id_participante;

            $legacyCompanyIdsByParticipant[$legacyParticipantId][$legacyCompanyId] = true;
        }

        $canonicalInvitationsQuery = DB::connection('legacy_mysql')
            ->table('convites')
            ->where('id_equipe_participantes', '>', 0)
            ->orderBy('id_equipe_participantes');

        if ($insertableInvitationStatusIds !== []) {
            $canonicalInvitationsQuery->whereIn('id_convites_status', $insertableInvitationStatusIds);
        }

        $canonicalInvitationsByTeam = $canonicalInvitationsQuery
            ->orderByDesc('id_convite')
            ->get()
            ->unique('id_equipe_participantes')
            ->keyBy('id_equipe_participantes');

        $participantIdsByTeam = DB::connection('legacy_mysql')
            ->table('convites_participantes')
            ->join('convites', 'convites.id_convite', '=', 'convites_participantes.id_convite')
            ->when($insertableInvitationStatusIds !== [], function ($query) use ($insertableInvitationStatusIds) {
                $query->whereIn('convites.id_convites_status', $insertableInvitationStatusIds);
            })
            ->where('convites.id_equipe_participantes', '>', 0)
            ->orderBy('convites.id_equipe_participantes')
            ->orderBy('convites_participantes.id_participante')
            ->get([
                'convites.id_equipe_participantes as legacy_team_id',
                'convites_participantes.id_participante as legacy_participant_id',
                'convites_participantes.num_cracha as badge_code',
            ])
            ->reduce(function (array $carry, object $row) {
                $teamId = (int) $row->legacy_team_id;
                $participantId = (int) $row->legacy_participant_id;

                if ($teamId <= 0 || $participantId <= 0) {
                    return $carry;
                }

                $carry[$teamId][$participantId] = [
                    'badge_code' => $row->badge_code ? (string) $row->badge_code : null,
                ];

                return $carry;
            }, []);

        $processedGroups = 0;
        $totalGroups = $canonicalInvitationsByTeam->count();

        foreach ($canonicalInvitationsByTeam as $legacyTeamId => $invitation) {
            $legacyTeamId = (int) $legacyTeamId;
            $primaryLegacyCompanyId = (int) ($invitation->id_empresa ?? 0);
            $primaryCompanyId = $this->companyMap[$primaryLegacyCompanyId] ?? null;
            $editionId = $this->eventEditionMap[$invitation->id_evento] ?? null;

            if ($legacyTeamId <= 0 || ! $primaryCompanyId || ! $editionId) {
                continue;
            }

            $teamParticipantIds = array_keys($participantIdsByTeam[$legacyTeamId] ?? []);

            if ($teamParticipantIds === []) {
                continue;
            }

            $teamLegacyCompanyIds = [$primaryLegacyCompanyId => true];

            foreach ($teamParticipantIds as $legacyParticipantId) {
                foreach (array_keys($legacyCompanyIdsByParticipant[$legacyParticipantId] ?? []) as $relatedLegacyCompanyId) {
                    $teamLegacyCompanyIds[$relatedLegacyCompanyId] = true;
                }
            }

            $statusRow = $legacyInvitationStatuses->get($invitation->id_convites_status ?? null);
            $statusPayload = $statusRow
                ? $this->normalizePayload((array) $statusRow)
                : null;

            $group = $this->firstOrCreateGroupForEdition(
                $editionId,
                $legacyTeamId,
                $legacyTeams->get($legacyTeamId),
                $invitation,
                $statusPayload,
            );

            foreach (array_keys($teamLegacyCompanyIds) as $relatedLegacyCompanyId) {
                $relatedCompanyId = $this->companyMap[$relatedLegacyCompanyId] ?? null;

                if (! $relatedCompanyId) {
                    continue;
                }

                DB::table('company_group_companies')->updateOrInsert(
                    [
                        'company_group_id' => $group->id,
                        'company_id' => $relatedCompanyId,
                    ],
                    [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }

            foreach ($teamParticipantIds as $legacyParticipantId) {
                $personId = $this->personMap[$legacyParticipantId] ?? null;
                $legacyParticipant = $legacyParticipants->get($legacyParticipantId);

                if (! $personId || ! $legacyParticipant) {
                    continue;
                }

                $notes = [];

                if ((int) ($invitation->id_participante_representante ?? 0) === $legacyParticipantId) {
                    $notes[] = 'legacy_special_member:representante';
                }

                if ((int) ($invitation->id_gerente_contas ?? 0) === $legacyParticipantId) {
                    $notes[] = 'legacy_group_account_manager';
                }

                DB::table('company_group_people')->updateOrInsert(
                    [
                        'company_group_id' => $group->id,
                        'person_id' => $personId,
                    ],
                    [
                        'participant_status_id' => $this->statusMap[$legacyParticipant->id_situacao_participante] ?? null,
                        'is_present' => false,
                        'badge_code' => $participantIdsByTeam[$legacyTeamId][$legacyParticipantId]['badge_code'] ?? ($legacyParticipant->num_cracha ? (string) $legacyParticipant->num_cracha : null),
                        'rfid_tag' => null,
                        'notes' => $notes === [] ? null : implode('; ', $notes),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }

            $processedGroups++;
            if ($processedGroups % 100 === 0) {
                $this->reportProgress("Grupos: {$processedGroups}/{$totalGroups} equipes processadas...");
            }
        }
    }

    private function importEditionPeople(): void
    {
        $people = Person::query()->get(['id', 'legacy_participant_id', 'external_payload']);

        foreach ($people as $person) {
            $legacyStatusId = Arr::get($person->external_payload, 'legacy_status_id');
            $legacyEventId = Arr::get($person->external_payload, 'legacy_event_id') ?: $person->legacy_last_event_id;
            $editionId = $legacyEventId ? ($this->eventEditionMap[$legacyEventId] ?? null) : null;

            if ($editionId) {
                DB::table('event_edition_people')->updateOrInsert(
                    [
                        'event_edition_id' => $editionId,
                        'person_id' => $person->id,
                    ],
                    [
                        'participant_status_id' => $this->statusMap[$legacyStatusId] ?? null,
                        'is_present' => false,
                        'badge_code' => Arr::get($person->external_payload, 'legacy_badge_number') ? (string) Arr::get($person->external_payload, 'legacy_badge_number') : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        }

        DB::table('company_group_people')
            ->join('company_groups', 'company_groups.id', '=', 'company_group_people.company_group_id')
            ->select('company_groups.event_edition_id', 'company_group_people.person_id', 'company_group_people.participant_status_id', 'company_group_people.badge_code')
            ->orderBy('company_group_people.id')
            ->get()
            ->each(function (object $row) {
                DB::table('event_edition_people')->updateOrInsert(
                    [
                        'event_edition_id' => $row->event_edition_id,
                        'person_id' => $row->person_id,
                    ],
                    [
                        'participant_status_id' => $row->participant_status_id,
                        'is_present' => false,
                        'badge_code' => $row->badge_code,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            });
    }

    private function firstOrCreateGroupForEdition(int $editionId, int $legacyTeamId, ?object $legacyTeam, ?object $invitation = null, ?array $statusPayload = null): CompanyGroup
    {
        $key = $editionId.'-'.$legacyTeamId;
        $groupName = $this->normalizeText($legacyTeam?->nome_equipe) ?: 'Equipe '.$legacyTeamId;
        $groupSlug = Str::slug($this->normalizeText($legacyTeam?->nome_equipe) ?: 'equipe-'.$legacyTeamId).'-'.$legacyTeamId;

        if (isset($this->groupMap[$key])) {
            return CompanyGroup::query()->findOrFail($this->groupMap[$key]);
        }

        $group = CompanyGroup::query()
            ->where(function ($query) use ($editionId, $legacyTeamId, $groupSlug) {
                $query->where(function ($subQuery) use ($editionId, $legacyTeamId) {
                    $subQuery->where('event_edition_id', $editionId)
                        ->where('legacy_team_id', $legacyTeamId);
                })->orWhere(function ($subQuery) use ($editionId, $groupSlug) {
                    $subQuery->where('event_edition_id', $editionId)
                        ->where('slug', $groupSlug);
                });
            })
            ->first();

        if (! $group) {
            $group = new CompanyGroup();
            $group->uuid = (string) Str::uuid();
            $group->event_edition_id = $editionId;
        }

        $group->fill([
            'legacy_team_id' => $legacyTeamId,
            'name' => $groupName,
            'slug' => $groupSlug,
            'team_type' => 'mixed',
            'is_default' => false,
            'expected_business_volume' => $legacyTeam?->expectativa,
            'historical_business_volume' => $legacyTeam?->historico,
            'primary_company_id' => $this->companyMap[$invitation?->id_empresa] ?? ($this->companyMap[$legacyTeam?->id_empresa_principal] ?? null),
            'primary_person_id' => $this->personMap[$invitation?->id_gerente_contas] ?? ($this->personMap[$legacyTeam?->id_participante_principal] ?? null),
            'external_payload' => $this->normalizePayload(array_filter([
                'legacy_invitation' => $invitation ? [
                    'id_convite' => $invitation->id_convite ?? null,
                    'id_evento' => $invitation->id_evento ?? null,
                    'id_convites_status' => $invitation->id_convites_status ?? null,
                    'id_participante_representante' => $invitation->id_participante_representante ?? null,
                    'id_gerente_contas' => $invitation->id_gerente_contas ?? null,
                ] : null,
                'legacy_invitation_status' => $statusPayload,
            ], fn ($value) => $value !== null)),
        ]);

        $group->save();

        $this->groupMap[$key] = $group->id;

        return $group;
    }

    private function sanitizeDigits(?string $value, int $maxLength): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        if (! $digits) {
            return null;
        }

        return substr($digits, 0, $maxLength);
    }

    private function normalizeText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $normalized = mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');

            $normalized = trim($normalized);

            return $normalized === '' ? null : $normalized;
        }

        if ($value instanceof Collection) {
            return null;
        }

        $stringValue = (string) $value;

        if (mb_check_encoding($stringValue, 'UTF-8')) {
            $normalized = $stringValue;
        } else {
            $normalized = mb_convert_encoding($stringValue, 'UTF-8', 'ISO-8859-1');
        }

        $normalized = iconv('UTF-8', 'UTF-8//IGNORE', $normalized) ?: '';
        $normalized = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        return trim($normalized) ?: null;
    }

    private function normalizePayload(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->normalizePayload($value);

                continue;
            }

            if (is_string($value)) {
                $payload[$key] = $this->normalizeText($value);
            }
        }

        return $payload;
    }

    private function resolveCompanyType(?string $legacyType): string
    {
        $categoryId = $legacyType ? ($this->categoryMap[(string) $legacyType] ?? null) : null;
        $category = $categoryId ? DB::table('company_categories')->find($categoryId) : null;

        if (! $category) {
            return 'buyer';
        }

        return $category->sells ? 'seller' : 'buyer';
    }
}
