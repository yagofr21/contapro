<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { AssetOption, BrokerOption, InvestmentTransaction, Portfolio } from '@/types/investment';
import { Head } from '@inertiajs/vue3';
import TransactionForm from './Partials/TransactionForm.vue';

defineProps<{ portfolio: Portfolio; assets: AssetOption[]; brokers: BrokerOption[]; transaction: InvestmentTransaction }>();
</script>
<template>
  <Head title="Editar operação" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">{{ portfolio.name }}</p>
        <h1 class="mt-2 text-3xl font-bold">Editar operação</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Alterações retroativas recalculam posição e resultados posteriores.</p>
      </header>
      <TransactionForm :portfolio="portfolio" :assets="assets" :brokers="brokers" :transaction="transaction" />
    </div>
  </AuthenticatedLayout>
</template>
