<script setup>
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    activeEdition: {
        type: Object,
        default: null,
    },
    recentCompanies: {
        type: Array,
        required: true,
    },
    selectedCompany: {
        type: Object,
        default: null,
    },
    selectedPerson: {
        type: Object,
        default: null,
    },
    companyPeople: {
        type: Array,
        required: true,
    },
});

const emptyForm = () => ({
    cnpj: '',
    legal_name: '',
    trade_name: '',
    email: '',
    phone: '',
    zip_code: '',
    street: '',
    number: '',
    complement: '',
    neighborhood: '',
    city: '',
    state: '',
    company_type: 'buyer',
    person_name: '',
    person_cpf: '',
    person_phone: '',
    person_email: '',
    person_zip_code: '',
    is_present: true,
});

const buildFormFromProps = () => ({
    ...emptyForm(),
    cnpj: props.selectedCompany?.cnpj ?? '',
    legal_name: props.selectedCompany?.legal_name ?? '',
    trade_name: props.selectedCompany?.trade_name ?? '',
    email: props.selectedCompany?.email ?? '',
    phone: props.selectedCompany?.phone ?? '',
    zip_code: props.selectedCompany?.zip_code ?? '',
    street: props.selectedCompany?.street ?? '',
    number: props.selectedCompany?.number ?? '',
    complement: props.selectedCompany?.complement ?? '',
    neighborhood: props.selectedCompany?.neighborhood ?? '',
    city: props.selectedCompany?.city ?? '',
    state: props.selectedCompany?.state ?? '',
    company_type: props.selectedCompany?.type ?? 'buyer',
    person_name: props.selectedPerson?.name ?? '',
    person_cpf: props.selectedPerson?.cpf ?? '',
    person_phone: props.selectedPerson?.phone ?? '',
    person_email: props.selectedPerson?.email ?? '',
    person_zip_code: props.selectedPerson?.zip_code ?? '',
});

const form = reactive(buildFormFromProps());
const selectedCompanyState = ref(props.selectedCompany);
const selectedPersonState = ref(props.selectedPerson);
const companyPeopleState = ref(props.companyPeople);
const comparisonModalOpen = ref(false);
const lookupComparison = ref(null);
const detachLoadingId = ref(null);

const sanitizedCnpj = computed(() => form.cnpj.replace(/\D/g, '').slice(0, 14));
const sanitizedCpf = computed(() => form.person_cpf.replace(/\D/g, '').slice(0, 11));
const lookupLoading = ref(false);
const lookupMessage = ref('');
const lookupError = ref('');
const comparisonFields = [
    { key: 'legal_name', label: 'Razão social' },
    { key: 'trade_name', label: 'Nome fantasia' },
    { key: 'email', label: 'E-mail' },
    { key: 'phone', label: 'Telefone' },
    { key: 'zip_code', label: 'CEP' },
    { key: 'street', label: 'Endereço' },
    { key: 'number', label: 'Número' },
    { key: 'complement', label: 'Complemento' },
    { key: 'neighborhood', label: 'Bairro' },
    { key: 'city', label: 'Cidade' },
    { key: 'state', label: 'UF' },
];

const partnerAlertsSummary = computed(() => {
    const alerts = lookupComparison.value?.partner_alerts;

    if (!alerts) {
        return {
            hasAlerts: false,
            externalOnly: [],
            databaseOnly: [],
        };
    }

    return {
        hasAlerts: (alerts.external_only?.length ?? 0) > 0 || (alerts.database_only?.length ?? 0) > 0,
        externalOnly: alerts.external_only ?? [],
        databaseOnly: alerts.database_only ?? [],
    };
});

