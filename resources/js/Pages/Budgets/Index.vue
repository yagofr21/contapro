<script setup lang="ts">
import { confirmRemoval } from '@/lib/confirmation';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate, formatMoney } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Gauge, Pencil, Plus, Trash2 } from '@lucide/vue';

type Budget = {
    id: number;
    category_id: number;
    category_name: string;
    category_color: string | null;
    limit_amount: string;
    spent: string;
    period: string;
    starts_on: string;
    ends_on: string | null;
};

defineProps<{ budgets: Budget[] }>();

const percentage = (budget: Budget) => Math.min((Number(budget.spent) / Number(budget.limit_amount)) * 100, 100);
const periodLabel = (budget: Budget) => {
    if (budget.period === 'monthly') return `Mês iniciado em ${formatDate(budget.starts_on)}`;
    if (budget.period === 'yearly') return `Ano iniciado em ${formatDate(budget.starts_on)}`;
    return `${formatDate(budget.starts_on)} a ${budget.ends_on ? formatDate(budget.ends_on) : ''}`;
};
const remove = async (budget: Budget) => {
    if (await confirmRemoval(`Remover o orçamento de ${budget.category_name}?`)) {
        router.delete(route('budgets.destroy', budget.id));
    }
};
</script>

<template>
  <Head title="Orçamentos" />
  <AuthenticatedLayout>
    <PageHeader kicker="Planejamento" title="Orçamentos" subtitle="Transforme limites em decisões visíveis durante o mês.">
      <template #actions>
        <Link :href="route('budgets.create')" class="cp-button"><Plus :size="18" />Novo orçamento</Link>
      </template>
    </PageHeader>

    <div v-if="budgets.length" class="planning-banner mt-6 flex flex-wrap items-center justify-between gap-4 rounded-[20px] p-6"><div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-200">Limites por categoria</p><p class="mt-2 text-xl font-semibold text-white">Mais controle para escolher melhor.</p></div><Gauge :size="36" class="text-emerald-300" aria-hidden="true" /></div>
    <div v-if="budgets.length" class="mt-7 grid gap-6 lg:grid-cols-2">
      <Card v-for="budget in budgets" :key="budget.id" class="cp-budget-card" :title="budget.category_name" :subtitle="periodLabel(budget)">
        <template #actions>
          <Link :href="route('budgets.edit', budget.id)" class="rounded-lg p-2 text-stone-600 dark:text-slate-400 hover:bg-stone-100 hover:text-brand-600 dark:hover:bg-slate-800" :aria-label="`Editar orçamento ${budget.category_name}`"><Pencil :size="15" /></Link>
          <button class="rounded-lg p-2 text-stone-600 dark:text-slate-400 hover:bg-stone-100 hover:text-rose-600 dark:hover:bg-slate-800" :aria-label="`Remover orçamento ${budget.category_name}`" @click="remove(budget)"><Trash2 :size="15" /></button>
        </template>
        <div class="p-6">
          <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl bg-slate-50 p-4 dark:bg-slate-950"><span class="text-xs font-semibold" :class="percentage(budget) >= 100 ? 'text-rose-700 dark:text-rose-300' : percentage(budget) >= 80 ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300'">{{ percentage(budget) >= 100 ? 'Limite atingido' : percentage(budget) >= 80 ? 'Atenção ao limite' : 'Dentro do planejado' }}</span><span class="text-2xl font-bold tracking-tight">{{ percentage(budget).toFixed(0) }}<span class="ml-1 text-xs font-medium text-stone-500">% utilizado</span></span></div>
          <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs text-stone-600 dark:text-slate-400">Utilizado</p><p class="financial-value mt-1 text-3xl font-bold tracking-tight">{{ formatMoney(budget.spent) }}</p></div><p class="text-sm font-semibold text-stone-600 dark:text-slate-400">de {{ formatMoney(budget.limit_amount) }}</p></div>
          <div class="mt-5 h-3 overflow-hidden rounded-full bg-stone-100 dark:bg-slate-800"><div class="h-full rounded-full transition-all" :class="percentage(budget) >= 100 ? 'bg-rose-500' : percentage(budget) >= 80 ? 'bg-amber-500' : 'bg-brand-500'" :style="{ width: `${percentage(budget)}%` }" /></div>
          <p class="mt-2 text-right text-xs font-semibold" :class="percentage(budget) >= 100 ? 'text-rose-700 dark:text-rose-300' : 'text-stone-600 dark:text-slate-400'">{{ percentage(budget).toFixed(0) }}%</p>
        </div>
      </Card>
    </div>
    <EmptyState v-else class="mt-8" :icon="Gauge" title="Planeje antes de gastar" description="Crie limites para suas categorias de despesa." />
  </AuthenticatedLayout>
</template>

<style scoped>
.planning-banner { background: linear-gradient(115deg, #101c35, #263c77); }
.cp-goal-card { overflow: hidden; border-top: 3px solid #465fff; }
.cp-budget-card { overflow: hidden; border-top: 3px solid #20d5b0; }
</style>
