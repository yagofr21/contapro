<script setup lang="ts">
import DashboardPanels from '@/Components/DashboardPanels.vue';
import WealthScenario from '@/Components/WealthScenario.vue';
import BalanceComposition from '@/Components/BalanceComposition.vue';
import StatCard from '@/Components/StatCard.vue';
import CashFlowValues from '@/Components/CashFlowValues.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useChartPalette } from '@/lib/chartTheme';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { bankMetaFrom, type BankOption } from '@/lib/banks';
import type { Account, Category, ExpectedIncome } from '@/types/finance';
import { CanvasRenderer } from 'echarts/renderers';
import { BarChart, PieChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { use } from 'echarts/core';
import VChart from 'vue-echarts';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight, BellRing, CalendarClock, CheckCircle2, Gauge, Landmark, PiggyBank, Plus } from '@lucide/vue';
import { computed, onUnmounted, ref, watch } from 'vue';
import ExpectedIncomeForm from './ExpectedIncomes/Partials/ExpectedIncomeForm.vue';
import TransactionForm from './Transactions/Partials/TransactionForm.vue';

use([CanvasRenderer, BarChart, PieChart, TooltipComponent, LegendComponent, GridComponent]);

type Summary = { currency: string; balance: string; available_balance: string; scheduled_balance: string; reserves: string; current_invoices: string; open_invoices: string; credit_card_debt: string; financial_position: string; income: string; expenses: string; net: string; planned_income: string; planned_expenses: string; planned_net: string };
type MonthlyTrend = { currency: string; months: { month: string; income: string; expenses: string }[] };
type RecentTransaction = { id: number; description: string; type: string; amount: string; currency: string; date: string; account: string; category: string | null; color: string | null };
type CategoryExpense = { name: string; color: string; total: string; currency: string };
type Attention = { pending_expected_incomes: number; due_events: number; budgets_over_limit: number; items: { key: string; label: string; href: string; tone: string }[] };
type NextEvent = { date: string; description: string; account_name: string | null; currency: string | null; kind: string; type: string; amount: string };

const chartPalette = useChartPalette();
const props = defineProps<{
    reference: { date: string; calculated_at: string; timezone: string; month_start: string; month_end: string; horizon_end: string };
    currency: string;
    financialSummaries: Summary[];
    monthlyTrends: MonthlyTrend[];
    expectedIncomes: ExpectedIncome[];
    accounts: Account[];
    creditCards: NonNullable<Account['credit_card']>[];
    banks: BankOption[];
    recentTransactions: RecentTransaction[];
    nextEvents: NextEvent[];
    categoryExpenses: CategoryExpense[];
    categories: Category[];
    attention: Attention;
}>();
const selectedCurrency = ref(props.currency);
watch(selectedCurrency, (currency) => router.get(route('dashboard'), { currency }, {
    only: ['currency'], preserveScroll: true, preserveState: true, replace: true,
}));
const fullPanelKey = `contapro:painel-completo:${usePage().props.auth.user.id}`;
const fullPanel = ref(localStorage.getItem(fullPanelKey) === '1');
const toggleFullPanel = () => {
    fullPanel.value = !fullPanel.value;
    localStorage.setItem(fullPanelKey, fullPanel.value ? '1' : '0');
};
const compositionOpen = ref(false);
const commitmentsOpen = ref(false);
const modalOpen = ref(false);
const incomeModalOpen = ref(false);
const modalTone = ref<false | 'brand' | 'green' | 'rose'>('rose');
const incomeToReceive = ref<ExpectedIncome | null>(null);
const receiving = ref(false);
const receiptError = ref('');
const isDesktop = ref(false);
const desktopQuery = window.matchMedia('(min-width: 640px)');
isDesktop.value = desktopQuery.matches;
const onDesktopChange = (event: MediaQueryListEvent) => { isDesktop.value = event.matches; };
if (typeof desktopQuery.addEventListener === 'function') desktopQuery.addEventListener('change', onDesktopChange);
else desktopQuery.addListener(onDesktopChange);
const showSecondary = computed(() => isDesktop.value || fullPanel.value);
onUnmounted(() => {
    if (typeof desktopQuery.removeEventListener === 'function') desktopQuery.removeEventListener('change', onDesktopChange);
    else desktopQuery.removeListener(onDesktopChange);
});
const formAccounts = computed(() =>
    props.accounts
        .filter((account) => !account.is_archived)
        .map((account) => ({ id: account.id, name: account.name, currency: account.currency, type: account.type })),
);
const accountTone = (account: Account) => {
    const meta = bankMetaFrom(props.banks, account.bank);
    const color = account.color ?? meta?.color ?? '#1b6ef5';
    return { color, initials: meta?.initials ?? null, isBank: Boolean(meta) };
};
const openCreate = () => {
    modalTone.value = 'rose';
    modalOpen.value = true;
};
const closeModal = () => {
    modalOpen.value = false;
};
const onTypeChange = (type: string) => {
    modalTone.value = type === 'income' ? 'green' : type === 'transfer' ? 'brand' : 'rose';
};
const closeIncomeModal = () => {
    incomeModalOpen.value = false;
};
const reviewIncome = (income: ExpectedIncome) => {
    receiptError.value = '';
    incomeToReceive.value = income;
};
const receiveIncome = () => {
    if (!incomeToReceive.value || receiving.value) return;

    receiving.value = true;
    router.post(route('expected-incomes.receive', incomeToReceive.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => { incomeToReceive.value = null; },
        onError: (errors) => { receiptError.value = Object.values(errors)[0] || 'Não foi possível registrar o recebimento.'; },
        onFinish: () => { receiving.value = false; },
    });
};
const summary = computed(() => props.financialSummaries.find((item) => item.currency === selectedCurrency.value) ?? { currency: selectedCurrency.value, balance: '0', available_balance: '0', scheduled_balance: '0', reserves: '0', current_invoices: '0', open_invoices: '0', credit_card_debt: '0', financial_position: '0', income: '0', expenses: '0', net: '0', planned_income: '0', planned_expenses: '0', planned_net: '0' });
const selectedCategoryExpenses = computed(() => props.categoryExpenses.filter((item) => item.currency === selectedCurrency.value));
const selectedCreditCards = computed(() => props.creditCards.filter((card) => card.currency === selectedCurrency.value));
const selectedAccounts = computed(() => props.accounts.filter((account) => account.currency === selectedCurrency.value && account.type !== 'credit_card' && !account.is_archived));
const balanceAccounts = computed(() => props.accounts.filter(account => account.currency === selectedCurrency.value && ['cash', 'checking', 'savings'].includes(account.type)));
const updatedAt = computed(() => new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: props.reference.timezone }).format(new Date(props.reference.calculated_at)));
const realizedTransactions = (type: 'income' | 'expense') => route('transactions.index', {
    currency: selectedCurrency.value, type, status: 'realized', from: props.reference.month_start, to: props.reference.date,
});
const selectedNextEvents = computed(() => props.nextEvents.filter((event) => event.currency === selectedCurrency.value));
const isIncoming = (event: NextEvent) => event.type === 'income' || event.type === 'transfer_in';

