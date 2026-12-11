<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Download } from 'lucide-vue-next';
import { toPng } from 'html-to-image';
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { BarChart, PieChart } from 'echarts/charts';
import { GridComponent, LegendComponent, MarkLineComponent, TooltipComponent } from 'echarts/components';
import VChart from 'vue-echarts';
import AppLayout from '@/Layouts/AppLayout.vue';

use([CanvasRenderer, BarChart, PieChart, GridComponent, LegendComponent, MarkLineComponent, TooltipComponent]);

interface SellerRow {
    rank: number;
    name: string;
    presupuesto: number;
    venta: number;
    cumplimiento_pct: number | null;
    atenciones: number;
}

interface CategoryRow {
    category: string;
    presupuesto: number;
    venta_total: number;
    venta_sin_bolsas: number;
    cumplimiento_pct: number;
}

interface DailyBudgetPayload {
    updatedAtLabel: string;
    kpis: {
        presupuesto: number;
        venta_total: number;
        venta_sin_bolsas: number;
        cumplimiento_pct: number;
    };
    projection: {
        expected_now_pct: number;
        estimated_close_pct: number;
    };
    sellers: SellerRow[];
    categories: CategoryRow[];
}

interface PageProps {
    store: {
        base_code: string;
        store_name: string;
    };
    [key: string]: unknown;
}

type TabKey = 'vendedor' | 'usuario' | 'participacion' | 'reporte';

const props = defineProps<{
    updatedAt: string;
    dailyBudget: DailyBudgetPayload;
}>();

const page = usePage<PageProps>();
const store = computed(() => page.props.store);

const activeTab = ref<TabKey>('vendedor');
const selectedCategory = ref<string | null>(null);
const liveClock = ref(formatClock(new Date()));
const reportCaptureRef = ref<HTMLElement | null>(null);
const exportingImage = ref(false);

let clockInterval: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    clockInterval = setInterval(() => {
        liveClock.value = formatClock(new Date());
    }, 1000);
});

onUnmounted(() => {
    if (clockInterval) clearInterval(clockInterval);
});

