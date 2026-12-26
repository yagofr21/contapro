<script setup lang="ts">
import { useChartPalette } from '@/lib/chartTheme';
import type { ChartData } from '@/types/planning';
import { formatDecimal } from '@/lib/format';
import { BarChart, LineChart } from 'echarts/charts';
import { GridComponent, LegendComponent, MarkAreaComponent, TooltipComponent } from 'echarts/components';
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { computed, onMounted, ref, watch } from 'vue';
import VChart from 'vue-echarts';

use([CanvasRenderer, BarChart, LineChart, GridComponent, LegendComponent, MarkAreaComponent, TooltipComponent]);

const props = defineProps<{ data: ChartData; name: string }>();
const palette = useChartPalette();
const root = ref<HTMLElement | null>(null);
const tone = ref('#465fff');
const readTone = () => { if (root.value) tone.value = getComputedStyle(root.value).getPropertyValue('--tone').trim() || tone.value; };
onMounted(readTone);
watch(palette, readTone, { flush: 'post' });

// O gráfico usa números; o texto e a tabela mantêm o valor decimal exato.
const number = (value: string | null) => (value === null ? null : Number(value));
const text = (value: string) => formatDecimal(value, 0, 2);
const option = computed(() => {
    const { data } = props;
    const bars = data.kind === 'bars';
    const ink = palette.value.text;
    const max = number(data.max);
    const series: Record<string, unknown>[] = [{
        name: data.actualLabel, type: bars ? 'bar' : 'line', data: data.actual.map(number), connectNulls: false, symbolSize: 8, barMaxWidth: 28,
        itemStyle: { color: tone.value, borderRadius: bars ? [4, 4, 0, 0] : 0 }, lineStyle: { width: 3 },
        markArea: data.min === null ? undefined : { silent: true, itemStyle: { color: tone.value, opacity: 0.14 }, data: [[{ yAxis: number(data.min) }, { yAxis: max }]] },
    }];
    if (data.plannedLabel) series.push({
        name: data.plannedLabel, type: bars ? 'bar' : 'line', data: data.planned.map(number), symbol: 'none', barMaxWidth: 28,
        itemStyle: { color: bars ? 'transparent' : ink, borderColor: ink, borderWidth: bars ? 1.5 : 0 }, lineStyle: { type: 'dashed', width: 2, color: ink },
    });
    return {
        ...palette.value.motion,
        grid: { left: 8, right: 14, top: 40, bottom: 4, containLabel: true },
        legend: { show: Boolean(data.plannedLabel), top: 0, left: 0, textStyle: { color: ink } },
        tooltip: {
            trigger: 'axis', confine: true, backgroundColor: palette.value.surface, borderColor: palette.value.grid, textStyle: { color: ink },
            valueFormatter: (value: number | null) => (value === null || value === undefined ? 'Sem registro' : `${value.toLocaleString('pt-BR', { maximumFractionDigits: 2 })} ${data.unit}`),
        },
        xAxis: { type: 'category', data: data.labels, axisLine: { lineStyle: { color: ink } }, axisLabel: { color: ink, hideOverlap: true } },
        yAxis: {
            type: 'value', minInterval: bars ? 1 : undefined, max: max === null ? undefined : (range: { max: number }) => Math.max(range.max, max * 1.2),
            axisLabel: { color: ink, formatter: (value: number) => value.toLocaleString('pt-BR') }, splitLine: { lineStyle: { color: palette.value.grid } },
        },
        series,
    };
});
</script>

<template>
  <figure ref="root" class="min-w-0">
    <figcaption class="cp-hint mb-2">{{ data.summary }}</figcaption>
    <div class="h-64 min-w-0" role="img" :aria-label="`Gráfico de ${name}. ${data.summary}`"><VChart :option="option" autoresize style="width: 100%; height: 100%;" /></div>
    <details class="mt-2">
      <summary class="cp-button-text">Ver os dados em tabela</summary>
      <div class="max-h-80 overflow-auto" tabindex="0" role="region" :aria-label="`Dados de ${name}`">
        <table class="w-full text-left">
          <caption class="sr-only">{{ name }}, em {{ data.unit }}</caption>
          <thead><tr><th scope="col" class="px-3">Período</th><th scope="col" class="px-3">{{ data.actualLabel }}</th><th v-if="data.plannedLabel" scope="col" class="px-3">{{ data.plannedLabel }}</th></tr></thead>
          <tbody>
            <tr v-for="(label, index) in data.labels" :key="label">
              <td class="border-b px-3">{{ label }}</td>
              <td class="border-b px-3">{{ data.actual[index] === null ? 'Sem registro' : text(data.actual[index]!) }}</td>
              <td v-if="data.plannedLabel" class="border-b px-3">{{ data.planned[index] === null ? 'Sem plano' : text(data.planned[index]!) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </details>
  </figure>
</template>
