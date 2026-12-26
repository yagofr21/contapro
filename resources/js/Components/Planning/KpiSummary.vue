<script setup lang="ts">
import type { KpiViewData } from '@/types/planning';

defineProps<{ view: KpiViewData; large?: boolean; corrected?: string | null }>();
</script>

<template>
  <div class="min-w-0">
    <p class="text-sm font-semibold">{{ view.name }}</p>
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
      <p class="financial-value font-semibold" :class="large ? 'text-2xl' : 'text-lg'">{{ view.headline }}</p>
      <p v-if="view.percent" class="font-semibold tabular-nums">{{ view.percent }}</p>
    </div>
    <div v-if="view.bar !== null" class="mt-2 h-2 overflow-hidden rounded-full bg-stone-200 dark:bg-slate-700" aria-hidden="true"><div class="h-full rounded-full bg-(--tone)" :style="{ width: `${view.bar}%` }" /></div>
    <p v-if="view.reason" class="cp-hint mt-1">{{ view.reason }}</p>
    <ul v-if="view.notes.length" class="cp-hint mt-2 flex flex-wrap gap-x-4 gap-y-0.5"><li v-for="note in view.notes" :key="note">{{ note }}</li></ul>
    <p v-if="corrected" class="mt-1 text-sm font-semibold">Corrigido após o fechamento. Hoje o valor seria: {{ corrected }}</p>
  </div>
</template>
