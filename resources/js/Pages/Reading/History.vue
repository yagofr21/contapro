<script setup lang="ts">
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ProgressBar from '@/Components/Reading/ProgressBar.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { formatDate } from '@/lib/format';
import { formatDuration, longDate, plural } from '@/lib/reading';
import type { HistoryBook, HistoryDay, ReadingGoal } from '@/types/reading';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    today: string; period: 'semana' | 'mes' | 'ano'; date: string; start: string; end: string; previous: string | null; next: string | null;
    summary: { ms: number; undated_ms: number; active: number; timed: number; streak: number }; goal: ReadingGoal;
    books: (HistoryBook & { days: number })[]; days: HistoryDay[]; months: { month: string; ms: number; active: number }[];
}>();
const periods = [{ value: 'semana', label: 'Semana' }, { value: 'mes', label: 'Mês' }, { value: 'ano', label: 'Ano' }] as const;
const label = computed(() => ({
    semana: `${formatDate(props.start)} a ${formatDate(props.end)}`,
    mes: longDate(props.start, { month: 'long', year: 'numeric' }),
    ano: props.start.slice(0, 4),
}[props.period]));
const initialDay = () => (props.days.find(day => day.date === props.date && day.books.length) ?? [...props.days].reverse().find(day => day.books.length) ?? props.days.find(day => day.date === props.date))?.date ?? props.start;
const selected = ref(initialDay());
watch(() => [props.period, props.start], () => { selected.value = initialDay(); });
const detail = computed(() => props.days.find(day => day.date === selected.value));
const offset = computed(() => (new Date(`${props.start}T00:00:00Z`).getUTCDay() + 6) % 7);
const peak = computed(() => Math.max(1, ...props.months.map(month => month.ms)));
const compact = (ms: number) => { const minutes = Math.floor(ms / 60000); return minutes < 1 ? '<1m' : minutes < 60 ? `${minutes}m` : `${Math.floor(minutes / 60)}h${minutes % 60 ? String(minutes % 60).padStart(2, '0') : ''}`; };
const met = (day: HistoryDay) => props.goal.minutes !== null && day.ms >= props.goal.minutes * 60000;
const describe = (day: HistoryDay) => `${longDate(day.date)}: ${day.ms ? formatDuration(day.ms) : day.books.length ? 'atividade sem duração' : 'sem registro'}${met(day) ? ', meta atingida' : ''}`;
const marks = (book: HistoryBook) => [book.highlights ? plural(book.highlights, 'destaque', 'destaques') : '', book.notes ? plural(book.notes, 'nota', 'notas') : ''].filter(Boolean).join(' · ');
</script>

