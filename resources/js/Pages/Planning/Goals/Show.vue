<script setup lang="ts">
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ErrorList from '@/Components/Planning/ErrorList.vue';
import FormField from '@/Components/Planning/FormField.vue';
import GoalActions from '@/Components/Planning/GoalActions.vue';
import GoalSteps from '@/Components/Planning/GoalSteps.vue';
import KpiSummary from '@/Components/Planning/KpiSummary.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import WeekdayPicker from '@/Components/Planning/WeekdayPicker.vue';
import WeekTrail from '@/Components/Planning/WeekTrail.vue';
import { confirmRemoval } from '@/lib/confirmation';
import { formatDate } from '@/lib/format';
import type { ChartData, Errors, GoalCard, KpiOptions, KpiViewData, Track } from '@/types/planning';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Pin } from '@lucide/vue';
import { computed, defineAsyncComponent, ref } from 'vue';

const KpiChart = defineAsyncComponent(() => import('@/Components/Planning/KpiChart.vue'));

type KpiRow = { id: number; role: string; method: string; period: string; pinned: boolean; financial_goal_id: number | null; view: KpiViewData; chart: ChartData | null };
type Milestone = { id: number; title: string; weight: string; due_on: string | null; completed_on: string | null };
type Measurement = { id: number; kpi: string; display: string; input: string; date: string; note: string | null; voided: boolean };
const props = defineProps<{
    today: string; track: Track; goal: GoalCard; isPriority: boolean; method: string; canCompletePast: boolean; kpis: KpiRow[]; milestones: Milestone[];
    occurrences: string[]; measurements: Measurement[]; options: KpiOptions;
    settings: { schedule: string; weekdays: number[]; times_per_week: number | null; target: string; initial: string; range_min: string; range_max: string; distribution: string };
}>();

const keep = { preserveScroll: true, preserveState: true };
const busy = ref(false);
const visit = (method: 'post' | 'put' | 'patch' | 'delete', url: string, data: Record<string, string | boolean> = {}, onFinish?: () => void) => router.visit(url, {
    method, data, ...keep, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; onFinish?.(); },
});
const sections = computed(() => [
    { role: 'execution', title: 'O que foi feito', help: 'Execução das ações, sem presumir resultado.' },
    { role: 'result', title: 'Resultado obtido', help: 'O que mudou de fato, segundo os registros.' },
].map(section => ({ ...section, kpis: props.kpis.filter(kpi => kpi.role === section.role) })).filter(section => section.kpis.length));
const running = computed(() => props.goal.status === 'active' || props.goal.status === 'maintenance');

const toggleMilestone = (item: Milestone, event: Event) => {
    const input = event.target as HTMLInputElement;
    visit('patch', route('planning.milestones.update', item.id), { done: input.checked }, () => { input.checked = props.milestones.find(row => row.id === item.id)?.completed_on !== null; });
};
const removeMilestone = async (item: Milestone) => { if (await confirmRemoval(`Remover a etapa “${item.title}”? O peso total será recalculado.`)) visit('delete', route('planning.milestones.destroy', item.id)); };
const removeStep = async (id: number, title: string) => { if (await confirmRemoval(`Remover o passo “${title}”?`)) visit('delete', route('planning.steps.destroy', id)); };

const milestoneForm = useForm({ title: '', weight: '1', due_on: '' });
const addMilestone = () => milestoneForm.post(route('planning.milestones.store', props.goal.id), { ...keep, onSuccess: () => milestoneForm.reset() });
const stepForm = useForm({ title: '' });
const addStep = () => stepForm.post(route('planning.steps.store', props.goal.id), { ...keep, onSuccess: () => stepForm.reset() });
const past = useForm({ date: '' });
const completePast = () => past.post(route('planning.occurrences.store', props.goal.id), { ...keep, onSuccess: () => past.reset() });
const correcting = ref<number | null>(null);
const correction = useForm({ value: '', date: '' });
const startCorrection = (item: Measurement) => { correction.clearErrors(); correction.value = item.input; correction.date = item.date; correcting.value = item.id; };
const saveCorrection = (id: number) => correction.patch(route('planning.measurements.update', id), { ...keep, onSuccess: () => { correcting.value = null; } });

