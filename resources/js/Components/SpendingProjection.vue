<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { decimalMoney, moneyUnits, simulateForecast, type FinancialForecast } from '@/lib/projections';
import { TrendingUp } from '@lucide/vue';

const props = defineProps<{ forecast: FinancialForecast }>();
const emit = defineEmits<{ history: [months: number] }>();
const income = ref('');
const expenses = ref('');
const reduction = ref('');
const horizon = ref(6);
watch(() => props.forecast, () => {
    income.value = props.forecast.history_count ? props.forecast.average_income : '';
    expenses.value = props.forecast.history_count ? props.forecast.average_expenses : '';
    reduction.value = '';
}, { immediate: true });

const scenario = computed(() => simulateForecast(props.forecast, horizon.value, income.value, expenses.value, reduction.value));
const final = computed(() => scenario.value.at(-1)!);
const difference = computed(() => final.value.balance - moneyUnits(final.value.month.balance));
const savings = computed(() => scenario.value.reduce((sum, row) => sum + row.savings, 0n));
const recovery = computed(() => {
    let previous = moneyUnits(props.forecast.opening_balance);
    for (const row of scenario.value) {
        if (previous < 0n && row.balance >= 0n) return row.month.month;
        previous = row.balance;
    }
    return null;
});
const money = (value: string | bigint) => formatMoney(typeof value === 'bigint' ? decimalMoney(value) : value, props.forecast.currency);
const bounds = computed(() => {
    const values = [0, Number(props.forecast.opening_balance), ...scenario.value.flatMap(row => [Number(row.month.balance), Number(decimalMoney(row.balance))])];
    return { min: Math.min(...values), span: Math.max(1, Math.max(...values) - Math.min(...values)) };
});
const y = (value: number) => 140 - (value - bounds.value.min) / bounds.value.span * 120;
const line = (simulated: boolean) => [
    `12,${y(Number(props.forecast.opening_balance))}`,
    ...scenario.value.map((row, index) => `${12 + (index + 1) * 376 / scenario.value.length},${y(Number(simulated ? decimalMoney(row.balance) : row.month.balance))}`),
].join(' ');
const entered = (event: Event) => (event.target as HTMLInputElement).value;
const control = 'mt-1 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm dark:border-slate-700 dark:bg-slate-900';
</script>

