<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Download, Info, RefreshCw, TriangleAlert, Upload } from 'lucide-vue-next';
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { BarChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import VChart from 'vue-echarts';
import AppLayout from '@/Layouts/AppLayout.vue';

use([CanvasRenderer, BarChart, GridComponent, LegendComponent, TooltipComponent]);

interface DayRow {
    dow: string;
    day: string;
    presupuesto: number;
    venta: number | null;
    diferencia: number | null;
    diferencia_pct: number | null;
}

interface OverviewDataset {
    kpis: {
        venta_7d: number | null;
        presupuesto_7d: number;
        diferencia: number | null;
        presupuesto_hoy: number;
    };
    days: DayRow[];
}

interface OverviewSyncStatus {
    last_success_at: string | null;
    last_success_label: string | null;
    data_updated_label: string | null;
    is_stale: boolean;
    has_budget: boolean;
    has_venta: boolean;
    venta_last_success_label: string | null;
    venta_is_stale: boolean;
    venta_last_error: string | null;
    alert_hours: number;
    ppto_alert_hours: number;
    last_error: string | null;
}

interface OverviewErrors {
    venta: string | null;
}

interface KpiSourceRow {
    label: string;
    value: string;
}

interface KpiSourceInfo {
    rows: KpiSourceRow[];
}

interface OverviewSources {
    venta_7d: KpiSourceInfo;
    presupuesto_7d: KpiSourceInfo;
    diferencia: KpiSourceInfo;
    presupuesto_hoy: KpiSourceInfo;
    charts: KpiSourceInfo;
}

interface OverviewPayload {
    updatedAtLabel: string;
    monthLabel: string;
    segments: string[];
    datasets: Record<string, OverviewDataset>;
    errors?: OverviewErrors;
    sources?: OverviewSources;
    sync?: OverviewSyncStatus;
}

interface PageProps {
    store: {
        base_code: string;
        store_name: string;
    };
    [key: string]: unknown;
}

const props = defineProps<{
    updatedAt: string;
    overview: OverviewPayload;
}>();

const page = usePage<PageProps>();
const store = computed(() => page.props.store);
const selectedSegment = ref<string>('ALL');
const selectedDayIndex = ref<number | null>(null);
const presupuestoFileInput = ref<HTMLInputElement | null>(null);
const importingPresupuesto = ref(false);
const viewportWidth = ref<number>(typeof window !== 'undefined' ? window.innerWidth : 1280);
const isMobile = computed(() => viewportWidth.value < 640);
const isTablet = computed(() => viewportWidth.value >= 640 && viewportWidth.value < 1024);

function syncViewportWidth(): void {
    viewportWidth.value = window.innerWidth;
}

onMounted(() => {
    syncViewportWidth();
    window.addEventListener('resize', syncViewportWidth, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('resize', syncViewportWidth);
});

const activeDataset = computed<OverviewDataset>(() => {
    return props.overview.datasets[selectedSegment.value] ?? props.overview.datasets.ALL;
});

const previewStaleAlerts = computed(() => {
    if (typeof window === 'undefined') {
        return false;
    }

    return new URLSearchParams(window.location.search).get('preview_stale') === '1';
});

const syncStatus = computed<OverviewSyncStatus>(() => {
    const base = props.overview.sync ?? {
        last_success_at: null,
        last_success_label: null,
        data_updated_label: null,
        is_stale: true,
        has_budget: false,
        has_venta: false,
        venta_last_success_label: null,
        venta_is_stale: true,
        venta_last_error: null,
        alert_hours: 192,
        ppto_alert_hours: 960,
        last_error: null,
    };

    if (!previewStaleAlerts.value) {
        return base;
    }

    return {
        ...base,
        has_budget: true,
        has_venta: true,
        is_stale: true,
        venta_is_stale: true,
        data_updated_label: base.data_updated_label ?? '01/11/2026 06:00 (preview)',
        alert_hours: base.alert_hours || 192,
        ppto_alert_hours: base.ppto_alert_hours || 960,
    };
});

const showManualPptoUpload = computed(() => {
    const sync = syncStatus.value;

    return !sync.has_budget || sync.is_stale;
});

const sourceErrors = computed<OverviewErrors>(() => {
    return props.overview.errors ?? { venta: null };
});

function formatDurationFromHours(totalHours: number): string {
    const safeHours = Math.max(0, totalHours);
    const totalMinutes = Math.round(safeHours * 60);
    const days = Math.floor(totalMinutes / (24 * 60));
    const hours = Math.floor((totalMinutes % (24 * 60)) / 60);
    const minutes = totalMinutes % 60;

    return [
        `${days} ${days === 1 ? 'día' : 'días'}`,
        `${hours} h`,
        `${minutes} min`,
    ].join(' ');
}

const syncAlertItems = computed<string[]>(() => {
    const items: string[] = [];
    const sync = syncStatus.value;

    if (!sync.has_venta) {
        items.push('Sin venta sincronizada. Ejecuta php artisan reports:sync (requiere LAN tienda).');
    } else if (sync.venta_is_stale) {
        items.push(`Venta: más de ${formatDurationFromHours(sync.alert_hours)} sin sync (diario 06:00). Se usa el último snapshot.`);
    }

    if (!sync.has_budget) {
        items.push('Sin presupuesto sincronizado. Ejecuta php artisan reports:sync --only=presupuesto.');
    } else if (sync.is_stale) {
        items.push(`Presupuesto: más de ${formatDurationFromHours(sync.ppto_alert_hours)} sin sync (carga fin de mes; Unito días 1–3). Se usa el último snapshot.`);
    }

    return items;
});

function openPresupuestoFilePicker(): void {
    presupuestoFileInput.value?.click();
}

function onPresupuestoFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    importingPresupuesto.value = true;

    router.post(
        route('reports.sales-by-seller.overview.presupuesto-import'),
        { file },
        {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                importingPresupuesto.value = false;
                input.value = '';
            },
        },
    );
}

