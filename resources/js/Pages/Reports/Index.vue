<script setup lang="ts">
import CashFlowValues from '@/Components/CashFlowValues.vue';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SelectInput from '@/Components/SelectInput.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useChartPalette } from '@/lib/chartTheme';
import { decimalMoney, reportFlows } from '@/lib/projections';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { BarChart, PieChart, SankeyChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { Head, useForm } from '@inertiajs/vue3';
import { Download, Filter, Printer } from '@lucide/vue';
import { computed } from 'vue';
import VChart from 'vue-echarts';

use([CanvasRenderer, BarChart, PieChart, SankeyChart, GridComponent, TooltipComponent, LegendComponent]);

type Filters = { from: string; to: string; currency: string };
type Summary = { income: string; expenses: string; net: string; transaction_count: number };
type Monthly = { month: string; income: string; expenses: string };
type Category = { name: string; color: string; total: string };

const chartPalette = useChartPalette();
const props = defineProps<{
    filters: Filters;
    currencies: string[];
    summary: Summary;
    monthly: Monthly[];
    categories: Category[];
}>();
const form = useForm({ ...props.filters });
const submit = () => form.get(route('reports.index'), { preserveState: true, preserveScroll: true });
const exportUrl = computed(() => route('reports.transactions.export', {
    from: props.filters.from,
    to: props.filters.to,
    currency: props.filters.currency,
}));
const excelExportUrl = computed(() => route('reports.transactions.export', {
    from: props.filters.from, to: props.filters.to, currency: props.filters.currency, format: 'xlsx',
}));
function chooseMonth(event: Event) {
    const month = (event.target as HTMLInputElement).value;
    if (!/^\d{4}-\d{2}$/.test(month)) return;
    const [year, number] = month.split('-').map(Number);
    form.from = month + '-01';
    form.to = new Date(Date.UTC(year, number, 0)).toISOString().slice(0, 10);
}
const printReport = () => window.print();
const flows = computed(() => reportFlows(props.summary.income, props.summary.expenses, props.summary.net));
const flowOption = computed(() => {
    const palette = chartPalette.value;
    const colors: Record<string, string> = {
        Receitas: palette.income, Sobra: palette.income,
        Despesas: palette.expense, Déficit: palette.expense, Fluxo: '#798bff',
    };
    const names = [...new Set(flows.value.flatMap(item => [item.source, item.target]))];
    return {
        ...palette.motion,
        series: [{
            type: 'sankey', draggable: false, left: 4, right: 4, top: 10, bottom: 10,
            nodeWidth: 10, nodeGap: 24, emphasis: { focus: 'adjacency' },
            lineStyle: { color: 'gradient', opacity: 0.38, curveness: 0.55 },
            data: names.map(name => ({
                name, itemStyle: { color: colors[name] },
                label: { color: palette.text, show: name !== 'Fluxo', position: ['Sobra', 'Despesas'].includes(name) ? 'left' : 'right' },
            })),
            links: flows.value.map(({ source, target, units }) => ({ source, target, value: Number(decimalMoney(units)) })),
        }],
    };
});
const hasMonthlyData = computed(() => props.monthly.some((month) => Number(month.income) !== 0 || Number(month.expenses) !== 0));
const totalCategoryExpenses = computed(() => props.categories.reduce((sum, category) => sum + Number(category.total), 0));
const cashFlowOption = computed(() => ({
    ...chartPalette.value.motion,
    tooltip: { confine: true, backgroundColor: chartPalette.value.surface, textStyle: { color: chartPalette.value.text }, trigger: 'axis', axisPointer: { type: 'shadow' }, valueFormatter: (value: number) => formatMoney(String(value), props.filters.currency) },
    legend: { top: 0, right: 0, icon: 'circle', itemWidth: 10, itemHeight: 10, textStyle: { color: chartPalette.value.text, fontSize: 11 } },
    grid: { left: 4, right: 4, top: 30, bottom: 22, containLabel: true },
    xAxis: { type: 'category', data: props.monthly.map((item) => formatMonth(item.month)), axisLabel: { color: chartPalette.value.text, interval: 0, fontSize: 10 }, axisLine: { lineStyle: { color: chartPalette.value.grid } }, axisTick: { show: false } },
    yAxis: { name: props.filters.currency, type: 'value', axisLabel: { color: chartPalette.value.text, fontSize: 10, formatter: (value: number) => (Math.abs(value) >= 1000 ? `${value / 1000}k` : String(value)) }, splitLine: { lineStyle: { color: chartPalette.value.grid } } },
    series: [
        { name: 'Receitas', type: 'bar', barMaxWidth: 14, data: props.monthly.map((item) => Number(item.income)), itemStyle: { color: chartPalette.value.income, borderRadius: [6, 6, 0, 0] } },
        { name: 'Despesas', type: 'bar', barMaxWidth: 14, data: props.monthly.map((item) => Number(item.expenses)), itemStyle: { color: chartPalette.value.expense, borderRadius: [6, 6, 0, 0] } },
    ],
}));
const categoryOption = computed(() => ({
    ...chartPalette.value.motion,
    tooltip: { confine: true, backgroundColor: chartPalette.value.surface, textStyle: { color: chartPalette.value.text }, trigger: 'item', valueFormatter: (value: number) => formatMoney(String(value), props.filters.currency) },
    series: [{ type: 'pie', radius: ['48%', '72%'], center: ['50%', '50%'], label: { show: false }, itemStyle: { borderRadius: 6, borderColor: chartPalette.value.surface, borderWidth: 3 }, data: props.categories.map((item) => ({ name: item.name, value: Number(item.total), itemStyle: { color: item.color } })) }],
}));
const sortedCategories = computed(() => [...props.categories].sort((a, b) => Number(b.total) - Number(a.total)));
</script>

<template>
  <Head title="Relatórios" />
  <AuthenticatedLayout>
    <div class="cp-reports">
      <PageHeader kicker="Análise financeira" title="Relatórios" subtitle="Receitas, despesas e fluxo de caixa sem misturar moedas.">
        <template #actions>
          <button class="cp-button" @click="printReport"><Printer :size="17" />Imprimir</button>
          <a :href="excelExportUrl" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"><Download :size="17" />Exportar Excel</a>
          <a :href="exportUrl" class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-stone-600 shadow-sm hover:border-brand-300 hover:text-brand-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"><Download :size="17" />Exportar CSV</a>
        </template>
      </PageHeader>

      <label class="mt-5 block text-sm font-semibold print:hidden">Escolher mês
        <input type="month" class="form-control mt-1 max-w-56 sm:ml-3" @change="chooseMonth" />
      </label>
      <form class="cp-report-filters mt-3 grid gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:gap-4 dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_160px_auto] lg:items-end" @submit.prevent="submit">
        <label><span class="mb-2 block text-xs font-semibold text-stone-600 dark:text-slate-400">De</span><input v-model="form.from" type="date" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-3 text-sm dark:border-slate-700 dark:bg-slate-950" /></label>
        <label><span class="mb-2 block text-xs font-semibold text-stone-600 dark:text-slate-400">Até</span><input v-model="form.to" type="date" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-3 text-sm dark:border-slate-700 dark:bg-slate-950" /></label>
        <label><span class="mb-2 block text-xs font-semibold text-stone-600 dark:text-slate-400">Moeda</span><SelectInput v-model="form.currency"><option v-for="currency in currencies" :key="currency" :value="currency">{{ currency }}</option></SelectInput></label>
        <button :disabled="form.processing" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50 sm:w-auto"><Filter :size="17" />{{ form.processing ? 'Atualizando…' : 'Aplicar' }}</button>
      </form>

      <p v-if="Object.keys(form.errors).length" role="alert" class="mt-3 text-rose-700 dark:text-rose-300">{{ Object.values(form.errors)[0] }}</p>
      <p v-if="form.from !== filters.from || form.to !== filters.to || form.currency !== filters.currency" role="status" class="mt-3 text-sm print:hidden">Aplique os filtros para atualizar o relatório e as exportações.</p>
      <h2 class="mt-6 text-xl font-semibold">Relatório financeiro · {{ filters.currency }}</h2>
      <p class="text-sm">De {{ formatDate(filters.from) }} a {{ formatDate(filters.to) }}</p>
      <section class="cp-report-summary mt-4 grid gap-3 sm:grid-cols-2 min-[1360px]:grid-cols-4"><article v-for="item in [{ label: 'Receitas', value: summary.income, tone: 'text-emerald-700 dark:text-emerald-300' }, { label: 'Despesas', value: summary.expenses, tone: 'text-rose-700 dark:text-rose-300' }, { label: 'Fluxo líquido', value: summary.net, tone: Number(summary.net) >= 0 ? 'text-brand-700 dark:text-brand-300' : 'text-rose-700 dark:text-rose-300' }]" :key="item.label" class="min-w-0 rounded-2xl border border-stone-200 bg-white p-3 shadow-sm sm:p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-stone-600 dark:text-slate-400">{{ item.label }}</p><p class="financial-value mt-2 text-xl font-bold" :class="item.tone">{{ formatMoney(item.value, filters.currency) }}</p></article><article class="min-w-0 rounded-2xl border border-stone-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900 sm:p-4"><p class="text-xs text-stone-600 dark:text-slate-400">Lançamentos</p><p class="mt-1 text-base font-bold sm:text-lg">{{ summary.transaction_count }}</p></article></section>

      <section v-if="flows.length" class="cp-card mt-5 p-5">
        <h2 class="text-lg font-bold">Origem e destino do dinheiro</h2>
        <p class="mt-1 text-sm">A largura representa o valor no período. Déficit indica despesas acima das receitas.</p>
        <VChart class="mt-3" style="height: 200px" :option="flowOption" autoresize aria-label="Diagrama de fluxo. Valores detalhados a seguir." />
        <ul class="mt-3 flex flex-wrap gap-4 text-sm">
          <li v-for="flow in flows" :key="flow.source + flow.target">{{ flow.source === 'Fluxo' ? flow.target : flow.source }} · <strong>{{ formatMoney(decimalMoney(flow.units), filters.currency) }}</strong></li>
        </ul>
      </section>
      <div class="cp-report-charts mt-6 grid items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
        <Card class="min-w-0" title="Fluxo mensal" subtitle="Receitas e despesas no período">
          <div class="p-4 sm:p-5">
            <div v-if="hasMonthlyData" class="h-64 sm:h-80"><VChart aria-label="Receitas e despesas por mês" :option="cashFlowOption" autoresize style="width: 100%; height: 100%;" /></div>
            <EmptyState v-else title="Sem movimentações no período" description="Escolha outro período ou registre um lançamento para acompanhar seu fluxo de caixa." />
            <CashFlowValues v-if="hasMonthlyData" :months="monthly" :currency="filters.currency" />
            <ul v-if="hasMonthlyData" class="mt-3 flex flex-wrap justify-center gap-4 border-t border-stone-100 pt-3 text-xs font-semibold text-stone-600 sm:hidden dark:border-slate-800 dark:text-slate-400">
              <li class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500" />Receitas: <span class="text-emerald-700 dark:text-emerald-300 ">{{ formatMoney(summary.income, filters.currency) }}</span></li>
              <li class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-500" />Despesas: <span class="text-rose-700 dark:text-rose-300 ">{{ formatMoney(summary.expenses, filters.currency) }}</span></li>
            </ul>
          </div>
        </Card>

        <section class="min-w-0">
          <Card title="Despesas por categoria" subtitle="Distribuição do período"><div class="p-4 sm:p-5"><div v-if="sortedCategories.length"><div class="h-48 sm:h-56"><VChart aria-label="Distribuição das despesas. Consulte a lista de categorias." :option="categoryOption" autoresize style="width: 100%; height: 100%;" /></div><ul class="mt-3 space-y-2.5 border-t border-stone-100 pt-3 dark:border-slate-800"><li v-for="category in sortedCategories" :key="category.name" class="flex items-center gap-2.5"><span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: category.color }" /><span class="min-w-0 flex-1 truncate text-sm text-stone-600 dark:text-slate-300">{{ category.name }}</span><span class="whitespace-nowrap text-sm font-bold">{{ formatMoney(category.total, filters.currency) }}</span><span class="w-10 shrink-0 text-right text-xs text-stone-600 dark:text-slate-400">{{ totalCategoryExpenses > 0 ? Math.round(Number(category.total) / totalCategoryExpenses * 100) : 0 }}%</span></li></ul></div><EmptyState v-else title="Sem despesas no período." /></div></Card>
        </section>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.cp-report-filters { border-radius:1rem; box-shadow:0 4px 20px #101c3504; }
.cp-report-summary article { padding:1.35rem; border-radius:1rem; border-color:#e4e9f2; box-shadow:none; }
.cp-report-summary article p:first-child { font-weight:600; }
.cp-report-summary article:nth-child(3) { background:#101c35; border-color:#101c35; color:white; }
.cp-report-summary article:nth-child(3) p:first-child { color:#bdc9df; }
.cp-report-summary article:nth-child(3) p:last-child { font-size:1.65rem; }
.cp-report-charts :deep(.cp-card) { border-radius:1rem; }
:global(.dark .cp-report-summary article) { border-color:#26334b; }
</style>
