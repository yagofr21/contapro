<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Category, Option } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import CategoryForm from './Partials/CategoryForm.vue';

defineProps<{ category: Category; types: Option[]; parentOptions: Category[] }>();
</script>

<template>
  <Head :title="`Editar ${category.name}`" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Categorias</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Editar categoria</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">A alteração será refletida nos lançamentos existentes.</p>
      </header>
      <CategoryForm :category="category" :types="types" :parent-options="parentOptions" />
    </div>
  </AuthenticatedLayout>
</template>