const kpiSources = computed<OverviewSources>(() => {
    return props.overview.sources ?? {
        venta_7d: { rows: [] },
        presupuesto_7d: { rows: [] },
        diferencia: { rows: [] },
        presupuesto_hoy: { rows: [] },
        charts: { rows: [] },
    };
});

const selectedDay = computed<DayRow | null>(() => {
    if (selectedDayIndex.value === null) return null;
    return activeDataset.value.days[selectedDayIndex.value] ?? null;
});

const displayKpis = computed(() => {
    if (selectedDay.value !== null) {
        return {
            venta_7d: selectedDay.value.venta,
            presupuesto_7d: selectedDay.value.presupuesto,
            diferencia: selectedDay.value.diferencia,
            presupuesto_hoy: null as number | null,
        };
    }

    return {
        venta_7d: activeDataset.value.kpis.venta_7d,
        presupuesto_7d: activeDataset.value.kpis.presupuesto_7d,
        diferencia: activeDataset.value.kpis.diferencia,
        presupuesto_hoy: activeDataset.value.kpis.presupuesto_hoy as number | null,
    };
});

function formatNumber(value: number): string {
    return new Intl.NumberFormat('de-DE').format(value);
}

function formatKpi(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return '-';
    }

    return formatNumber(value);
}

function formatPercent(value: number): string {
    return `${value.toFixed(1).replace('.', ',')} %`;
}

function toggleSegment(segment: string): void {
    selectedSegment.value = selectedSegment.value === segment ? 'ALL' : segment;
}

function resetSegment(): void {
    selectedSegment.value = 'ALL';
    selectedDayIndex.value = null;
}

function handleChartClick(params: { dataIndex?: number }): void {
    if (typeof params.dataIndex !== 'number') return;
    selectedDayIndex.value = selectedDayIndex.value === params.dataIndex ? null : params.dataIndex;
}

