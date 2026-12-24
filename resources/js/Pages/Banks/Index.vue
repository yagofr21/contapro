<script setup lang="ts">
import { confirmRemoval } from '@/lib/confirmation';
import FinanceHero from '@/Components/FinanceHero.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Bank } from '@/types/finance';
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { Landmark, Pencil, Plus, Trash2 } from '@lucide/vue';

defineProps<{ banks: Bank[] }>();

const remove = async (bank: Bank) => {
    if (await confirmRemoval(`Remover o banco "${bank.label}"?`)) {
        router.delete(route('banks.destroy', bank.id));
    }
};

const usageCount = (bank: Bank) => bank.accounts_count ?? 0;
</script>

<template>
  <Head title="Bancos" />
  <AuthenticatedLayout>
    <PageHeader kicker="Financeiro" title="Bancos" subtitle="Catálogo de instituições usado na identificação visual das contas.">
      <template #actions>
        <Link :href="route('banks.create')" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white"><Plus :size="18" />Novo banco</Link>
      </template>
    </PageHeader>
    <FinanceHero title="Bancos com a sua identidade." description="Personalize cada instituição e reconheça suas contas de relance." kicker="Seu catálogo financeiro" />
    <div v-if="banks.length" class="mt-6 grid gap-4 xl:grid-cols-2">
      <article v-for="bank in banks" :key="bank.id" class="cp-list-panel relative overflow-hidden rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
        <div class="absolute inset-x-0 top-0 h-1" :style="{ backgroundColor: bank.color }" />
        <div class="flex items-start justify-between">
          <span class="grid h-11 w-11 place-items-center rounded-2xl text-sm font-extrabold text-white" :style="{ backgroundColor: bank.color }">{{ bank.initials }}</span>
          <div class="flex items-center gap-1">
            <button v-if="bank.can_manage" class="grid h-11 w-11 place-items-center rounded-lg text-stone-600 dark:text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/30" :disabled="usageCount(bank) > 0" :title="usageCount(bank) > 0 ? 'Banco vinculado a contas' : 'Remover banco'" @click="remove(bank)">
              <Trash2 :size="16" :class="{ 'opacity-30': usageCount(bank) > 0 }" />
            </button>
            <StatusBadge :tone="bank.is_active ? 'emerald' : 'slate'" :label="bank.is_active ? 'Ativa' : 'Inativa'" />
          </div>
        </div>
        <h2 class="mt-4 text-lg font-bold">{{ bank.label }}</h2>
        <p class="mt-1 font-mono text-xs text-stone-600 dark:text-slate-400">{{ bank.code }}</p>
        <p class="mt-2 text-xs text-stone-600 dark:text-slate-400">{{ usageCount(bank) }} conta{{ usageCount(bank) === 1 ? '' : 's' }} vinculada{{ usageCount(bank) === 1 ? '' : 's' }}</p>
        <Link v-if="bank.can_manage" :href="route('banks.edit', bank.id)" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-brand-50 px-3 py-2 text-sm dark:bg-brand-950/40 font-semibold text-brand-700 dark:text-brand-300"><Pencil :size="15" />Editar</Link>
      </article>
    </div>
    <EmptyState v-else class="mt-8" :icon="Landmark" title="Nenhum banco cadastrado" description="Cadastre as instituições para personalizar a identificação das suas contas." />
  </AuthenticatedLayout>
</template>
