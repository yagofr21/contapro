<script setup lang="ts">
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import BookCover from '@/Components/Reading/BookCover.vue';
import ProgressBar from '@/Components/Reading/ProgressBar.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { formatDuration, longDate, plural } from '@/lib/reading';
import type { BookCard, ReadingGoal } from '@/types/reading';
import { Link } from '@inertiajs/vue3';
import { BookOpen } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    today: string; hasBooks: boolean; current: BookCard[]; days: { date: string; ms: number; active: boolean }[]; streak: number; goal: ReadingGoal;
    quote: { body: string; book_id: number; title: string } | null; review: { pending: number; done: number };
}>();
const todayMs = computed(() => props.days[props.days.length - 1]?.ms ?? 0);
const peak = computed(() => Math.max(60000, (props.goal.minutes ?? 0) * 60000, ...props.days.map(day => day.ms)));
const weekMs = computed(() => props.days.reduce((total, day) => total + day.ms, 0));
</script>

<template>
  <ReadingShell title="Leitura">
    <PageHeader title="Leitura de hoje" :subtitle="longDate(today)">
      <template v-if="hasBooks" #actions><Link :href="route('reading.books.index')" class="cp-button-quiet">Abrir biblioteca</Link></template>
    </PageHeader>
    <EmptyState v-if="!hasBooks" :icon="BookOpen" title="Monte sua biblioteca" description="Traga o backup do ReadFlow, importe as marcações do Kindle ou cadastre um livro.">
      <template #action>
        <div class="flex flex-wrap justify-center gap-2"><Link :href="route('reading.imports')" class="cp-button">Importar leitura</Link><Link :href="route('reading.books.index')" class="cp-button-quiet">Cadastrar livro</Link></div>
      </template>
    </EmptyState>
    <div v-else class="grid gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
      <Card title="Em leitura">
        <ul v-if="current.length" class="divide-y divide-(--color-border) px-6">
          <li v-for="book in current" :key="book.id" class="flex items-center gap-4 py-4">
            <div class="w-14 shrink-0"><BookCover :title="book.title" :cover="book.cover" /></div>
            <div class="min-w-0 flex-1">
              <Link :href="route('reading.books.show', book.id)" class="inline-flex min-h-11 items-center font-semibold underline-offset-4 wrap-anywhere hover:underline">{{ book.title }}</Link>
              <ProgressBar v-if="book.percent !== null" :value="book.percent" :max="100" />
              <p class="cp-hint mt-1 tabular-nums"><template v-if="book.percent !== null">{{ book.approximate ? 'Cerca de ' : '' }}{{ book.percent }}% lido</template><template v-if="book.percent !== null && book.ms"> · </template><template v-if="book.ms">{{ formatDuration(book.ms) }}</template><template v-if="book.percent === null && !book.ms">Sem progresso medido</template></p>
            </div>
          </li>
        </ul>
        <p v-else class="px-6 py-5 text-sm">Nenhum livro em andamento. <Link :href="route('reading.books.index', { estante: 'nao-iniciados' })" class="cp-button-text">Escolher o próximo</Link></p>
      </Card>

      <Card :title="`Metas de ${goal.year}`">
        <template #actions><Link :href="route('reading.goals')" class="cp-button-text">{{ goal.minutes ? 'Ver metas' : 'Definir metas' }}</Link></template>
        <dl class="space-y-5 px-6 py-5">
          <div>
            <dt class="text-sm font-semibold">Hoje</dt>
            <dd><p class="text-xl font-semibold tabular-nums">{{ todayMs ? formatDuration(todayMs) : 'Sem medição' }}<span v-if="goal.minutes" class="cp-hint font-normal">{{ todayMs ? ' de' : ' · meta de' }} {{ goal.minutes }} min</span></p><ProgressBar v-if="goal.minutes" class="mt-2" :value="todayMs" :max="goal.minutes * 60000" /></dd>
          </div>
          <div>
            <dt class="text-sm font-semibold">Livros concluídos no ano</dt>
            <dd><p class="text-xl font-semibold tabular-nums">{{ goal.finished }}<span v-if="goal.books" class="cp-hint font-normal"> de {{ goal.books }}</span></p><ProgressBar v-if="goal.books" class="mt-2" :value="goal.finished" :max="goal.books" /><p v-if="goal.estimated" class="cp-hint mt-1">Inclui {{ goal.estimated }} com conclusão estimada pelo Kindle</p></dd>
          </div>
        </dl>
      </Card>

      <Card title="Últimos 7 dias" :subtitle="`${plural(streak, 'dia', 'dias')} em sequência · ${weekMs ? formatDuration(weekMs) + ' medidos' : 'sem tempo medido'}`">
        <template #actions><Link :href="route('reading.history', { periodo: 'semana' })" class="cp-button-text">Ver semana</Link></template>
        <ol class="grid grid-cols-7 gap-2 px-6 py-5">
          <li v-for="day in days" :key="day.date" class="flex min-w-0 flex-col items-center justify-end gap-2 text-center">
            <span class="text-xs tabular-nums">{{ day.ms ? formatDuration(day.ms) : day.active ? 'Ativo' : '—' }}</span>
            <span class="flex h-20 w-full max-w-8 items-end" aria-hidden="true"><span class="w-full rounded-t-md" :class="day.ms ? 'bg-brand-600 dark:bg-brand-400' : 'bg-stone-300 dark:bg-slate-600'" :style="{ height: day.ms ? `${Math.max(6, (100 * day.ms) / peak)}%` : '2px' }" /></span>
            <span class="text-xs font-semibold" :class="day.date === today ? 'text-brand-700 dark:text-brand-300' : ''"><span aria-hidden="true">{{ longDate(day.date, { weekday: 'short' }).replace('.', '') }}</span><span class="sr-only">{{ longDate(day.date) }}</span></span>
          </li>
        </ol>
        <p v-if="days.some(day => day.active && !day.ms)" class="cp-hint px-6 pb-5">“Ativo” indica leitura ou marcação sem duração conhecida.</p>
      </Card>

      <Card title="Destaque do dia">
        <div class="px-6 py-5">
          <figure v-if="quote"><blockquote class="line-clamp-6 text-base leading-7 wrap-anywhere">“{{ quote.body }}”</blockquote><figcaption><Link :href="route('reading.books.show', quote.book_id)" class="cp-button-text -ml-2">{{ quote.title }}</Link></figcaption></figure>
          <p v-else class="text-sm">Importe as marcações do Kindle para receber um destaque por dia.</p>
          <Link v-if="review.pending" :href="route('reading.review')" class="cp-button mt-3">Revisar {{ plural(review.pending, 'destaque', 'destaques') }}</Link>
          <p v-else-if="review.done" class="mt-3 text-sm font-semibold text-emerald-700 dark:text-emerald-300">Revisão de hoje concluída</p>
        </div>
      </Card>
    </div>
  </ReadingShell>
</template>