const salesVsBudgetOption = computed(() => {
    const days = activeDataset.value.days;
    const labels = days.map((d) => `${d.dow}\n${d.day}`);

    return {
        animationDuration: 350,
        tooltip: {
            trigger: 'item',
            backgroundColor: '#2b2b2b',
            borderColor: '#2b2b2b',
            borderWidth: 0,
            padding: [10, 14],
            textStyle: {
                color: '#ffffff',
                fontFamily: 'Lato, sans-serif',
                fontSize: 12,
            },
            formatter: (param: { seriesName: string; value: number; dataIndex: number }) => {
                const d = days[param.dataIndex];
                if (!d) return '';
                const venta = d.venta ?? 0;
                const cumplimiento = d.presupuesto > 0 ? (venta / d.presupuesto) * 100 : 0;
                return `<table class="text-xs leading-5">
                    <tr>
                        <td class="pr-4 text-right text-gray-300">Mes Dia</td>
                        <td class="font-medium text-white">${props.overview.monthLabel} ${d.day} ${d.dow}</td>
                    </tr>
                    <tr>
                        <td class="pr-4 text-right text-gray-300">${param.seriesName}</td>
                        <td class="font-semibold text-white">${formatNumber(param.value)}</td>
                    </tr>
                    <tr>
                        <td class="pr-4 text-right text-gray-300">% cumplimiento</td>
                        <td class="font-semibold text-white">${formatPercent(cumplimiento)}</td>
                    </tr>
                </table>`;
            },
        },
        legend: {
            top: 0,
            left: 0,
            icon: 'circle',
            itemWidth: 10,
            itemHeight: 10,
            textStyle: {
                color: '#6b7280',
                fontFamily: 'Lato, sans-serif',
                fontSize: 12,
            },
            data: ['Presupuesto', 'Venta'],
        },
        grid: isMobile.value
            ? { top: 36, left: 36, right: 6, bottom: 30 }
            : isTablet.value
                ? { top: 34, left: 44, right: 10, bottom: 32 }
                : { top: 34, left: 52, right: 16, bottom: 34 },
        xAxis: {
            type: 'category',
            data: labels,
            axisLine: { lineStyle: { color: '#e5e7eb' } },
            axisTick: { show: false },
            axisLabel: {
                color: '#6b7280',
                fontFamily: 'Lato, sans-serif',
                fontSize: isMobile.value ? 9 : isTablet.value ? 10 : 11,
                lineHeight: isMobile.value ? 13 : 16,
            },
            splitLine: {
                show: true,
                lineStyle: { color: '#f3f4f6' },
            },
        },
        yAxis: {
            type: 'value',
            splitNumber: 2,
            axisLabel: {
                color: '#6b7280',
                fontFamily: 'Lato, sans-serif',
                fontSize: isMobile.value ? 9 : isTablet.value ? 10 : 11,
                formatter: (val: number) => formatNumber(val),
            },
            splitLine: {
                lineStyle: { color: '#e5e7eb', type: 'dashed' },
            },
        },
        series: [
            {
                name: 'Presupuesto',
                type: 'bar',
                barMaxWidth: isMobile.value ? 16 : isTablet.value ? 24 : 34,
                barGap: '15%',
                label: {
                    show: !isMobile.value,
                    position: 'top',
                    color: '#9ca3af',
                    fontFamily: 'Lato, sans-serif',
                    fontSize: isTablet.value ? 9 : 11,
                    formatter: ({ value }: { value: number }) => formatNumber(value),
                },
                data: days.map((d, idx) => {
                    const dimmed = selectedDayIndex.value !== null && selectedDayIndex.value !== idx;
                    return {
                        value: d.presupuesto,
                        itemStyle: {
                            color: '#e5e7eb',
                            opacity: dimmed ? 0.35 : 1,
                            borderRadius: [4, 4, 0, 0],
                        },
                        label: {
                            opacity: dimmed ? 0.45 : 1,
                        },
                    };
                }),
            },
            {
                name: 'Venta',
                type: 'bar',
                barMaxWidth: isMobile.value ? 16 : isTablet.value ? 24 : 34,
                label: {
                    show: !isMobile.value,
                    position: 'top',
                    color: '#0199d4',
                    fontFamily: 'Poppins, sans-serif',
                    fontWeight: 600,
                    fontSize: isTablet.value ? 9 : 11,
                    formatter: ({ value }: { value: number }) => formatNumber(value),
                },
                data: days.map((d, idx) => {
                    const dimmed = selectedDayIndex.value !== null && selectedDayIndex.value !== idx;
                    return {
                        value: d.venta ?? 0,
                        itemStyle: {
                            color: '#0199d4',
                            opacity: dimmed ? 0.35 : 1,
                            borderRadius: [4, 4, 0, 0],
                        },
                        label: {
                            opacity: dimmed ? 0.45 : 1,
                        },
                    };
                }),
            },
        ],
    };
});

