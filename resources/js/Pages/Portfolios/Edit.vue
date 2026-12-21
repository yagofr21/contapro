<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Option } from '@/types/finance';
import type { Portfolio } from '@/types/investment';
import { Head } from '@inertiajs/vue3';
import PortfolioForm from './Partials/PortfolioForm.vue';

defineProps<{ portfolio: Portfolio; currencies: Option[] }>();
</script>
<template>
  <Head title="Editar carteira" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Investimentos</p>
        <h1 class="mt-2 text-3xl font-bold">Editar carteira</h1>
      </header>
      <PortfolioForm :portfolio="portfolio" :currencies="currencies" />
    </div>
  </AuthenticatedLayout>
</template>
