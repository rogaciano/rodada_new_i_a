<script setup>
defineProps({
    stats: {
        type: Object,
        required: true,
    },
    activeEdition: {
        type: Object,
        default: null,
    },
    highlights: {
        type: Object,
        required: true,
    },
});

const cards = [
    {
        key: 'companies',
        label: 'Empresas importadas',
    },
    {
        key: 'people',
        label: 'Participantes importados',
    },
    {
        key: 'groups',
        label: 'Grupos consolidados',
    },
    {
        key: 'companyPeople',
        label: 'Vínculos empresa-participante',
    },
    {
        key: 'editionCompanies',
        label: 'Empresas por edição',
    },
    {
        key: 'editionPeople',
        label: 'Participantes por edição',
    },
];

const quickLinks = [
    {
        title: 'Empresas importadas',
        description: 'Auditar CNPJs, vínculos e filtros por edição.',
        href: '/admin/empresas',
        tone: 'sky',
        cta: 'Abrir listagem',
    },
    {
        title: 'Grupos consolidados',
        description: 'Conferir grupos, empresas âncora e participantes.',
        href: '/admin/grupos',
        tone: 'violet',
        cta: 'Abrir grupos',
    },
    {
        title: 'Cadastro de empresas',
        description: 'Entrar no fluxo operacional de criação manual.',
        href: '/cadastros/empresas/novo',
        tone: 'emerald',
        cta: 'Nova empresa',
    },
];
</script>

<template>
    <main class="min-h-screen bg-slate-950 px-6 py-10 text-slate-100">
        <div class="mx-auto flex max-w-7xl flex-col gap-8">
            <section class="rounded-3xl border border-slate-800 bg-slate-900/70 p-8 shadow-2xl shadow-slate-950/50">
                <div class="mb-6 flex flex-wrap gap-2">
                    <a href="/" class="inline-flex rounded-full border border-slate-700 bg-slate-950/60 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-200 transition hover:border-sky-400 hover:text-sky-300">
                        Dashboard
                    </a>
                    <a href="/admin/empresas" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-sky-400 hover:text-sky-300">
                        Empresas
                    </a>
                    <a href="/admin/grupos" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-violet-400 hover:text-violet-300">
                        Grupos
                    </a>
                    <a href="/cadastros/empresas/novo" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-emerald-400 hover:text-emerald-300">
                        Novo cadastro
                    </a>
                </div>

                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="space-y-3">
                        <span class="inline-flex rounded-full border border-sky-400/30 bg-sky-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-sky-300">
                            Backoffice inicial
                        </span>
                        <div class="space-y-2">
                            <h1 class="text-4xl font-semibold tracking-tight text-white">
                                Rodada New IA
                            </h1>
                            <p class="max-w-3xl text-sm leading-6 text-slate-300">
                                Painel administrativo inicial para acompanhar a importação do legado, inspecionar o volume carregado e navegar para as operações do MVP.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <a href="/admin/empresas" class="inline-flex rounded-2xl bg-sky-400 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-sky-300">
                            Ver empresas importadas
                        </a>
                        <a href="/cadastros/empresas" class="inline-flex rounded-2xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Abrir CRUD de empresas
                        </a>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="card in cards"
                    :key="card.key"
                    class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5"
                >
                    <p class="text-sm text-slate-400">
                        {{ card.label }}
                    </p>
                    <p class="mt-3 text-3xl font-semibold text-white">
                        {{ stats[card.key] }}
                    </p>
                </article>
            </section>

            <section class="grid gap-4 lg:grid-cols-3">
                <a
                    v-for="link in quickLinks"
                    :key="link.href"
                    :href="link.href"
                    class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6 transition hover:-translate-y-0.5 hover:border-slate-600 hover:bg-slate-900"
                >
                    <span
                        class="inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em]"
                        :class="{
                            'border border-sky-400/30 bg-sky-400/10 text-sky-300': link.tone === 'sky',
                            'border border-violet-400/30 bg-violet-400/10 text-violet-300': link.tone === 'violet',
                            'border border-emerald-400/30 bg-emerald-400/10 text-emerald-300': link.tone === 'emerald',
                        }"
                    >
                        Acesso rápido
                    </span>
                    <h2 class="mt-4 text-xl font-semibold text-white">{{ link.title }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-300">{{ link.description }}</p>
                    <p class="mt-6 text-sm font-semibold"
                       :class="{
                            'text-sky-300': link.tone === 'sky',
                            'text-violet-300': link.tone === 'violet',
                            'text-emerald-300': link.tone === 'emerald',
                        }">
                        {{ link.cta }}
                    </p>
                </a>
            </section>

            <section class="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Estado operacional da edição ativa
                    </h2>
                    <div class="mt-5 grid gap-3 text-sm text-slate-300">
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Evento</p>
                            <p class="mt-2 font-medium text-white" v-if="activeEdition">
                                {{ activeEdition.event }} / {{ activeEdition.name }} ({{ activeEdition.year }})
                            </p>
                            <p class="mt-2 text-slate-400" v-else>
                                Nenhuma edição ativa cadastrada ainda.
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Grupo padrão</p>
                            <p class="mt-2 font-medium text-white">
                                {{ activeEdition?.defaultGroup || 'Ainda não definido' }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Próxima ação</p>
                            <p class="mt-2 text-slate-300">
                                Conferir empresas importadas, priorizar saneamento dos dados críticos e avançar para o fluxo operacional do MVP.
                            </p>
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Destaques da importação
                    </h2>
                    <div class="mt-5 space-y-5 text-sm text-slate-300">
                        <div>
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Top UFs</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span v-for="item in highlights.topStates" :key="item.state" class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-300">
                                    {{ item.state }} · {{ item.total }}
                                </span>
                                <span v-if="highlights.topStates.length === 0" class="text-slate-500">Sem dados suficientes.</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Últimas empresas tocadas</p>
                            <div class="mt-3 grid gap-2">
                                <div v-for="company in highlights.recentCompanies" :key="company.id" class="rounded-2xl border border-slate-800 bg-slate-950/50 p-3">
                                    <p class="font-medium text-white">{{ company.name }}</p>
                                    <p class="mt-1 text-xs text-slate-400">CNPJ {{ company.cnpj }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Atualizado em {{ company.updated_at }}</p>
                                </div>
                                <div v-if="highlights.recentCompanies.length === 0" class="rounded-2xl border border-dashed border-slate-700 p-3 text-slate-500">
                                    Nenhuma empresa disponível ainda.
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </section>
        </div>
    </main>
</template>