const differenceByDayOption = computed(() => {
    const days = activeDataset.value.days;
    const labels = days.map((d) => `${d.dow} ${d.day}`);

    return {
        animationDuration: 350,
        tooltip: {
            trigger: 'item',
            backgroundColor: '#2b2b2b',
            borderColor: '#2b2b2b',
            borderWidth: 0,
            padding: [10, 14],
            textStyle: {
                color: '#ffffff',
                fontFamily: 'Lato, sans-serif',
                fontSize: 12,
            },
            formatter: (param: { dataIndex: number }) => {
                const d = days[param.dataIndex];
                if (!d || d.diferencia === null || d.diferencia_pct === null || d.venta === null) return '';
                const sign = d.diferencia >= 0 ? '+' : '';
                const arrow = d.diferencia >= 0 ? '▲' : '▼';
                const cumplimiento = d.presupuesto > 0 ? (d.venta / d.presupuesto) * 100 : 0;
                return `<table class="text-xs leading-5">
                    <tr>
                        <td class="pr-4 text-right text-gray-300">Mes Dia</td>
                        <td class="font-medium text-white">${props.overview.monthLabel} ${d.day} ${d.dow}</td>
                    </tr>
                    <tr>
                        <td class="pr-4 text-right text-gray-300">Diferencia</td>
                        <td class="font-semibold text-white">${sign}${formatNumber(d.diferencia)} ${arrow}</td>
                    </tr>
                    <tr>
                        <td class="pr-4 text-right text-gray-300">% variación</td>
                        <td class="font-semibold text-white">${sign}${d.diferencia_pct} %</td>
                    </tr>
                    <tr>
                        <td class="pr-4 text-right text-gray-300">% cumplimiento</td>
                        <td class="font-semibold text-white">${formatPercent(cumplimiento)}</td>
                    </tr>
                </table>`;
            },
        },
        grid: isMobile.value
            ? { top: 28, left: 8, right: 8, bottom: 28 }
            : isTablet.value
                ? { top: 16, left: 28, right: 12, bottom: 40 }
                : { top: 12, left: 52, right: 16, bottom: 44 },
        xAxis: {
            type: 'category',
            data: labels,
            axisLine: { lineStyle: { color: '#d1d5db' } },
            axisTick: { show: false },
            axisLabel: { show: false },
            splitLine: {
                show: true,
                lineStyle: { color: '#f3f4f6' },
            },
        },
        yAxis: {
            type: 'value',
            axisLabel: { show: false },
            splitLine: { show: false },
        },
        series: [
            {
                name: 'Diferencia',
                type: 'bar',
                barMaxWidth: isMobile.value ? 18 : isTablet.value ? 22 : 26,
                data: days.map((d, idx) => {
                    const diff = d.diferencia ?? 0;
                    const pct = d.diferencia_pct ?? 0;
                    const isPositive = diff >= 0;
                    const arrow = isPositive ? '▲' : '▼';
                    const sign = isPositive ? '+' : '';
                    const dimmed = selectedDayIndex.value !== null && selectedDayIndex.value !== idx;
                    const compact = isMobile.value;
                    return {
                        value: diff,
                        itemStyle: {
                            color: isPositive ? '#86efac' : '#f3b8c0',
                            opacity: dimmed ? 0.35 : 1,
                            borderRadius: isPositive ? [4, 4, 0, 0] : [0, 0, 4, 4],
                        },
                        label: {
                            show: !dimmed && d.diferencia !== null,
                            position: isPositive ? 'top' : 'bottom',
                            distance: compact ? 2 : 4,
                            backgroundColor: '#f9fafb',
                            borderColor: '#e5e7eb',
                            borderWidth: 1,
                            borderRadius: 6,
                            padding: compact ? [2, 3] : [3, 5],
                            formatter: compact
                                ? `{pct|${sign}${pct}%}`
                                : `{val|${sign}${formatNumber(diff)} ${arrow}}\n{pct|${sign}${pct} %}`,
                            rich: {
                                val: {
                                    color: isPositive ? '#15803d' : '#dc2626',
                                    fontFamily: 'Poppins, sans-serif',
                                    fontWeight: 700,
                                    fontSize: 10,
                                    align: 'center',
                                    lineHeight: 13,
                                },
                                pct: {
                                    color: isPositive ? '#16a34a' : '#b91c1c',
                                    fontFamily: 'Lato, sans-serif',
                                    fontSize: 9,
                                    align: 'center',
                                    lineHeight: 12,
                                    fontWeight: compact ? 700 : 400,
                                },
                            },
                        },
                    };
                }),
            },
        ],
    };
});
</script>

