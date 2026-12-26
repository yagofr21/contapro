<script setup lang="ts">
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ErrorList from '@/Components/Planning/ErrorList.vue';
import FormField from '@/Components/Planning/FormField.vue';
import KpiEditor from '@/Components/Planning/KpiEditor.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import WeekdayPicker from '@/Components/Planning/WeekdayPicker.vue';
import { editableKpi, uuid } from '@/lib/planning';
import type { Errors, FinancialGoalOption, GoalType, KpiForm, KpiOptions, Track } from '@/types/planning';
import { Link, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{
    today: string; tracks: (Track & { active_goals: number })[]; types: GoalType[]; trackId: number | null;
    idea: { id: number; body: string } | null; financialGoals: FinancialGoalOption[]; options: KpiOptions;
}>();

const steps = ['Trilha', 'Tipo', 'Compromisso', 'Indicadores', 'Agenda'];
const titles = ['Em qual trilha?', 'Que tipo de meta é esta?', 'Escreva o compromisso', 'Como você vai medir?', 'Quando acontece?'];
type MilestoneForm = { title: string; weight: string; due_on: string };
const form = useForm({
    client_key: uuid(), track_id: null as number | null, type_id: null as number | null, inbox_item_id: props.idea?.id ?? null,
    title: props.idea?.body.slice(0, 120) ?? '', verb: '', action: '', when: '', steps: '',
    kpis: [] as KpiForm[], milestones: [] as MilestoneForm[],
    starts_on: '', ends_on: '', schedule: 'flexible', weekdays: [1, 2, 3, 4, 5], times_per_week: 3 as number | null, make_priority: true,
});
const errors = computed(() => form.errors as Errors);
const step = ref(0);
const heading = ref<HTMLElement | null>(null);
const go = (target: number) => { step.value = target; nextTick(() => heading.value?.focus()); };

const track = computed(() => props.tracks.find(item => item.id === form.track_id));
const type = computed(() => props.types.find(item => item.id === form.type_id));
const primary = computed(() => form.kpis.find(kpi => kpi.is_primary));
const hasField = (field: string) => type.value?.fields.includes(field) ?? false;
const preview = computed(() => ['Vou', form.verb, form.action, form.when].map(part => part.trim()).filter(Boolean).join(' '));

const chooseTrack = () => {
    if (!track.value) return;
    const { year } = track.value;
    form.starts_on = props.today > `${year}-01-01` ? props.today : `${year}-01-01`;
    form.ends_on = `${year}-12-31`;
    form.make_priority = track.value.active_goals === 0;
};
const chooseType = () => {
    if (!type.value) return;
    form.kpis = type.value.kpi_templates.map(editableKpi);
    const daily = ['range', 'baseline'].includes(primary.value?.method ?? '');
    form.schedule = !hasField('schedule') || primary.value?.method === 'sum' ? 'none' : daily ? 'weekdays' : 'flexible';
    form.weekdays = daily ? [1, 2, 3, 4, 5, 6, 7] : [1, 2, 3, 4, 5];
    form.milestones = hasField('milestones') ? [{ title: '', weight: '1', due_on: '' }] : [];
};
if (props.tracks.some(item => item.id === props.trackId)) {
    form.track_id = props.trackId;
    chooseTrack();
    step.value = 1;
}

/** Conferência imediata do obrigatório; o servidor valida tudo ao salvar. */
const missing = (): Errors => {
    const found: Errors = {};
    const need = (key: string, value: unknown, message = 'Preencha este campo.') => { if (value === null || value === undefined || String(value).trim() === '') found[key] = message; };
    if (step.value === 0) need('track_id', form.track_id, 'Escolha uma trilha ativa.');
    if (step.value === 1) need('type_id', form.type_id, 'Escolha um tipo de meta.');
    if (step.value === 2) for (const key of ['title', 'verb', 'action', 'when'] as const) need(key, form[key]);
    if (step.value === 3) {
        form.kpis.forEach((kpi, index) => {
            need(`kpis.${index}.name`, kpi.name);
            if (kpi.method === 'sum' && kpi.is_primary && kpi.financial_goal_id === null) need(`kpis.${index}.target`, kpi.target);
            if (kpi.method === 'baseline') { need(`kpis.${index}.initial`, kpi.initial); need(`kpis.${index}.target`, kpi.target); }
            if (kpi.method === 'range') { need(`kpis.${index}.range_min`, kpi.range_min); need(`kpis.${index}.range_max`, kpi.range_max); }
        });
        if (primary.value?.method === 'milestones' && !form.milestones.some(item => item.title.trim())) found.milestones = 'Adicione ao menos uma etapa.';
    }
    return found;
};
const stepOf = (key: string) => {
    if (key === 'track_id' || key === 'track') return 0;
    if (key === 'type_id' || key === 'type') return 1;
    if (['title', 'verb', 'action', 'when', 'steps'].includes(key)) return 2;
    return key.startsWith('kpis') || key.startsWith('milestones') || key === 'financial_goal_id' ? 3 : 4;
};
const submit = () => {
    if (form.processing) return;
    form.clearErrors();
    const found = missing();
    if (Object.keys(found).length) { form.setError(found as Record<string, string>); return; }
    if (step.value < 4) { go(step.value + 1); return; }
    form.post(route('planning.goals.store'), { preserveScroll: true, onError: received => go(Math.min(...Object.keys(received).map(stepOf))) });
};
</script>

<template>
  <PlanningShell title="Nova meta">
    <div class="mx-auto max-w-2xl" :class="track ? `cp-tone-${track.color}` : ''">
      <PageHeader title="Nova meta" :subtitle="idea ? `A partir da ideia “${idea.body}”.` : undefined" />
      <EmptyState v-if="!tracks.length" title="Escolha uma trilha primeiro" description="Toda meta pertence a uma trilha do ano."><template #action><Link class="cp-button" :href="route('planning.tracks.index')">Escolher trilhas</Link></template></EmptyState>
      <template v-else>
        <ol class="mb-6 grid grid-cols-5 gap-1" aria-label="Etapas do cadastro">
          <li v-for="(label, index) in steps" :key="label" class="min-w-0">
            <button type="button" class="flex min-h-11 w-full flex-col gap-1 border-t-4 pt-2 text-left text-sm font-semibold" :class="index <= step ? 'border-brand-600 dark:border-brand-300' : 'border-(--color-border-strong) text-stone-600 dark:text-slate-400'" :disabled="index >= step" :aria-current="index === step ? 'step' : undefined" :aria-label="`${index + 1}. ${label}`" @click="go(index)"><span class="hidden sm:inline">{{ label }}</span><span class="sm:hidden">{{ index + 1 }}</span></button>
          </li>
        </ol>
        <form class="cp-card space-y-5 p-5 sm:p-6" novalidate @submit.prevent="submit">
          <h2 ref="heading" tabindex="-1" class="text-xl font-semibold tracking-tight outline-none">{{ titles[step] }}</h2>
          <fieldset v-if="step === 0" class="space-y-2">
            <legend class="sr-only">Trilha</legend>
            <label v-for="item in tracks" :key="item.id" class="cp-choice"><input v-model="form.track_id" type="radio" class="cp-check" name="track" :value="item.id" @change="chooseTrack" /><span class="wrap-anywhere">{{ item.name }} <span class="cp-hint">{{ item.year }}</span></span></label>
            <InputError :message="errors.track_id ?? errors.track" />
          </fieldset>
          <fieldset v-else-if="step === 1" class="space-y-2">
            <legend class="sr-only">Tipo</legend>
            <label v-for="item in types" :key="item.id" class="cp-choice"><input v-model="form.type_id" type="radio" class="cp-check" name="type" :value="item.id" @change="chooseType" /><span class="wrap-anywhere"><strong>{{ item.name }}</strong><span class="cp-hint block">{{ item.description }}</span></span></label>
            <InputError :message="errors.type_id ?? errors.type" />
          </fieldset>
          <template v-else-if="step === 2">
            <FormField v-model="form.title" label="Título curto" maxlength="120" placeholder="Ex.: Treinar…" :error="errors.title" />
            <div class="grid gap-4 sm:grid-cols-2">
              <FormField v-model="form.verb" label="Verbo" maxlength="40" placeholder="Ex.: treinar…" :error="errors.verb" />
              <FormField v-model="form.action" label="Ação" maxlength="120" placeholder="Ex.: musculação na academia…" :error="errors.action" />
            </div>
            <FormField v-model="form.when" label="Frequência ou prazo" maxlength="80" placeholder="Ex.: 4 vezes por semana…" :error="errors.when" />
            <div class="rounded-xl bg-(--cp-input) p-4" aria-live="polite"><p class="cp-hint">Prévia do compromisso</p><p class="text-xl font-semibold wrap-anywhere">{{ preview }}</p></div>
            <div v-if="hasField('steps')">
              <label for="passos" class="mb-1.5 block text-sm font-semibold">Passos curtos (opcional, um por linha)</label>
              <textarea id="passos" v-model="form.steps" rows="3" class="form-control" placeholder="Separar a roupa na véspera&#10;Sair de casa às 7h…"></textarea>
              <InputError class="mt-1" :message="errors.steps" />
            </div>
          </template>
          <template v-else-if="step === 3">
            <KpiEditor v-model="form.kpis" :options="options" :errors="errors" :financial-goals="financialGoals" with-targets />
            <fieldset v-if="hasField('milestones') || primary?.method === 'milestones'" class="min-w-0 space-y-3 rounded-2xl border border-(--color-border-strong) p-4">
              <legend class="px-2 text-sm font-semibold">Etapas do projeto</legend>
              <p class="cp-hint">Dê peso maior às etapas que representam mais avanço.</p>
              <div v-for="(milestone, index) in form.milestones" :key="index" class="grid grid-cols-2 gap-3 border-b border-(--color-border) pb-4 sm:grid-cols-[1fr_5rem_10rem]">
                <FormField v-model="milestone.title" class="col-span-2 sm:col-span-1" :label="`Etapa ${index + 1}`" maxlength="120" :error="errors[`milestones.${index}.title`]" />
                <FormField v-model="milestone.weight" label="Peso" inputmode="decimal" :error="errors[`milestones.${index}.weight`]" />
                <FormField v-model="milestone.due_on" label="Prazo" type="date" :error="errors[`milestones.${index}.due_on`]" />
                <button v-if="form.milestones.length > 1" type="button" class="cp-button-text justify-self-start" @click="form.milestones.splice(index, 1)">Remover etapa {{ index + 1 }}</button>
              </div>
              <InputError :message="errors.milestones" />
              <button v-if="form.milestones.length < 30" type="button" class="cp-button-quiet" @click="form.milestones.push({ title: '', weight: '1', due_on: '' })"><Plus :size="18" aria-hidden="true" />Adicionar etapa</button>
            </fieldset>
          </template>
          <template v-else>
            <div class="grid gap-4 sm:grid-cols-2">
              <FormField v-model="form.starts_on" label="Início" type="date" :error="errors.starts_on" />
              <FormField v-model="form.ends_on" label="Fim" type="date" :error="errors.ends_on" />
            </div>
            <template v-if="hasField('schedule')">
              <FormField v-model="form.schedule" label="Agenda" :error="errors.schedule"><option v-for="option in options.schedules" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
              <WeekdayPicker v-if="form.schedule === 'weekdays'" v-model="form.weekdays" :error="errors.weekdays" />
              <FormField v-else-if="form.schedule === 'flexible'" v-model="form.times_per_week" label="Vezes por semana" type="number" min="1" max="7" :error="errors.times_per_week" />
            </template>
            <label class="cp-choice"><input v-model="form.make_priority" type="checkbox" class="cp-check" /><span>Esta é a prioridade da trilha<span class="cp-hint block">A prioridade aparece em destaque na tela Hoje.</span></span></label>
            <p v-if="track && track.active_goals > 0" class="rounded-xl border border-(--color-border-strong) p-4 text-sm"><strong>Atenção ao foco:</strong> {{ track.name }} já tem {{ track.active_goals === 1 ? 'uma meta em foco' : `${track.active_goals} metas em foco` }}. Você pode criar mais uma, mas começar com uma só costuma ser mais fácil de sustentar.</p>
            <ErrorList :keys="['priority', 'client_key', 'inbox_item_id', 'make_priority']" />
          </template>
          <div class="flex flex-wrap justify-between gap-2 border-t border-(--color-border) pt-4">
            <button v-if="step > 0" type="button" class="cp-button-quiet" @click="go(step - 1)">Voltar</button>
            <Link v-else class="cp-button-quiet" :href="route('planning.tracks.index')">Cancelar</Link>
            <button class="cp-button" :disabled="form.processing">{{ step === 4 ? 'Criar meta' : 'Continuar' }}</button>
          </div>
        </form>
      </template>
    </div>
  </PlanningShell>
</template>
