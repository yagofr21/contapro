<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { AssetOption, BrokerOption, Portfolio } from '@/types/investment';
import { Head } from '@inertiajs/vue3';
import TransactionForm from './Partials/TransactionForm.vue';

defineProps<{ portfolio: Portfolio; assets: AssetOption[]; brokers: BrokerOption[]; selectedAssetId: number | null }>();
</script>
<template>
  <Head title="Nova operação" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">{{ portfolio.name }}</p>
        <h1 class="mt-2 text-3xl font-bold">Nova operação</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Registre compras, vendas, proventos e eventos que alteram a quantidade.</p>
      </header>
      <TransactionForm :portfolio="portfolio" :assets="assets" :brokers="brokers" :selected-asset-id="selectedAssetId" />
    </div>
  </AuthenticatedLayout>
</template>
