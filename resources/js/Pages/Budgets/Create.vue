<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Option } from '@/types/finance';
import { Head, Link } from '@inertiajs/vue3';
import BudgetForm from './Partials/BudgetForm.vue';

type CategoryOption = { id: number; name: string; color: string | null };
defineProps<{ categories: CategoryOption[]; periods: Option[] }>();
</script>

<template>
  <Head title="Novo orçamento" /><AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon /><p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Planejamento</p><h1 class="mt-2 text-3xl font-bold tracking-tight">Novo orçamento</h1><p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Defina um limite e acompanhe o consumo no período.</p>
      </header><div v-if="!categories.length" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">Crie uma categoria de despesa primeiro. <Link :href="route('categories.create')" class="font-bold underline">Criar categoria</Link></div><BudgetForm :categories="categories" :periods="periods" />
    </div>
  </AuthenticatedLayout>
</template>
