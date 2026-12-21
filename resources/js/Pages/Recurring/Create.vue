<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Category, Option } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import RecurringForm from './Partials/RecurringForm.vue';

type AccountOption = { id: number; name: string; currency: string };
defineProps<{ accounts: AccountOption[]; categories: Category[]; frequencies?: Option[]; types?: Option[] }>();
</script>

<template>
  <Head title="Nova recorrência" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Agenda</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Nova recorrência</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Lançamentos que se repetem automaticamente na data agendada.</p>
      </header>
      <RecurringForm :accounts="accounts" :categories="categories" :frequencies="frequencies" :types="types" />
    </div>
  </AuthenticatedLayout>
</template>
