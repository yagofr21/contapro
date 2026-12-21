<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Category, Transaction } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import TransactionForm from './Partials/TransactionForm.vue';

type AccountOption = { id: number; name: string; currency: string };
defineProps<{ transaction: Transaction; accounts: AccountOption[]; categories: Category[] }>();
</script>

<template>
  <Head title="Editar lançamento" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Fluxo de caixa</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Editar lançamento</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Transferências mantêm as duas pontas sincronizadas automaticamente.</p>
      </header>
      <TransactionForm :transaction="transaction" :accounts="accounts" :categories="categories" />
    </div>
  </AuthenticatedLayout>
</template>