const chartOption = computed(() => ({
    ...chartPalette.value.motion,
    tooltip: { confine: true, backgroundColor: chartPalette.value.surface, textStyle: { color: chartPalette.value.text }, trigger: 'item', valueFormatter: (value: number) => formatMoney(String(value), selectedCurrency.value) },
    series: [{
        type: 'pie',
        radius: ['48%', '72%'],
        center: ['50%', '50%'],
        avoidLabelOverlap: true,
        itemStyle: { borderRadius: 0, borderColor: chartPalette.value.surface, borderWidth: 2 },
        label: { show: false },
        data: selectedCategoryExpenses.value.map((category) => ({
            name: category.name,
            value: Number(category.total),
            itemStyle: { color: category.color },
        })),
    }],
}));
const sortedCategoryExpenses = computed(() => [...selectedCategoryExpenses.value].sort((a, b) => Number(b.total) - Number(a.total)));

const monthCount = computed(() => isDesktop.value ? 6 : 3);
const visibleMonths = computed(() => {
    const trend = props.monthlyTrends.find((item) => item.currency === selectedCurrency.value);
    return trend?.months.slice(-monthCount.value) ?? [];
});
const maxMonthlyValue = computed(() => Math.max(0, ...visibleMonths.value.map((month) => Math.max(Number(month.income), Number(month.expenses)))));
const hasMonthlyData = computed(() => maxMonthlyValue.value > 0);
const monthlyChartOption = computed(() => ({
    ...chartPalette.value.motion,
    tooltip: { confine: true, backgroundColor: chartPalette.value.surface, textStyle: { color: chartPalette.value.text }, trigger: 'axis', valueFormatter: (value: number) => formatMoney(String(value), selectedCurrency.value) },
    legend: { bottom: 0, icon: 'circle', textStyle: { color: chartPalette.value.text } },
    grid: { left: 8, right: 8, top: 24, bottom: 32, containLabel: true },
    xAxis: { type: 'category', data: visibleMonths.value.map((month) => formatMonth(month.month)), axisLabel: { color: chartPalette.value.text }, axisLine: { lineStyle: { color: chartPalette.value.grid } }, axisTick: { show: false } },
    yAxis: { name: selectedCurrency.value, type: 'value', axisLabel: { color: chartPalette.value.text, formatter: (value: number) => (Math.abs(value) >= 1000 ? `${value / 1000}k` : String(value)) }, splitLine: { lineStyle: { color: chartPalette.value.grid } } },
    series: [
        { name: 'Receitas', type: 'bar', barMaxWidth: 14, data: visibleMonths.value.map((month) => Number(month.income)), itemStyle: { color: chartPalette.value.income, borderRadius: [6, 6, 0, 0] } },
        { name: 'Despesas', type: 'bar', barMaxWidth: 14, data: visibleMonths.value.map((month) => Number(month.expenses)), itemStyle: { color: chartPalette.value.expense, borderRadius: [6, 6, 0, 0] } },
    ],
}));

const monthWidth = (value: string) => `${maxMonthlyValue.value > 0 ? (Number(value) / maxMonthlyValue.value) * 100 : 0}%`;

