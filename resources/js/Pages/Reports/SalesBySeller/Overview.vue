<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { RefreshCw } from 'lucide-vue-next';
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
    venta: number;
    diferencia: number;
    diferencia_pct: number;
}

interface OverviewDataset {
    kpis: {
        venta_7d: number;
        presupuesto_7d: number;
        diferencia: number;
        presupuesto_hoy: number;
    };
    days: DayRow[];
}

interface OverviewPayload {
    updatedAtLabel: string;
    monthLabel: string;
    segments: string[];
    datasets: Record<string, OverviewDataset>;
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

const activeDataset = computed<OverviewDataset>(() => {
    return props.overview.datasets[selectedSegment.value] ?? props.overview.datasets.ALL;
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
                const cumplimiento = d.presupuesto > 0 ? (d.venta / d.presupuesto) * 100 : 0;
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
        grid: {
            top: 34,
            left: 52,
            right: 16,
            bottom: 34,
        },
        xAxis: {
            type: 'category',
            data: labels,
            axisLine: { lineStyle: { color: '#e5e7eb' } },
            axisTick: { show: false },
            axisLabel: {
                color: '#6b7280',
                fontFamily: 'Lato, sans-serif',
                fontSize: 11,
                lineHeight: 16,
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
                fontSize: 11,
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
                barMaxWidth: 34,
                barGap: '15%',
                label: {
                    show: true,
                    position: 'top',
                    color: '#9ca3af',
                    fontFamily: 'Lato, sans-serif',
                    fontSize: 11,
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
                barMaxWidth: 34,
                label: {
                    show: true,
                    position: 'top',
                    color: '#0199d4',
                    fontFamily: 'Poppins, sans-serif',
                    fontWeight: 600,
                    fontSize: 11,
                    formatter: ({ value }: { value: number }) => formatNumber(value),
                },
                data: days.map((d, idx) => {
                    const dimmed = selectedDayIndex.value !== null && selectedDayIndex.value !== idx;
                    return {
                        value: d.venta,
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
                if (!d) return '';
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
        grid: {
            top: 12,
            left: 52,
            right: 16,
            bottom: 44,
        },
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
                barMaxWidth: 26,
                data: days.map((d, idx) => {
                    const isPositive = d.diferencia >= 0;
                    const arrow = isPositive ? '▲' : '▼';
                    const sign = isPositive ? '+' : '';
                    const dimmed = selectedDayIndex.value !== null && selectedDayIndex.value !== idx;
                    return {
                        value: d.diferencia,
                        itemStyle: {
                            color: isPositive ? '#86efac' : '#f3b8c0',
                            opacity: dimmed ? 0.35 : 1,
                            borderRadius: isPositive ? [4, 4, 0, 0] : [0, 0, 4, 4],
                        },
                        label: {
                            show: !dimmed,
                            position: isPositive ? 'top' : 'bottom',
                            distance: 6,
                            backgroundColor: '#f9fafb',
                            borderColor: '#e5e7eb',
                            borderWidth: 1,
                            borderRadius: 6,
                            padding: [4, 8],
                            formatter: `{val|${sign}${formatNumber(d.diferencia)} ${arrow}}\n{pct|${sign}${d.diferencia_pct} %}`,
                            rich: {
                                val: {
                                    color: isPositive ? '#15803d' : '#dc2626',
                                    fontFamily: 'Poppins, sans-serif',
                                    fontWeight: 700,
                                    fontSize: 11,
                                    align: 'center',
                                    lineHeight: 15,
                                },
                                pct: {
                                    color: isPositive ? '#16a34a' : '#b91c1c',
                                    fontFamily: 'Lato, sans-serif',
                                    fontSize: 10,
                                    align: 'center',
                                    lineHeight: 14,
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
        <div class="space-y-3">
            <!-- Barra superior del reporte -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-block w-1.5 h-6 rounded-full bg-accent" />
                    <h1 class="text-lg font-bold text-primary-dark">
                        Venta (S/.) - Últimos 7 días
                    </h1>
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800">
                        Datos Mock
                    </span>
                </div>
                <p class="text-sm font-lato text-gray-600">
                    <strong class="font-semibold text-gray-800">Actualizado al:</strong> {{ overview.updatedAtLabel }}
                </p>
            </div>

            <!-- Banda Base + 4 Tarjetas KPI -->
            <section class="rounded-2xl bg-white border border-gray-200 shadow-xs p-3.5 md:p-4">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-center">
                    <div class="lg:col-span-3">
                        <p class="text-4xl font-bold tracking-tight text-primary-dark leading-none">
                            {{ store.base_code }}
                        </p>
                        <p class="text-sm font-lato text-gray-500 mt-1">
                            {{ store.store_name }}
                            <span v-if="selectedSegment !== 'ALL'" class="ml-1 font-semibold text-primary-dark">
                                · {{ selectedSegment }}
                            </span>
                        </p>
                    </div>

                    <div class="lg:col-span-9 grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <!-- Venta Ult. 7 días -->
                        <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-2xs">
                            <p class="text-sm font-medium text-primary-dark">
                                Venta Ult. 7 días
                            </p>
                            <p class="text-3xl font-bold text-primary-dark mt-1 tracking-tight">
                                {{ formatNumber(displayKpis.venta_7d) }}
                            </p>
                        </div>

                        <!-- Presupuesto Ult. 7 días -->
                        <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-2xs">
                            <p class="text-sm font-medium text-gray-500">
                                Presupuesto Ult. 7 días
                            </p>
                            <p class="text-3xl font-bold text-gray-400 mt-1 tracking-tight">
                                {{ formatNumber(displayKpis.presupuesto_7d) }}
                            </p>
                        </div>

                        <!-- Diferencia -->
                        <div
                            class="rounded-xl border p-3.5 shadow-2xs"
                            :class="displayKpis.diferencia >= 0
                                ? 'border-green-200 bg-green-50'
                                : 'border-red-200 bg-red-100/70'"
                        >
                            <p
                                class="text-sm font-medium"
                                :class="displayKpis.diferencia >= 0 ? 'text-green-700' : 'text-red-600'"
                            >
                                Diferencia
                            </p>
                            <p
                                class="text-3xl font-bold mt-1 tracking-tight"
                                :class="displayKpis.diferencia >= 0 ? 'text-green-700' : 'text-red-600'"
                            >
                                {{ displayKpis.diferencia > 0 ? '+' : '' }}{{ formatNumber(displayKpis.diferencia) }}
                            </p>
                        </div>

                        <!-- Presupuesto Hoy -->
                        <div class="rounded-xl border border-primary/30 bg-primary-light p-3.5 shadow-2xs">
                            <p class="text-sm font-medium text-primary-dark">
                                Presupuesto Hoy
                            </p>
                            <p class="text-3xl font-bold text-primary-dark mt-1 tracking-tight">
                                {{ displayKpis.presupuesto_hoy !== null ? formatNumber(displayKpis.presupuesto_hoy) : '--' }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contenedor de Gráficos + Filtros por segmento -->
            <section class="rounded-2xl bg-white border border-gray-200 shadow-xs overflow-hidden">
                <!-- Cabecera de filtros -->
                <div class="px-5 py-3.5 border-b border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <h2 class="text-sm font-semibold text-gray-700">
                        Venta vs Presupuesto
                    </h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            title="Limpiar filtro"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-full border border-gray-300 bg-white text-primary-dark hover:bg-primary-light hover:border-primary transition-colors cursor-pointer"
                            @click="resetSegment"
                        >
                            <RefreshCw class="w-4 h-4" />
                        </button>

                        <button
                            v-for="segment in overview.segments"
                            :key="segment"
                            type="button"
                            class="rounded-full border px-4 py-1.5 text-xs font-semibold tracking-wide transition-colors cursor-pointer"
                            :class="selectedSegment === segment
                                ? 'border-primary-dark bg-primary-dark text-white shadow-xs'
                                : 'border-gray-300 bg-white text-gray-600 hover:border-primary hover:bg-primary-light hover:text-primary-dark'"
                            @click="toggleSegment(segment)"
                        >
                            {{ segment }}
                        </button>
                    </div>
                </div>

                <!-- Gráfico 1: Venta vs Presupuesto -->
                <div class="px-4 pt-3 pb-1">
                    <div class="w-full h-60">
                        <VChart
                            :option="salesVsBudgetOption"
                            autoresize
                            class="block w-full h-full cursor-pointer"
                            @click="handleChartClick"
                        />
                    </div>
                </div>

                <!-- Banda compartida de mes + título Diferencia por día -->
                <div class="px-4 py-1.5 bg-gray-50 border-y border-gray-200 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-gray-600">
                        Diferencia por día
                    </span>
                    <span class="inline-flex items-center rounded-full bg-primary-light px-3 py-0.5 text-xs font-semibold capitalize tracking-wide text-primary-dark">
                        {{ overview.monthLabel }}
                    </span>
                    <span class="hidden md:inline text-[11px] font-lato text-gray-500">
                        <span class="text-green-600 font-semibold">▲</span> Sobre ppto ·
                        <span class="text-red-600 font-semibold">▼</span> Bajo ppto
                    </span>
                </div>

                <!-- Gráfico 2: Diferencia por día -->
                <div class="px-4 pt-1 pb-3">
                    <div class="w-full h-48">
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