const texts = useForm({ title: props.goal.title, commitment: props.goal.commitment });
const effective = ref('next');
const schedule = useForm({ schedule: props.settings.schedule, weekdays: [...props.settings.weekdays], times_per_week: props.settings.times_per_week });
const saveSchedule = () => schedule.transform(data => ({ ...data, effective: effective.value })).put(route('planning.goals.schedule', props.goal.id), keep);
const limits = useForm({ target: props.settings.target, initial: props.settings.initial, range_min: props.settings.range_min, range_max: props.settings.range_max, distribution: props.settings.distribution });
const saveLimits = () => limits.transform(data => ({ ...data, effective: effective.value })).put(route('planning.goals.limits', props.goal.id), keep);
const limitErrors = computed(() => limits.errors as Errors);
const setStatus = (status: string) => visit('put', route('planning.goals.status', props.goal.id), { status });
</script>

<template>
  <PlanningShell :title="goal.title">
    <div :class="`cp-tone-${track.color}`">
      <Link class="cp-button-text -ml-2" :href="route('planning.tracks.show', track.id)">{{ track.name }}</Link>
      <PageHeader :title="goal.title" :subtitle="goal.commitment" />
      <ul class="cp-hint mb-6 flex flex-wrap gap-x-5">
        <li>{{ goal.type }}</li><li>{{ goal.status_label }}</li><li>De {{ formatDate(goal.starts_on) }} a {{ formatDate(goal.ends_on) }}</li>
        <li v-if="isPriority" class="font-semibold text-(--tone)">Prioridade da trilha</li>
      </ul>
      <ErrorList :keys="['effective', 'priority', 'kpis', 'milestones']" />

      <div class="space-y-5">
        <Card>
          <div class="grid gap-6 p-5 sm:p-6 md:grid-cols-2">
            <div class="min-w-0">
              <h2 class="text-lg font-semibold wrap-anywhere">{{ goal.milestone?.title ?? 'Agora' }}</h2>
              <p class="cp-hint mb-3">{{ goal.hint }}</p>
              <GoalActions :goal="goal" />
              <GoalSteps :steps="goal.steps" />
            </div>
            <WeekTrail v-if="goal.trail.length" :days="goal.trail" />
          </div>
        </Card>

        <Card v-for="section in sections" :key="section.role" :title="section.title" :subtitle="section.help">
          <div class="divide-y divide-(--color-border) px-5 sm:px-6">
            <div v-for="kpi in section.kpis" :key="kpi.id" class="space-y-4 py-5">
              <KpiSummary :view="kpi.view" large />
              <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="cp-hint">Origem: {{ kpi.view.source.toLocaleLowerCase('pt-BR') }}. Período: {{ kpi.period }}.</p>
                <button type="button" class="cp-button-text" :aria-pressed="kpi.pinned" :disabled="busy" @click="visit('patch', route('planning.kpis.pin', kpi.id), { pinned: !kpi.pinned })"><Pin :size="16" aria-hidden="true" />{{ kpi.pinned ? 'Desafixar da trilha' : 'Fixar na trilha' }}<span class="sr-only">: {{ kpi.view.name }}</span></button>
              </div>
              <template v-if="kpi.method === 'financial_balance'">
                <p v-if="kpi.financial_goal_id" class="text-sm">Alvo e contas são alterados na meta financeira. <Link class="cp-button-text" :href="route('goals.edit', kpi.financial_goal_id)">Abrir meta financeira</Link></p>
                <p v-else class="text-sm">As revisões fechadas continuam guardadas. Para voltar a medir, crie uma nova meta com outra fonte.</p>
              </template>
              <KpiChart v-if="kpi.chart" :data="kpi.chart" :name="kpi.view.name" />
              <template v-if="kpi.method === 'milestones'">
                <ul class="divide-y divide-(--color-border)">
                  <li v-for="item in milestones" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 py-1">
                    <label class="flex min-h-11 min-w-0 items-center gap-3 text-sm">
                      <input type="checkbox" class="cp-check" :checked="item.completed_on !== null" :disabled="busy" @change="toggleMilestone(item, $event)" />
                      <span class="wrap-anywhere">{{ item.title }}<span class="cp-hint block">Peso {{ item.weight }}{{ item.completed_on ? `, concluída em ${formatDate(item.completed_on)}` : item.due_on ? `, ${item.due_on < today ? 'venceu em' : 'até'} ${formatDate(item.due_on)}` : '' }}</span></span>
                    </label>
                    <button v-if="!item.completed_on && milestones.length > 1" type="button" class="cp-button-text" @click="removeMilestone(item)">Remover<span class="sr-only"> {{ item.title }}</span></button>
                  </li>
                </ul>
                <form class="grid grid-cols-2 items-end gap-3 sm:grid-cols-[1fr_5rem_10rem_auto]" @submit.prevent="addMilestone">
                  <FormField v-model="milestoneForm.title" class="col-span-2 sm:col-span-1" label="Nova etapa" maxlength="120" :error="milestoneForm.errors.title" />
                  <FormField v-model="milestoneForm.weight" label="Peso" inputmode="decimal" :error="milestoneForm.errors.weight" />
                  <FormField v-model="milestoneForm.due_on" label="Prazo" type="date" :error="milestoneForm.errors.due_on" />
                  <button class="cp-button-quiet" :disabled="milestoneForm.processing">Adicionar</button>
                </form>
              </template>
            </div>
          </div>
        </Card>

        <Card title="Histórico">
          <div class="space-y-4 p-5 sm:p-6">
            <form v-if="canCompletePast" class="flex flex-wrap items-end gap-2" @submit.prevent="completePast">
              <FormField v-model="past.date" label="Marcar ação de outro dia" type="date" required :min="goal.starts_on" :max="today" :error="past.errors.date" />
              <button class="cp-button-quiet" :disabled="past.processing">Marcar como feita</button>
            </form>
            <p v-if="!occurrences.length && !measurements.length" class="cp-hint">Nada registrado ainda. O primeiro registro aparece aqui.</p>
            <details v-if="occurrences.length" :open="occurrences.length <= 7">
              <summary class="cp-button-text -ml-2">Ações concluídas ({{ occurrences.length }})</summary>
              <ul class="divide-y divide-(--color-border)">
                <li v-for="date in occurrences" :key="date" class="flex items-center justify-between gap-2 text-sm"><span class="tabular-nums">{{ formatDate(date) }}</span><button type="button" class="cp-button-text" :disabled="busy" @click="visit('delete', route('planning.occurrences.destroy', [goal.id, date]))">Desfazer<span class="sr-only"> ação de {{ formatDate(date) }}</span></button></li>
              </ul>
            </details>
            <details v-if="measurements.length" :open="measurements.length <= 7">
              <summary class="cp-button-text -ml-2">Valores registrados ({{ measurements.length }})</summary>
              <ul class="divide-y divide-(--color-border)">
                <li v-for="item in measurements" :key="item.id" class="py-2 text-sm">
                  <form v-if="correcting === item.id" class="grid grid-cols-2 items-end gap-3 sm:grid-cols-[1fr_1fr_auto]" @submit.prevent="saveCorrection(item.id)">
                    <FormField v-model="correction.value" label="Valor" inputmode="decimal" :error="correction.errors.value" />
                    <FormField v-model="correction.date" label="Data" type="date" :max="today" :error="correction.errors.date" />
                    <div class="col-span-2 flex gap-2 sm:col-span-1"><button class="cp-button" :disabled="correction.processing">Salvar</button><button type="button" class="cp-button-quiet" @click="correcting = null">Cancelar</button></div>
                  </form>
                  <div v-else class="flex flex-wrap items-center justify-between gap-x-4">
                    <p class="min-w-0 wrap-anywhere" :class="item.voided ? 'text-stone-600 line-through dark:text-slate-400' : ''"><strong class="tabular-nums">{{ item.display }}</strong> em {{ formatDate(item.date) }}<span class="cp-hint block">{{ item.kpi }}{{ item.note ? `: ${item.note}` : '' }}</span></p>
                    <div class="flex">
                      <button v-if="item.voided" type="button" class="cp-button-text" :disabled="busy" @click="visit('post', route('planning.measurements.restore', item.id))">Restaurar</button>
                      <template v-else><button type="button" class="cp-button-text" @click="startCorrection(item)">Corrigir</button><button type="button" class="cp-button-text" :disabled="busy" @click="visit('delete', route('planning.measurements.destroy', item.id))">Remover</button></template>
                    </div>
                  </div>
                </li>
              </ul>
            </details>
          </div>
        </Card>

        <Card>
          <details class="p-5 sm:p-6">
            <summary class="min-h-11 cursor-pointer content-center text-lg font-semibold">Ajustar meta</summary>
            <div class="mt-4 space-y-8">
              <form class="space-y-4" @submit.prevent="texts.patch(route('planning.goals.update', goal.id), keep)">
                <FormField v-model="texts.title" label="Título" maxlength="120" :error="texts.errors.title" />
                <FormField v-model="texts.commitment" label="Compromisso" maxlength="255" :error="texts.errors.commitment" />
                <button class="cp-button-quiet" :disabled="texts.processing">Salvar textos</button>
              </form>
              <fieldset v-if="method !== 'milestones'">
                <legend class="mb-1.5 text-sm font-semibold">Mudanças de agenda e alvo valem</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                  <label class="cp-choice"><input v-model="effective" type="radio" class="cp-check" name="effective" value="next" />A partir da próxima semana</label>
                  <label class="cp-choice"><input v-model="effective" type="radio" class="cp-check" name="effective" value="now" />A partir de hoje</label>
                </div>
              </fieldset>
              <form v-if="method !== 'milestones'" class="space-y-4" @submit.prevent="saveSchedule">
                <FormField v-model="schedule.schedule" label="Agenda" :error="schedule.errors.schedule"><option v-for="option in options.schedules" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
                <WeekdayPicker v-if="schedule.schedule === 'weekdays'" v-model="schedule.weekdays" :error="schedule.errors.weekdays" />
                <FormField v-else-if="schedule.schedule === 'flexible'" v-model="schedule.times_per_week" label="Vezes por semana" type="number" min="1" max="7" :error="schedule.errors.times_per_week" />
                <button class="cp-button-quiet" :disabled="schedule.processing">Salvar agenda</button>
              </form>
              <form v-if="['sum', 'baseline', 'range'].includes(method)" class="space-y-4" @submit.prevent="saveLimits">
                <div class="grid gap-4 sm:grid-cols-2">
                  <template v-if="method === 'range'">
                    <FormField v-model="limits.range_min" label="Mínimo" inputmode="decimal" :error="limitErrors.range_min" />
                    <FormField v-model="limits.range_max" label="Máximo" inputmode="decimal" :error="limitErrors.range_max" />
                  </template>
                  <template v-else>
                    <FormField v-if="method === 'baseline'" v-model="limits.initial" label="Valor inicial" inputmode="decimal" :error="limitErrors.initial" />
                    <FormField v-model="limits.target" label="Alvo" inputmode="decimal" :error="limitErrors.target" />
                    <FormField v-if="method === 'sum'" v-model="limits.distribution" label="Ritmo esperado" :error="limitErrors.distribution"><option v-for="option in options.distributions" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
                  </template>
                </div>
                <button class="cp-button-quiet" :disabled="limits.processing">Salvar alvo</button>
              </form>
              <div>
                <form class="flex flex-wrap items-end gap-2" @submit.prevent="addStep"><FormField v-model="stepForm.title" class="flex-1 basis-56" label="Novo passo curto" maxlength="120" :error="stepForm.errors.title" /><button class="cp-button-quiet" :disabled="stepForm.processing">Adicionar passo</button></form>
                <ul class="mt-2 text-sm"><li v-for="item in goal.steps" :key="item.id" class="flex items-center justify-between gap-2"><span class="min-w-0 wrap-anywhere">{{ item.title }}</span><button type="button" class="cp-button-text" @click="removeStep(item.id, item.title)">Remover<span class="sr-only"> {{ item.title }}</span></button></li></ul>
              </div>
            </div>
          </details>
        </Card>

        <Card title="Situação" subtitle="O histórico é mantido em qualquer mudança.">
          <div class="flex flex-wrap gap-2 p-5 sm:p-6">
            <template v-if="running">
              <button v-if="!isPriority && goal.status === 'active'" type="button" class="cp-button-quiet" :disabled="busy" @click="visit('post', route('planning.goals.prioritize', goal.id))">Tornar prioridade</button>
              <button type="button" class="cp-button-quiet" :disabled="busy" @click="visit('put', route('planning.goals.pause', goal.id), { paused: !goal.paused })">{{ goal.paused ? 'Retomar' : 'Pausar' }}</button>
              <button type="button" class="cp-button-quiet" :disabled="busy" @click="setStatus(goal.status === 'active' ? 'maintenance' : 'active')">{{ goal.status === 'active' ? 'Colocar em manutenção' : 'Voltar ao foco' }}</button>
              <button type="button" class="cp-button-quiet" :disabled="busy" @click="setStatus('completed')">Concluir meta</button>
              <button type="button" class="cp-button-quiet" :disabled="busy" @click="setStatus('archived')">Arquivar</button>
            </template>
            <button v-else type="button" class="cp-button-quiet" :disabled="busy" @click="setStatus('active')">Reabrir meta</button>
          </div>
        </Card>
      </div>
    </div>
  </PlanningShell>
</template>
