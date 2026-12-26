<script setup lang="ts">
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import GoalActions from '@/Components/Planning/GoalActions.vue';
import GoalSteps from '@/Components/Planning/GoalSteps.vue';
import KpiSummary from '@/Components/Planning/KpiSummary.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import WeekTrail from '@/Components/Planning/WeekTrail.vue';
import { uuid } from '@/lib/planning';
import type { GoalCard, Track } from '@/types/planning';
import { Link, useForm } from '@inertiajs/vue3';
import { Route as RouteIcon } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{ today: string; year: number; lanes: { track: Track; main: GoalCard | null; others: GoalCard[]; has_goals: boolean }[] }>();
const date = computed(() => {
    const text = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' }).format(new Date(`${props.today}T00:00:00Z`));
    return text.charAt(0).toUpperCase() + text.slice(1);
});
const idea = useForm({ text: '', client_key: uuid() });
const capture = () => idea.post(route('planning.inbox.store'), { preserveScroll: true, preserveState: true, onSuccess: () => { idea.text = ''; idea.client_key = uuid(); } });
</script>

<template>
  <PlanningShell title="Metas & Evolução">
    <PageHeader title="O que posso fazer hoje?" :subtitle="date" />
    <p v-if="lanes.length && year > Number(today.slice(0, 4))" class="mb-4 rounded-xl border border-(--color-border-strong) px-4 py-3 text-sm">Este é o seu plano de {{ year }}. As ações abrem no início de cada meta.</p>
    <EmptyState v-if="!lanes.length" :icon="RouteIcon" title="Escolha até três trilhas para o ano" description="Cada trilha é uma área da vida com uma meta prioritária. A próxima ação de cada uma aparece aqui, todos os dias.">
      <template #action><Link :href="route('planning.tracks.index')" class="cp-button">Escolher trilhas</Link></template>
    </EmptyState>
    <div class="space-y-5">
      <Card v-for="lane in lanes" :key="lane.track.id" :class="`cp-tone-${lane.track.color}`">
        <div class="p-5 sm:p-6">
          <h2 class="text-base font-semibold text-(--tone)"><Link :href="route('planning.tracks.show', lane.track.id)" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">{{ lane.track.name }}</Link></h2>
          <div v-if="lane.main" class="mt-1 grid gap-6 md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] md:gap-10">
            <div class="min-w-0">
              <p class="text-2xl leading-tight font-semibold tracking-tight wrap-anywhere">{{ lane.main.milestone?.title ?? lane.main.commitment }}</p>
              <p class="mt-1 text-sm" :class="lane.main.state === 'done' ? 'font-semibold text-(--tone)' : 'text-stone-600 dark:text-slate-400'">{{ lane.main.hint }}</p>
              <GoalActions class="mt-4" :goal="lane.main" />
              <GoalSteps v-if="lane.main.state !== 'idle'" :steps="lane.main.steps" />
            </div>
            <div class="min-w-0 space-y-4">
              <WeekTrail v-if="lane.main.trail.length" :days="lane.main.trail" />
              <KpiSummary :view="lane.main.primary" />
              <Link class="cp-button-text -ml-2" :href="route('planning.goals.show', lane.main.id)">Abrir meta<span class="sr-only">: {{ lane.main.title }}</span></Link>
            </div>
          </div>
          <div v-else class="mt-1">
            <p class="text-sm">{{ lane.has_goals ? 'Esta trilha está sem prioridade definida.' : 'Defina a meta prioritária desta trilha.' }}</p>
            <Link :href="lane.has_goals ? route('planning.tracks.show', lane.track.id) : route('planning.goals.create', { trilha: lane.track.id })" class="cp-button-quiet mt-3">{{ lane.has_goals ? 'Escolher prioridade' : 'Criar meta' }}</Link>
          </div>
          <details v-if="lane.others.length" class="mt-4 border-t border-(--color-border) pt-2">
            <summary class="cp-button-text -ml-2">Outras ações desta trilha ({{ lane.others.length }})</summary>
            <ul class="divide-y divide-(--color-border)">
              <li v-for="goal in lane.others" :key="goal.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                <div class="min-w-0"><Link class="font-semibold underline-offset-4 wrap-anywhere hover:underline" :href="route('planning.goals.show', goal.id)">{{ goal.milestone?.title ?? goal.commitment }}</Link><p class="cp-hint">{{ goal.hint }}</p></div>
                <GoalActions :goal="goal" />
              </li>
            </ul>
          </details>
        </div>
      </Card>
    </div>
    <form class="mt-8 max-w-2xl" @submit.prevent="capture">
      <FormField v-model="idea.text" label="Guardar uma ideia para depois" maxlength="500" placeholder="Ex.: aprender violão…" :error="idea.errors.text" />
      <button class="cp-button-quiet mt-2" :disabled="idea.processing">Guardar ideia</button>
    </form>
  </PlanningShell>
</template>
