<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { BankOption } from '@/lib/banks';
import type { Account, Option } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import AccountForm from './Partials/AccountForm.vue';

defineProps<{ account: Account; types: Option[]; currencies: Option[]; banks: BankOption[] }>();
</script>

<template>
  <Head :title="`Editar ${account.name}`" />
  <AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon />
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Contas</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Editar conta</h1>
        <p class="mt-2 text-sm text-stone-600 dark:text-slate-400">Atualize os dados sem perder o histórico financeiro.</p>
      </header>
      <AccountForm :account="account" :types="types" :currencies="currencies" :banks="banks" />
    </div>
  </AuthenticatedLayout>
</template>