<template>
  <ReadingShell title="Histórico de leitura">
    <PageHeader title="Histórico de leitura" :subtitle="label">
      <template #actions>
        <Link v-if="previous" :href="route('reading.history', { periodo: period, data: previous })" class="cp-button-quiet" aria-label="Período anterior"><ChevronLeft :size="18" aria-hidden="true" /></Link>
        <Link :href="route('reading.history', { periodo: period })" class="cp-button-quiet">Atual</Link>
        <Link v-if="next" :href="route('reading.history', { periodo: period, data: next })" class="cp-button-quiet" aria-label="Próximo período"><ChevronRight :size="18" aria-hidden="true" /></Link>
      </template>
    </PageHeader>
    <nav aria-label="Período" class="mb-5 flex flex-wrap gap-2">
      <Link v-for="item in periods" :key="item.value" :href="route('reading.history', { periodo: item.value, data: date })" :aria-current="period === item.value ? 'page' : undefined" class="cp-button-quiet" :class="period === item.value ? 'ring-2 ring-brand-600 dark:ring-brand-300' : ''">{{ item.label }}</Link>
    </nav>
    <dl class="cp-card mb-5 grid grid-cols-2 gap-5 px-6 py-5 lg:grid-cols-4">
      <div><dt class="cp-hint">Tempo de leitura</dt><dd class="text-xl font-semibold tabular-nums">{{ summary.ms ? formatDuration(summary.ms) : 'Sem medição' }}</dd></div>
      <div><dt class="cp-hint">Dias com leitura</dt><dd class="text-xl font-semibold tabular-nums">{{ summary.active }}</dd></div>
      <div><dt class="cp-hint">Maior sequência</dt><dd class="text-xl font-semibold tabular-nums">{{ plural(summary.streak, 'dia', 'dias') }}</dd></div>
      <div><dt class="cp-hint">Meta diária{{ goal.minutes ? ` de ${goal.minutes} min` : '' }}</dt><dd class="text-xl font-semibold tabular-nums">{{ goal.minutes === null ? 'Não definida' : goal.measured ? `${goal.hits} de ${plural(goal.measured, 'dia', 'dias')}` : 'Sem medição' }}</dd></div>
      <p v-if="summary.undated_ms" class="cp-hint col-span-full">Inclui {{ formatDuration(summary.undated_ms) }} medidos pelo Kindle nesta semana, sem dia definido.</p>
    </dl>

    <div v-if="period !== 'ano'" class="grid items-start gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
      <section class="cp-card p-3 sm:p-6" aria-label="Calendário de leitura">
        <div class="grid grid-cols-7 gap-1 sm:gap-2">
          <span v-for="name in ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom']" :key="name" class="cp-hint pb-1 text-center font-semibold" aria-hidden="true">{{ name }}</span>
          <span v-if="offset" :style="{ gridColumn: `span ${offset}` }" aria-hidden="true" />
          <button
            v-for="day in days"
            :key="day.date"
            type="button"
            :disabled="day.date > today"
            :aria-pressed="selected === day.date"
            :aria-label="describe(day)"
            class="flex min-h-16 min-w-0 flex-col items-center justify-between rounded-xl p-1.5 text-sm tabular-nums disabled:opacity-40 sm:items-start sm:p-2"
            :class="[day.ms ? 'bg-brand-100 text-brand-900 dark:bg-brand-900 dark:text-white' : day.books.length ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200' : 'bg-(--cp-input)', selected === day.date ? 'ring-2 ring-brand-600 dark:ring-brand-300' : '']"
            @click="selected = day.date"
          >
            <span class="font-semibold" :class="day.date === today ? 'underline underline-offset-4' : ''">{{ Number(day.date.slice(8)) }}<span v-if="met(day)"> ✓</span></span>
            <span class="text-xs">{{ day.ms ? compact(day.ms) : day.books.length ? '•' : '' }}</span>
          </button>
        </div>
        <ul class="cp-hint mt-4 flex flex-wrap gap-x-4 gap-y-1">
          <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-brand-100 ring-1 ring-brand-300 dark:bg-brand-900" aria-hidden="true" />Com duração</li>
          <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-100 ring-1 ring-amber-300 dark:bg-amber-950" aria-hidden="true" />Atividade sem duração</li>
          <li v-if="goal.minutes">✓ Meta atingida</li>
        </ul>
      </section>
      <Card v-if="detail" :title="longDate(detail.date)" :subtitle="detail.ms ? formatDuration(detail.ms) : detail.books.length ? 'Atividade sem duração conhecida' : 'Nenhuma leitura registrada'" aria-live="polite">
        <ul v-if="detail.books.length" class="divide-y divide-(--color-border) px-6">
          <li v-for="book in detail.books" :key="book.key" class="py-3 text-sm">
            <Link v-if="book.id" :href="route('reading.books.show', book.id)" class="font-semibold underline-offset-4 wrap-anywhere hover:underline">{{ book.title }}</Link><span v-else class="font-semibold wrap-anywhere">{{ book.title }}</span>
            <p v-if="book.kindle_ms" class="cp-hint">Kindle: {{ formatDuration(book.kindle_ms) }}</p>
            <p v-if="book.manual_ms" class="cp-hint">Registro manual: {{ formatDuration(book.manual_ms) }}</p>
            <p v-if="marks(book)" class="cp-hint">{{ marks(book) }}</p>
            <p v-if="!book.ms && !marks(book)" class="cp-hint">Posição de leitura salva pelo Kindle</p>
          </li>
        </ul>
      </Card>
    </div>
    <Card v-else title="Por mês">
      <ul class="divide-y divide-(--color-border) px-6">
        <li v-for="month in months" :key="month.month" class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-x-4 gap-y-1 py-3 text-sm sm:grid-cols-[7rem_minmax(0,1fr)_12rem]">
          <Link v-if="`${month.month}-01` <= today" :href="route('reading.history', { periodo: 'mes', data: `${month.month}-01` })" class="cp-button-text -ml-2">{{ longDate(`${month.month}-01`, { month: 'long' }) }}</Link><span v-else class="cp-hint">{{ longDate(`${month.month}-01`, { month: 'long' }) }}</span>
          <ProgressBar :value="month.ms" :max="peak" />
          <span class="col-start-2 tabular-nums sm:col-start-3 sm:text-right">{{ month.ms ? formatDuration(month.ms) : 'Sem medição' }} · {{ plural(month.active, 'dia', 'dias') }}</span>
        </li>
      </ul>
    </Card>

    <Card v-if="books.length" class="mt-5" title="Livros do período">
      <ul class="divide-y divide-(--color-border) px-6">
        <li v-for="book in books" :key="book.key" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3 text-sm">
          <Link v-if="book.id" :href="route('reading.books.show', book.id)" class="min-w-0 flex-1 basis-60 font-semibold underline-offset-4 wrap-anywhere hover:underline">{{ book.title }}</Link><span v-else class="min-w-0 flex-1 basis-60 font-semibold wrap-anywhere">{{ book.title }}</span>
          <span class="tabular-nums">{{ [book.ms ? formatDuration(book.ms) : '', plural(book.days, 'dia', 'dias'), marks(book)].filter(Boolean).join(' · ') }}</span>
        </li>
      </ul>
    </Card>
    <details class="mt-5">
      <summary class="cp-button-text -ml-2">Como o tempo é calculado</summary>
      <p class="cp-hint max-w-prose">Quando o Kindle e um registro manual cobrem o mesmo livro no mesmo dia, vale o maior tempo. Em uma semana com sessões da Amazon para um livro, o contador do aparelho não é somado. Tempo medido entre sincronizações de semanas diferentes fica de fora, porque não há como saber o dia.</p>
    </details>
  </ReadingShell>
</template>
