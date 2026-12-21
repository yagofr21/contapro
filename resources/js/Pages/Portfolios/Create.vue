<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Option } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import PortfolioForm from './Partials/PortfolioForm.vue';

defineProps<{ currencies: Option[] }>();
</script>
<template>
  <Head title="Nova carteira" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Investimentos</p>
        <h1 class="mt-2 text-3xl font-bold">Nova carteira</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Separe seus objetivos e estratégias.</p>
      </header>
      <PortfolioForm :currencies="currencies" />
    </div>
  </AuthenticatedLayout>
</template>
