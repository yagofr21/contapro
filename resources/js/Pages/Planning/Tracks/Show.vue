<script setup lang="ts">
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ErrorList from '@/Components/Planning/ErrorList.vue';
import FormField from '@/Components/Planning/FormField.vue';
import KpiSummary from '@/Components/Planning/KpiSummary.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import { formatDate } from '@/lib/format';
import type { Choice, GoalCard, Track } from '@/types/planning';
import { Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, reactive } from 'vue';

const props = defineProps<{ track: Track; priorityId: number | null; goals: GoalCard[]; statuses: Choice[]; today: string }>();
const filters = reactive({ period: '', type: '', state: '' });
const types = computed(() => [...new Set(props.goals.map(goal => goal.type))].sort((a, b) => a.localeCompare(b)));
const running = (goal: GoalCard) => goal.status === 'active' || goal.status === 'maintenance';
const filtered = computed(() => props.goals.filter(goal =>
    (!filters.type || goal.type === filters.type)
    && (!filters.state || (filters.state === 'paused' ? running(goal) && goal.paused : goal.status === filters.state))
    && (!filters.period
        || (filters.period === 'now' && goal.starts_on <= props.today && goal.ends_on >= props.today)
        || (filters.period === 'next' && goal.starts_on > props.today)
        || (filters.period === 'past' && goal.ends_on < props.today))));
const groups = computed(() => [
    ...types.value.map(type => ({ title: type, goals: filtered.value.filter(goal => goal.status === 'active' && goal.type === type) })),
    { title: 'Em manutenção', goals: filtered.value.filter(goal => goal.status === 'maintenance') },
    { title: 'Concluídas e arquivadas', goals: filtered.value.filter(goal => !running(goal)) },
].filter(group => group.goals.length));
const clear = () => Object.assign(filters, { period: '', type: '', state: '' });
const prioritize = (goal: GoalCard) => router.post(route('planning.goals.prioritize', goal.id), {}, { preserveScroll: true, preserveState: true });
</script>

<template>
  <PlanningShell :title="track.name">
    <div :class="`cp-tone-${track.color}`">
      <Link class="cp-button-text -ml-2" :href="route('planning.tracks.index', { ano: track.year })">Trilhas de {{ track.year }}</Link>
      <PageHeader :title="track.name" :subtitle="track.active ? undefined : 'Trilha arquivada'">
        <template #actions><Link v-if="track.active" class="cp-button" :href="route('planning.goals.create', { trilha: track.id })"><Plus :size="18" aria-hidden="true" />Nova meta</Link></template>
      </PageHeader>
      <ErrorList :keys="['priority']" />
      <EmptyState v-if="!goals.length" title="Ainda não há metas aqui" description="Comece com uma só e deixe as outras ideias para depois." />
      <template v-else>
        <div class="mb-6 grid gap-3 sm:grid-cols-3">
          <FormField v-model="filters.period" label="Período"><option value="">Todos</option><option value="now">Em vigor hoje</option><option value="next">Ainda vão começar</option><option value="past">Prazo encerrado</option></FormField>
          <FormField v-model="filters.type" label="Tipo"><option value="">Todos</option><option v-for="type in types" :key="type" :value="type">{{ type }}</option></FormField>
          <FormField v-model="filters.state" label="Estado"><option value="">Todos</option><option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option><option value="paused">Em pausa</option></FormField>
        </div>
        <EmptyState v-if="!groups.length" title="Nenhuma meta com esses filtros"><template #action><button type="button" class="cp-button-quiet" @click="clear">Limpar filtros</button></template></EmptyState>
        <div class="space-y-5">
          <Card v-for="group in groups" :key="group.title" :title="group.title">
            <ul class="divide-y divide-(--color-border) px-5 sm:px-6">
              <li v-for="goal in group.goals" :key="goal.id" class="grid gap-4 py-5 md:grid-cols-2 md:gap-10">
                <div class="min-w-0">
                  <h3 class="text-base font-semibold wrap-anywhere"><Link class="underline-offset-4 hover:underline" :href="route('planning.goals.show', goal.id)">{{ goal.title }}</Link></h3>
                  <p class="text-sm wrap-anywhere">{{ goal.commitment }}</p>
                  <p class="cp-hint mt-1">{{ goal.hint }}. De {{ formatDate(goal.starts_on) }} a {{ formatDate(goal.ends_on) }}</p>
                  <p v-if="goal.id === priorityId" class="mt-2 text-sm font-semibold text-(--tone)">Prioridade da trilha</p>
                  <button v-else-if="goal.status === 'active' && track.active" type="button" class="cp-button-text -ml-2" @click="prioritize(goal)">Tornar prioridade<span class="sr-only">: {{ goal.title }}</span></button>
                </div>
                <KpiSummary :view="goal.primary" />
              </li>
            </ul>
          </Card>
        </div>
      </template>
    </div>
  </PlanningShell>
</template>
