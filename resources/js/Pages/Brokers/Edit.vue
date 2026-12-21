<script setup lang="ts">
import SectionIcon from '@/Components/SectionIcon.vue';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { Broker } from '@/types/investment';
import { Head } from '@inertiajs/vue3';
import BrokerForm from './Partials/BrokerForm.vue';
defineProps<{ broker: Broker }>();
</script>

<template>
  <Head title="Editar corretora" /><AuthenticatedLayout>
    <div class="cp-editor">
      <header class="cp-heading">
        <SectionIcon /><p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Investimentos</p><h1 class="mt-2 text-3xl font-bold">Editar corretora</h1>
      </header><BrokerForm :broker="broker" />
    </div>
  </AuthenticatedLayout>
</template>
