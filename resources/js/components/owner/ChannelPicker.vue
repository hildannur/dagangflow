<template>
    <div class="relative">
        <label class="text-sm font-bold text-slate-700">
            Channel penjualan
        </label>

        <input
            v-model="query"
            type="search"
            autocomplete="off"
            placeholder="Cari Shopee, Amazon, GoFood, atau channel lain..."
            class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
            @focus="open = true"
            @input="handleInput"
            @keydown.enter.prevent="open = true"
            @keydown.esc="open = false"
        >

        <div class="mt-2 grid grid-cols-2 gap-2">
            <select
                v-model="category"
                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600"
            >
                <option value="">Semua kategori</option>
                <option value="marketplace">Marketplace</option>
                <option value="food_delivery">Food delivery</option>
                <option value="grocery">Grocery / quick commerce</option>
                <option value="social_commerce">Social commerce</option>
                <option value="direct_sales">Penjualan langsung</option>
                <option value="other">Lainnya</option>
            </select>

            <input
                v-model="country"
                maxlength="2"
                placeholder="Kode negara (ID, US, GB)"
                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold uppercase placeholder:normal-case placeholder:text-slate-400"
                @input="country = country.toUpperCase().replace(/[^A-Z]/g, '').slice(0, 2)"
            >
        </div>

        <div
            v-if="open"
            class="absolute z-[70] mt-2 max-h-80 w-full overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl"
        >
            <div class="flex items-center justify-between px-2 py-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-400">
                    Direktori channel
                </span>

                <span v-if="loading" class="text-xs font-semibold text-emerald-600">
                    Mencari...
                </span>
            </div>

            <p v-if="error" class="m-2 rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-600">
                {{ error }}
            </p>

            <button
                v-for="item in results"
                :key="`${item.type}-${item.user_channel_id || item.catalog_id}`"
                type="button"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left hover:bg-emerald-50"
                @click="chooseChannel(item)"
            >
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-black text-slate-600">
                    {{ initials(item.name) }}
                </span>

                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-bold text-slate-800">
                        {{ item.name }}
                    </span>

                    <span class="mt-0.5 block text-[11px] text-slate-500">
                        {{ categoryLabel(item.category) }} ·
                        {{ item.type === 'owned' ? 'Channel akunmu' : coverageLabel(item.coverage_type) }}
                    </span>
                </span>

                <span
                    v-if="item.type === 'owned'"
                    class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-black text-emerald-700"
                >
                    Tersimpan
                </span>

                <span v-else class="text-xs font-bold text-emerald-600">
                    Pilih
                </span>
            </button>

            <div
                v-if="!loading && results.length === 0 && !error"
                class="px-3 py-6 text-center"
            >
                <p class="text-sm font-bold text-slate-700">
                    Channel belum ditemukan
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Tambahkan channel milikmu sendiri.
                </p>
            </div>

            <div class="mt-2 border-t border-slate-100 p-2">
                <button
                    type="button"
                    class="w-full rounded-xl border border-dashed border-emerald-300 px-3 py-3 text-xs font-black text-emerald-700 hover:bg-emerald-50"
                    @click="showCustomForm = !showCustomForm"
                >
                    + Tambahkan channel sendiri
                </button>

                <div
                    v-if="showCustomForm"
                    class="mt-3 space-y-2 rounded-xl bg-slate-50 p-3"
                >
                    <input
                        v-model.trim="customName"
                        minlength="2"
                        maxlength="120"
                        placeholder="Nama channel baru"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                        @keydown.enter.prevent="showCustomForm = true"
                    >

                    <select
                        v-model="customCategory"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
                    >
                        <option value="marketplace">Marketplace</option>
                        <option value="food_delivery">Food delivery</option>
                        <option value="grocery">Grocery / quick commerce</option>
                        <option value="social_commerce">Social commerce</option>
                        <option value="direct_sales">Penjualan langsung</option>
                        <option value="other">Lainnya</option>
                    </select>

                    <input
                        v-model.trim="customWebsite"
                        type="url"
                        placeholder="Website (opsional), https://..."
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                        @keydown.enter.prevent="showCustomForm = true"
                    >

                    <p v-if="customError" class="text-xs font-semibold text-red-600">
                        {{ customError }}
                    </p>

                    <button
                        type="button"
                        :disabled="savingCustom || customName.trim().length < 2"
                        class="w-full rounded-lg bg-emerald-600 px-3 py-2.5 text-xs font-black text-white disabled:opacity-50"
                        @click="createCustomChannel"
                    >
                        {{ savingCustom ? 'Menyimpan...' : 'Simpan dan pilih channel' }}
                    </button>
                </div>
            </div>
        </div>

        <p v-if="modelValue" class="mt-2 text-xs font-semibold text-emerald-700">
            Channel terpilih: {{ modelValue }}
        </p>

        <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
            Pencarian menggunakan katalog DagangFlow. Integrasi akun marketplace otomatis dikembangkan pada tahap API.
        </p>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    userChannelId: { type: [Number, String], default: null },
    searchUrl: { type: String, required: true },
    selectUrl: { type: String, required: true },
    createUrl: { type: String, required: true },
    csrfToken: { type: String, required: true },
});

