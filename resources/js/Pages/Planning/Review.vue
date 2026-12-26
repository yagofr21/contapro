<script setup lang="ts">
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ErrorList from '@/Components/Planning/ErrorList.vue';
import FormField from '@/Components/Planning/FormField.vue';
import KpiSummary from '@/Components/Planning/KpiSummary.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import WeekdayPicker from '@/Components/Planning/WeekdayPicker.vue';
import { formatDate } from '@/lib/format';
import { shortDate } from '@/lib/planning';
import type { Choice, Errors, KpiViewData } from '@/types/planning';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Decision = { decision: string; replacement: number | null; times_per_week: number | null; weekdays: number[]; target: string; range_min: string; range_max: string };
type ReviewGoal = { id: number; title: string; commitment: string; priority: boolean; paused: boolean; adjust: string | null; kpis: { id: number; view: KpiViewData; corrected: string | null }[] };
const props = defineProps<{
    week: { start: string; label: string; previous: string; next: string | null; closes_on: string; can_close: boolean; effective_from: string };
    closed: boolean; questions: Record<string, string>; answers: Record<string, string>; decisions: Record<string, Decision>;
    tracks: { id: number; name: string; color: string; goals: ReviewGoal[] }[];
    replacements: { id: number; title: string; track_id: number }[]; history: string[]; decisionOptions: Choice[];
}>();

const form = useForm({ answers: { ...props.answers }, decisions: JSON.parse(JSON.stringify(props.decisions)) as Record<string, Decision> });
const errors = computed(() => form.errors as Errors);
const saved = ref('');
const saveDraft = () => {
    if (props.closed) return;
    saved.value = '';
    form.put(route('planning.review.draft', props.week.start), { preserveScroll: true, preserveState: true, onSuccess: () => { saved.value = 'Rascunho salvo.'; } });
};
const close = () => form.post(route('planning.review.close', props.week.start), { preserveScroll: 'errors' });
const choices = (goal: ReviewGoal) => props.decisionOptions.filter(option => (option.value !== 'replace' || goal.priority) && (option.value !== 'adjust' || goal.adjust));
const error = (id: number, field: string) => errors.value[`decisions.${id}.${field}`] ?? errors.value[`decisions.${id}`];
</script>

