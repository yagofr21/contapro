<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Option } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import GoalForm from './Partials/GoalForm.vue';

type AccountOption = { id: number; name: string; currency: string };
defineProps<{ accounts: AccountOption[]; currencies: Option[] }>();
</script>

<template>
  <Head title="Nova meta" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Planejamento</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Nova meta</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Defina o que deseja economizar e acompanhe o progresso mês a mês.</p>
      </header>
      <GoalForm :accounts="accounts" :currencies="currencies" />
    </div>
  </AuthenticatedLayout>
</template>