<script setup lang="ts">
import AgendaCalendar from '@/Components/AgendaCalendar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SelectInput from '@/Components/SelectInput.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { filterAgenda, isTransfer, shiftMonth, summarizeAgenda, type AgendaEvent } from '@/lib/agenda';
import { formatDate, formatDecimal, formatMoney } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight, CalendarDays, ChevronDown, Repeat } from '@lucide/vue';
import { computed, ref } from 'vue';

type Projection = { id: number; name: string; currency: string; balance: string; projected_balance: string };
const props = defineProps<{ events: AgendaEvent[]; projection: Projection[]; horizonDays: number; asOf: string; horizonEnd: string }>();
const month = ref(props.asOf.slice(0, 7));
const selectedDate = ref<string | null>(null);
const defaultCurrency = props.projection.some(row => row.currency === 'BRL') || props.events.some(event => event.currency === 'BRL') ? 'BRL' : props.projection[0]?.currency ?? props.events.find(event => event.currency)?.currency ?? '';
const currency = ref(defaultCurrency);
const account = ref('');
const type = ref('');
const availableFrom = computed(() => props.events.reduce((earliest, event) => event.date < earliest ? event.date : earliest, props.asOf));
const currencies = computed(() => [...new Set([...props.projection.map(row => row.currency), ...props.events.flatMap(event => event.currency ? [event.currency] : [])])].sort());
const unknownCurrency = computed(() => props.events.some(event => event.currency === null));
const accountOptions = computed(() => {
    const options = new Map(props.projection.map(row => [row.id, row.name]));
    for (const event of props.events) if (!options.has(event.account_id)) options.set(event.account_id, event.account_name ?? 'Conta indisponível');
    return [...options].map(([id, name]) => ({ id, name }));
});
const filtered = computed(() => filterAgenda(props.events, { month: month.value, currency: currency.value, account: account.value, type: type.value }));
const nextDate = computed(() => filterAgenda(props.events, {
    month: '', currency: currency.value, account: account.value, type: type.value,
}).map(event => event.date).filter(date => date >= props.asOf).sort()[0]);
const jumpToNext = () => {
    if (!nextDate.value) return;
    month.value = nextDate.value.slice(0, 7);
    selectedDate.value = nextDate.value;
};
const summaries = computed(() => summarizeAgenda(filtered.value));
const counts = computed(() => filtered.value.reduce<Record<string, number>>((result, event) => { result[event.date] = (result[event.date] ?? 0) + 1; return result; }, {}));
const groups = computed(() => {
    const result = new Map<string, AgendaEvent[]>();
    for (const event of filtered.value) {
        if (selectedDate.value && event.date !== selectedDate.value) continue;
        if (!result.has(event.date)) result.set(event.date, []);
        result.get(event.date)!.push(event);
    }
    return [...result].sort(([a], [b]) => a.localeCompare(b));
});
const projections = computed(() => props.projection.filter(row => (!currency.value || row.currency === currency.value) && (!account.value || String(row.id) === account.value)));
const monthLabel = computed(() => new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${month.value}-01T12:00:00Z`)));
const moveMonth = (offset: number) => { month.value = shiftMonth(month.value, offset); selectedDate.value = null; };
const showToday = () => { month.value = props.asOf.slice(0, 7); selectedDate.value = props.asOf; };
const money = (amount: string, code: string | null) => code ? formatMoney(amount, code) : `${formatDecimal(amount, 2, 4)} · moeda indisponível`;
const dayLabel = (date: string) => date === props.asOf ? `Hoje · ${formatDate(date)}` : `${formatDate(date)}${date < props.asOf ? ' · pendência anterior' : ''}`;
const kindLabel = (event: AgendaEvent) => event.kind === 'schedule' ? 'Recorrência' : event.kind === 'installment' ? 'Parcela' : event.kind === 'transaction' ? 'Lançamento futuro' : 'Receita futura';
const direction = (event: AgendaEvent) => isTransfer(event) ? (event.type === 'transfer_in' ? 'Transferência recebida' : 'Transferência enviada') : event.type === 'income' ? 'Entrada prevista' : 'Saída prevista';
const icon = (event: AgendaEvent) => isTransfer(event) ? ArrowLeftRight : event.type === 'income' ? ArrowDownLeft : ArrowUpRight;
</script>

<template>
  <Head title="Agenda financeira" />
  <AuthenticatedLayout>
    <PageHeader kicker="Planejamento" title="Agenda financeira" subtitle="Veja quando seu dinheiro entra e sai.">
      <template #actions>
        <Link :href="route('recurring.create')" class="cp-button"><Repeat :size="17" />Nova recorrência</Link>
        <Link :href="route('installments.create')" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-stone-200 px-4 text-sm font-semibold dark:border-slate-700"><CalendarDays :size="17" />Parcelas</Link>
      </template>
    </PageHeader>
    <p class="mt-3 text-sm text-stone-600 dark:text-slate-400">Posição em {{ formatDate(asOf) }} · projeção até {{ formatDate(horizonEnd) }}<span v-if="availableFrom < asOf"> · inclui pendências anteriores</span>.</p>

    <form class="cp-filter-bar mt-6 flex flex-wrap gap-4 p-5" aria-label="Filtrar agenda" @submit.prevent>
      <label class="min-w-0 flex-1 basis-40 text-xs font-semibold">Conta<SelectInput v-model="account" aria-label="Conta da agenda" class="mt-2"><option value="">Todas as contas</option><option v-for="option in accountOptions" :key="option.id" :value="String(option.id)">{{ option.name }}</option></SelectInput></label>
      <label class="min-w-0 flex-1 basis-32 text-xs font-semibold">Moeda<SelectInput v-model="currency" aria-label="Moeda da agenda" class="mt-2"><option value="">Todas, sem conversão</option><option v-for="code in currencies" :key="code" :value="code">{{ code }}</option><option v-if="unknownCurrency" value="unknown">Moeda indisponível</option></SelectInput></label>
      <label class="min-w-0 flex-1 basis-40 text-xs font-semibold">Tipo<SelectInput v-model="type" aria-label="Tipo de movimento" class="mt-2"><option value="">Todos os movimentos</option><option value="income">Entradas previstas</option><option value="expense">Saídas previstas</option><option value="transfer">Transferências</option></SelectInput></label>
      <button v-if="nextDate" type="button" class="cp-button self-end" @click="jumpToNext">Próximo evento · {{ formatDate(nextDate) }}</button>
    </form>

    <section class="cp-agenda-summary mt-5 rounded-[20px] p-6" aria-label="Resumo do mês selecionado" aria-live="polite">
      <p class="text-sm font-semibold capitalize">Resumo de {{ monthLabel }}</p>
      <div v-for="summary in summaries" :key="summary.currency ?? 'unknown'" class="mt-4">
        <p class="text-xs font-semibold text-stone-600 dark:text-slate-400">{{ summary.currency ?? 'Moeda indisponível' }}</p>
        <dl class="mt-2 grid grid-cols-2 gap-4 sm:grid-cols-3">
          <div><dt class="text-xs text-stone-600 dark:text-slate-400">Entradas previstas</dt><dd class="financial-value mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-300">{{ money(summary.income, summary.currency) }}</dd></div>
          <div><dt class="text-xs text-stone-600 dark:text-slate-400">Saídas previstas</dt><dd class="financial-value mt-1 text-xl font-bold text-rose-700 dark:text-rose-300">{{ money(summary.expenses, summary.currency) }}</dd></div>
          <div class="col-span-2 sm:col-span-1"><dt class="text-xs text-stone-600 dark:text-slate-400">Movimentos no mês</dt><dd class="mt-1 text-xl font-bold">{{ summary.count }}</dd></div>
        </dl>
        <p v-if="summary.transfers" class="mt-2 text-xs text-stone-600 dark:text-slate-400">{{ summary.transfers }} {{ summary.transfers === 1 ? 'movimento' : 'movimentos' }} de transferência, fora dos totais de entradas e saídas.</p>
      </div>
      <p v-if="!summaries.length" class="mt-3 text-sm text-stone-600 dark:text-slate-400">Nenhum movimento no mês com estes filtros.</p>
      <p class="mt-3 text-xs text-stone-600 dark:text-slate-400">Valores do mês, respeitando a janela disponível. Selecionar um dia altera somente a lista abaixo.</p>
    </section>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
      <AgendaCalendar :month="month" :from="availableFrom" :to="horizonEnd" :today="asOf" :selected="selectedDate" :counts="counts" @select="selectedDate = $event" @month="moveMonth" @today="showToday" />
      <section class="cp-card cp-agenda-events min-w-0 p-4 sm:p-6" aria-label="Lista de eventos da agenda">
        <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-semibold">{{ selectedDate ? dayLabel(selectedDate) : 'Movimentos do mês' }}</h2><button v-if="selectedDate" type="button" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-brand-700 dark:text-brand-300" @click="selectedDate = null">Ver mês inteiro</button></div>
        <div v-for="[date, eventsForDay] in groups" :key="date" class="mt-5">
          <h3 v-if="!selectedDate" class="rounded-lg bg-slate-50 px-3 py-2 text-xs font-bold uppercase tracking-wide dark:bg-slate-800">{{ dayLabel(date) }}</h3>
          <ul class="divide-y divide-stone-100 dark:divide-slate-800">
            <li v-for="(event, index) in eventsForDay" :key="`${date}-${index}`" class="grid grid-cols-[2rem_minmax(0,1fr)] items-start gap-x-3 gap-y-2 py-4 sm:grid-cols-[2rem_minmax(0,1fr)_auto]">
              <span class="grid h-8 w-8 place-items-center rounded-lg" :class="isTransfer(event) ? 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' : event.type === 'income' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300'" aria-hidden="true"><component :is="icon(event)" :size="17" /></span>
              <div class="min-w-0"><p class="break-words text-sm font-semibold">{{ event.description || 'Sem descrição' }}</p><p class="mt-1 break-words text-xs text-stone-600 dark:text-slate-400">{{ direction(event) }} · {{ kindLabel(event) }}</p><p class="mt-1 break-words text-xs text-stone-600 dark:text-slate-400">{{ event.account_name ?? 'Conta indisponível' }}{{ event.category_name ? ' · ' + event.category_name : '' }}</p></div>
              <p class="financial-value col-start-2 text-sm font-bold sm:col-start-auto sm:text-right" :class="isTransfer(event) ? 'text-brand-700 dark:text-brand-300' : event.type === 'income' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300'">{{ ['expense', 'transfer_out'].includes(event.type) ? '−' : '+' }}{{ money(event.amount, event.currency) }}</p>
            </li>
          </ul>
        </div>
        <EmptyState v-if="!groups.length" class="mt-4" title="Nenhum movimento nesta seleção" description="Escolha outro dia, mês ou ajuste os filtros."><template v-if="!selectedDate" #action><Link :href="route('recurring.create')" class="cp-button">Criar recorrência</Link></template></EmptyState>
      </section>
    </div>

    <p class="mt-4 text-xs leading-relaxed text-stone-600 dark:text-slate-400">Previsões baseadas nos registros cadastrados. Compras no cartão não equivalem ao pagamento da fatura. Eventos de datas anteriores não confirmam, por si só, um pagamento em atraso.</p>
    <details class="cp-card mt-6 p-4 sm:p-5">
      <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-3 font-semibold">Projeção de saldo por conta · {{ horizonDays }} dias<ChevronDown :size="18" aria-hidden="true" /></summary>
      <p class="mt-3 text-sm text-stone-600 dark:text-slate-400">De {{ formatDate(asOf) }} até {{ formatDate(horizonEnd) }}, incluindo pendências anteriores. Respeita os filtros de conta e moeda; não muda com o mês, o dia ou o tipo selecionado. Pagamentos de fatura não agendados não são descontados automaticamente.</p>
      <dl v-for="row in projections" :key="row.id" class="mt-4 grid gap-3 border-t border-stone-200 pt-4 text-sm sm:grid-cols-3 dark:border-slate-700"><div><dt class="text-stone-600 dark:text-slate-400">Conta · {{ row.currency }}</dt><dd class="mt-1 font-semibold">{{ row.name }}</dd></div><div><dt class="text-stone-600 dark:text-slate-400">Saldo hoje</dt><dd class="financial-value mt-1 font-semibold">{{ formatMoney(row.balance, row.currency) }}</dd></div><div><dt class="text-stone-600 dark:text-slate-400">Previsto no fim do horizonte</dt><dd class="financial-value mt-1 font-semibold">{{ formatMoney(row.projected_balance, row.currency) }}</dd></div></dl>
      <p v-if="!projections.length" class="mt-4 text-sm text-stone-600 dark:text-slate-400">Nenhuma conta disponível para projetar nesta seleção.</p>
    </details>
  </AuthenticatedLayout>
</template>

<style scoped>
.cp-agenda-summary { background: #101c35; color: #fff; position: relative; overflow: hidden; }
.cp-agenda-summary::after { content: ''; position: absolute; width: 180px; height: 180px; border: 30px solid #ffffff06; border-radius: 50%; right: -55px; top: -65px; pointer-events: none; }
.cp-agenda-summary .text-stone-600 { color: #aebbd3; }
.cp-agenda-summary .text-emerald-700 { color: #6ae5c9; }
.cp-agenda-summary .text-rose-700 { color: #ffb5c0; }
.cp-agenda-summary dd { font-size: clamp(1.15rem, 2vw, 1.65rem); letter-spacing: -.035em; }
.cp-agenda-events > div:first-child { padding-bottom: 14px; border-bottom: 1px solid #e7ebf3; }
:global(.dark .cp-agenda-events > div:first-child) { border-color: #2b364a; }
</style>
