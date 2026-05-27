<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    filters: {
        type: Object,
        required: true,
    },
    companies: {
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
    type: props.filters.type ?? '',
    state: props.filters.state ?? '',
    edition: props.filters.edition ?? '',
});

const statCards = computed(() => [
    { label: 'Empresas importadas', value: props.stats.total },
    { label: 'Expositoras', value: props.stats.sellers },
    { label: 'Compradoras', value: props.stats.buyers },
    { label: 'Com participantes vinculados', value: props.stats.with_people },
]);

let debounceId;
watch(
    () => ({ ...form }),
    (value) => {
        clearTimeout(debounceId);
        debounceId = setTimeout(() => {
            router.get('/admin/empresas', value, {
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
    form.type = '';
    form.state = '';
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
                    <a href="/admin/empresas" class="inline-flex rounded-full border border-sky-400 bg-sky-400/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-sky-300 transition hover:bg-sky-400/15">
                        Empresas
                    </a>
                    <a href="/admin/grupos" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-violet-400 hover:text-violet-300">
                        Grupos
                    </a>
                    <a href="/cadastros/empresas/novo?fresh=1" class="inline-flex rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300 transition hover:border-emerald-400 hover:text-emerald-300">
                        Novo cadastro
                    </a>
                </div>

                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="space-y-3">
                        <span class="inline-flex rounded-full border border-sky-400/30 bg-sky-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-sky-300">
                            Backoffice operacional
                        </span>
                        <div class="space-y-2">
                            <h1 class="text-4xl font-semibold tracking-tight text-white">
                                Empresas importadas
                            </h1>
                            <p class="max-w-3xl text-sm leading-6 text-slate-300">
                                Painel de conferência do legado com busca por CNPJ, nome, filtros por edição e visão rápida dos vínculos já carregados.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <a href="/" class="inline-flex rounded-2xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Voltar ao dashboard
                        </a>
                        <a href="/cadastros/empresas/novo?fresh=1" class="inline-flex rounded-2xl bg-emerald-400 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-emerald-300">
                            Nova empresa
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
                <div class="grid gap-4 xl:grid-cols-[2fr_1fr_1fr_1fr_auto]">
                    <label class="grid gap-2 text-sm text-slate-300">
                        Buscar por CNPJ, razão social, fantasia ou e-mail
                        <input v-model="form.search" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-sky-400">
                    </label>

                    <label class="grid gap-2 text-sm text-slate-300">
                        Tipo
                        <select v-model="form.type" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-sky-400">
                            <option value="">Todos</option>
                            <option v-for="type in filterOptions.types" :key="type" :value="type">{{ type }}</option>
                        </select>
                    </label>

                    <label class="grid gap-2 text-sm text-slate-300">
                        UF
                        <select v-model="form.state" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-sky-400">
                            <option value="">Todas</option>
                            <option v-for="state in filterOptions.states" :key="state" :value="state">{{ state }}</option>
                        </select>
                    </label>

                    <label class="grid gap-2 text-sm text-slate-300">
                        Edição
                        <select v-model="form.edition" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-sky-400">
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
                                <th class="px-6 py-4">Empresa</th>
                                <th class="px-6 py-4">Contato</th>
                                <th class="px-6 py-4">Local</th>
                                <th class="px-6 py-4">Vínculos</th>
                                <th class="px-6 py-4">Grupos</th>
                                <th class="px-6 py-4">Atualização</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <tr v-for="company in companies.data" :key="company.id" class="align-top">
                                <td class="px-6 py-5">
                                    <div class="space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-semibold text-white">{{ company.trade_name || company.legal_name }}</p>
                                            <span class="rounded-full border border-slate-700 px-2 py-1 text-[11px] uppercase tracking-[0.18em] text-slate-300">{{ company.type }}</span>
                                        </div>
                                        <p class="text-slate-400">{{ company.legal_name }}</p>
                                        <p class="text-xs text-slate-500">CNPJ {{ company.cnpj }}</p>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-slate-300">
                                    <div>{{ company.email || 'Sem e-mail' }}</div>
                                    <div class="mt-1 text-slate-400">{{ company.phone || 'Sem telefone' }}</div>
                                </td>
                                <td class="px-6 py-5 text-slate-300">
                                    <div>{{ company.city || '—' }}</div>
                                    <div class="mt-1 text-slate-400">{{ company.state || 'Sem UF' }}</div>
                                </td>
                                <td class="px-6 py-5 text-slate-300">
                                    <div>{{ company.people_count }} participantes</div>
                                    <div class="mt-1 text-slate-400">{{ company.groups_count }} grupos</div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-wrap gap-2">
                                        <span v-for="group in company.groups.slice(0, 3)" :key="group.id" class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-300">
                                            {{ group.name }}<span v-if="group.edition"> · {{ group.edition }}</span>
                                        </span>
                                        <span v-if="company.groups.length === 0" class="text-slate-500">Sem grupos</span>
                                        <span v-else-if="company.groups.length > 3" class="rounded-full border border-slate-800 px-3 py-1 text-xs text-slate-500">
                                            +{{ company.groups.length - 3 }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-slate-400">
                                    {{ company.updated_at || '—' }}
                                </td>
                            </tr>
                            <tr v-if="companies.data.length === 0">
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-400">
                                    Nenhuma empresa encontrada com os filtros atuais.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-800 px-6 py-4 text-sm text-slate-400 md:flex-row md:items-center md:justify-between">
                    <p>
                        Exibindo {{ companies.from ?? 0 }}-{{ companies.to ?? 0 }} de {{ companies.total ?? 0 }} empresas.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="link in companies.links"
                            :key="link.label"
                            :href="link.url || '/admin/empresas'"
                            v-html="link.label"
                            class="rounded-xl border px-3 py-2 transition"
                            :class="link.active ? 'border-sky-400 bg-sky-400/10 text-sky-300' : 'border-slate-700 text-slate-300 hover:border-slate-500 hover:bg-slate-800'"
                        />
                    </div>
                </div>
            </section>
        </div>
    </main>
</template>
