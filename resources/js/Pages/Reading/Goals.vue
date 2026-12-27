<script setup lang="ts">
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import ProgressBar from '@/Components/Reading/ProgressBar.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { confirmRemoval } from '@/lib/confirmation';
import { formatDate } from '@/lib/format';
import { plural } from '@/lib/reading';
import type { ReadingGoal } from '@/types/reading';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{
    today: string; goal: ReadingGoal; books: { id: number; title: string }[];
    finishes: { id: number; book_id: number; title: string; finished_on: string | null; estimated: boolean }[];
}>();
const keep = { preserveScroll: true, preserveState: true };
const thisYear = computed(() => Number(props.today.slice(0, 4)));
const lastDay = computed(() => (props.goal.year === thisYear.value ? props.today : `${props.goal.year}-12-31`));
const form = useForm<{ year: number; minutes: string | number; books: string | number }>({ year: props.goal.year, minutes: props.goal.minutes ?? '', books: props.goal.books ?? '' });
const finish = useForm<{ book_id: string | number; finished_on: string }>({ book_id: '', finished_on: '' });
watch(() => props.goal.year, () => {
    form.clearErrors();
    form.year = props.goal.year;
    form.minutes = props.goal.minutes ?? '';
    form.books = props.goal.books ?? '';
    finish.reset();
});
const save = () => form.put(route('reading.goals.update'), keep);
const saveFinish = () => finish.transform(data => (data.finished_on ? { finished_on: data.finished_on } : { year: props.goal.year }))
    .post(route('reading.finishes.store', Number(finish.book_id)), { ...keep, onSuccess: () => finish.reset() });
const confirm = (id: number, date: string) => router.post(route('reading.finishes.store', id), { finished_on: date }, keep);
const undo = async (id: number, title: string) => {
    if (await confirmRemoval(`Desfazer a conclusão de “${title}”? O livro continua na biblioteca.`)) router.delete(route('reading.finishes.destroy', id), keep);
};
</script>

<template>
  <ReadingShell title="Metas de leitura">
    <PageHeader :title="`Metas de leitura de ${goal.year}`" subtitle="Minutos por dia e livros por ano.">
      <template #actions>
        <Link v-if="goal.year > 1900" :href="route('reading.goals', { ano: goal.year - 1 })" class="cp-button-quiet">{{ goal.year - 1 }}</Link>
        <Link v-if="goal.year < thisYear" :href="route('reading.goals', { ano: goal.year + 1 })" class="cp-button-quiet">{{ goal.year + 1 }}</Link>
      </template>
    </PageHeader>
    <div class="grid items-start gap-5 lg:grid-cols-2">
      <Card title="Progresso">
        <dl class="space-y-5 px-6 py-5">
          <div>
            <dt class="text-sm font-semibold">{{ goal.minutes ? `Dias com ${goal.minutes} min ou mais` : 'Meta diária' }}</dt>
            <dd><p class="text-xl font-semibold tabular-nums">{{ goal.minutes === null ? 'Não definida' : goal.measured ? `${goal.hits} de ${plural(goal.measured, 'dia medido', 'dias medidos')}` : 'Sem medição' }}</p><ProgressBar v-if="goal.minutes && goal.measured" class="mt-2" :value="goal.hits" :max="goal.measured" /></dd>
          </div>
          <div>
            <dt class="text-sm font-semibold">Livros concluídos</dt>
            <dd><p class="text-xl font-semibold tabular-nums">{{ goal.finished }}<template v-if="goal.books"> de {{ goal.books }}</template></p><ProgressBar v-if="goal.books" class="mt-2" :value="goal.finished" :max="goal.books" /><p v-if="goal.estimated" class="cp-hint mt-1">Inclui {{ goal.estimated }} com conclusão estimada pelo Kindle</p></dd>
          </div>
        </dl>
      </Card>
      <Card :title="goal.minutes ? 'Alterar metas' : 'Definir metas'">
        <form class="space-y-4 px-6 py-5" @submit.prevent="save">
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField v-model="form.minutes" label="Minutos por dia" type="number" min="1" max="1440" inputmode="numeric" required :error="form.errors.minutes" />
            <FormField v-model="form.books" label="Livros por ano" type="number" min="1" max="99999" inputmode="numeric" required :error="form.errors.books" />
          </div>
          <button class="cp-button" :disabled="form.processing">Salvar metas</button>
          <p class="cp-hint">A mudança vale para o ano inteiro.</p>
        </form>
      </Card>
    </div>
    <Card class="mt-5" :title="`Concluídos em ${goal.year}`">
      <form v-if="books.length" class="grid gap-4 px-6 py-5 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] md:items-start" @submit.prevent="saveFinish">
        <FormField v-model="finish.book_id" label="Livro" required><option value="" disabled>Escolha um livro</option><option v-for="book in books" :key="book.id" :value="book.id">{{ book.title }}</option></FormField>
        <FormField v-model="finish.finished_on" label="Data (opcional)" type="date" :min="`${goal.year}-01-01`" :max="lastDay" hint="Sem data, só o ano é registrado." :error="finish.errors.finished_on" />
        <button class="cp-button md:mt-6.5" :disabled="finish.processing || !finish.book_id">Registrar conclusão</button>
      </form>
      <ul v-if="finishes.length" class="divide-y divide-(--color-border) border-t border-(--color-border) px-6">
        <li v-for="item in finishes" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
          <div class="min-w-0 flex-1 basis-60"><Link :href="route('reading.books.show', item.book_id)" class="font-semibold underline-offset-4 wrap-anywhere hover:underline">{{ item.title }}</Link><p class="cp-hint">{{ item.estimated ? 'Estimado pelo Kindle em' : 'Concluído em' }} {{ item.finished_on ? formatDate(item.finished_on) : `${goal.year}, dia não informado` }}</p></div>
          <button v-if="item.estimated && item.finished_on" type="button" class="cp-button-quiet" @click="confirm(item.book_id, item.finished_on)">Confirmar data<span class="sr-only"> de {{ item.title }}</span></button>
          <button type="button" class="cp-button-text" @click="undo(item.id, item.title)">Desfazer<span class="sr-only"> conclusão de {{ item.title }}</span></button>
        </li>
      </ul>
      <p v-else class="px-6 pb-5 text-sm" :class="books.length ? '' : 'pt-5'">Nenhum livro concluído neste ano.</p>
    </Card>
  </ReadingShell>
</template>
