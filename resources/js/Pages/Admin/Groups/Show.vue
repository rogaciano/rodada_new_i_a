<script setup>
const props = defineProps({
    group: {
        type: Object,
        required: true,
    },
});

const money = (value) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    }).format(Number(value));
};
</script>

<template>
    <main class="min-h-screen bg-slate-950 px-6 py-10 text-slate-100">
        <div class="mx-auto flex max-w-7xl flex-col gap-8">
            <section class="rounded-3xl border border-slate-800 bg-slate-900/70 p-8 shadow-2xl shadow-slate-950/50">
                <div class="mb-6 flex flex-wrap gap-2">
                    <a href="/" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-sky-400 hover:text-sky-300">
                        Dashboard
                    </a>
                    <a href="/admin/empresas" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-sky-400 hover:text-sky-300">
                        Empresas
                    </a>
                    <a href="/admin/grupos" class="inline-flex rounded-full border border-violet-400 bg-violet-400/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-violet-300 transition hover:bg-violet-400/15">
                        Grupos
                    </a>
                    <a href="/cadastros/empresas/novo" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-emerald-400 hover:text-emerald-300">
                        Novo cadastro
                    </a>
                </div>

                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="space-y-3">
                        <span class="inline-flex rounded-full border border-violet-400/30 bg-violet-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-violet-300">
                            Detalhe do grupo
                        </span>
                        <div class="space-y-2">
                            <h1 class="text-4xl font-semibold tracking-tight text-white">{{ group.name }}</h1>
                            <p class="max-w-3xl text-sm leading-6 text-slate-300">
                                Visão consolidada do grupo com metadados legados, empresa principal, gerente responsável e as listas completas de CNPJs e CPFs vinculados.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <a href="/admin/grupos" class="inline-flex rounded-2xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Voltar à lista
                        </a>
                        <a href="/admin/empresas" class="inline-flex rounded-2xl bg-sky-400 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-sky-300">
                            Ver empresas
                        </a>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                    <p class="text-sm text-slate-400">Equipe legado</p>
                    <p class="mt-3 text-3xl font-semibold text-white">{{ group.legacy_team_id || '—' }}</p>
                </article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                    <p class="text-sm text-slate-400">CNPJs vinculados</p>
                    <p class="mt-3 text-3xl font-semibold text-white">{{ group.companies_count }}</p>
                </article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                    <p class="text-sm text-slate-400">CPFs vinculados</p>
                    <p class="mt-3 text-3xl font-semibold text-white">{{ group.people_count }}</p>
                </article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                    <p class="text-sm text-slate-400">Status do convite</p>
                    <p class="mt-3 text-lg font-semibold text-white">{{ group.legacy_invitation.status_descricao || '—' }}</p>
                </article>
            </section>

            <section class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">Dados do grupo</h2>
                    <div class="mt-5 grid gap-3 md:grid-cols-2 text-sm text-slate-300">
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Slug</p>
                            <p class="mt-2 font-medium text-white">{{ group.slug }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Edição</p>
                            <p class="mt-2 font-medium text-white">{{ group.edition ? `${group.edition.name} / ${group.edition.year}` : 'Sem edição' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Tipo do grupo</p>
                            <p class="mt-2 font-medium text-white">{{ group.team_type || '—' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Expectativa</p>
                            <p class="mt-2 font-medium text-white">{{ money(group.expected_business_volume) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Histórico</p>
                            <p class="mt-2 font-medium text-white">{{ money(group.historical_business_volume) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Convite legado</p>
                            <p class="mt-2 font-medium text-white">#{{ group.legacy_invitation.id_convite || '—' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Gerente legado</p>
                            <p class="mt-2 font-medium text-white">{{ group.legacy_invitation.id_gerente_contas || '—' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Representante legado</p>
                            <p class="mt-2 font-medium text-white">{{ group.legacy_invitation.id_participante_representante || '—' }}</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">Leitura do layout</h2>
                    <div class="mt-5 space-y-3 text-sm text-slate-300">
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="font-medium text-white">Coluna esquerda</p>
                            <p class="mt-2 text-slate-300">Lista todos os CNPJs do grupo, destacando a empresa principal para conferência da âncora comercial.</p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="font-medium text-white">Coluna direita</p>
                            <p class="mt-2 text-slate-300">Lista todos os CPFs do grupo, marcando gerente responsável e participante representante sem esconder os demais vínculos.</p>
                        </div>
                    </div>
                </article>
            </section>

            <section class="grid gap-6 xl:grid-cols-2">
                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-lg font-semibold text-white">CNPJs vinculados</h2>
                        <span class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-300">{{ group.companies_count }} empresas</span>
                    </div>
                    <div class="mt-5 grid gap-3">
                        <div v-for="company in group.companies" :key="company.id" class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-white">{{ company.trade_name || company.legal_name }}</p>
                                <span v-if="company.is_primary" class="rounded-full border border-emerald-400/30 bg-emerald-400/10 px-2 py-1 text-[11px] uppercase tracking-[0.18em] text-emerald-300">Principal</span>
                            </div>
                            <p class="mt-2 text-slate-300">{{ company.legal_name }}</p>
                            <p class="mt-1 text-xs text-slate-400">CNPJ {{ company.cnpj }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ company.city || '—' }} / {{ company.state || '—' }}</p>
                        </div>
                        <div v-if="group.companies.length === 0" class="rounded-2xl border border-dashed border-slate-700 p-4 text-slate-500">
                            Nenhum CNPJ vinculado ao grupo.
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-lg font-semibold text-white">CPFs vinculados</h2>
                        <span class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-300">{{ group.people_count }} participantes</span>
                    </div>
                    <div class="mt-5 grid gap-3">
                        <div v-for="person in group.people" :key="person.id" class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-white">{{ person.name }}</p>
                                <span v-if="person.is_primary" class="rounded-full border border-sky-400/30 bg-sky-400/10 px-2 py-1 text-[11px] uppercase tracking-[0.18em] text-sky-300">Gerente</span>
                                <span v-if="person.is_representative" class="rounded-full border border-violet-400/30 bg-violet-400/10 px-2 py-1 text-[11px] uppercase tracking-[0.18em] text-violet-300">Representante</span>
                                <span v-if="person.is_account_manager && !person.is_primary" class="rounded-full border border-amber-400/30 bg-amber-400/10 px-2 py-1 text-[11px] uppercase tracking-[0.18em] text-amber-300">Monitoramento</span>
                            </div>
                            <p class="mt-2 text-xs text-slate-400">CPF {{ person.cpf }}</p>
                            <p class="mt-1 text-sm text-slate-300">{{ person.email || 'Sem e-mail' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Crachá {{ person.badge_code || '—' }} · {{ person.city || '—' }} / {{ person.state || '—' }}</p>
                        </div>
                        <div v-if="group.people.length === 0" class="rounded-2xl border border-dashed border-slate-700 p-4 text-slate-500">
                            Nenhum CPF vinculado ao grupo.
                        </div>
                    </div>
                </article>
            </section>
        </div>
    </main>
</template>
