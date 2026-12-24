<script setup lang="ts">
import SpendingProjection from '@/Components/SpendingProjection.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useChartPalette } from '@/lib/chartTheme';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { decimalMoney, moneyUnits, validMoney, type FinancialForecast, type ForecastDetail } from '@/lib/projections';
import { Head, router, usePage } from '@inertiajs/vue3';
import { BarChart, LineChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { computed, ref, watch } from 'vue';
import VChart from 'vue-echarts';

use([CanvasRenderer, BarChart, LineChart, GridComponent, LegendComponent, TooltipComponent]);

const props = defineProps<{ forecast: FinancialForecast; currencies: string[] }>();
const horizon = ref(6);
const ceiling = ref('');
const palette = useChartPalette();
const page = usePage();
const ceilingKey = computed(() => `contapro:teto:${page.props.auth.user?.id}:${props.forecast.currency}`);
watch(ceilingKey, key => { ceiling.value = sessionStorage.getItem(key) ?? ''; }, { immediate: true });
const saveCeiling = () => {
    if (ceiling.value === '') sessionStorage.removeItem(ceilingKey.value);
    else if (validMoney(ceiling.value)) sessionStorage.setItem(ceilingKey.value, ceiling.value);
};
const loading = ref(false);
const changeFilters = (currency: string, history: number) => router.get(route('trends.index'), { currency, forecast_history: history }, {
    onStart: () => { loading.value = true; }, onFinish: () => { loading.value = false; },
    only: ['forecast'], preserveState: true, preserveScroll: true, replace: true,
});
const selected = (event: Event) => (event.target as HTMLSelectElement).value;
const money = (value: string | bigint) => formatMoney(typeof value === 'bigint' ? decimalMoney(value) : value, props.forecast.currency);
const months = computed(() => props.forecast.months.slice(0, horizon.value + 1));
const firstFull = computed(() => months.value[1]);
const ceilingAmount = computed(() => validMoney(ceiling.value) ? moneyUnits(ceiling.value) : 0n);
const percentage = (amount: bigint, base: bigint) => base > 0n ? `${(Number(amount * 10000n / base) / 100).toLocaleString('pt-BR', { maximumFractionDigits: 2 })}%` : '—';
const largest = computed(() => months.value.slice(1).reduce((largest, row) =>
    moneyUnits(row.committed) > moneyUnits(largest.committed) ? row : largest, firstFull.value));
const reliefs = computed(() => props.forecast.reliefs.filter(row => row.month <= months.value.at(-1)!.month));
const reliefByMonth = computed(() => {
    const totals = new Map<string, bigint>();
    for (const relief of reliefs.value) totals.set(relief.month, (totals.get(relief.month) ?? 0n) + moneyUnits(relief.amount));
    return [...totals];
});
const categories = computed(() => {
    const grouped = new Map<string, Map<string, ForecastDetail[]>>();
    for (const month of months.value) {
        for (const row of month.details) {
            if (!grouped.has(row.category)) grouped.set(row.category, new Map());
            const dates = grouped.get(row.category)!;
            if (!dates.has(month.month)) dates.set(month.month, []);
            dates.get(month.month)!.push(row);
        }
    }
    return [...grouped].map(([name, dates]) => {
        const rows = months.value.map(month => {
            const details = dates.get(month.month) ?? [];
            return { month: month.month, details, total: details.reduce((sum, row) => sum + moneyUnits(row.amount), 0n) };
        });
        const delta = rows.at(-1)!.total - rows[1].total;
        return { name, rows, delta, total: rows.reduce((sum, row) => sum + row.total, 0n) };
    }).sort((a, b) => a.total === b.total ? a.name.localeCompare(b.name) : a.total > b.total ? -1 : 1);
});
const chart = computed(() => ({
    ...palette.value.motion,
    color: ['#d97706', '#2563eb', '#64748b', '#60a5fa', '#059669'],
    tooltip: { trigger: 'axis', confine: true, valueFormatter: (value: number) => money(String(value)) },
    legend: { bottom: 0, type: 'scroll', textStyle: { color: palette.value.text } },
    grid: { top: 12, left: 58, right: 14, bottom: 65 },
    xAxis: { type: 'category', data: months.value.map(row => formatMonth(row.month) + (row.partial ? '*' : '')), axisLabel: { color: palette.value.text } },
    yAxis: { type: 'value', axisLabel: { color: palette.value.text }, splitLine: { lineStyle: { color: palette.value.grid } } },
    series: [
        { name: 'Comprometido', type: 'bar', stack: 'despesas', data: months.value.map(row => Number(row.committed)) },
        { name: 'Variável estimado', type: 'bar', stack: 'despesas', data: months.value.map(row => Number(row.variable)) },
        { name: 'Agendado avulso', type: 'bar', stack: 'despesas', data: months.value.map(row => Number(row.scheduled)) },
        { name: 'Receita projetada pelo histórico', type: 'line', lineStyle: { type: 'dashed' }, data: months.value.map(row => Number(row.income_estimate)) },
        { name: 'Margem', type: 'line', data: months.value.map(row => ({ value: Number(row.margin), itemStyle: { color: Number(row.margin) < 0 ? '#dc2626' : '#059669' } })) },
    ],
}));
const control = 'form-control mt-1';
const panel = 'rounded-2xl border border-stone-200 bg-white p-4 sm:p-6 dark:border-slate-800 dark:bg-slate-900';
</script>

<template>
  <AuthenticatedLayout>
    <Head title="Tendências" />
    <div class="space-y-5">
      <PageHeader title="Tendências" subtitle="Acompanhe compromissos, margem mensal e parcelas a vencer." />
      <div class="cp-card grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold">Moeda<select :disabled="loading" :value="forecast.currency" :class="control" @change="changeFilters(selected($event), forecast.history_window)"><option v-for="currency in currencies" :key="currency">{{ currency }}</option></select></label>
        <label class="text-xs font-semibold">Horizonte<select v-model.number="horizon" :class="control"><option v-for="value in [3, 6, 9, 12]" :key="value" :value="value">{{ value }} meses</option></select></label>
        <label class="text-xs font-semibold">Histórico<select :disabled="loading" :value="forecast.history_window" :class="control" @change="changeFilters(forecast.currency, Number(selected($event)))"><option v-for="value in [3, 6, 12]" :key="value" :value="value">{{ value }} meses</option></select></label>
        <label class="text-xs font-semibold">Teto mensal nesta aba<input :value="ceiling" type="number" inputmode="decimal" min="0" step="0.01" :class="control" placeholder="Opcional" @input="ceiling = selected($event)" @change="saveCeiling" /></label>
      </div>
      <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div :class="panel"><dt class="text-xs text-stone-600 dark:text-slate-400">Receita média histórica</dt><dd class="mt-2 text-lg font-bold">{{ forecast.history_count ? money(forecast.average_income) : '—' }}</dd></div>
        <div :class="panel"><dt class="text-xs text-stone-600 dark:text-slate-400">Compromissos · {{ formatMonth(firstFull.month) }}</dt><dd class="mt-2 text-lg font-bold">{{ money(firstFull.committed) }}</dd></div>
        <div :class="panel"><dt class="text-xs text-stone-600 dark:text-slate-400">Receita comprometida · {{ formatMonth(firstFull.month) }}</dt><dd class="mt-2 text-lg font-bold">{{ firstFull.commitment_percentage === null ? '—' : percentage(moneyUnits(firstFull.committed), moneyUnits(firstFull.trend_income)) }}</dd></div>
        <div :class="panel"><dt class="text-xs text-stone-600 dark:text-slate-400">Próximo alívio{{ reliefByMonth[0] ? ' · ' + formatMonth(reliefByMonth[0][0]) : '' }}</dt><dd class="mt-2 text-lg font-bold text-emerald-700 dark:text-emerald-300">{{ reliefByMonth[0] ? money(reliefByMonth[0][1]) : '—' }}</dd></div>
      </dl>

      <p v-if="loading" role="status">Atualizando projeção…</p>
      <section :aria-busy="loading" :class="panel">
        <h2 class="font-bold">Linha do tempo financeira</h2>
        <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">* Mês em andamento, a partir da posição de {{ formatDate(forecast.as_of) }}.<span v-if="moneyUnits(largest.committed) > 0n"> Maior compromisso previsto em {{ formatMonth(largest.month) }} · {{ money(largest.committed) }}.</span></p>
        <div class="mt-4 h-72 min-w-0">
          <VChart :option="chart" autoresize style="width: 100%; height: 100%;" aria-label="Evolução financeira. Os valores estão na tabela a seguir." />
        </div>
        <div class="mt-3 overflow-x-auto">
          <table class="w-full whitespace-nowrap text-left text-xs">
            <thead><tr class="border-b border-stone-200 dark:border-slate-700"><th class="p-2">Mês</th><th class="p-2">Receita prevista</th><th class="p-2">Recorrentes</th><th class="p-2">Parcelas</th><th class="p-2">Comprometido</th><th class="p-2">Variável</th><th class="p-2">Agendado avulso</th><th class="p-2">Margem da renda</th><th class="p-2">% da receita comprometida</th><th v-if="ceilingAmount" class="p-2">% do teto comprometido</th><th v-if="ceilingAmount" class="p-2">Margem até o teto</th></tr></thead>
            <tbody>
              <tr v-for="row in months" :key="row.month" class="border-b border-stone-100 last:border-0 dark:border-slate-800" :class="!row.partial && row.month === largest.month && moneyUnits(largest.committed) > 0n ? 'bg-amber-50 dark:bg-amber-950/30' : ''">
                <th class="p-2 font-medium">{{ formatMonth(row.month) }}{{ row.partial ? '*' : '' }}</th><td class="p-2">{{ money(row.trend_income) }}</td><td class="p-2">{{ money(row.recurring) }}</td><td class="p-2">{{ money(row.installments) }}</td><td class="p-2 font-semibold">{{ money(row.committed) }}</td><td class="p-2">{{ money(row.variable) }}</td><td class="p-2">{{ money(row.scheduled) }}</td><td class="p-2" :class="moneyUnits(row.margin) < 0n ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'">{{ money(row.margin) }}</td><td class="p-2">{{ percentage(moneyUnits(row.committed), moneyUnits(row.trend_income)) }}</td><td v-if="ceilingAmount" class="p-2">{{ row.partial ? '—' : percentage(moneyUnits(row.committed), ceilingAmount) }}</td><td v-if="ceilingAmount" class="p-2">{{ row.partial ? '—' : money(ceilingAmount - moneyUnits(row.committed)) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="ceilingAmount" class="mt-3 text-xs text-stone-600 dark:text-slate-400">O percentual da receita divide os compromissos pela receita prevista. O percentual do teto divide os mesmos compromissos pelo limite de {{ money(ceilingAmount) }}.</p>
      </section>

      <SpendingProjection :forecast="forecast" :aria-busy="loading" @history="changeFilters(forecast.currency, $event)" />

      <section :class="panel">
        <h2 class="font-bold">Próximos alívios</h2>
        <p v-if="!reliefs.length" class="mt-2 text-sm text-stone-600 dark:text-slate-400">Nenhum parcelamento previsto para encerrar neste horizonte.</p>
        <template v-else>
          <ul class="mt-3 flex flex-wrap gap-2"><li v-for="[month, amount] in reliefByMonth" :key="month" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">{{ formatMonth(month) }} · {{ money(amount) }}/mês</li></ul>
          <ul class="mt-3 divide-y divide-stone-100 dark:divide-slate-800">
            <li v-for="relief in reliefs" :key="relief.id" class="flex flex-wrap justify-between gap-2 py-3 text-sm">
              <div><p class="font-semibold">{{ relief.description || 'Parcelamento' }}</p><p class="text-xs text-stone-600 dark:text-slate-400">{{ relief.paid }} de {{ relief.total }} {{ relief.card ? 'quitadas em fatura' : 'lançadas' }} · {{ relief.remaining }} restantes · Próxima {{ formatDate(relief.next_date) }} · Última {{ formatDate(relief.ends_on) }} · {{ money(relief.outstanding) }} em aberto</p></div>
              <p class="font-semibold text-emerald-700 dark:text-emerald-300">{{ money(relief.amount) }}/mês liberados após a última parcela</p>
            </li>
          </ul>
        </template>
      </section>

      <section :class="panel">
        <h2 class="font-bold">Despesas por categoria</h2>
        <p class="mt-1 text-xs text-stone-600 dark:text-slate-400">Variação entre o primeiro e o último mês completo do horizonte.</p>
        <p v-if="!categories.length" class="mt-2 text-sm text-stone-600 dark:text-slate-400">Sem despesas previstas no período.</p>
        <details v-for="category in categories" :key="category.name" class="mt-3 rounded-lg border border-stone-200 p-3 dark:border-slate-700">
          <summary class="cursor-pointer text-sm font-semibold">{{ category.name }} · {{ money(category.total) }} <span class="ml-2 font-normal text-stone-600 dark:text-slate-400">{{ category.delta === 0n ? 'Estável' : category.delta > 0n ? 'Aumento de ' + money(category.delta) : 'Redução de ' + money(-category.delta) }}</span></summary>
          <ul class="mt-3 space-y-3">
            <li v-for="row in category.rows.filter(item => item.details.length)" :key="row.month">
              <p class="text-sm font-semibold">{{ formatMonth(row.month) }} · {{ money(row.total) }}</p>
              <ul><li v-for="(detail, index) in row.details" :key="index" class="flex flex-wrap justify-between gap-2 border-b border-stone-100 py-1.5 text-xs dark:border-slate-800"><span>{{ detail.description || 'Lançamento' }}{{ detail.date ? ' · ' + formatDate(detail.date) : '' }}</span><span>{{ money(detail.amount) }}</span></li></ul>
            </li>
          </ul>
        </details>
      </section>

      <section :class="panel">
        <h2 class="font-bold">Histórico de despesas sobre receitas</h2>
        <p class="mt-1 text-xs text-stone-600 dark:text-slate-400">{{ forecast.history_start ? formatDate(forecast.history_start) + ' a ' + formatDate(forecast.history_end) : 'Sem meses completos.' }}</p>
        <ul class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
          <li v-for="([month, row]) in Object.entries(forecast.history)" :key="month" class="rounded-lg bg-stone-50 p-3 text-sm dark:bg-slate-950">
            <strong>{{ formatMonth(month) }} · {{ row.expense_percentage === null ? '—' : row.expense_percentage.replace('.', ',') + '%' }}</strong>
            <p class="mt-1 text-xs text-stone-600 dark:text-slate-400">{{ money(row.expenses) }} de despesas sobre {{ money(row.income) }} de receitas</p>
          </li>
        </ul>
        <p v-if="moneyUnits(forecast.extraordinary_income) || moneyUnits(forecast.extraordinary_expenses)" class="mt-3 text-xs text-stone-600 dark:text-slate-400">Extraordinários no período · {{ money(forecast.extraordinary_income) }} em entradas e {{ money(forecast.extraordinary_expenses) }} em saídas.</p>
      </section>
    </div>
  </AuthenticatedLayout>
</template>
