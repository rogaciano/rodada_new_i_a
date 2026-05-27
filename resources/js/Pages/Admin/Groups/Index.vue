<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    filters: {
        type: Object,
        required: true,
    },
    groups: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    filterOptions: {
        type: Object,
        required: true,
    },
});

const form = reactive({
    search: props.filters.search ?? '',
    edition: props.filters.edition ?? '',
});

const statCards = computed(() => [
    { label: 'Grupos importados', value: props.stats.total },
    { label: 'Com empresa principal', value: props.stats.with_primary_company },
    { label: 'Com gerente responsável', value: props.stats.with_primary_person },
    { label: 'Com CPFs vinculados', value: props.stats.with_people },
]);

let debounceId;
watch(
    () => ({ ...form }),
    (value) => {
        clearTimeout(debounceId);
        debounceId = setTimeout(() => {
            router.get('/admin/grupos', value, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, 250);
    },
    { deep: true },
);

const resetFilters = () => {
    form.search = '';
    form.edition = '';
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
                            Backoffice de grupos
                        </span>
                        <div class="space-y-2">
                            <h1 class="text-4xl font-semibold tracking-tight text-white">
                                Grupos de empresas
                            </h1>
                            <p class="max-w-3xl text-sm leading-6 text-slate-300">
                                Lista operacional para auditar cada grupo importado, quantos CNPJs e CPFs ele concentra e abrir o detalhe consolidado das relações.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <a href="/" class="inline-flex rounded-2xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Voltar ao dashboard
                        </a>
                        <a href="/admin/empresas" class="inline-flex rounded-2xl bg-sky-400 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-sky-300">
                            Ver empresas
                        </a>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <article v-for="card in statCards" :key="card.label" class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                    <p class="text-sm text-slate-400">{{ card.label }}</p>
                    <p class="mt-3 text-3xl font-semibold text-white">{{ card.value }}</p>
                </article>
            </section>

            <section class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                <div class="grid gap-4 xl:grid-cols-[2fr_1fr_auto]">
                    <label class="grid gap-2 text-sm text-slate-300">
                        Buscar por nome do grupo, slug, equipe, CNPJ ou CPF
                        <input v-model="form.search" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-violet-400">
                    </label>

                    <label class="grid gap-2 text-sm text-slate-300">
                        Edição
                        <select v-model="form.edition" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-violet-400">
                            <option value="">Todas</option>
                            <option v-for="edition in filterOptions.editions" :key="edition.id" :value="String(edition.id)">{{ edition.label }}</option>
                        </select>
                    </label>

                    <div class="flex items-end">
                        <button type="button" @click="resetFilters" class="w-full rounded-2xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Limpar filtros
                        </button>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/60">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-800 text-sm">
                        <thead class="bg-slate-950/70 text-left text-xs uppercase tracking-[0.18em] text-slate-400">
                            <tr>
                                <th class="px-6 py-4">Grupo</th>
                                <th class="px-6 py-4">Relações</th>
                                <th class="px-6 py-4">Amostra de CNPJs</th>
                                <th class="px-6 py-4">Amostra de CPFs</th>
                                <th class="px-6 py-4">Atualização</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <tr v-for="group in groups.data" :key="group.id" class="align-top">
                                <td class="px-6 py-5">
                                    <div class="space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <Link :href="`/admin/grupos/${group.id}`" class="font-semibold text-white hover:text-violet-300">
                                                {{ group.name }}
                                            </Link>
                                            <span v-if="group.legacy_team_id" class="rounded-full border border-slate-700 px-2 py-1 text-[11px] uppercase tracking-[0.18em] text-slate-300">
                                                Equipe {{ group.legacy_team_id }}
                                            </span>
                                        </div>
                                        <p class="text-slate-400">{{ group.slug }}</p>
                                        <p class="text-xs text-slate-500">{{ group.edition || 'Sem edição vinculada' }}</p>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-slate-300">
                                    <div>{{ group.companies_count }} CNPJs</div>
                                    <div class="mt-1 text-slate-400">{{ group.people_count }} CPFs</div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-wrap gap-2">
                                        <a
                                            v-for="company in group.companies"
                                            :key="company.id"
                                            :href="`/cadastros/empresas/novo?company_id=${company.id}`"
                                            :title="company.trade_name || company.legal_name || company.cnpj"
                                            class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-300 transition hover:border-sky-400 hover:bg-sky-400/10 hover:text-sky-300"
                                        >
                                            {{ company.cnpj }}
                                        </a>
                                        <span v-if="group.companies.length === 0" class="text-slate-500">Sem CNPJs</span>
                                        <span v-else-if="group.companies_count > group.companies.length" class="rounded-full border border-slate-800 px-3 py-1 text-xs text-slate-500">
                                            +{{ group.companies_count - group.companies.length }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-wrap gap-2">
                                        <a
                                            v-for="person in group.people"
                                            :key="person.id"
                                            :href="`/cadastros/empresas/novo?person_id=${person.id}`"
                                            :title="person.name || person.cpf"
                                            class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-300 transition hover:border-violet-400 hover:bg-violet-400/10 hover:text-violet-300"
                                        >
                                            {{ person.cpf }}
                                        </a>
                                        <span v-if="group.people.length === 0" class="text-slate-500">Sem CPFs</span>
                                        <span v-else-if="group.people_count > group.people.length" class="rounded-full border border-slate-800 px-3 py-1 text-xs text-slate-500">
                                            +{{ group.people_count - group.people.length }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-slate-400">{{ group.updated_at || '—' }}</td>
                            </tr>
                            <tr v-if="groups.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-400">
                                    Nenhum grupo encontrado com os filtros atuais.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-800 px-6 py-4 text-sm text-slate-400 md:flex-row md:items-center md:justify-between">
                    <p>Exibindo {{ groups.from ?? 0 }}-{{ groups.to ?? 0 }} de {{ groups.total ?? 0 }} grupos.</p>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="link in groups.links"
                            :key="`${link.label}-${link.url}`"
                            :href="link.url || '/admin/grupos'"
                            v-html="link.label"
                            class="rounded-xl border px-3 py-2 transition"
                            :class="link.active ? 'border-violet-400 bg-violet-400/10 text-violet-300' : 'border-slate-700 text-slate-300 hover:border-slate-500 hover:bg-slate-800'"
                        />
                    </div>
                </div>
            </section>
        </div>
    </main>
</template>
