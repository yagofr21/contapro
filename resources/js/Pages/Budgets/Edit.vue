<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Option } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import BudgetForm from './Partials/BudgetForm.vue';

type CategoryOption = { id: number; name: string; color: string | null };
type Budget = { id: number; category_id: number; limit_amount: string; period: string; starts_on: string; ends_on: string | null };
defineProps<{ budget: Budget; categories: CategoryOption[]; periods: Option[] }>();
</script>

<template>
  <Head title="Editar orçamento" /><AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon /><p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Planejamento</p><h1 class="mt-2 text-3xl font-bold tracking-tight">Editar orçamento</h1><p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Ajuste o limite ou período mantendo o histórico.</p>
      </header><BudgetForm :budget="budget" :categories="categories" :periods="periods" />
    </div>
  </AuthenticatedLayout>
</template>