const displayValue = (value) => value && String(value).trim() !== '' ? value : '—';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const detachCompanyPerson = async (person) => {
    if (!person?.company_person_id || detachLoadingId.value !== null) {
        return;
    }

    if (!window.confirm(`Desvincular ${person.name} desta empresa?`)) {
        return;
    }

    detachLoadingId.value = person.company_person_id;
    lookupMessage.value = '';
    lookupError.value = '';

    try {
        const response = await fetch(`/cadastros/empresas/participantes/${person.company_person_id}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const payload = await response.json();

        if (!response.ok) {
            lookupError.value = payload.message ?? 'Não foi possível desvincular o participante.';
            return;
        }

        companyPeopleState.value = companyPeopleState.value.filter((item) => item.company_person_id !== person.company_person_id);

        if (lookupComparison.value?.company_people?.length) {
            lookupComparison.value = {
                ...lookupComparison.value,
                company_people: lookupComparison.value.company_people.filter((item) => item.company_person_id !== person.company_person_id),
            };
        }

        lookupMessage.value = payload.message ?? 'Participante desvinculado com sucesso.';
    } catch (error) {
        lookupError.value = 'Falha de comunicação ao desvincular o participante.';
    } finally {
        detachLoadingId.value = null;
    }
};

const applyLookupComparison = () => {
    if (! lookupComparison.value?.merged_company) {
        comparisonModalOpen.value = false;
        return;
    }

    const merged = lookupComparison.value.merged_company;

    form.cnpj = merged.cnpj ?? form.cnpj;
    form.legal_name = merged.legal_name ?? '';
    form.trade_name = merged.trade_name ?? '';
    form.email = merged.email ?? '';
    form.phone = merged.phone ?? '';
    form.zip_code = merged.zip_code ?? '';
    form.street = merged.street ?? '';
    form.number = merged.number ?? '';
    form.complement = merged.complement ?? '';
    form.neighborhood = merged.neighborhood ?? '';
    form.city = merged.city ?? '';
    form.state = merged.state ?? '';
    form.company_type = merged.company_type ?? form.company_type;

    selectedCompanyState.value = lookupComparison.value.existing_company;
    companyPeopleState.value = lookupComparison.value.company_people ?? [];
    comparisonModalOpen.value = false;
    lookupMessage.value = lookupComparison.value.has_existing_company
        ? 'Comparação aplicada preservando dados já existentes do banco.'
        : 'Dados externos aplicados ao formulário.';
};

const lookupCompany = async () => {
    lookupMessage.value = '';
    lookupError.value = '';

    if (sanitizedCnpj.value.length !== 14) {
        lookupError.value = 'Informe um CNPJ válido com 14 dígitos.';
        return;
    }

    lookupLoading.value = true;

    try {
        const response = await fetch(`/consultas/cnpj/${sanitizedCnpj.value}`, {
            headers: {
                Accept: 'application/json',
            },
        });

        const payload = await response.json();

        if (!response.ok) {
            lookupError.value = payload.message ?? 'Não foi possível consultar o CNPJ.';
            return;
        }

        lookupComparison.value = payload;
        comparisonModalOpen.value = true;
    } catch (error) {
        lookupError.value = 'Falha de comunicação ao consultar o CNPJ.';
    } finally {
        lookupLoading.value = false;
    }
};

watch(
    () => [props.selectedCompany, props.selectedPerson],
    () => {
        selectedCompanyState.value = props.selectedCompany;
        selectedPersonState.value = props.selectedPerson;
        companyPeopleState.value = props.companyPeople;
        Object.assign(form, buildFormFromProps());
        lookupMessage.value = '';
        lookupError.value = '';
    },
);
</script>

<template>
    <main class="min-h-screen bg-slate-950 px-6 py-10 text-slate-100">
        <div class="mx-auto flex max-w-7xl flex-col gap-8">
            <section class="flex flex-col gap-4 rounded-3xl border border-slate-800 bg-slate-900/70 p-8 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-sm uppercase tracking-[0.25em] text-emerald-300">
                        Credenciamento e cadastro
                    </p>
                    <h1 class="mt-2 text-3xl font-semibold text-white">
                        Cadastro de empresas e participantes
                    </h1>
                    <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-300">
                        Fluxo inicial para atendimento online e presencial: localizar por CNPJ, atualizar quando já existir e preparar cadastro rápido de participantes na mesma tela.
                    </p>
                    <div v-if="selectedCompanyState || selectedPersonState" class="mt-4 flex flex-wrap gap-2 text-xs">
                        <span v-if="selectedCompanyState" class="rounded-full border border-sky-400/30 bg-sky-400/10 px-3 py-1 font-semibold uppercase tracking-[0.18em] text-sky-300">
                            Empresa carregada: {{ selectedCompanyState.trade_name || selectedCompanyState.legal_name }}
                        </span>
                        <span v-if="selectedPersonState" class="rounded-full border border-violet-400/30 bg-violet-400/10 px-3 py-1 font-semibold uppercase tracking-[0.18em] text-violet-300">
                            Participante carregado: {{ selectedPersonState.name }}
                        </span>
                    </div>
                    <div v-if="selectedCompanyState?.groups?.length" class="mt-4 flex flex-wrap gap-2 text-xs">
                        <a
                            v-for="group in selectedCompanyState.groups"
                            :key="group.id"
                            :href="`/admin/grupos/${group.id}`"
                            class="rounded-full border border-violet-400/30 bg-violet-400/10 px-3 py-1 font-semibold text-violet-300 transition hover:border-violet-300 hover:bg-violet-400/15"
                        >
                            {{ group.name }}<span v-if="group.edition"> · {{ group.edition }}</span>
                        </a>
                    </div>
                </div>

                <div class="flex flex-col gap-3 lg:items-end">
                    <a href="/cadastros/empresas" class="inline-flex rounded-2xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                        Voltar ao index de empresas
                    </a>
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 px-5 py-4 text-sm text-slate-300">
                        <p class="font-medium text-white">
                            Grupo padrão da edição ativa
                        </p>
                        <p class="mt-2" v-if="activeEdition">
                            {{ activeEdition.name }} / {{ activeEdition.defaultGroup ?? 'Ainda não criado' }}
                        </p>
                        <p class="mt-2 text-slate-400" v-else>
                            Nenhuma edição ativa disponível.
                        </p>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Busca e atualização por CNPJ
                    </h2>

                    <div class="mt-6 grid gap-6">
                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="grid gap-2 text-sm text-slate-300">
                                CNPJ
                                <input
                                    v-model="form.cnpj"
                                    type="text"
                                    placeholder="Digite ou cole o CNPJ"
                                    class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none ring-0 transition focus:border-emerald-400"
                                >
                                <span class="text-xs text-slate-500">Normalizado: {{ sanitizedCnpj || '—' }}</span>
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                Tipo da empresa
                                <select
                                    v-model="form.company_type"
                                    class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-emerald-400"
                                >
                                    <option value="buyer">Compradora</option>
                                    <option value="seller">Expositora</option>
                                    <option value="both">Ambas</option>
                                </select>
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="grid gap-2 text-sm text-slate-300">
                                Razão social
                                <input v-model="form.legal_name" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                Nome fantasia
                                <input v-model="form.trade_name" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            <label class="grid gap-2 text-sm text-slate-300">
                                E-mail
                                <input v-model="form.email" type="email" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                Telefone
                                <input v-model="form.phone" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                CEP
                                <input v-model="form.zip_code" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-[1fr_180px_1fr]">
                            <label class="grid gap-2 text-sm text-slate-300">
                                Endereço importado/complementado
                                <input v-model="form.street" type="text" placeholder="Rua, bairro, cidade..." class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                Número
                                <input v-model="form.number" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                Complemento
                                <input v-model="form.complement" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            <label class="grid gap-2 text-sm text-slate-300">
                                Bairro
                                <input v-model="form.neighborhood" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                Cidade
                                <input v-model="form.city" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            </label>

                            <label class="grid gap-2 text-sm text-slate-300">
                                UF
                                <input v-model="form.state" type="text" maxlength="2" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 uppercase transition focus:border-emerald-400">
                            </label>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <button type="button" @click="lookupCompany" :disabled="lookupLoading" class="rounded-2xl bg-emerald-400 px-4 py-3 text-sm font-semibold text-slate-950 transition hover:bg-emerald-300 disabled:cursor-not-allowed disabled:opacity-60">
                                {{ lookupLoading ? 'Consultando...' : 'Buscar / atualizar por CNPJ' }}
                            </button>
                            <button class="rounded-2xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                                Importar dados externos
                            </button>
                            <button class="rounded-2xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                                Importar endereço por CEP
                            </button>
                        </div>
                        <p v-if="lookupMessage" class="text-sm text-emerald-300">{{ lookupMessage }}</p>
                        <p v-if="lookupError" class="text-sm text-rose-300">{{ lookupError }}</p>
                    </div>
                </article>

                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Regras operacionais do MVP
                    </h2>
                    <ul class="mt-5 grid gap-3 text-sm leading-6 text-slate-300">
                        <li class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">Se o CNPJ existir, o cadastro deve ser atualizado e reaproveitado.</li>
                        <li class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">Se o CPF existir, a pessoa deve permanecer no mesmo grupo da empresa vinculada.</li>
                        <li class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">Cada edição cria automaticamente um grupo padrão para classificação inicial.</li>
                        <li class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">Sócios entram como pessoas normais no primeiro momento.</li>
                    </ul>
                </article>
            </section>

            <section class="grid gap-6 xl:grid-cols-[1.2fr_1fr]">
                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-white">
                            Cadastro rápido de participante
                        </h2>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-300">
                            <input v-model="form.is_present" type="checkbox" class="h-4 w-4 rounded border-slate-700 bg-slate-950 text-emerald-400">
                            Presente no evento
                        </label>
                    </div>

                    <div class="mt-6 grid gap-4 md:grid-cols-2">
                        <label class="grid gap-2 text-sm text-slate-300">
                            Nome
                            <input v-model="form.person_name" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                        </label>

                        <label class="grid gap-2 text-sm text-slate-300">
                            CPF
                            <input v-model="form.person_cpf" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                            <span class="text-xs text-slate-500">Normalizado: {{ sanitizedCpf || '—' }}</span>
                        </label>

                        <label class="grid gap-2 text-sm text-slate-300">
                            Telefone
                            <input v-model="form.person_phone" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                        </label>

                        <label class="grid gap-2 text-sm text-slate-300">
                            E-mail
                            <input v-model="form.person_email" type="email" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                        </label>

                        <label class="grid gap-2 text-sm text-slate-300 md:col-span-2">
                            CEP
                            <input v-model="form.person_zip_code" type="text" class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 transition focus:border-emerald-400">
                        </label>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <button class="rounded-2xl bg-white px-4 py-3 text-sm font-semibold text-slate-950 transition hover:bg-slate-200">
                            Adicionar participante
                        </button>
                        <button class="rounded-2xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Consultar CPF duplicado
                        </button>
                    </div>
                </article>

                <article class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 class="text-lg font-semibold text-white">
                        Participantes da empresa
                    </h2>

                    <div class="mt-5 grid gap-3">
                        <div
                            v-for="person in companyPeopleState"
                            :key="person.id"
                            class="rounded-2xl border border-slate-800 bg-slate-950/50 p-4"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-white">{{ person.name }}</p>
                                    <p class="mt-1 text-xs text-slate-400">CPF {{ person.cpf || '—' }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <span v-if="person.is_primary" class="rounded-full border border-sky-400/30 bg-sky-400/10 px-2 py-1 text-xs uppercase tracking-[0.2em] text-sky-300">
                                        Principal
                                    </span>
                                    <span v-if="person.participates_in_round" class="rounded-full border border-emerald-400/30 bg-emerald-400/10 px-2 py-1 text-xs uppercase tracking-[0.2em] text-emerald-300">
                                        Na rodada
                                    </span>
                                </div>
                            </div>
                            <div class="mt-3 text-xs text-slate-400">
                                {{ person.email || 'Sem e-mail' }}
                            </div>
                            <div class="mt-1 text-xs text-slate-500">
                                {{ person.phone || 'Sem telefone' }}
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button
                                    type="button"
                                    @click="detachCompanyPerson(person)"
                                    :disabled="detachLoadingId === person.company_person_id"
                                    class="rounded-2xl border border-rose-400/30 bg-rose-400/10 px-3 py-2 text-xs font-semibold text-rose-200 transition hover:border-rose-300 hover:bg-rose-400/15 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {{ detachLoadingId === person.company_person_id ? 'Desvinculando...' : 'Desvincular da empresa' }}
                                </button>
                            </div>
                        </div>

                        <div v-if="companyPeopleState.length === 0" class="rounded-2xl border border-dashed border-slate-700 p-4 text-sm text-slate-400">
                            Nenhum participante vinculado à empresa carregada.
                        </div>
                    </div>
                </article>
            </section>

            <div v-if="comparisonModalOpen && lookupComparison" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/80 px-6 py-10">
                <div class="flex max-h-[calc(100vh-3rem)] w-full max-w-5xl flex-col rounded-3xl border border-slate-800 bg-slate-900 shadow-2xl shadow-slate-950/60">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-800 px-6 py-5">
                        <div>
                            <p class="text-sm uppercase tracking-[0.2em] text-emerald-300">Comparar dados do CNPJ</p>
                            <h2 class="mt-2 text-2xl font-semibold text-white">{{ lookupComparison.cnpj }}</h2>
                            <p class="mt-2 text-sm text-slate-400">
                                Confira os dados encontrados externamente e o que já existe no banco antes de aplicar.
                            </p>
                        </div>
                        <button type="button" @click="comparisonModalOpen = false" class="rounded-2xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Fechar
                        </button>
                    </div>

                    <div class="overflow-y-auto px-6 py-5">
                        <div class="mb-5 flex flex-wrap gap-2 text-xs">
                            <span v-if="lookupComparison.has_existing_company" class="rounded-full border border-sky-400/30 bg-sky-400/10 px-3 py-1 font-semibold uppercase tracking-[0.18em] text-sky-300">
                                Cadastro já existente no banco
                            </span>
                            <span v-if="lookupComparison.has_external_data" class="rounded-full border border-emerald-400/30 bg-emerald-400/10 px-3 py-1 font-semibold uppercase tracking-[0.18em] text-emerald-300">
                                Dados encontrados externamente
                            </span>
                        </div>

                        <div v-if="partnerAlertsSummary.hasAlerts" class="mb-5 rounded-2xl border border-amber-400/30 bg-amber-400/10 p-4 text-sm text-amber-100">
                            <h3 class="font-semibold uppercase tracking-[0.18em] text-amber-200">Alerta de sócios e participantes</h3>
                            <div class="mt-3 grid gap-4 md:grid-cols-2">
                                <div v-if="partnerAlertsSummary.externalOnly.length">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200">Sócios externos sem participante vinculado</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <span v-for="partner in partnerAlertsSummary.externalOnly" :key="`external-${partner.name}`" class="rounded-full border border-amber-300/30 bg-slate-950/40 px-3 py-1 text-xs text-amber-100">
                                            {{ partner.name }}<span v-if="partner.role"> · {{ partner.role }}</span>
                                        </span>
                                    </div>
                                </div>
                                <div v-if="partnerAlertsSummary.databaseOnly.length">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200">Participantes do banco sem correspondência entre os sócios</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <span v-for="person in partnerAlertsSummary.databaseOnly" :key="`database-${person.id}`" class="rounded-full border border-amber-300/30 bg-slate-950/40 px-3 py-1 text-xs text-amber-100">
                                            {{ person.name }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-800">
                            <table class="min-w-full divide-y divide-slate-800 text-sm">
                                <thead class="bg-slate-950/70 text-left text-xs uppercase tracking-[0.18em] text-slate-400">
                                    <tr>
                                        <th class="px-4 py-3">Campo</th>
                                        <th class="px-4 py-3">Banco</th>
                                        <th class="px-4 py-3">Consulta externa</th>
                                        <th class="px-4 py-3">Resultado aplicado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800">
                                    <tr v-for="field in comparisonFields" :key="field.key" class="align-top">
                                        <td class="px-4 py-3 font-medium text-white">{{ field.label }}</td>
                                        <td class="px-4 py-3 text-slate-300">{{ displayValue(lookupComparison.existing_company?.[field.key === 'company_type' ? 'type' : field.key]) }}</td>
                                        <td class="px-4 py-3 text-slate-300">{{ displayValue(lookupComparison.external_company?.[field.key]) }}</td>
                                        <td class="px-4 py-3 text-emerald-300">{{ displayValue(lookupComparison.merged_company?.[field.key]) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-5 rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <h3 class="text-sm font-semibold uppercase tracking-[0.18em] text-slate-300">Participantes encontrados no banco</h3>
                            <div class="mt-3 grid gap-3 md:grid-cols-2" v-if="lookupComparison.company_people?.length">
                                <div v-for="person in lookupComparison.company_people" :key="person.id" class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                                    <p class="font-medium text-white">{{ person.name }}</p>
                                    <p class="mt-1 text-xs text-slate-400">CPF {{ person.cpf || '—' }}</p>
                                </div>
                            </div>
                            <p v-else class="mt-3 text-sm text-slate-400">Nenhum participante vinculado a esse CNPJ no banco.</p>
                        </div>

                        <div v-if="lookupComparison.external_partners?.length" class="mt-5 rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
                            <h3 class="text-sm font-semibold uppercase tracking-[0.18em] text-slate-300">Sócios encontrados na consulta externa</h3>
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <div v-for="partner in lookupComparison.external_partners" :key="`${partner.name}-${partner.document || 'sem-doc'}`" class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                                    <p class="font-medium text-white">{{ partner.name }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ partner.role || 'Qualificação não informada' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ partner.document || 'Documento não informado' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-800 px-6 py-5">
                        <button type="button" @click="comparisonModalOpen = false" class="rounded-2xl border border-slate-700 px-4 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Não aplicar
                        </button>
                        <button type="button" @click="applyLookupComparison" class="rounded-2xl bg-emerald-400 px-4 py-3 text-sm font-semibold text-slate-950 transition hover:bg-emerald-300">
                            Aplicar dados mesclados
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>
</template>