<template>
  <PlanningShell title="Revisão semanal">
    <PageHeader title="O que consegui fazer?" :subtitle="`Semana de ${week.label}${closed ? ', revisão fechada' : ''}`">
      <template #actions>
        <Link class="cp-button-quiet" :href="route('planning.review', week.previous)">Semana anterior</Link>
        <Link v-if="week.next" class="cp-button-quiet" :href="route('planning.review', week.next)">Semana seguinte</Link>
      </template>
    </PageHeader>
    <ErrorList :keys="['close', 'priority', 'kpis', 'effective', 'times_per_week', 'weekdays', 'schedule', 'decisions', 'answers']" />
    <EmptyState v-if="!tracks.length" title="Nenhuma meta estava em vigor nesta semana" />
    <form v-else class="space-y-5" @submit.prevent="saveDraft" @change="saveDraft">
      <Card v-for="track in tracks" :key="track.id" :class="`cp-tone-${track.color}`">
        <div class="p-5 sm:p-6">
          <h2 class="text-lg font-semibold text-(--tone) wrap-anywhere">{{ track.name }}</h2>
          <div class="divide-y divide-(--color-border)">
            <article v-for="goal in track.goals" :key="goal.id" class="space-y-4 py-5 last:pb-0">
              <div>
                <h3 class="text-base font-semibold wrap-anywhere"><Link class="underline-offset-4 hover:underline" :href="route('planning.goals.show', goal.id)">{{ goal.title }}</Link></h3>
                <p class="cp-hint wrap-anywhere">{{ goal.commitment }}{{ goal.priority ? ' (prioridade)' : '' }}{{ goal.paused ? ' (em pausa)' : '' }}</p>
              </div>
              <div class="grid gap-5 sm:grid-cols-2"><KpiSummary v-for="kpi in goal.kpis" :key="kpi.id" :view="kpi.view" :corrected="kpi.corrected" /></div>
              <div v-if="!closed && form.decisions[goal.id]" class="grid items-start gap-4 sm:grid-cols-2">
                <FormField v-model="form.decisions[goal.id].decision" label="E na próxima semana?" :error="errors[`decisions.${goal.id}.decision`]"><option v-for="option in choices(goal)" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
                <template v-if="form.decisions[goal.id].decision === 'adjust'">
                  <FormField v-if="goal.adjust === 'flexible'" v-model="form.decisions[goal.id].times_per_week" label="Vezes por semana" type="number" min="1" max="7" :error="error(goal.id, 'times_per_week')" />
                  <WeekdayPicker v-else-if="goal.adjust === 'weekdays'" v-model="form.decisions[goal.id].weekdays" class="sm:col-span-2" :error="error(goal.id, 'weekdays')" />
                  <FormField v-else-if="goal.adjust === 'target'" v-model="form.decisions[goal.id].target" label="Novo alvo" inputmode="decimal" :error="error(goal.id, 'target')" />
                  <div v-else-if="goal.adjust === 'range'" class="grid grid-cols-2 gap-3"><FormField v-model="form.decisions[goal.id].range_min" label="Mínimo" inputmode="decimal" :error="error(goal.id, 'range_min')" /><FormField v-model="form.decisions[goal.id].range_max" label="Máximo" inputmode="decimal" :error="error(goal.id, 'range_max')" /></div>
                </template>
                <FormField v-else-if="form.decisions[goal.id].decision === 'replace'" v-model="form.decisions[goal.id].replacement" label="Nova prioridade" :error="error(goal.id, 'replacement')">
                  <option :value="null">Escolha uma meta</option>
                  <option v-for="option in replacements.filter(item => item.track_id === track.id && item.id !== goal.id)" :key="option.id" :value="option.id">{{ option.title }}</option>
                </FormField>
              </div>
            </article>
          </div>
        </div>
      </Card>
      <Card title="O que ajustar?">
        <div class="space-y-5 p-5 sm:p-6">
          <div v-for="(question, key) in questions" :key="key">
            <template v-if="closed"><h3 class="text-sm font-semibold">{{ question }}</h3><p class="text-sm wrap-anywhere whitespace-pre-line">{{ answers[key] || 'Sem resposta' }}</p></template>
            <template v-else><label class="mb-1.5 block text-sm font-semibold" :for="`resposta-${key}`">{{ question }}</label><textarea :id="`resposta-${key}`" v-model="form.answers[key]" rows="3" maxlength="2000" class="form-control"></textarea><InputError :message="errors[`answers.${key}`]" /></template>
          </div>
          <template v-if="!closed">
            <div class="flex flex-wrap items-center gap-2">
              <button v-if="week.can_close" type="button" class="cp-button" :disabled="form.processing" @click="close">Fechar revisão</button>
              <button class="cp-button-quiet" :disabled="form.processing">Salvar rascunho</button>
              <p role="status" class="cp-hint">{{ saved }}</p>
            </div>
            <p class="cp-hint">{{ week.can_close ? `As mudanças escolhidas valem a partir de ${formatDate(week.effective_from)}.` : `Os números continuam sendo recalculados. Você pode fechar a partir de domingo, ${shortDate(week.closes_on)}.` }}</p>
          </template>
        </div>
      </Card>
    </form>
    <section v-if="history.length" class="mt-8"><h2 class="text-lg font-semibold">Revisões fechadas</h2><ul class="mt-2 flex flex-wrap gap-x-4"><li v-for="date in history" :key="date"><Link class="cp-button-text" :href="route('planning.review', date)">{{ formatDate(date) }}</Link></li></ul></section>
  </PlanningShell>
</template>