<template>
    <Head title="Inicio - Últimos 7 días" />

    <AppLayout :updated-at="updatedAt">
        <div class="space-y-3 sm:space-y-4">
            <!-- Barra superior del reporte -->
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <span class="inline-block w-1.5 h-5 sm:h-6 rounded-full bg-accent shrink-0" />
                    <h1 class="text-base sm:text-lg font-bold text-primary-dark leading-snug">
                        Venta (S/.) - Últimos 7 días
                    </h1>
                    <span
                        v-if="syncStatus.has_budget && syncStatus.has_venta && !syncStatus.is_stale && !syncStatus.venta_is_stale"
                        class="rounded-full bg-green-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-green-800"
                    >
                        Datos locales
                    </span>
                    <span
                        v-else-if="syncStatus.has_budget || syncStatus.has_venta"
                        class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800"
                    >
                        Sync incompleto / desfasado
                    </span>
                    <span
                        v-else
                        class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800"
                    >
                        Sin snapshots
                    </span>
                </div>
                <div class="text-xs sm:text-sm font-lato text-gray-600 sm:text-right sm:shrink-0 pl-3.5 sm:pl-0">
                    <p>
                        <strong class="font-semibold text-gray-800">Actualizado al:</strong>
                        {{ syncStatus.data_updated_label ?? 'Sin sync local' }}
                    </p>
                </div>
            </div>

            <div
                v-if="syncAlertItems.length > 0"
                class="flex gap-2.5 rounded-lg border border-amber-300/80 bg-gradient-to-r from-amber-50 to-orange-50/80 px-3 py-2 shadow-xs"
                role="status"
            >
                <div class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-200/80 text-amber-800">
                    <TriangleAlert class="h-3.5 w-3.5" />
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-800">
                            Sync desfasado
                            <span
                                v-if="previewStaleAlerts"
                                class="ml-1 font-normal normal-case tracking-normal text-amber-600"
                            >(preview)</span>
                        </p>
                        <div
                            v-if="showManualPptoUpload"
                            class="flex flex-wrap items-center gap-1.5"
                        >
                            <a
                                :href="route('reports.sales-by-seller.overview.presupuesto-template')"
                                class="inline-flex items-center gap-1 rounded-md border border-amber-300 bg-white/80 px-2 py-1 text-[11px] font-semibold text-amber-900 hover:bg-white transition-colors"
                            >
                                <Download class="h-3 w-3" />
                                Plantilla CSV
                            </a>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-md border border-amber-700/30 bg-amber-800 px-2 py-1 text-[11px] font-semibold text-white hover:bg-amber-900 transition-colors cursor-pointer disabled:opacity-60"
                                :disabled="importingPresupuesto"
                                @click="openPresupuestoFilePicker"
                            >
                                <Upload class="h-3 w-3" />
                                {{ importingPresupuesto ? 'Cargando…' : 'Cargar presupuesto' }}
                            </button>
                            <input
                                ref="presupuestoFileInput"
                                type="file"
                                accept=".csv,text/csv"
                                class="hidden"
                                @change="onPresupuestoFileSelected"
                            >
                        </div>
                    </div>
                    <ul class="mt-0.5 space-y-0.5">
                        <li
                            v-for="(item, idx) in syncAlertItems"
                            :key="`sync-alert-${idx}`"
                            class="text-xs leading-snug font-lato text-amber-950/90"
                        >
                            <span class="mr-1 text-amber-600">•</span>{{ item }}
                        </li>
                    </ul>
                    <p
                        v-if="showManualPptoUpload"
                        class="mt-1 text-[10px] font-lato text-amber-800/80"
                    >
                        Sin enlace a central: descarga la plantilla, complétala y cárgala aquí (solo presupuesto).
                    </p>
                </div>
            </div>

            <!-- Banda Base + 4 Tarjetas KPI -->
            <section class="rounded-2xl bg-white border border-gray-200 shadow-xs p-3 sm:p-3.5 lg:p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-3.5 items-stretch md:items-center">
                    <div class="md:col-span-12 lg:col-span-3">
                        <p class="text-3xl sm:text-4xl font-bold tracking-tight text-primary-dark leading-none">
                            {{ store.base_code }}
                        </p>
                        <p class="text-sm font-lato text-gray-500 mt-1 truncate">
                            {{ store.store_name }}
                            <span v-if="selectedSegment !== 'ALL'" class="ml-1 font-semibold text-primary-dark">
                                · {{ selectedSegment }}
                            </span>
                        </p>
                    </div>

                    <div class="md:col-span-12 lg:col-span-9 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                        <!-- Venta Ult. 7 días -->
                        <div
                            class="relative rounded-xl border bg-white p-3 sm:p-3.5 shadow-2xs overflow-visible"
                            :class="sourceErrors.venta ? 'border-red-200' : 'border-gray-200'"
                        >
                            <div class="group/source absolute right-2 top-2 z-20">
                                <button
                                    type="button"
                                    class="inline-flex h-5 w-5 items-center justify-center rounded-full text-gray-400 hover:text-primary-dark hover:bg-primary-light/60 transition-colors cursor-help"
                                    aria-label="Fuente de datos de venta"
                                >
                                    <Info class="h-3.5 w-3.5" />
                                </button>
                                <div
                                    class="pointer-events-none absolute right-0 top-full mt-1.5 hidden w-[min(14rem,calc(100vw-2rem))] rounded-md border border-gray-200/80 bg-white/95 px-2 py-1 text-left shadow-sm backdrop-blur-sm group-hover/source:block group-focus-within/source:block"
                                >
                                    <p class="mb-0.5 text-[9px] font-semibold uppercase tracking-wide text-gray-500 leading-none">
                                        Fuente
                                    </p>
                                    <div
                                        v-for="(row, idx) in kpiSources.venta_7d.rows"
                                        :key="`venta-src-${idx}`"
                                        class="grid grid-cols-[4.25rem_1fr] gap-x-1 leading-none"
                                    >
                                        <span class="text-[10px] font-lato text-gray-400 py-px">{{ row.label }}</span>
                                        <span class="text-[10px] font-lato text-gray-700 break-all py-px">{{ row.value }}</span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs sm:text-sm font-medium text-primary-dark pr-6">
                                Venta Ult. 7 días
                            </p>
                            <p class="text-2xl sm:text-3xl font-bold text-primary-dark mt-1 tracking-tight tabular-nums">
                                {{ formatKpi(displayKpis.venta_7d) }}
                            </p>
                            <p
                                v-if="sourceErrors.venta"
                                class="mt-2 text-[11px] leading-snug font-lato text-red-600 break-words"
                            >
                                {{ sourceErrors.venta }}
                            </p>
                        </div>

                        <!-- Presupuesto Ult. 7 días — PPTOXBASE_2019 se carga fin de mes; sync Unito días 1–3 06:00 -->
                        <div class="relative rounded-xl border border-orange-200 bg-orange-50 p-3 sm:p-3.5 shadow-2xs overflow-visible">
                            <div class="group/source absolute right-2 top-2 z-20">
                                <button
                                    type="button"
                                    class="inline-flex h-5 w-5 items-center justify-center rounded-full text-orange-400 hover:text-orange-700 hover:bg-orange-100 transition-colors cursor-help"
                                    aria-label="Fuente de datos de presupuesto"
                                >
                                    <Info class="h-3.5 w-3.5" />
                                </button>
                                <div
                                    class="pointer-events-none absolute right-0 top-full mt-1.5 hidden w-[min(14rem,calc(100vw-2rem))] rounded-md border border-orange-200/80 bg-white/95 px-2 py-1 text-left shadow-sm backdrop-blur-sm group-hover/source:block group-focus-within/source:block"
                                >
                                    <p class="mb-0.5 text-[9px] font-semibold uppercase tracking-wide text-orange-600 leading-none">
                                        Fuente
                                    </p>
                                    <div
                                        v-for="(row, idx) in kpiSources.presupuesto_7d.rows"
                                        :key="`ppto-src-${idx}`"
                                        class="grid grid-cols-[4.25rem_1fr] gap-x-1 leading-none"
                                    >
                                        <span class="text-[10px] font-lato text-gray-400 py-px">{{ row.label }}</span>
                                        <span class="text-[10px] font-lato text-gray-700 break-all py-px">{{ row.value }}</span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs sm:text-sm font-medium text-orange-800 pr-6">
                                Presupuesto Ult. 7 días
                            </p>
                            <p class="text-2xl sm:text-3xl font-bold text-orange-700/80 mt-1 tracking-tight tabular-nums">
                                {{ formatKpi(displayKpis.presupuesto_7d) }}
                            </p>
                        </div>

                        <!-- Diferencia -->
                        <div
                            class="relative rounded-xl border p-3 sm:p-3.5 shadow-2xs overflow-visible"
                            :class="displayKpis.diferencia === null
                                ? 'border-gray-200 bg-white'
                                : displayKpis.diferencia >= 0
                                    ? 'border-green-200 bg-green-50'
                                    : 'border-red-200 bg-red-100/70'"
                        >
                            <div class="group/source absolute right-2 top-2 z-20">
                                <button
                                    type="button"
                                    class="inline-flex h-5 w-5 items-center justify-center rounded-full text-gray-400 hover:text-primary-dark hover:bg-white/70 transition-colors cursor-help"
                                    aria-label="Fuente de datos de diferencia"
                                >
                                    <Info class="h-3.5 w-3.5" />
                                </button>
                                <div
                                    class="pointer-events-none absolute right-0 top-full mt-1.5 hidden w-[min(14rem,calc(100vw-2rem))] rounded-md border border-gray-200/80 bg-white/95 px-2 py-1 text-left shadow-sm backdrop-blur-sm group-hover/source:block group-focus-within/source:block"
                                >
                                    <p class="mb-0.5 text-[9px] font-semibold uppercase tracking-wide text-gray-500 leading-none">
                                        Fuente
                                    </p>
                                    <div
                                        v-for="(row, idx) in kpiSources.diferencia.rows"
                                        :key="`diff-src-${idx}`"
                                        class="grid grid-cols-[4.25rem_1fr] gap-x-1 leading-none"
                                    >
                                        <span class="text-[10px] font-lato text-gray-400 py-px">{{ row.label }}</span>
                                        <span class="text-[10px] font-lato text-gray-700 break-all py-px">{{ row.value }}</span>
                                    </div>
                                </div>
                            </div>
                            <p
                                class="text-xs sm:text-sm font-medium pr-6"
                                :class="displayKpis.diferencia === null
                                    ? 'text-gray-500'
                                    : displayKpis.diferencia >= 0 ? 'text-green-700' : 'text-red-600'"
                            >
                                Diferencia
                            </p>
                            <p
                                class="text-2xl sm:text-3xl font-bold mt-1 tracking-tight tabular-nums"
                                :class="displayKpis.diferencia === null
                                    ? 'text-gray-400'
                                    : displayKpis.diferencia >= 0 ? 'text-green-700' : 'text-red-600'"
                            >
                                <template v-if="displayKpis.diferencia === null">-</template>
                                <template v-else>
                                    {{ displayKpis.diferencia > 0 ? '+' : '' }}{{ formatNumber(displayKpis.diferencia) }}
                                </template>
                            </p>
                            <p
                                v-if="sourceErrors.venta"
                                class="mt-2 text-[11px] leading-snug font-lato text-red-600 break-words"
                            >
                                Sin venta disponible
                            </p>
                        </div>

                        <!-- Presupuesto Hoy — misma tabla PPTOXBASE_2019 / sync mensual días 1–3 -->
                        <div class="relative rounded-xl border border-orange-200 bg-orange-50 p-3 sm:p-3.5 shadow-2xs overflow-visible">
                            <div class="group/source absolute right-2 top-2 z-20">
                                <button
                                    type="button"
                                    class="inline-flex h-5 w-5 items-center justify-center rounded-full text-orange-400 hover:text-orange-700 hover:bg-orange-100 transition-colors cursor-help"
                                    aria-label="Fuente de datos de presupuesto hoy"
                                >
                                    <Info class="h-3.5 w-3.5" />
                                </button>
                                <div
                                    class="pointer-events-none absolute right-0 top-full mt-1.5 hidden w-[min(14rem,calc(100vw-2rem))] rounded-md border border-orange-200/80 bg-white/95 px-2 py-1 text-left shadow-sm backdrop-blur-sm group-hover/source:block group-focus-within/source:block"
                                >
                                    <p class="mb-0.5 text-[9px] font-semibold uppercase tracking-wide text-orange-600 leading-none">
                                        Fuente
                                    </p>
                                    <div
                                        v-for="(row, idx) in kpiSources.presupuesto_hoy.rows"
                                        :key="`ppto-hoy-src-${idx}`"
                                        class="grid grid-cols-[4.25rem_1fr] gap-x-1 leading-none"
                                    >
                                        <span class="text-[10px] font-lato text-gray-400 py-px">{{ row.label }}</span>
                                        <span class="text-[10px] font-lato text-gray-700 break-all py-px">{{ row.value }}</span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs sm:text-sm font-medium text-orange-800 pr-6">
                                Presupuesto Hoy
                            </p>
                            <p class="text-2xl sm:text-3xl font-bold text-orange-700/80 mt-1 tracking-tight tabular-nums">
                                {{ formatKpi(displayKpis.presupuesto_hoy) }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contenedor de Gráficos + Filtros por segmento -->
            <section class="rounded-2xl bg-white border border-gray-200 shadow-xs overflow-hidden">
                <!-- Cabecera de filtros -->
                <div class="px-3 sm:px-5 py-3 sm:py-3.5 border-b border-gray-200 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-2 shrink-0">
                        <h2 class="text-sm font-semibold text-gray-700">
                            Venta vs Presupuesto
                        </h2>
                        <div class="group/source relative z-10">
                            <button
                                type="button"
                                class="inline-flex h-5 w-5 items-center justify-center rounded-full text-gray-400 hover:text-primary-dark hover:bg-primary-light/60 transition-colors cursor-help"
                                aria-label="Fuente de datos de gráficos y filtro"
                            >
                                <Info class="h-3.5 w-3.5" />
                            </button>
                            <div
                                class="pointer-events-none absolute left-0 sm:left-full top-full sm:top-0 mt-1.5 sm:mt-0 sm:ml-1.5 hidden w-[min(16rem,calc(100vw-2rem))] rounded-md border border-gray-200/80 bg-white/95 px-2 py-1 text-left shadow-sm backdrop-blur-sm group-hover/source:block group-focus-within/source:block"
                            >
                                <p class="mb-0.5 text-[9px] font-semibold uppercase tracking-wide text-gray-500 leading-none">
                                    Fuente
                                </p>
                                <div
                                    v-for="(row, idx) in kpiSources.charts.rows"
                                    :key="`charts-src-${idx}`"
                                    class="grid grid-cols-[4.75rem_1fr] gap-x-1 leading-none"
                                >
                                    <span class="text-[10px] font-lato text-gray-400 py-px">{{ row.label }}</span>
                                    <span class="text-[10px] font-lato text-gray-700 break-all py-px">{{ row.value }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 min-w-0">
                        <button
                            type="button"
                            title="Limpiar filtro"
                            class="inline-flex shrink-0 items-center justify-center w-8 h-8 rounded-full border border-gray-300 bg-white text-primary-dark hover:bg-primary-light hover:border-primary transition-colors cursor-pointer"
                            @click="resetSegment"
                        >
                            <RefreshCw class="w-4 h-4" />
                        </button>

                        <div class="flex flex-nowrap sm:flex-wrap items-center gap-1.5 sm:gap-2 overflow-x-auto pb-0.5 -mr-1 pr-1">
                            <button
                                v-for="segment in overview.segments"
                                :key="segment"
                                type="button"
                                class="shrink-0 rounded-full border px-3 sm:px-4 py-1.5 text-xs font-semibold tracking-wide transition-colors cursor-pointer"
                                :class="selectedSegment === segment
                                    ? 'border-primary-dark bg-primary-dark text-white shadow-xs'
                                    : 'border-gray-300 bg-white text-gray-600 hover:border-primary hover:bg-primary-light hover:text-primary-dark'"
                                @click="toggleSegment(segment)"
                            >
                                {{ segment }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Gráfico 1: Venta vs Presupuesto -->
                <div class="px-2 sm:px-4 pt-3 pb-1">
                    <p
                        v-if="sourceErrors.venta"
                        class="mb-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-lato text-red-600 break-words"
                    >
                        {{ sourceErrors.venta }}
                    </p>
                    <div class="w-full h-52 sm:h-60 lg:h-72">
                        <VChart
                            :option="salesVsBudgetOption"
                            autoresize
                            class="block w-full h-full cursor-pointer"
                            @click="handleChartClick"
                        />
                    </div>
                </div>

                <!-- Banda compartida de mes + título Diferencia por día -->
                <div class="px-3 sm:px-4 py-1.5 bg-gray-50 border-y border-gray-200 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-gray-600">
                        Diferencia por día
                    </span>
                    <span class="inline-flex items-center rounded-full bg-primary-light px-3 py-0.5 text-xs font-semibold capitalize tracking-wide text-primary-dark">
                        {{ overview.monthLabel }}
                    </span>
                    <span class="hidden sm:inline text-[11px] font-lato text-gray-500 w-full sm:w-auto text-center sm:text-left">
                        <span class="text-green-600 font-semibold">▲</span> Sobre ppto ·
                        <span class="text-red-600 font-semibold">▼</span> Bajo ppto
                    </span>
                </div>

                <!-- Gráfico 2: Diferencia por día -->
                <div class="px-2 sm:px-4 pt-1 pb-3">
                    <div class="w-full h-52 sm:h-48 lg:h-56">
                        <VChart
                            :option="differenceByDayOption"
                            autoresize
                            class="block w-full h-full cursor-pointer"
                            @click="handleChartClick"
                        />
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