function formatClock(date: Date): string {
    return date.toLocaleTimeString('es-PE', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
}

function formatMoney(value: number): string {
    return new Intl.NumberFormat('de-DE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value);
}

function formatPct(value: number): string {
    return `${value.toFixed(1).replace('.', ',')} %`;
}

const tabs: Array<{ key: TabKey; label: string }> = [
    { key: 'vendedor', label: 'Por Vendedor' },
    { key: 'usuario', label: 'Por Usuario' },
    { key: 'participacion', label: 'Participación' },
    { key: 'reporte', label: 'Reporte' },
];

const activeCategoryRow = computed<CategoryRow | null>(() => {
    if (activeTab.value !== 'usuario' || selectedCategory.value === null) return null;
    return props.dailyBudget.categories.find((c) => c.category === selectedCategory.value) ?? null;
});

const displayKpis = computed(() => {
    if (activeCategoryRow.value !== null) {
        const totalPpto = props.dailyBudget.kpis.presupuesto;
        const pctOfStore = totalPpto > 0
            ? (activeCategoryRow.value.venta_sin_bolsas / totalPpto) * 100
            : 0;
        const estimated = props.dailyBudget.projection.expected_now_pct > 0
            ? (pctOfStore / props.dailyBudget.projection.expected_now_pct) * 100
            : 0;

        return {
            presupuesto: totalPpto,
            venta_total: activeCategoryRow.value.venta_total,
            venta_sin_bolsas: activeCategoryRow.value.venta_sin_bolsas,
            cumplimiento_pct: pctOfStore,
            estimated_close_pct: estimated,
        };
    }

    return {
        presupuesto: props.dailyBudget.kpis.presupuesto,
        venta_total: props.dailyBudget.kpis.venta_total,
        venta_sin_bolsas: props.dailyBudget.kpis.venta_sin_bolsas,
        cumplimiento_pct: props.dailyBudget.kpis.cumplimiento_pct,
        estimated_close_pct: props.dailyBudget.projection.estimated_close_pct,
    };
});

const totalAtenciones = computed(() =>
    props.dailyBudget.sellers.reduce((acc, row) => acc + row.atenciones, 0),
);

const panelHeading = computed(() => {
    if (activeTab.value === 'vendedor') return { title: 'Cumplimiento', subtitle: 'por Vendedor' };
    if (activeTab.value === 'usuario') return { title: 'Gráfico', subtitle: 'por Usuario' };
    if (activeTab.value === 'participacion') return { title: 'Porcentaje de Participación', subtitle: 'por Vendedor' };
    return { title: store.value.base_code, subtitle: 'por Vendedor' };
});

function selectTab(tab: TabKey): void {
    activeTab.value = tab;
    if (tab !== 'usuario') {
        selectedCategory.value = null;
    }
}

function handleCategoryClick(params: { name?: string }): void {
    if (!params.name) return;
    selectedCategory.value = selectedCategory.value === params.name ? null : params.name;
}

const byUserChartOption = computed(() => {
    const categories = props.dailyBudget.categories;

    return {
        animationDuration: 350,
        tooltip: {
            trigger: 'item',
            backgroundColor: '#2b2b2b',
            borderWidth: 0,
            padding: [10, 14],
            textStyle: { color: '#ffffff', fontFamily: 'Lato, sans-serif', fontSize: 12 },
            formatter: (param: { dataIndex: number }) => {
                const c = categories[param.dataIndex];
                if (!c) return '';
                return `<table class="text-xs leading-5">
                    <tr><td class="pr-4 text-right text-gray-300">Usuario</td><td class="font-semibold text-white">${c.category}</td></tr>
                    <tr><td class="pr-4 text-right text-gray-300">Presupuesto</td><td class="font-semibold text-white">${formatMoney(c.presupuesto)}</td></tr>
                    <tr><td class="pr-4 text-right text-gray-300">Venta</td><td class="font-semibold text-white">${formatMoney(c.venta_total)}</td></tr>
                    <tr><td class="pr-4 text-right text-gray-300">% Cumplimiento</td><td class="font-semibold text-white">${formatPct(c.cumplimiento_pct)}</td></tr>
                </table>`;
            },
        },
        grid: {
            top: 24,
            left: 48,
            right: 28,
            bottom: 32,
        },
        xAxis: {
            type: 'category',
            data: categories.map((c) => c.category),
            axisLine: { lineStyle: { color: '#e5e7eb' } },
            axisTick: { show: false },
            axisLabel: {
                color: '#374151',
                fontFamily: 'Poppins, sans-serif',
                fontWeight: 600,
                fontSize: 11,
            },
        },
        yAxis: {
            type: 'value',
            min: 0,
            max: 110,
            interval: 20,
            axisLabel: {
                color: '#6b7280',
                fontFamily: 'Lato, sans-serif',
                fontSize: 11,
                formatter: (val: number) => `${val} %`,
            },
            splitLine: { lineStyle: { color: '#f3f4f6', type: 'dashed' } },
        },
        series: [
            {
                name: '% Cumplimiento',
                type: 'bar',
                barMaxWidth: 68,
                markLine: {
                    symbol: 'none',
                    silent: true,
                    data: [
                        {
                            yAxis: 100,
                            lineStyle: { color: '#22c55e', width: 2, type: 'solid' },
                            label: {
                                show: true,
                                position: 'insideEndTop',
                                formatter: '100 %',
                                color: '#16a34a',
                                fontFamily: 'Poppins, sans-serif',
                                fontWeight: 600,
                                fontSize: 11,
                            },
                        },
                        {
                            yAxis: 85,
                            lineStyle: { color: '#ef4444', width: 2, type: 'solid' },
                            label: {
                                show: true,
                                position: 'insideEndTop',
                                formatter: '85 %',
                                color: '#dc2626',
                                fontFamily: 'Poppins, sans-serif',
                                fontWeight: 600,
                                fontSize: 11,
                            },
                        },
                    ],
                },
                data: categories.map((c) => {
                    const isSelected = selectedCategory.value === c.category;
                    const dimmed = selectedCategory.value !== null && !isSelected;
                    return {
                        value: c.cumplimiento_pct,
                        itemStyle: {
                            color: isSelected ? '#93c5fd' : '#dbeafe',
                            opacity: dimmed ? 0.45 : 1,
                            borderRadius: [4, 4, 0, 0],
                        },
                        label: {
                            show: c.cumplimiento_pct > 0,
                            position: 'insideTop',
                            distance: 10,
                            backgroundColor: '#0199d4',
                            color: '#ffffff',
                            borderRadius: 4,
                            padding: [4, 8],
                            fontFamily: 'Poppins, sans-serif',
                            fontWeight: 600,
                            fontSize: 11,
                            formatter: () => formatPct(c.cumplimiento_pct),
                        },
                    };
                }),
            },
        ],
    };
});

const participationChartOption = computed(() => {
    const totalSales = props.dailyBudget.sellers.reduce((acc, s) => acc + s.venta, 0);
    const palette = [
        '#0369a1', '#0284c7', '#0199d4', '#01b1f3', '#38bdf8',
        '#60a5fa', '#7dd3fc', '#93c5fd', '#bae6fd', '#cbd5e1',
        '#d1d5db', '#e2e8f0', '#e5e7eb',
    ];

    const data = props.dailyBudget.sellers.map((s, idx) => ({
        name: s.name,
        value: s.venta,
        itemStyle: { color: palette[idx % palette.length] },
    }));

    return {
        animationDuration: 350,
        tooltip: {
            trigger: 'item',
            backgroundColor: '#2b2b2b',
            borderWidth: 0,
            padding: [10, 14],
            textStyle: { color: '#ffffff', fontFamily: 'Lato, sans-serif', fontSize: 12 },
            formatter: (param: { name: string; value: number; percent: number }) => {
                const pctStr = param.percent.toFixed(2).replace('.', ',');
                return `<table class="text-xs leading-5">
                    <tr><td class="pr-4 text-right text-gray-300">Apellidos y Nombres</td><td class="font-semibold text-white">${param.name}</td></tr>
                    <tr><td class="pr-4 text-right text-gray-300">Venta</td><td class="font-semibold text-white">${formatMoney(param.value)} (${pctStr}%)</td></tr>
                </table>`;
            },
        },
        series: [
            {
                name: 'Participación',
                type: 'pie',
                radius: ['32%', '74%'],
                center: ['50%', '52%'],
                itemStyle: {
                    borderColor: '#ffffff',
                    borderWidth: 2,
                },
                label: {
                    color: '#4b5563',
                    fontFamily: 'Lato, sans-serif',
                    fontSize: 11,
                    formatter: (param: { name: string; value: number }) => {
                        const pct = totalSales > 0 ? Math.round((param.value / totalSales) * 100) : 0;
                        return `${param.name} ${pct}%`;
                    },
                },
                labelLine: {
                    length: 12,
                    length2: 14,
                    lineStyle: { color: '#9ca3af' },
                },
                data,
            },
        ],
    };
});

async function downloadReportImage(): Promise<void> {
    if (!reportCaptureRef.value || exportingImage.value) return;
    exportingImage.value = true;
    try {
        const dataUrl = await toPng(reportCaptureRef.value, {
            backgroundColor: '#ffffff',
            pixelRatio: 2,
        });
        const link = document.createElement('a');
        link.download = `reporte-${store.value.base_code.toLowerCase().replace(/\s+/g, '-')}.png`;
        link.href = dataUrl;
        link.click();
    } finally {
        exportingImage.value = false;
    }
}
</script>

<template>
    <Head title="Ppto por Vendedor - Hoy" />

    <AppLayout :updated-at="updatedAt">
        <div class="space-y-3 sm:space-y-4">
            <!-- Barra superior del reporte -->
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <span class="inline-block w-1.5 h-5 sm:h-6 rounded-full bg-accent shrink-0" />
                    <h1 class="text-base sm:text-lg font-bold text-primary-dark leading-snug">
                        Cumplimiento de Presupuesto por Vendedor ( S/. ) - Hoy
                    </h1>
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800">
                        Datos Mock
                    </span>
                </div>
                <p class="text-xs sm:text-sm font-lato text-gray-600 sm:text-right sm:shrink-0 pl-3.5 sm:pl-0">
                    <strong class="font-semibold text-gray-800">Actualizado al:</strong> {{ dailyBudget.updatedAtLabel }}
                </p>
            </div>

            <!-- Banda Base + 5 Tarjetas KPI -->
            <section class="rounded-2xl bg-white border border-gray-200 shadow-xs p-3 sm:p-3.5 lg:p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-stretch md:items-center">
                    <div class="md:col-span-12 lg:col-span-2">
                        <p class="text-3xl sm:text-4xl font-bold tracking-tight text-primary-dark leading-none">
                            {{ store.base_code }}
                        </p>
                        <p class="text-sm font-lato text-gray-500 mt-1 truncate">
                            {{ store.store_name }}
                            <span v-if="activeCategoryRow" class="ml-1 font-semibold text-primary-dark">
                                · {{ activeCategoryRow.category }}
                            </span>
                        </p>
                    </div>

                    <div class="md:col-span-12 lg:col-span-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2.5">
                        <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-2xs">
                            <p class="text-xs font-medium text-gray-500">Presupuesto</p>
                            <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1 tracking-tight tabular-nums">
                                {{ formatMoney(displayKpis.presupuesto) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-2xs">
                            <p class="text-xs font-medium text-gray-500">Venta Total</p>
                            <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1 tracking-tight tabular-nums">
                                {{ formatMoney(displayKpis.venta_total) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-2xs">
                            <p class="text-xs font-medium text-gray-500">Venta (sin bolsas)</p>
                            <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1 tracking-tight tabular-nums">
                                {{ formatMoney(displayKpis.venta_sin_bolsas) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-gray-100 p-3 shadow-2xs">
                            <p class="text-xs font-medium text-gray-600">% Cumplimiento</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-700 mt-1 tracking-tight tabular-nums">
                                {{ formatPct(displayKpis.cumplimiento_pct) }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-2xs sm:col-span-2 lg:col-span-1 xl:col-span-1">
                            <p class="text-xs font-medium text-gray-500">Hora</p>
                            <p class="text-xl sm:text-2xl font-bold text-primary-dark mt-1 tracking-tight font-mono tabular-nums">
                                {{ liveClock }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cuerpo principal: Proyección A/B (izq) + 4 Pestañas (der) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-start">
                <!-- Columna izquierda: Tarjetas A y B -->
                <div class="lg:col-span-4 space-y-3">
                    <!-- Tarjeta A -->
                    <div class="rounded-2xl border border-gray-200 bg-gray-100 p-5 shadow-xs">
                        <p class="text-sm font-lato text-gray-700 leading-snug">
                            Para alcanzar el presupuesto del día, el % de Cumplimiento a esta hora debería ser mayor que :
                        </p>
                        <p class="text-4xl font-bold text-gray-700 mt-3 tracking-tight">
                            {{ formatPct(dailyBudget.projection.expected_now_pct) }}
                        </p>
                    </div>

                    <!-- Tarjeta B -->
                    <div
                        class="rounded-2xl border p-5 shadow-xs flex items-center justify-between gap-4"
                        :class="displayKpis.estimated_close_pct >= 100
                            ? 'border-green-200 bg-green-50'
                            : 'border-red-200 bg-red-100/70'"
                    >
                        <div>
                            <p
                                class="text-sm font-lato leading-snug"
                                :class="displayKpis.estimated_close_pct >= 100 ? 'text-green-800' : 'text-red-700'"
                            >
                                El cumplimiento de Venta estimado al Cierre del día si se mantienen las condiciones actuales sería :
                            </p>
                            <p
                                class="text-4xl font-bold mt-3 tracking-tight"
                                :class="displayKpis.estimated_close_pct >= 100 ? 'text-green-700' : 'text-red-600'"
                            >
                                {{ formatPct(displayKpis.estimated_close_pct) }}
                            </p>
                        </div>

                        <div
                            class="w-16 h-16 rounded-full flex items-center justify-center shrink-0"
                            :class="displayKpis.estimated_close_pct >= 100 ? 'bg-green-500 text-white' : 'bg-red-500 text-white'"
                        >
                            <CheckCircle2 v-if="displayKpis.estimated_close_pct >= 100" class="w-10 h-10" />
                            <AlertCircle v-else class="w-10 h-10" />
                        </div>
                    </div>
                </div>

                <!-- Columna derecha: Panel con 4 sub-vistas -->
                <section class="lg:col-span-8 rounded-2xl bg-white border border-gray-200 shadow-xs overflow-hidden">
                    <!-- Cabecera con título dinámico + 4 tabs -->
                    <div class="px-3 sm:px-4 py-3 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-gray-800 leading-tight">
                                {{ panelHeading.title }}
                            </h2>
                            <p class="text-xs font-lato text-gray-500">
                                {{ panelHeading.subtitle }}
                            </p>
                        </div>

                        <div class="flex flex-nowrap items-center gap-1.5 overflow-x-auto pb-0.5 -mx-1 px-1">
                            <button
                                v-for="tab in tabs"
                                :key="tab.key"
                                type="button"
                                class="shrink-0 rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors cursor-pointer"
                                :class="activeTab === tab.key
                                    ? 'border-gray-600 bg-gray-600 text-white shadow-2xs'
                                    : 'border-gray-300 bg-white text-gray-600 hover:border-primary hover:bg-primary-light hover:text-primary-dark'"
                                @click="selectTab(tab.key)"
                            >
                                {{ tab.label }}
                            </button>
                        </div>
                    </div>

                    <!-- TAB 1: Por Vendedor -->
                    <div v-if="activeTab === 'vendedor'" class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                                <tr>
                                    <th class="py-2.5 px-3 text-center font-semibold w-10">#</th>
                                    <th class="py-2.5 px-3 text-left font-semibold">Apellidos y Nombres</th>
                                    <th class="py-2.5 px-3 text-right font-semibold">Presupuesto</th>
                                    <th class="py-2.5 px-3 text-right font-semibold">Venta</th>
                                    <th class="py-2.5 px-3 text-right font-semibold">% Cumpl</th>
                                    <th class="py-2.5 px-3 text-center font-semibold w-28">Progreso</th>
                                    <th class="py-2.5 px-3 text-center font-semibold w-16"># Aten</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 font-lato">
                                <tr
                                    v-for="seller in dailyBudget.sellers"
                                    :key="seller.rank"
                                    class="hover:bg-primary-light/40 transition-colors"
                                >
                                    <td class="py-2 px-3 text-center text-gray-500">{{ seller.rank }}</td>
                                    <td class="py-2 px-3 font-medium text-gray-800">{{ seller.name }}</td>
                                    <td class="py-2 px-3 text-right text-gray-600">
                                        {{ seller.presupuesto > 0 ? formatMoney(seller.presupuesto) : '--' }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-medium text-gray-800">
                                        {{ formatMoney(seller.venta) }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-semibold">
                                        <span
                                            v-if="seller.cumplimiento_pct !== null"
                                            :class="seller.cumplimiento_pct >= dailyBudget.projection.expected_now_pct
                                                ? 'text-green-600'
                                                : 'text-red-600'"
                                        >
                                            {{ seller.cumplimiento_pct.toFixed(1).replace('.', ',') }}%
                                            {{ seller.cumplimiento_pct >= dailyBudget.projection.expected_now_pct ? '▲' : '▼' }}
                                        </span>
                                        <span v-else class="text-gray-400 font-normal">Sin Ppto</span>
                                    </td>
                                    <td class="py-2 px-3">
                                        <div v-if="seller.cumplimiento_pct !== null" class="w-full h-2 rounded-full bg-gray-200 overflow-hidden">
                                            <div
                                                class="h-full rounded-full bg-gray-500"
                                                :style="{ width: `${Math.min(seller.cumplimiento_pct, 100)}%` }"
                                            />
                                        </div>
                                        <span v-else class="block text-center text-[10px] text-gray-400">Sin Ppto</span>
                                    </td>
                                    <td class="py-2 px-3 text-center text-gray-700">{{ seller.atenciones }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50 border-t-2 border-gray-200 font-semibold text-gray-900">
                                <tr>
                                    <td class="py-2.5 px-3" />
                                    <td class="py-2.5 px-3">Total</td>
                                    <td class="py-2.5 px-3 text-right">{{ formatMoney(dailyBudget.kpis.presupuesto) }}</td>
                                    <td class="py-2.5 px-3 text-right">{{ formatMoney(dailyBudget.kpis.venta_total) }}</td>
                                    <td class="py-2.5 px-3 text-right text-red-600">
                                        {{ dailyBudget.kpis.cumplimiento_pct.toFixed(1).replace('.', ',') }}% ▼
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="w-full h-2 rounded-full bg-gray-200 overflow-hidden">
                                            <div
                                                class="h-full rounded-full bg-gray-600"
                                                :style="{ width: `${Math.min(dailyBudget.kpis.cumplimiento_pct, 100)}%` }"
                                            />
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">{{ totalAtenciones }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- TAB 2: Por Usuario (ECharts con metas 85% / 100%) -->
                    <div v-else-if="activeTab === 'usuario'" class="p-3 sm:p-4">
                        <div class="w-full h-64 sm:h-80">
                            <VChart
                                :option="byUserChartOption"
                                autoresize
                                class="block w-full h-full cursor-pointer"
                                @click="handleCategoryClick"
                            />
                        </div>
                        <p class="text-center text-[11px] font-lato text-gray-400 mt-1">
                            Haz clic en una barra para filtrar la cabecera y proyección por categoría.
                        </p>
                    </div>

                    <!-- TAB 3: Participación (ECharts Donut) -->
                    <div v-else-if="activeTab === 'participacion'" class="p-3 sm:p-4">
                        <div class="w-full h-72 sm:h-96">
                            <VChart
                                :option="participationChartOption"
                                autoresize
                                class="block w-full h-full"
                            />
                        </div>
                    </div>

                    <!-- TAB 4: Reporte compacto (WhatsApp) -->
                    <div v-else class="p-4">
                        <div class="flex items-center justify-end mb-3">
                            <button
                                type="button"
                                :disabled="exportingImage"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-primary-dark hover:bg-primary disabled:opacity-60 px-3 py-1.5 text-xs font-semibold text-white transition-colors cursor-pointer"
                                @click="downloadReportImage"
                            >
                                <Download class="w-3.5 h-3.5" />
                                {{ exportingImage ? 'Generando imagen...' : 'Descargar imagen (WhatsApp)' }}
                            </button>
                        </div>

                        <div ref="reportCaptureRef" class="rounded-xl border border-gray-200 bg-white overflow-hidden">
                            <div class="px-4 py-2.5 bg-primary-light/60 border-b border-gray-200 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-bold text-primary-dark">{{ store.base_code }} · {{ store.store_name }}</p>
                                    <p class="text-[11px] font-lato text-gray-600">{{ dailyBudget.updatedAtLabel }}</p>
                                </div>
                                <span class="text-xs font-bold text-gray-700">
                                    Cumpl. {{ formatPct(dailyBudget.kpis.cumplimiento_pct) }}
                                </span>
                            </div>

                            <table class="w-full text-xs">
                                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                                    <tr>
                                        <th class="py-2 px-3 text-center font-semibold w-10">#</th>
                                        <th class="py-2 px-3 text-left font-semibold">Apellidos y Nombres</th>
                                        <th class="py-2 px-3 text-right font-semibold">% Cumpl</th>
                                        <th class="py-2 px-3 text-center font-semibold w-32">Progreso</th>
                                        <th class="py-2 px-3 text-center font-semibold w-16"># Aten</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 font-lato">
                                    <tr v-for="seller in dailyBudget.sellers" :key="seller.rank">
                                        <td class="py-2 px-3 text-center text-gray-500">{{ seller.rank }}</td>
                                        <td class="py-2 px-3 font-medium text-gray-800">{{ seller.name }}</td>
                                        <td class="py-2 px-3 text-right font-semibold">
                                            <span
                                                v-if="seller.cumplimiento_pct !== null"
                                                :class="seller.cumplimiento_pct >= dailyBudget.projection.expected_now_pct
                                                    ? 'text-green-600'
                                                    : 'text-red-600'"
                                            >
                                                {{ seller.cumplimiento_pct.toFixed(1).replace('.', ',') }}%
                                                {{ seller.cumplimiento_pct >= dailyBudget.projection.expected_now_pct ? '▲' : '▼' }}
                                            </span>
                                            <span v-else class="text-gray-400 font-normal">Sin Ppto</span>
                                        </td>
                                        <td class="py-2 px-3">
                                            <div v-if="seller.cumplimiento_pct !== null" class="w-full h-2 rounded-full bg-gray-200 overflow-hidden">
                                                <div
                                                    class="h-full rounded-full bg-gray-500"
                                                    :style="{ width: `${Math.min(seller.cumplimiento_pct, 100)}%` }"
                                                />
                                            </div>
                                            <span v-else class="block text-center text-[10px] text-gray-400">Sin Ppto</span>
                                        </td>
                                        <td class="py-2 px-3 text-center text-gray-700">{{ seller.atenciones }}</td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-gray-50 border-t-2 border-gray-200 font-semibold text-gray-900">
                                    <tr>
                                        <td class="py-2 px-3" />
                                        <td class="py-2 px-3">Total</td>
                                        <td class="py-2 px-3 text-right text-red-600">
                                            {{ dailyBudget.kpis.cumplimiento_pct.toFixed(1).replace('.', ',') }}% ▼
                                        </td>
                                        <td class="py-2 px-3">
                                            <div class="w-full h-2 rounded-full bg-gray-200 overflow-hidden">
                                                <div
                                                    class="h-full rounded-full bg-gray-600"
                                                    :style="{ width: `${Math.min(dailyBudget.kpis.cumplimiento_pct, 100)}%` }"
                                                />
                                            </div>
                                        </td>
                                        <td class="py-2 px-3 text-center">{{ totalAtenciones }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
