<script setup lang="ts">
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { formatDate } from '@/lib/format';
import { plural } from '@/lib/reading';
import { Link, useForm } from '@inertiajs/vue3';
import { Highlighter } from '@lucide/vue';
import { ref, watch } from 'vue';

type ReviewCard = {
    id: number; title: string; body: string; metadata: string; hint: string | null; question: string | null; reflection: string | null;
    related: { title: string; body: string; words: string[] } | null; ratings: { value: string; label: string; days: number }[];
};
const props = defineProps<{
    done: number; total: number; nextDue: string | null; card: ReviewCard | null;
    saved: { id: number; title: string; body: string; question: string | null; reflection: string | null; due_on: string }[];
}>();
const revealed = ref(false);
const form = useForm({ rating: '', question: props.card?.question ?? '', reflection: props.card?.reflection ?? '' });
watch(() => props.card?.id, () => {
    revealed.value = false;
    form.clearErrors();
    form.question = props.card?.question ?? '';
    form.reflection = props.card?.reflection ?? '';
});
const rate = (rating: string) => {
    if (!props.card) return;
    form.rating = rating;
    form.post(route('reading.review.store', props.card.id), { preserveState: true });
};
</script>

<template>
  <ReadingShell title="Revisão de destaques">
    <PageHeader title="Revisão de destaques" subtitle="Até três trechos por dia. Os que você lembra demoram mais para voltar." />
    <section v-if="card" class="cp-card max-w-3xl p-6" aria-labelledby="revisao-pergunta">
      <p class="cp-hint">Trecho {{ done + 1 }} de {{ total }} · {{ card.title }}</p>
      <h2 id="revisao-pergunta" class="mt-2 text-xl leading-snug font-semibold wrap-anywhere">{{ card.question || 'Qual ideia você marcou neste trecho?' }}</h2>
      <p v-if="!card.question && card.hint && !revealed" class="mt-3 text-base italic wrap-anywhere">“{{ card.hint }}”</p>
      <button v-if="!revealed" type="button" class="cp-button mt-5" @click="revealed = true">Mostrar trecho</button>
      <template v-else>
        <blockquote class="mt-4 max-w-prose border-l-2 border-brand-600 pl-4 text-base leading-7 whitespace-pre-line wrap-anywhere dark:border-brand-300">{{ card.body }}</blockquote>
        <p class="cp-hint mt-2">{{ card.metadata }}</p>
        <details v-if="card.related" class="mt-3">
          <summary class="cp-button-text -ml-2">Ideia parecida em outro livro</summary>
          <blockquote class="max-w-prose text-sm leading-6 wrap-anywhere">{{ card.related.body }}</blockquote>
          <p class="cp-hint mt-1">{{ card.related.title }} · em comum: {{ card.related.words.slice(0, 3).join(', ') }}</p>
        </details>
        <div class="mt-5 space-y-4">
          <FormField v-model="form.question" label="Pergunta para a próxima revisão (opcional)" maxlength="500" :error="form.errors.question" />
          <div>
            <label for="reflexao" class="mb-1.5 block text-sm font-semibold">Minha reflexão (opcional)</label>
            <textarea id="reflexao" v-model="form.reflection" rows="3" maxlength="5000" class="form-control" />
            <InputError class="mt-1" :message="form.errors.reflection" />
          </div>
          <fieldset>
            <legend class="mb-1.5 text-sm font-semibold">Como foi lembrar deste trecho?</legend>
            <div class="flex flex-wrap gap-2">
              <button v-for="rating in card.ratings" :key="rating.value" type="button" class="cp-button-quiet" :disabled="form.processing" @click="rate(rating.value)">{{ rating.label }}: {{ rating.days === 1 ? 'rever amanhã' : `rever em ${rating.days} dias` }}</button>
            </div>
            <InputError class="mt-1" :message="form.errors.rating" />
          </fieldset>
        </div>
      </template>
    </section>
    <EmptyState v-else :icon="Highlighter" :title="done ? 'Revisão de hoje concluída' : 'Nenhum destaque para revisar'" :description="nextDue ? `Próxima revisão agendada para ${formatDate(nextDue)}.` : done ? 'Volte amanhã para os próximos trechos.' : 'Importe as marcações do Kindle para começar.'">
      <template v-if="!done && !nextDue" #action><Link :href="route('reading.imports')" class="cp-button">Importar marcações</Link></template>
    </EmptyState>
    <section v-if="saved.length" class="mt-8 max-w-3xl">
      <h2 class="mb-3 text-lg font-semibold">{{ plural(saved.length, 'trecho revisado', 'trechos revisados') }}</h2>
      <div class="cp-card divide-y divide-(--color-border) px-6">
        <details v-for="item in saved" :key="item.id" class="py-2">
          <summary class="flex min-h-11 cursor-pointer flex-wrap items-center justify-between gap-2 text-sm"><span class="min-w-0 flex-1 font-semibold wrap-anywhere">{{ item.question || item.title }}</span><span class="cp-hint">Volta em {{ formatDate(item.due_on) }}</span></summary>
          <blockquote class="max-w-prose pb-2 text-base leading-7 wrap-anywhere">{{ item.body }}</blockquote>
          <p v-if="item.question" class="cp-hint pb-2">{{ item.title }}</p>
          <p v-if="item.reflection" class="pb-3 text-sm whitespace-pre-line wrap-anywhere"><span class="font-semibold">Minha reflexão:</span> {{ item.reflection }}</p>
        </details>
      </div>
    </section>
  </ReadingShell>
</template>