<template>
  <section class="mt-6 scroll-mt-20 rounded-2xl border border-brand-200 bg-white p-5 sm:p-6 dark:border-brand-900 dark:bg-slate-900" aria-labelledby="projection-title">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="projection-title" class="flex items-center gap-2 text-lg font-bold"><TrendingUp :size="20" /> Olhe para a frente</h2>
      <Link :href="route('trends.index', { currency: forecast.currency, forecast_history: forecast.history_window })" class="text-sm font-semibold text-brand-700 dark:text-brand-300">Ver tendências</Link>
    </div>
    <div class="mt-4 grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
      <div>
        <p class="text-sm text-stone-600 dark:text-slate-400">Saldo disponível em {{ formatDate(forecast.as_of) }} · <strong>{{ money(forecast.opening_balance) }}</strong></p>
        <dl class="mt-4 grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-3">
          <div><dt class="text-xs text-stone-600 dark:text-slate-400">Ritmo atual</dt><dd class="financial-value mt-1 text-xl font-bold" :class="Number(final.month.balance) < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'">{{ money(final.month.balance) }}</dd></div>
          <div><dt class="text-xs text-stone-600 dark:text-slate-400">Cenário simulado</dt><dd class="financial-value mt-1 text-xl font-bold" :class="final.balance < 0n ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'">{{ money(final.balance) }}</dd></div>
          <div><dt class="text-xs text-stone-600 dark:text-slate-400">Diferença no saldo final</dt><dd class="financial-value font-semibold">{{ money(difference) }}</dd></div>
          <div><dt class="text-xs text-stone-600 dark:text-slate-400">Economia em despesas</dt><dd class="financial-value font-semibold">{{ money(savings) }}</dd></div>
        </dl>
        <svg class="mt-3 h-36 w-full" viewBox="0 0 400 155" role="img" aria-label="Evolução mensal do saldo. Os valores dos dois cenários estão na tabela abaixo.">
          <line x1="12" :y1="y(0)" x2="388" :y2="y(0)" stroke="currentColor" class="text-stone-200 dark:text-slate-700" />
          <polyline :points="line(true)" fill="none" stroke="currentColor" stroke-width="3" class="text-brand-600 dark:text-brand-400" />
          <polyline :points="line(false)" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="6 5" class="text-slate-500 dark:text-slate-400" />
        </svg>
        <p class="text-xs text-stone-600 dark:text-slate-400">Tracejado · Ritmo atual <span class="ml-3 text-brand-700 dark:text-brand-300">Contínuo · Simulação</span></p>
        <p class="mt-2 text-sm">Resultado simulado em {{ formatMonth(final.month.month) }} · <strong>{{ money(final.income - final.expenses) }}</strong></p>
        <p v-if="recovery" class="mt-1 text-sm">Saldo volta a zero ou fica positivo em <strong>{{ formatMonth(recovery) }}</strong>.</p>
      </div>
      <div class="rounded-xl bg-stone-50 p-4 dark:bg-slate-950">
        <div class="grid gap-3 sm:grid-cols-2">
          <label class="text-xs font-semibold">Receita mensal<input :value="income" inputmode="decimal" type="number" min="0" step="0.0001" :class="control" @input="income = entered($event)" /></label>
          <label class="text-xs font-semibold">Despesa mensal<input :value="expenses" inputmode="decimal" type="number" min="0" step="0.0001" :class="control" @input="expenses = entered($event)" /></label>
          <label class="text-xs font-semibold">Redução mensal de gastos<input :value="reduction" inputmode="decimal" type="number" min="0" step="0.01" placeholder="0,00" :class="control" @input="reduction = entered($event)" /></label>
          <label class="text-xs font-semibold">Horizonte<select v-model.number="horizon" :class="control"><option v-for="value in [3, 6, 9, 12, 24]" :key="value" :value="value">{{ value }} meses</option></select></label>
          <label class="text-xs font-semibold">Histórico<select :value="forecast.history_window" :class="control" @change="emit('history', Number(($event.target as HTMLSelectElement).value))"><option v-for="value in [3, 6, 12]" :key="value" :value="value">{{ value }} meses</option></select></label>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-stone-600 dark:text-slate-400">{{ forecast.history_start ? `Base de ${forecast.history_count} meses completos · ${formatDate(forecast.history_start)} a ${formatDate(forecast.history_end)}.` : 'Sem histórico completo. Informe valores para simular além dos compromissos conhecidos.' }} Os ajustes entram a partir do próximo mês e incidem sobre as estimativas. O saldo inicial e os compromissos cadastrados são compartilhados pelos dois cenários.</p>
      </div>
    </div>
    <details class="mt-5 border-t border-stone-200 pt-4 text-sm dark:border-slate-700">
      <summary class="cursor-pointer font-semibold">Detalhamento mês a mês</summary>
      <dl v-if="forecast.history_count" class="mt-3 grid grid-cols-[repeat(auto-fit,minmax(min(100%,13rem),1fr))] gap-3 text-xs">
        <div><dt class="text-stone-600 dark:text-slate-400">Recorrentes · média</dt><dd class="financial-value font-semibold">{{ money(forecast.expense_history.recurring) }}</dd></div>
        <div><dt class="text-stone-600 dark:text-slate-400">Parcelas · média</dt><dd class="financial-value font-semibold">{{ money(forecast.expense_history.installments) }}</dd></div>
        <div><dt class="text-stone-600 dark:text-slate-400">Variáveis · média</dt><dd class="financial-value font-semibold">{{ money(forecast.expense_history.variable) }}</dd></div>
        <div><dt class="text-stone-600 dark:text-slate-400">Extraordinárias · média</dt><dd class="financial-value font-semibold">{{ money(forecast.expense_history.extraordinary) }}</dd></div>
      </dl>
      <div class="mt-2 overflow-x-auto">
        <table class="w-full whitespace-nowrap text-left text-xs">
          <thead><tr class="border-b border-stone-200 dark:border-slate-700"><th class="p-2">Mês</th><th class="p-2">Entradas</th><th class="p-2">Saídas</th><th class="p-2">Faturas nas saídas</th><th class="p-2">Entradas simuladas</th><th class="p-2">Saídas simuladas</th><th class="p-2">Ritmo atual</th><th class="p-2">Saldo simulado</th></tr></thead>
          <tbody><tr v-for="row in scenario" :key="row.month.month"><th class="p-2 font-medium">{{ formatMonth(row.month.month) }}{{ row.month.partial ? ' · parcial' : '' }}</th><td class="p-2">{{ money(row.month.income) }}</td><td class="p-2">{{ money(row.month.expenses) }}</td><td class="p-2">{{ money(row.month.invoice) }}</td><td class="p-2">{{ money(row.income) }}</td><td class="p-2">{{ money(row.expenses) }}</td><td class="p-2">{{ money(row.month.balance) }}</td><td class="p-2">{{ money(row.balance) }}</td></tr></tbody>
        </table>
      </div>
    </details>
  </section>
</template>