const attentionItems = computed(() => {
    const tones: Record<string, string> = {
        rose: 'text-rose-700 ring-rose-200 hover:bg-rose-50 dark:text-rose-300 dark:ring-rose-900/60 dark:hover:bg-rose-950/40',
        amber: 'text-amber-700 ring-amber-200 hover:bg-amber-50 dark:text-amber-300 dark:ring-amber-900/60 dark:hover:bg-amber-950/40',
        emerald: 'text-emerald-700 ring-emerald-200 hover:bg-emerald-50 dark:text-emerald-300 dark:ring-emerald-900/60 dark:hover:bg-emerald-950/40',
        brand: 'text-brand-700 ring-brand-200 hover:bg-brand-50 dark:text-brand-300 dark:ring-brand-900/60 dark:hover:bg-brand-950/40',
    };

    return props.attention.items.map((item) => ({ ...item, icon: item.tone === 'rose' || item.tone === 'amber' ? CalendarClock : item.tone === 'emerald' ? ArrowDownLeft : Gauge, pill: tones[item.tone] ?? tones.brand }));
});
const hasAttention = computed(() => attentionItems.value.length > 0);
const user = computed(() => (usePage().props.auth?.user as { name: string } | undefined)?.name ?? '');
const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'Bom dia';
    if (h < 18) return 'Boa tarde';
    return 'Boa noite';
});
const currentMonthLabel = computed(() => {
    const month = props.reference.month_start.slice(0, 7);
    return month ? new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${month}-01T12:00:00Z`)) : new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' }).format(new Date());
});
</script>

<template>
  <Head title="Visão geral" />
  <AuthenticatedLayout>
    <div class="cp-dashboard">
      <header class="cp-page-toolbar flex flex-wrap items-center justify-between gap-4">
        <div>
          <p class="text-sm font-semibold text-brand-700 dark:text-brand-300">{{ greeting }}, {{ user?.split(' ')[0] }}</p>
          <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">Visão geral</h1>
          <p class="mt-2 text-sm text-stone-600 dark:text-slate-400"><span class="font-medium">{{ currentMonthLabel }}</span> · {{ selectedCurrency }} · Atualizado em {{ updatedAt }} ({{ reference.timezone }})</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <div class="flex rounded-lg border border-stone-200 bg-white p-1 dark:border-slate-700 dark:bg-slate-900" role="group" aria-label="Moeda dos indicadores">
            <button v-for="item in financialSummaries" :key="item.currency" type="button" :aria-pressed="selectedCurrency === item.currency" class="min-h-11 rounded-md px-2 text-xs font-semibold transition sm:px-3" :class="selectedCurrency === item.currency ? 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' : 'text-stone-600 dark:text-slate-400'" @click="selectedCurrency = item.currency">{{ item.currency }}</button>
          </div>
          <button type="button" class="cp-button" @click="openCreate"><Plus :size="18" aria-hidden="true" />Novo lançamento</button>
          <Link :href="route('savings-pots.index')" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-stone-200 bg-white px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50 sm:order-first sm:w-auto dark:border-slate-700 dark:bg-slate-900 dark:text-brand-300 dark:hover:bg-slate-800"><PiggyBank :size="18" aria-hidden="true" />Conferir caixinhas</Link>
        </div>
      </header>

      <EmptyState v-if="!accounts.length" class="mt-6" title="Comece pelas suas contas" description="Cadastre onde seu dinheiro está para acompanhar saldos e compromissos."><template #action><Link :href="route('accounts.create')" class="cp-button">Cadastrar conta</Link></template></EmptyState>

      <section aria-label="Resumo financeiro do mês" class="cp-overview mt-6 grid gap-4">
        <StatCard class="cp-balance-highlight" compact label="Saldo disponível" :value="formatMoney(summary.available_balance, selectedCurrency)" :icon="Landmark" tone="brand">
          <template #footer>
            <p class="mt-3">Projeção em 30 dias</p>
            <p class="financial-value mt-1 text-lg font-semibold">{{ formatMoney(summary.scheduled_balance, selectedCurrency) }}</p>
          </template>
          <template #action><button type="button" class="mt-2 inline-flex min-h-11 items-center text-xs font-semibold text-brand-700 dark:text-brand-300" @click="compositionOpen = true">Entenda este valor</button></template>
        </StatCard>
        <div class="cp-ledger">
          <StatCard compact label="Receitas do mês" :value="formatMoney(summary.income, selectedCurrency)" :icon="ArrowDownLeft" tone="positive">
            <template #footer>Realizadas até {{ formatDate(reference.date) }}.</template>
            <template #action><Link :href="realizedTransactions('income')" class="mt-2 inline-flex min-h-11 items-center text-xs font-semibold text-brand-700 dark:text-brand-300">Ver receitas</Link></template>
          </StatCard>
          <StatCard compact label="Despesas do mês" :value="formatMoney(summary.expenses, selectedCurrency)" :icon="ArrowUpRight" tone="negative">
            <template #footer>Realizadas · compras no cartão incluídas.</template>
            <template #action><Link :href="realizedTransactions('expense')" class="mt-2 inline-flex min-h-11 items-center text-xs font-semibold text-brand-700 dark:text-brand-300">Ver despesas</Link></template>
          </StatCard>
          <StatCard compact label="Faturas pendentes" :value="formatMoney(summary.open_invoices, selectedCurrency)" :icon="CalendarClock" tone="negative">
            <template #footer>Vencidas, fechadas e em formação.</template>
            <template #action><button type="button" class="mt-2 inline-flex min-h-11 items-center text-xs font-semibold text-brand-700 dark:text-brand-300" @click="commitmentsOpen = true">Conferir faturas</button></template>
          </StatCard>
        </div>
      </section>

      <section v-if="hasAttention" aria-labelledby="attention-heading" class="mt-5 rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-900/50 dark:bg-amber-950/30">
        <div class="flex items-center gap-2"><BellRing :size="17" class="text-amber-700 dark:text-amber-400" aria-hidden="true" /><h2 id="attention-heading" class="text-sm font-semibold text-amber-950 dark:text-amber-200">Precisa da sua atenção</h2></div>
        <div class="mt-3 flex flex-wrap gap-2">
          <Link v-for="item in attentionItems" :key="item.key" :href="item.href" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-semibold ring-1 transition dark:bg-slate-900" :class="item.pill"><component :is="item.icon" :size="15" aria-hidden="true" /><span>{{ item.label }}</span></Link>
        </div>
      </section>

      <DashboardPanels>
        <template #activity>
          <section aria-label="Fluxo de caixa e próximos lançamentos" class="mt-5 grid items-stretch gap-5 xl:grid-cols-2">
            <article v-if="showSecondary" class="cp-chart-panel cp-dashboard-widget min-w-0 rounded-xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
              <header class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-semibold leading-7 tracking-tight">Evolução mensal</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Últimos {{ monthCount }} meses · {{ selectedCurrency }}</p></div><Link :href="route('reports.index', { currency: selectedCurrency })" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-50 dark:hover:bg-brand-950/40">Ver relatório</Link></header>
              <div v-if="hasMonthlyData && isDesktop" class="mt-4 h-72 min-w-0"><VChart aria-label="Comparação de receitas e despesas dos últimos seis meses" :option="monthlyChartOption" autoresize style="width: 100%; height: 100%;" /></div>
              <div v-else-if="hasMonthlyData" class="mt-4 space-y-3">
                <div v-for="month in visibleMonths" :key="month.month" class="rounded-2xl bg-stone-50 px-3 py-2.5 dark:bg-slate-950">
                  <p class="mb-2 text-xs font-bold uppercase tracking-wider text-stone-600 dark:text-slate-400">{{ formatMonth(month.month) }}</p>
                  <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                      <span class="w-16 shrink-0 text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300 ">Receita</span>
                      <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-emerald-100 dark:bg-emerald-950/60"><div class="h-full rounded-full bg-emerald-500" :style="{ width: monthWidth(month.income) }" /></div>
                      <span class="shrink-0 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">{{ formatMoney(month.income, selectedCurrency) }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                      <span class="w-16 shrink-0 text-[10px] font-bold uppercase tracking-wide text-rose-700 dark:text-rose-300 ">Despesa</span>
                      <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-rose-100 dark:bg-rose-950/60"><div class="h-full rounded-full bg-rose-500" :style="{ width: monthWidth(month.expenses) }" /></div>
                      <span class="shrink-0 text-[11px] font-semibold text-rose-700 dark:text-rose-400">{{ formatMoney(month.expenses, selectedCurrency) }}</span>
                    </div>
                  </div>
                </div>
              </div>
              <div v-else class="grid h-48 place-items-center text-center text-sm text-stone-600 dark:text-slate-400 sm:h-72">Sem lançamentos nos últimos {{ monthCount }} meses</div>
              <details v-if="hasMonthlyData && isDesktop" class="mt-4"><summary class="cursor-pointer text-xs font-semibold text-brand-700 dark:text-brand-300">Ver valores mês a mês</summary><CashFlowValues :months="visibleMonths" :currency="selectedCurrency" /></details>
            </article>
            <article class="cp-chart-panel cp-dashboard-widget min-w-0 rounded-xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
              <header class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-4 py-4 sm:px-5 dark:border-slate-800"><div><h2 class="text-lg font-semibold leading-7 tracking-tight">Próximos lançamentos</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Próximos 45 dias · {{ selectedCurrency }}</p></div><Link :href="route('agenda.index')" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-50 dark:hover:bg-brand-950/40">Ver agenda</Link></header>
              <div v-if="selectedNextEvents.length">
                <div v-for="(event, index) in selectedNextEvents" :key="`${event.kind}-${event.date}-${event.description}-${index}`" class="grid grid-cols-[2.25rem_minmax(0,1fr)] items-center gap-x-3 gap-y-1 border-b border-stone-100 px-4 py-3.5 sm:grid-cols-[2.25rem_minmax(0,1fr)_auto] last:border-0 sm:px-5 sm:py-4 dark:border-slate-800">
                  <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl" :class="event.type === 'income' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ['transfer', 'transfer_in', 'transfer_out'].includes(event.type) ? 'bg-brand-100 text-brand-700 dark:bg-brand-950/60 dark:text-brand-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'"><ArrowDownLeft v-if="event.type === 'income'" :size="17" /><ArrowLeftRight v-else-if="['transfer', 'transfer_in', 'transfer_out'].includes(event.type)" :size="17" /><ArrowUpRight v-else :size="17" /></span>
                  <div class="min-w-0 flex-1"><p class="break-words text-sm font-semibold leading-6">{{ event.description }}</p><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">{{ formatDate(event.date) }} · {{ event.account_name }} · {{ event.kind === 'expected_income' ? 'receita futura' : event.kind === 'installment' ? 'parcela' : event.kind === 'transaction' ? 'lançamento futuro' : 'recorrência' }}</p></div>
                  <p class="financial-value col-start-2 text-sm font-semibold sm:col-start-3 sm:row-start-1 sm:max-w-40 sm:text-right" :class="event.type === 'income' ? 'text-emerald-700 dark:text-emerald-400' : ['transfer', 'transfer_in', 'transfer_out'].includes(event.type) ? 'text-brand-700 dark:text-brand-300' : 'text-rose-700 dark:text-rose-300'"><span class="sr-only">{{ isIncoming(event) ? 'Entrada' : 'Saída' }}</span><span aria-hidden="true">{{ isIncoming(event) ? '+' : '−' }}</span>{{ formatMoney(event.amount, selectedCurrency) }}</p>
                </div>
              </div>
              <p v-else class="px-6 py-14 text-center text-sm text-stone-600 dark:text-slate-400">Nenhum lançamento em {{ selectedCurrency }} nos próximos 45 dias.</p>
            </article>
          </section>
        </template>
        <template #details>
          <section aria-label="Detalhes do mês" class="mt-6 grid items-stretch gap-5 xl:grid-cols-2">
            <article class="cp-chart-panel cp-dashboard-widget min-w-0 rounded-xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
              <header class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-4 py-4 sm:px-5 dark:border-slate-800"><div><h2 class="text-lg font-semibold leading-7 tracking-tight">Movimentações recentes</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Todas as moedas</p></div><Link :href="route('transactions.index')" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-50 dark:hover:bg-brand-950/40">Ver todas</Link></header>
              <div v-if="recentTransactions.length">
                <div v-for="transaction in recentTransactions" :key="transaction.id" class="grid grid-cols-[2.25rem_minmax(0,1fr)] items-center gap-x-3 gap-y-1 border-b border-stone-100 px-4 py-3.5 sm:grid-cols-[2.25rem_minmax(0,1fr)_auto] transition last:border-0 hover:bg-stone-50/80 sm:px-5 sm:py-4 dark:border-slate-800 dark:hover:bg-slate-800/40">
                  <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl ring-1 ring-black/5" :class="transaction.type === 'income' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : transaction.type === 'transfer_out' ? 'bg-brand-100 text-brand-700 dark:bg-brand-950/60 dark:text-brand-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'"><ArrowDownLeft v-if="transaction.type === 'income'" :size="17" /><ArrowLeftRight v-else-if="transaction.type === 'transfer_out'" :size="17" /><ArrowUpRight v-else :size="17" /></span>
                  <div class="min-w-0 flex-1"><p class="break-words text-sm font-semibold leading-6">{{ transaction.description }}</p><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">{{ transaction.account }} · {{ formatDate(transaction.date) }}</p></div>
                  <p class="financial-value col-start-2 text-sm font-semibold sm:col-start-3 sm:row-start-1 sm:max-w-40 sm:text-right" :class="transaction.type === 'income' ? 'text-emerald-700 dark:text-emerald-400' : transaction.type === 'transfer_out' ? 'text-brand-700 dark:text-brand-300' : 'text-rose-700 dark:text-rose-300'">{{ transaction.type === 'income' ? '+' : transaction.type === 'expense' ? '-' : '' }}{{ formatMoney(transaction.amount, transaction.currency) }}</p>
                </div>
              </div>
              <div v-else class="px-6 py-14 text-center text-sm text-stone-600 dark:text-slate-400">Seus primeiros lançamentos aparecerão aqui</div>
            </article>
            <article v-if="showSecondary" class="cp-chart-panel cp-dashboard-widget min-w-0 rounded-xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
              <header><h2 class="text-lg font-semibold leading-7 tracking-tight">Despesas por categoria</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Distribuição no mês atual</p></header>
              <div v-if="sortedCategoryExpenses.length" class="mt-3">
                <div class="h-48 sm:h-56"><VChart aria-label="Despesas por categoria. Valores na lista abaixo." :option="chartOption" autoresize style="width: 100%; height: 100%;" /></div>
                <ul class="mt-3 space-y-2.5 border-t border-stone-100 pt-3 dark:border-slate-800">
                  <li v-for="category in sortedCategoryExpenses.slice(0, 5)" :key="category.name" class="flex items-center gap-2.5">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: category.color }" />
                    <span class="min-w-0 flex-1 truncate text-sm text-stone-600 dark:text-slate-300">{{ category.name }}</span>
                    <span class="financial-value col-start-2 text-sm font-semibold sm:col-start-3 sm:row-start-1 sm:max-w-40 sm:text-right">{{ formatMoney(category.total, selectedCurrency) }}</span><span class="w-10 shrink-0 text-right text-xs text-stone-600 dark:text-slate-400">{{ Number(summary.expenses) > 0 ? Math.round(Number(category.total) / Number(summary.expenses) * 100) : 0 }}%</span>
                  </li>
                </ul>
                <Link :href="route('reports.index', { currency: selectedCurrency })" class="mt-3 inline-flex text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-700">Ver todas</Link>
              </div>
              <div v-else class="grid h-48 place-items-center text-center text-sm text-stone-600 dark:text-slate-400 sm:h-56">Categorize despesas para visualizar a distribuição</div>
            </article>
          </section>
        </template>
        <template #accounts>
          <section v-if="showSecondary" class="cp-chart-panel cp-dashboard-widget mt-6 rounded-xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <header class="mb-4 flex items-center justify-between"><div><h2 class="text-lg font-semibold leading-7 tracking-tight">Contas</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Saldos atualizados por movimentação</p></div><Link :href="route('accounts.index')" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-50 dark:hover:bg-brand-950/40">Gerenciar</Link></header>
            <div v-if="selectedAccounts.length" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
              <div v-for="account in selectedAccounts" :key="account.id" class="min-w-0 rounded-2xl bg-stone-50 p-4 transition hover:bg-stone-100 dark:bg-slate-950">
                <div class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-2">
                  <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-white" :style="accountTone(account).isBank ? { backgroundColor: accountTone(account).color } : { backgroundColor: accountTone(account).color + '22', color: accountTone(account).color }"><span v-if="accountTone(account).isBank" class="text-sm font-extrabold">{{ accountTone(account).initials }}</span><Landmark v-else :size="18" /></span>
                  <div class="min-w-0 flex-1">
                    <p class="break-words text-sm font-semibold leading-6">{{ account.name }}</p>
                    <p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400"><span class="mr-1.5 inline-block h-1.5 w-1.5 rounded-full bg-brand-500 align-middle" />{{ account.currency }}</p>
                  </div>
                  <p class="financial-value col-span-2 text-base font-bold">{{ formatMoney(account.balance ?? account.initial_balance, account.currency) }}</p>
                </div>
                <div v-if="account.credit_card?.has_limit" class="mt-3">
                  <div class="mb-1 flex items-center justify-between text-[11px] text-stone-600 dark:text-slate-400">
                    <span>Limite utilizado</span>
                    <span :class="account.credit_card.over_limit ? 'font-bold text-rose-700 dark:text-rose-300 ' : ''">{{ account.credit_card.utilization }}%</span>
                  </div>
                  <div class="h-2 w-full overflow-hidden rounded-full bg-stone-200 dark:bg-slate-700">
                    <div class="h-full rounded-full transition-all duration-300" :class="account.credit_card.over_limit ? 'bg-rose-500' : account.credit_card.utilization && account.credit_card.utilization > 75 ? 'bg-amber-400' : 'bg-brand-500'" :style="{ width: Math.min(account.credit_card.utilization ?? 0, 100) + '%' }" />
                  </div>
                  <div class="mt-1.5 flex items-center justify-between text-[11px] text-stone-600 dark:text-slate-400">
                    <span>Fatura: {{ formatMoney(account.credit_card.current_invoice, account.currency) }}</span>
                    <span>Disponível: {{ formatMoney(account.credit_card.available ?? '0', account.currency) }}</span>
                  </div>
                </div>
              </div>
            </div>
            <p v-else class="py-8 text-center text-sm text-stone-600 dark:text-slate-400">Cadastre uma conta para iniciar seu painel</p>
          </section>
        </template>
        <template #commitments>
          <section v-if="showSecondary" class="mt-6 grid items-stretch gap-5 xl:grid-cols-2">
            <article class="cp-chart-panel cp-dashboard-widget min-w-0 rounded-xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
              <header class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-semibold leading-7 tracking-tight">Cartões de crédito</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Fatura, vencimento e limite disponível</p></div><Link :href="route('accounts.index')" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-50 dark:hover:bg-brand-950/40">Gerenciar</Link></header>
              <div v-if="selectedCreditCards.length" class="mt-4 grid gap-3 md:grid-cols-2">
                <article v-for="card in selectedCreditCards" :key="card.id" class="rounded-2xl bg-stone-50 p-4 dark:bg-slate-950">
                  <div class="flex items-start justify-between gap-3"><div><p class="text-sm font-bold">{{ card.name }}</p><p class="mt-1 text-xs text-stone-600 dark:text-slate-400">Vence em {{ formatDate(card.suggested_due ?? card.next_due) }}</p></div><span class="rounded-full bg-white px-2 py-1 text-[10px] font-bold uppercase text-stone-600 dark:text-slate-400 dark:bg-slate-900">{{ card.status === 'overdue' ? 'Atrasada' : card.status === 'due_soon' ? 'Vence em breve' : card.status === 'closing_soon' ? 'Fecha em breve' : card.status === 'closed' ? 'Fechada a vencer' : 'Em aberto' }}</span></div>
                  <div class="mt-3 grid grid-cols-2 gap-2 text-xs"><div><p class="text-stone-600 dark:text-slate-400">Fatura para pagar</p><p class="font-bold text-rose-700 dark:text-rose-300">{{ formatMoney(card.suggested_payment, selectedCurrency) }}</p></div><div><p class="text-stone-600 dark:text-slate-400">Próximas</p><p class="font-bold">{{ formatMoney(card.future_invoices, selectedCurrency) }}</p></div><div v-if="Number(card.overdue_balance) > 0"><p class="text-stone-600 dark:text-slate-400">Vencido</p><p class="font-bold text-rose-700 dark:text-rose-300">{{ formatMoney(card.overdue_balance, selectedCurrency) }}</p></div><div><p class="text-stone-600 dark:text-slate-400">Disponível</p><p class="font-bold text-emerald-700 dark:text-emerald-300">{{ card.has_limit ? formatMoney(card.available ?? '0', selectedCurrency) : 'Não informado' }}</p></div></div>
                  <div v-if="card.has_limit" class="mt-3 h-2 overflow-hidden rounded-full bg-stone-200 dark:bg-slate-800"><div class="h-full rounded-full bg-brand-500" :style="{ width: Math.min(card.utilization ?? 0, 100) + '%' }" /></div>
                  <p v-if="card.has_limit" class="mt-2 text-xs text-stone-600 dark:text-slate-400">{{ card.utilization }}% utilizado · limite {{ formatMoney(card.credit_limit ?? '0', selectedCurrency) }}</p>
                  <p class="mt-2 text-xs text-stone-600 dark:text-slate-400">Fecha em {{ formatDate(card.next_closing) }}</p>
                  <Link :href="route('accounts.show', card.id)" class="mt-3 inline-flex text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-700">Ver cartão</Link>
                </article>
              </div>
              <EmptyState v-else class="mt-4" title="Nenhum cartão nesta moeda" description="Cadastre um cartão para acompanhar faturas e compromissos."><template #action><Link :href="route('accounts.index', { create: 1 })" class="cp-button">Cadastrar cartão</Link></template></EmptyState>
            </article>
            <article class="cp-dashboard-widget flex min-w-0 flex-col rounded-2xl border border-stone-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
              <header class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-semibold leading-7 tracking-tight">Receitas futuras</h2><p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Todas as moedas</p></div><Link :href="route('expected-incomes.index')" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 transition hover:bg-brand-50 dark:hover:bg-brand-950/40">Ver todas</Link></header>
              <div v-if="expectedIncomes.length" class="mt-3 flex-1">
                <div v-for="income in expectedIncomes" :key="income.id" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 border-b border-stone-100 py-3 last:border-0 dark:border-slate-800">
                  <div class="min-w-0">
                    <p class="break-words text-sm font-semibold">{{ income.description }}</p>
                    <p class="mt-1 break-words text-sm text-stone-600 dark:text-slate-400">{{ income.account_name || 'Conta indisponível' }} · {{ formatDate(income.expected_date) }}</p>
                  </div>
                  <p class="financial-value text-right text-sm font-bold text-emerald-700 dark:text-emerald-400">{{ formatMoney(income.amount, income.currency) }}</p>
                  <button type="button" class="col-span-2 inline-flex min-h-11 items-center gap-2 justify-self-end text-sm font-semibold text-brand-700 dark:text-brand-300" :aria-label="`Revisar recebimento de ${income.description}`" @click="reviewIncome(income)">
                    <CheckCircle2 :size="16" aria-hidden="true" />Revisar recebimento
                  </button>
                </div>
              </div>
              <p v-else class="py-8 text-center text-sm text-stone-600 dark:text-slate-400">Nenhuma receita prevista.</p>
              <button type="button" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 sm:w-auto" @click="incomeModalOpen = true"><Plus :size="17" />Nova receita futura</button>
            </article>
          </section>
        </template>
        <template #wealth>
          <WealthScenario v-if="showSecondary" :key="selectedCurrency" :position="summary.financial_position" :currency="selectedCurrency" />
        </template>
      </DashboardPanels>

      <button v-if="!isDesktop" type="button" class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-stone-200 bg-white text-sm font-semibold text-brand-700 dark:border-slate-700 dark:bg-slate-900 dark:text-brand-300" :aria-expanded="fullPanel" @click="toggleFullPanel">{{ fullPanel ? 'Mostrar só o essencial' : 'Ver painel completo' }}</button>

      <details v-if="showSecondary" class="cp-card mt-6">
        <summary class="cursor-pointer rounded-xl px-5 py-5 text-sm font-semibold focus-visible:outline-brand-600">Reservas, posição financeira e projeções <span class="ml-2 text-xs font-normal text-stone-600 dark:text-slate-400">Ver resumo complementar</span></summary>
        <div class="border-t border-stone-100 p-5 dark:border-slate-800">
          <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <div class="min-w-0"><p class="text-xs text-stone-600 dark:text-slate-400">Aplicações e reservas</p><p class="financial-value mt-2 text-xl font-semibold">{{ formatMoney(summary.reserves, selectedCurrency) }}</p><p class="mt-2 text-xs leading-5 text-stone-600 dark:text-slate-400">Somente contas financeiras de aplicação/reserva. Metas não separam esse dinheiro automaticamente.</p><Link :href="route('accounts.index')" class="mt-2 inline-flex min-h-11 items-center text-xs font-semibold text-brand-700 dark:text-brand-300">Conferir contas</Link></div>
            <div class="min-w-0"><p class="text-xs text-stone-600 dark:text-slate-400">Posição financeira</p><p class="financial-value mt-2 text-xl font-semibold">{{ formatMoney(summary.financial_position, selectedCurrency) }}</p><p class="mt-2 text-xs leading-5 text-stone-600 dark:text-slate-400">Saldo disponível + aplicações e reservas − dívida total dos cartões, incluindo ciclos futuros.</p></div>
            <div class="min-w-0"><p class="text-xs text-stone-600 dark:text-slate-400">Saldo previsto em 30 dias</p><p class="financial-value mt-2 text-xl font-semibold">{{ formatMoney(summary.scheduled_balance, selectedCurrency) }}</p><p class="mt-2 text-xs leading-5 text-stone-600 dark:text-slate-400">Estimativa até {{ formatDate(reference.horizon_end) }} com os movimentos cadastrados.</p><Link :href="route('agenda.index')" class="mt-2 inline-flex min-h-11 items-center text-xs font-semibold text-brand-700 dark:text-brand-300">Conferir agenda e premissas</Link></div>
            <div class="min-w-0"><p class="text-xs text-stone-600 dark:text-slate-400">Receitas previstas até {{ formatDate(reference.month_end) }}</p><p class="financial-value mt-2 text-xl font-semibold">{{ formatMoney(summary.planned_income, selectedCurrency) }}</p><p class="mt-2 text-xs leading-5 text-stone-600 dark:text-slate-400">Lançamentos futuros e receitas a confirmar no restante do mês.</p></div>
            <div class="min-w-0"><p class="text-xs text-stone-600 dark:text-slate-400">Despesas futuras até {{ formatDate(reference.month_end) }}</p><p class="financial-value mt-2 text-xl font-semibold">{{ formatMoney(summary.planned_expenses, selectedCurrency) }}</p><p class="mt-2 text-xs leading-5 text-stone-600 dark:text-slate-400">Não inclui recorrências e parcelas ainda não lançadas. Consulte a agenda.</p></div>
          </div>
          <p class="mt-5 rounded-lg bg-amber-50 p-4 text-xs leading-5 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">O saldo previsto não representa dinheiro livre para guardar: pagamentos de cartão ainda não agendados não são descontados automaticamente. Confira também as faturas pendentes.</p>
          <details class="mt-4"><summary class="cursor-pointer py-2 text-xs font-semibold text-brand-700 dark:text-brand-300">Entenda os indicadores do mês</summary><p class="mt-2 text-xs leading-5 text-stone-600 dark:text-slate-400">Receitas e despesas consideram {{ formatDate(reference.month_start) }} a {{ formatDate(reference.date) }}, com transferências excluídas. As despesas incluem compras no cartão. O gráfico mostra o histórico mensal, e os próximos lançamentos são previsões cadastradas, sem confirmar pagamento.</p></details>
        </div>
      </details>

      <Modal :show="compositionOpen" title="Composição do saldo em contas" @close="compositionOpen = false">
        <p class="px-5 pt-5 text-sm leading-6 text-stone-600 dark:text-slate-400">Dinheiro, conta corrente e poupança até {{ formatDate(reference.date) }}. Compromissos ainda não descontados; aplicações e reservas aparecem no resumo complementar.</p>
        <BalanceComposition :accounts="balanceAccounts" :as-of="reference.date" :currency="selectedCurrency" />
      </Modal>
      <Modal :show="commitmentsOpen" title="Composição das faturas pendentes" @close="commitmentsOpen = false">
        <div class="p-5 sm:p-6">
          <p class="text-sm text-stone-600 dark:text-slate-400">Posição em {{ formatDate(reference.date) }} · {{ selectedCurrency }}. A soma de vencidas, fechadas e em formação compõe o indicador.</p>
          <ul class="mt-4 divide-y divide-stone-200 dark:divide-slate-700">
            <li v-for="card in selectedCreditCards" :key="card.id" class="py-4">
              <h3 class="font-semibold">{{ card.name }}</h3>
              <dl class="mt-3 space-y-2 text-sm">
                <div class="flex flex-wrap justify-between gap-2"><dt>Vencidas</dt><dd>{{ formatMoney(card.overdue_balance, selectedCurrency) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2"><dt>Fechadas a vencer</dt><dd>{{ formatMoney(card.closed_balance, selectedCurrency) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2"><dt>Em formação</dt><dd>{{ formatMoney(card.current_invoice, selectedCurrency) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2 border-t border-stone-200 pt-2 dark:border-slate-700"><dt>Outros ciclos futuros · fora do indicador</dt><dd>{{ formatMoney(card.future_invoices, selectedCurrency) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2 font-semibold"><dt>Dívida total, incluindo futuros</dt><dd>{{ formatMoney(card.total_debt, selectedCurrency) }}</dd></div>
              </dl>
              <Link :href="route('accounts.show', card.id)" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 underline dark:text-brand-300">Ver faturas de {{ card.name }}</Link>
            </li>
          </ul>
          <p v-if="!selectedCreditCards.length" class="py-6 text-sm text-stone-600 dark:text-slate-400">Nenhum cartão nesta moeda.</p>
        </div>
      </Modal>
      <Modal :show="modalOpen" max-width="2xl" :gradient="modalTone" title="Novo lançamento" @close="closeModal">
        <TransactionForm v-if="modalOpen" :accounts="formAccounts" :categories="categories" from-dashboard embedded @cancel="closeModal" @saved="closeModal" @type-change="onTypeChange" />
      </Modal>

      <Modal :show="!!incomeToReceive" max-width="md" title="Confirmar recebimento" :closeable="!receiving" @close="incomeToReceive = null">
        <div v-if="incomeToReceive" class="space-y-4 p-5 text-sm">
          <div>
            <p class="break-words font-semibold">{{ incomeToReceive.description }}</p>
            <p class="financial-value mt-1 text-2xl font-bold">{{ formatMoney(incomeToReceive.amount, incomeToReceive.currency) }}</p>
          </div>
          <p class="break-words">Conta de destino · <strong>{{ incomeToReceive.account_name || 'Conta indisponível' }}</strong></p>
          <p>Previsão original · {{ formatDate(incomeToReceive.expected_date) }}</p>
          <p>Confirme apenas se o dinheiro já entrou. O lançamento será registrado com a data de hoje.</p>
          <p v-if="receiptError" role="alert" class="text-rose-700 dark:text-rose-300">{{ receiptError }}</p>
          <div class="flex flex-wrap justify-end gap-3">
            <button type="button" class="min-h-11 px-3 font-semibold" :disabled="receiving" @click="incomeToReceive = null">Cancelar</button>
            <button type="button" class="cp-button" :disabled="receiving || !incomeToReceive.account_name" @click="receiveIncome">
              {{ receiving ? 'Registrando…' : 'Registrar recebimento' }}
            </button>
          </div>
        </div>
      </Modal>

      <Modal :show="incomeModalOpen" max-width="2xl" title="Nova receita futura" @close="closeIncomeModal">
        <ExpectedIncomeForm v-if="incomeModalOpen" :accounts="accounts" :categories="categories" embedded @cancel="closeIncomeModal" />
      </Modal>
    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.cp-overview :deep(.cp-balance-highlight) { background: var(--cp-hero); border-color: var(--color-secondary); color: white; }
.cp-overview :deep(.cp-balance-highlight .financial-value) { color: white; }
.cp-overview :deep(.cp-balance-highlight p), .cp-overview :deep(.cp-balance-highlight .text-slate-600) { color: #cfdaed; }
.cp-overview :deep(.cp-balance-highlight button), .cp-overview :deep(.cp-balance-highlight svg) { color: #6ce5cf; }
.cp-dashboard :deep(h2) { line-height: 1.5; }
@media (max-width: 639px) {
  .cp-page-toolbar > div:last-child { width: 100%; gap: 0.5rem; }
  .cp-page-toolbar .cp-button { flex: 1; padding-inline: 0.75rem; white-space: nowrap; }
}
</style>