const emit = defineEmits([
    'update:modelValue',
    'update:userChannelId'
]);

const query = ref(props.modelValue || '');
const category = ref('');
const country = ref('');
const results = ref([]);
const loading = ref(false);
const savingCustom = ref(false);
const open = ref(false);
const showCustomForm = ref(false);
const error = ref('');
const customError = ref('');
const customName = ref('');
const customCategory = ref('marketplace');
const customWebsite = ref('');

let debounceTimer = null;
let activeController = null;

watch(() => props.modelValue, (value) => {
    if (value && value !== query.value) {
        query.value = value;
    }
});

watch([query, category, country], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchChannels, 250);
});

function handleInput() {
    if (query.value !== props.modelValue) {
        emit('update:modelValue', '');
        emit('update:userChannelId', null);
    }

    open.value = true;
}

function initials(name) {
    return String(name || 'CH').trim().slice(0, 2).toUpperCase();
}

function categoryLabel(value) {
    return ({
        marketplace: 'Marketplace',
        food_delivery: 'Food delivery',
        grocery: 'Grocery',
        social_commerce: 'Social commerce',
        direct_sales: 'Penjualan langsung',
        other: 'Lainnya',
    })[value] || 'Channel';
}

function coverageLabel(value) {
    if (value === 'global') return 'Cakupan global';
    if (value === 'country_specific') return 'Negara tertentu';
    if (value === 'regional') return 'Cakupan regional';

    return 'Cakupan perlu diverifikasi';
}

async function fetchChannels() {
    if (activeController) {
        activeController.abort();
    }

    const controller = new AbortController();
    activeController = controller;
    loading.value = true;
    error.value = '';

    const params = new URLSearchParams();

    if (query.value.trim()) {
        params.set('q', query.value.trim());
    }

    if (category.value) {
        params.set('category', category.value);
    }

    if (country.value) {
        params.set('country', country.value);
    }

    try {
        const response = await fetch(
            `${props.searchUrl}?${params.toString()}`,
            {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal,
            }
        );

        const payload = await response.json();

        if (!response.ok) {
            throw new Error(payload.message || 'Pencarian channel gagal.');
        }

        results.value = payload.data || [];

    } catch (exception) {
        if (exception.name !== 'AbortError') {
            error.value = exception.message ||
                'Tidak dapat memuat direktori channel.';
        }
    } finally {
        if (activeController === controller) {
            loading.value = false;
        }
    }
}

async function postJson(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': props.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });

    const payload = await response.json();

    if (!response.ok) {
        const validationMessage = payload.errors
            ? Object.values(payload.errors).flat()[0]
            : null;

        throw new Error(
            validationMessage ||
            payload.message ||
            'Permintaan channel gagal.'
        );
    }

    return payload;
}

async function chooseChannel(item) {
    error.value = '';

    try {
        const selected = item.type === 'owned'
            ? {
                user_channel_id: item.user_channel_id,
                name: item.name
            }
            : (
                await postJson(
                    props.selectUrl,
                    { catalog_id: item.catalog_id }
                )
            ).channel;

        emit('update:modelValue', selected.name);
        emit('update:userChannelId', selected.user_channel_id);

        query.value = selected.name;
        open.value = false;
        showCustomForm.value = false;

    } catch (exception) {
        error.value = exception.message ||
            'Channel tidak dapat dipilih.';
    }
}

async function createCustomChannel() {
    customError.value = '';
    savingCustom.value = true;

    try {
        const payload = await postJson(props.createUrl, {
            name: customName.value,
            category: customCategory.value,
            website_url: customWebsite.value || null,
        });

        emit('update:modelValue', payload.channel.name);
        emit('update:userChannelId', payload.channel.user_channel_id);

        query.value = payload.channel.name;
        customName.value = '';
        customWebsite.value = '';
        showCustomForm.value = false;
        open.value = false;

        await fetchChannels();

    } catch (exception) {
        customError.value = exception.message ||
            'Channel custom gagal dibuat.';
    } finally {
        savingCustom.value = false;
    }
}

onMounted(fetchChannels);

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);

    if (activeController) {
        activeController.abort();
    }
});
</script>