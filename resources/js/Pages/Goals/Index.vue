<script setup lang="ts">
import { confirmRemoval } from '@/lib/confirmation';
import dayjs from 'dayjs';
import { ref } from 'vue';
import { estimateGoal } from '@/lib/projections';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate, formatMoney } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Target, Trash2 } from '@lucide/vue';

type Goal = {
    id: number;
    name: string;
    description: string | null;
    target_amount: string;
    currency: string;
    account_names: string[] | null;
    target_date: string;
    saved_amount: string;
    progress: string;
    remaining: string;
    is_achieved: boolean;
};

const props = defineProps<{ goals: Goal[]; asOf: string }>();
const contributions = ref<Record<number, number | string>>({});
const monthlyRequired = (goal: Goal) => {
    const months = dayjs(goal.target_date).diff(dayjs(props.asOf), 'month');
    return months > 0 ? Math.ceil(Number(goal.remaining) / months * 100) / 100 : null;
};
const estimatedMonths = (goal: Goal) => estimateGoal(Number(goal.remaining), Number(contributions.value[goal.id] ?? 0));
const estimatedDate = (goal: Goal) => {
    const months = estimatedMonths(goal);
    return months !== null ? formatDate(dayjs(props.asOf).add(months, 'month').format('YYYY-MM-DD')) : null;
};

const percentage = (goal: Goal) => Number(goal.progress);
const scope = (goal: Goal) => {
    if (!goal.account_names) return 'Todas as contas na moeda';
    if (!goal.account_names.length) return 'Sem contas disponíveis';
    return `${goal.account_names.length === 1 ? 'Conta' : 'Contas'}: ${goal.account_names.join(', ')}`;
};

const remainingLabel = (goal: Goal) =>
    goal.is_achieved ? 'Meta atingida' : `Faltam ${formatMoney(goal.remaining, goal.currency)}`;
const remove = async (goal: Goal) => {
    if (await confirmRemoval(`Remover a meta "${goal.name}"?`)) {
        router.delete(route('goals.destroy', goal.id));
    }
};
</script>

<template>
  <Head title="Metas" />
  <AuthenticatedLayout>
    <PageHeader kicker="Planejamento" title="Metas" subtitle="Transforme objetivos em economia com progresso mensal.">
      <template #actions>
        <Link :href="route('goals.create')" class="cp-button"><Plus :size="18" />Nova meta</Link>
      </template>
    </PageHeader>

    <div v-if="goals.length" class="planning-banner mt-6 flex flex-wrap items-center justify-between gap-4 rounded-[20px] p-6"><div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-200">Objetivos em acompanhamento</p><p class="mt-2 text-xl font-semibold text-white">Pequenos aportes. Grandes conquistas.</p></div><Target :size="36" class="text-emerald-300" aria-hidden="true" /></div>
    <div v-if="goals.length" class="mt-7 grid gap-6 lg:grid-cols-2">
      <Card v-for="goal in goals" :key="goal.id" class="cp-goal-card" :title="goal.name" :subtitle="`${scope(goal)} · prazo ${formatDate(goal.target_date)}`">
        <template #actions>
          <Link :href="route('goals.edit', goal.id)" class="grid h-11 w-11 place-items-center rounded-lg text-stone-600 dark:text-slate-400 hover:bg-stone-100 hover:text-brand-600 dark:hover:bg-slate-800" :aria-label="`Editar meta ${goal.name}`"><Pencil :size="15" /></Link>
          <button class="grid h-11 w-11 place-items-center rounded-lg text-stone-600 dark:text-slate-400 hover:bg-stone-100 hover:text-rose-600 dark:hover:bg-slate-800" :aria-label="`Remover meta ${goal.name}`" @click="remove(goal)"><Trash2 :size="15" /></button>
        </template>
        <div class="p-6">
          <div class="mb-5 flex items-center justify-between gap-3"><span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200">{{ goal.is_achieved ? 'Objetivo alcançado' : 'Construindo seu objetivo' }}</span><span class="text-3xl font-bold tracking-tight text-brand-600 dark:text-brand-300">{{ percentage(goal).toFixed(1) }}<span class="text-sm">%</span></span></div>
          <p v-if="goal.description" class="text-sm text-stone-600 dark:text-slate-400">{{ goal.description }}</p>
          <div class="mt-5 flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs text-stone-600 dark:text-slate-400">Guardado</p><p class="financial-value mt-1 text-3xl font-bold tracking-tight">{{ formatMoney(goal.saved_amount, goal.currency) }}</p></div><p class="text-sm font-semibold text-stone-600 dark:text-slate-400">de {{ formatMoney(goal.target_amount, goal.currency) }}</p></div>
          <div class="mt-5 h-2.5 overflow-hidden rounded-full bg-stone-100 dark:bg-slate-800"><div class="h-full rounded-full transition-[width]" :class="goal.is_achieved ? 'bg-emerald-500' : 'bg-brand-500'" :style="{ width: `${percentage(goal)}%` }" /></div>
          <div class="mt-2 flex items-center justify-between text-xs"><p class="font-semibold text-stone-600 dark:text-slate-400">{{ remainingLabel(goal) }}</p><p class="font-bold" :class="goal.is_achieved ? 'text-emerald-700 dark:text-emerald-300' : 'text-stone-600 dark:text-slate-400'">{{ percentage(goal).toFixed(1) }}%</p></div>
          <div v-if="!goal.is_achieved" class="mt-6 rounded-2xl border border-slate-100 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-950">
            <p class="text-sm font-semibold">Planeje seu aporte</p>
            <p class="mt-1 text-xs text-stone-600 dark:text-slate-400">{{ monthlyRequired(goal) !== null ? `Para cumprir o prazo: ${formatMoney(String(monthlyRequired(goal)), goal.currency)} por mês.` : (goal.target_date <= asOf ? 'O prazo já chegou. Defina um aporte para estimar uma nova data.' : 'Prazo menor que um mês: será necessário um aporte antes da data alvo.') }}</p>
            <label class="mt-4 block text-xs font-semibold">Quanto pretende guardar por mês ({{ goal.currency }})<input v-model="contributions[goal.id]" type="number" min="0" step="0.01" class="mt-2 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm dark:border-slate-700 dark:bg-slate-900" /></label>
            <p class="mt-3 text-sm font-semibold text-brand-700 dark:text-brand-300" aria-live="polite">{{ estimatedMonths(goal) !== null ? `Meta em ${estimatedMonths(goal)} meses · ${estimatedDate(goal)}` : 'Informe um aporte maior que zero para estimar o prazo.' }}</p>
            <p class="mt-2 text-xs leading-relaxed text-stone-600 dark:text-slate-400">Simulação com aportes mensais constantes, sem rendimentos. O saldo acompanhado é uma referência; não representa uma reserva exclusiva para esta meta.</p>
          </div>
        </div>
      </Card>
    </div>
    <EmptyState v-else class="mt-8" :icon="Target" title="Trace suas metas de economia" description="Defina um valor, um prazo e acompanhe o progresso pelo saldo das suas contas." />
  </AuthenticatedLayout>
</template>

<style scoped>
.planning-banner { background: linear-gradient(115deg, #101c35, #263c77); }
</style>
