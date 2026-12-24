<script setup lang="ts">
import { confirmRemoval } from '@/lib/confirmation';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatMoney } from '@/lib/format';
import type { PortfolioSummary } from '@/types/investment';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, PieChart, Plus, Trash2, TrendingDown, TrendingUp } from '@lucide/vue';

defineProps<{ portfolios: PortfolioSummary[] }>();
const remove = async (portfolio: PortfolioSummary) => {
    if (await confirmRemoval(`Remover a carteira "${portfolio.name}" e todo o histórico dela?`)) router.delete(route('portfolios.destroy', portfolio.id));
};
</script>

<template>
  <Head title="Carteiras" /><AuthenticatedLayout>
    <PageHeader kicker="Patrimônio" title="Carteiras de investimentos" subtitle="Posições, custo médio e resultado em um único retrato.">
      <template #actions>
        <Link :href="route('portfolios.create')" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm"><Plus :size="18" />Nova carteira</Link>
      </template>
    </PageHeader>
    <div v-if="portfolios.length" class="mt-8 grid gap-5 lg:grid-cols-2">
      <article v-for="portfolio in portfolios" :key="portfolio.id" class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"><div class="flex items-start justify-between"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-50 text-brand-700 dark:text-brand-300 dark:bg-brand-950/50"><PieChart :size="21" /></span><button class="grid h-11 w-11 place-items-center rounded-lg text-stone-300 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/30" :aria-label="`Remover carteira ${portfolio.name}`" @click="remove(portfolio)"><Trash2 :size="16" /></button></div><div class="mt-5"><h2 class="text-lg font-bold">{{ portfolio.name }}</h2><p class="text-xs text-stone-600 dark:text-slate-400">{{ portfolio.holdings_count }} posições · {{ portfolio.currency }}</p></div><div class="mt-6 grid grid-cols-2 gap-4"><div><p class="text-xs text-stone-600 dark:text-slate-400">Valor atual</p><p class="financial-value mt-1 text-xl font-bold">{{ formatMoney(portfolio.current_value, portfolio.currency) }}</p></div><div><p class="text-xs text-stone-600 dark:text-slate-400">Retorno total</p><p class="financial-value mt-1 flex flex-wrap items-center gap-1 text-xl font-bold" :class="Number(portfolio.total_return) >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300'"><TrendingUp v-if="Number(portfolio.total_return) >= 0" :size="17" /><TrendingDown v-else :size="17" />{{ formatMoney(portfolio.total_return, portfolio.currency) }}</p></div></div><p class="mt-4 text-xs text-stone-600 dark:text-slate-400">Realizado {{ formatMoney(portfolio.realized_profit_loss, portfolio.currency) }} · Proventos {{ formatMoney(portfolio.net_income, portfolio.currency) }}</p><Link :href="route('portfolios.show', portfolio.id)" class="mt-4 flex items-center justify-between border-t border-stone-100 pt-4 text-sm font-semibold text-brand-700 dark:text-brand-300 dark:border-slate-800">Abrir carteira <ArrowRight :size="17" /></Link></article>
    </div>
    <EmptyState v-else class="mt-8" :icon="PieChart" title="Sua primeira carteira" description="Organize seus investimentos em uma carteira e registre a primeira operação."><template #action><Link :href="route('portfolios.create')" class="cp-button"><Plus :size="17" />Nova carteira</Link></template></EmptyState>
  </AuthenticatedLayout>
</template>
