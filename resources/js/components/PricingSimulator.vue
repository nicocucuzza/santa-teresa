<script setup>
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    defaults: {
        type: Object,
        required: true,
    },
    paymentMethods: {
        type: Object,
        default: () => ({}),
    },
});

const form = reactive({
    cost: '',
    price: '',
    discount: '0',
});

const rows = ref([]);
const errors = ref({});
const serverError = ref('');
const isLoading = ref(false);

let debounceTimer;
let requestVersion = 0;

const paymentMethodEntries = computed(() => Object.entries(props.paymentMethods || {}));

const baseConfigurationRows = computed(() => [
    { key: 'iva', label: 'IVA', value: formatInputPercent(props.defaults.iva) },
    { key: 'iibb', label: 'IIBB', value: formatInputPercent(props.defaults.iibb) },
    { key: 'ganancias', label: 'Ganancias', value: formatInputPercent(props.defaults.ganancias) },
]);

const feeConfigurationRows = computed(() => paymentMethodEntries.value.map(([paymentMethod, configuration]) => ({
    key: paymentMethod,
    label: paymentMethodLabel(paymentMethod),
    value: formatInputPercent(methodTotalFee(configuration)),
})));

const normalizedDiscount = computed(() => {
    const rawDiscount = Number(form.discount || 0);

    if (Number.isNaN(rawDiscount)) {
        return 0;
    }

    return Math.min(Math.max(rawDiscount, 0), 100);
});

const finalPrice = computed(() => {
    const listPrice = Number(form.price || 0);
    const discountedPrice = listPrice * (1 - normalizedDiscount.value / 100);

    if (Number.isNaN(discountedPrice) || discountedPrice < 0) {
        return 0;
    }

    return discountedPrice;
});

const hasInputs = computed(() => form.cost !== '' && form.price !== '');
const hasPaymentMethods = computed(() => paymentMethodEntries.value.length > 0);
const finalPriceLabel = computed(() => formatCurrency(finalPrice.value));

watch(
    () => [form.cost, form.price, form.discount, paymentMethodEntries.value.length],
    () => {
        errors.value = {};
        serverError.value = '';

        if (!hasInputs.value || !hasPaymentMethods.value) {
            rows.value = [];
            return;
        }

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            void simulateAll();
        }, 200);
    },
);

async function simulateAll() {
    const currentVersion = ++requestVersion;

    isLoading.value = true;
    serverError.value = '';

    try {
        const nextRows = await Promise.all(
            paymentMethodEntries.value.map(async ([paymentMethod]) => {
                const { data } = await window.axios.post('/api/pricing/simulate', buildPayload(paymentMethod));

                return {
                    paymentMethod,
                    label: paymentMethodLabel(paymentMethod),
                    price: finalPrice.value,
                    ...data,
                };
            }),
        );

        if (currentVersion !== requestVersion) {
            return;
        }

        rows.value = nextRows;
    } catch (error) {
        if (currentVersion !== requestVersion) {
            return;
        }

        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
            rows.value = [];
            return;
        }

        serverError.value = 'No se pudo calcular la simulacion en este momento.';
    } finally {
        if (currentVersion === requestVersion) {
            isLoading.value = false;
        }
    }
}

function buildPayload(paymentMethod) {
    return {
        cost: form.cost,
        price: finalPrice.value.toFixed(2),
        payment_method: paymentMethod,
    };
}

function paymentMethodLabel(paymentMethod) {
    const labels = {
        card_1c: 'Tarjeta 1c',
        card_3c: 'Tarjeta 3c',
        card_6c: 'Tarjeta 6c',
        transfer: 'Transferencia',
        cash: 'Efectivo',
    };

    return labels[paymentMethod] ?? paymentMethod;
}

function methodTotalFee(configuration) {
    return Number(configuration?.gateway_fee ?? 0) + Number(configuration?.financing_fee ?? 0);
}

function fieldError(key) {
    return errors.value[key]?.[0] ?? '';
}

function formatInputPercent(value) {
    return `${(Number(value) * 100).toFixed(2)}%`;
}

function formatCurrency(value) {
    return `$ ${new Intl.NumberFormat('es-AR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value || 0))}`;
}

function formatPercent(value) {
    return `${(Number(value || 0) * 100).toFixed(2)}%`;
}
</script>

