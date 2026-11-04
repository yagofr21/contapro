<script setup lang="ts">
defineProps<{
    kicker?: string;
    title: string;
    subtitle?: string;
}>();
</script>

<template>
  <section class="cp-page-toolbar flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
      <p v-if="kicker" class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-700 dark:text-brand-300 ">{{ kicker }}</p>
      <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">
        {{ title }}
        <slot name="title-suffix" />
      </h1>
      <p v-if="subtitle" class="mt-2 text-sm text-stone-600 dark:text-slate-400">{{ subtitle }}</p>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
  </section>
</template>