<template>
    <div class="relative isolate flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6 lg:px-8">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_center,_rgba(45,212,191,0.18),_transparent_30%),radial-gradient(circle_at_80%_20%,_rgba(251,146,60,0.16),_transparent_22%)]"></div>

        <div class="w-full max-w-7xl space-y-6">
            <section class="grid gap-6 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                <div class="space-y-4">
                    <div class="inline-flex items-center rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-[0.24em] text-teal-200/90">
                        Simulador comercial
                    </div>
                    <div class="space-y-3">
                        <h1 class="max-w-3xl text-4xl font-semibold tracking-tight text-white sm:text-5xl">
                            Compara todos los medios de pago con un solo precio final.
                        </h1>
                        <p class="max-w-2xl text-base leading-7 text-slate-300 sm:text-lg">
                            Ingresa costo, precio de lista y descuento. El simulador aplica el descuento primero y consulta cada metodo de pago para mostrar utilidad real y margen en una sola vista.
                        </p>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-white/10 bg-slate-900/80 p-6 shadow-soft backdrop-blur-xl sm:p-8">
                    <div class="mb-6 flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.24em] text-slate-400">Simulacion</p>
                            <h2 class="mt-3 text-2xl font-semibold text-white">Datos base</h2>
                        </div>
                        <div class="rounded-2xl border border-teal-400/20 bg-teal-400/10 px-4 py-3 text-right">
                            <p class="text-xs uppercase tracking-[0.24em] text-teal-200">Precio final</p>
                            <p class="mt-1 text-2xl font-semibold text-white">{{ finalPriceLabel }}</p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <label class="space-y-2">
                            <span class="text-sm font-medium text-slate-200">Costo</span>
                            <input
                                v-model="form.cost"
                                type="number"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                class="w-full rounded-2xl border border-white/10 bg-slate-950/80 px-4 py-3 text-white placeholder:text-slate-500 focus:border-teal-300/60 focus:ring-2 focus:ring-teal-300/20"
                            >
                            <p v-if="fieldError('cost')" class="text-sm text-rose-300">{{ fieldError('cost') }}</p>
                        </label>

                        <label class="space-y-2">
                            <span class="text-sm font-medium text-slate-200">Precio de lista</span>
                            <input
                                v-model="form.price"
                                type="number"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                class="w-full rounded-2xl border border-white/10 bg-slate-950/80 px-4 py-3 text-white placeholder:text-slate-500 focus:border-teal-300/60 focus:ring-2 focus:ring-teal-300/20"
                            >
                            <p v-if="fieldError('price')" class="text-sm text-rose-300">{{ fieldError('price') }}</p>
                        </label>

                        <label class="space-y-2">
                            <span class="text-sm font-medium text-slate-200">Descuento (%)</span>
                            <input
                                v-model="form.discount"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                inputmode="decimal"
                                class="w-full rounded-2xl border border-white/10 bg-slate-950/80 px-4 py-3 text-white placeholder:text-slate-500 focus:border-teal-300/60 focus:ring-2 focus:ring-teal-300/20"
                            >
                        </label>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-[0.7fr_1.3fr]">
                <div class="space-y-6 rounded-[2rem] border border-white/10 bg-slate-900/80 p-6 shadow-soft backdrop-blur-xl sm:p-8">
                    <div>
                        <p class="text-sm font-medium uppercase tracking-[0.24em] text-slate-400">Impuestos base</p>
                        <h2 class="mt-3 text-2xl font-semibold text-white">Configuracion vigente</h2>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                        <article
                            v-for="item in baseConfigurationRows"
                            :key="item.key"
                            class="rounded-2xl border border-white/10 bg-white/5 p-4"
                        >
                            <p class="text-xs uppercase tracking-[0.24em] text-slate-400">{{ item.label }}</p>
                            <p class="mt-3 text-2xl font-semibold text-white">{{ item.value }}</p>
                        </article>
                    </div>

                    <div>
                        <p class="text-sm font-medium uppercase tracking-[0.24em] text-slate-400">Medios de pago</p>
                        <div v-if="feeConfigurationRows.length > 0" class="mt-4 space-y-3">
                            <article
                                v-for="item in feeConfigurationRows"
                                :key="item.key"
                                class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/5 px-4 py-3"
                            >
                                <span class="text-sm font-medium text-slate-100">{{ item.label }}</span>
                                <span class="text-sm font-semibold text-teal-200">{{ item.value }}</span>
                            </article>
                        </div>
                        <div v-else class="mt-4 rounded-2xl border border-dashed border-white/10 bg-white/5 px-4 py-6 text-sm text-slate-400">
                            No hay medios de pago configurados.
                        </div>
                    </div>
                </div>

                <section class="rounded-[2rem] border border-white/10 bg-slate-900/80 p-6 shadow-soft backdrop-blur-xl sm:p-8">
                    <div class="mb-6 flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.24em] text-slate-400">Resultados</p>
                            <h2 class="mt-3 text-2xl font-semibold text-white">Comparativa por metodo</h2>
                        </div>
                        <div class="rounded-2xl border border-teal-400/20 bg-teal-400/10 px-3 py-2 text-right">
                            <p class="text-xs uppercase tracking-[0.24em] text-teal-200">Actualizacion</p>
                            <p class="mt-1 text-sm font-medium text-white">Automatica</p>
                        </div>
                    </div>

                    <div v-if="serverError" class="mb-4 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
                        {{ serverError }}
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-white/10 bg-slate-950/50">
                        <div class="overflow-x-auto">
                            <table class="min-w-full table-fixed divide-y divide-white/10 text-left">
                                <thead class="bg-white/5 text-[11px] uppercase tracking-[0.22em] text-slate-500">
                                    <tr>
                                        <th class="px-2 py-2 font-medium text-white">Metodo</th>
                                        <th class="px-2 py-2 text-right font-medium text-white">Precio</th>
                                        <th class="px-2 py-2 text-right font-medium text-slate-500/80">Comisiones</th>
                                        <th class="px-2 py-2 text-right font-medium text-slate-500/80">IVA</th>
                                        <th class="px-2 py-2 text-right font-medium text-slate-500/80">IIBB</th>
                                        <th class="px-2 py-2 text-right font-medium text-slate-500/80">Ganancias</th>
                                        <th class="px-2 py-2 text-right font-medium text-white">Ganancia</th>
                                        <th class="px-2 py-2 text-right font-medium text-white">Margen</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/10 text-sm text-slate-200">
                                    <tr v-if="!hasInputs && !isLoading">
                                        <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                            Ingresa costo y precio de lista para comparar todos los metodos de pago.
                                        </td>
                                    </tr>

                                    <tr v-else-if="!hasPaymentMethods && !isLoading">
                                        <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                            No hay medios de pago configurados para simular.
                                        </td>
                                    </tr>

                                    <tr v-else-if="isLoading && rows.length === 0">
                                        <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                            Calculando simulaciones...
                                        </td>
                                    </tr>

                                    <tr
                                        v-for="row in rows"
                                        :key="row.paymentMethod"
                                        class="transition-colors hover:bg-white/[0.04]"
                                    >
                                        <td class="whitespace-nowrap px-2 py-2 text-sm font-semibold text-white">
                                            {{ row.label }}
                                        </td>
                                        <td class="px-2 py-2 text-right text-sm font-semibold tabular-nums text-white">
                                            {{ formatCurrency(row.price) }}
                                        </td>
                                        <td class="px-2 py-2 text-right text-xs tabular-nums text-slate-400/85">
                                            {{ formatCurrency(row.fees) }}
                                        </td>
                                        <td class="px-2 py-2 text-right text-xs tabular-nums text-slate-400/85">
                                            {{ formatCurrency(row.iva_amount) }}
                                        </td>
                                        <td class="px-2 py-2 text-right text-xs tabular-nums text-slate-400/85">
                                            {{ formatCurrency(row.iibb_amount) }}
                                        </td>
                                        <td class="px-2 py-2 text-right text-xs tabular-nums text-slate-400/85">
                                            {{ formatCurrency(row.income_tax) }}
                                        </td>
                                        <td
                                            class="px-2 py-2 text-right text-sm font-semibold tabular-nums"
                                            :class="Number(row.profit) >= 0 ? 'text-emerald-300' : 'text-rose-300'"
                                        >
                                            {{ formatCurrency(row.profit) }}
                                        </td>
                                        <td
                                            class="px-2 py-2 text-right text-sm font-semibold tabular-nums"
                                            :class="Number(row.margin) >= 0 ? 'text-white' : 'text-rose-300'"
                                        >
                                            {{ formatPercent(row.margin) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </section>
        </div>
    </div>
</template>
