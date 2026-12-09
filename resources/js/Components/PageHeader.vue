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
      <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">
        {{ title }}
        <slot name="title-suffix" />
      </h1>
      <p v-if="subtitle" class="mt-2 max-w-prose text-sm leading-6 text-stone-600 dark:text-slate-400">{{ subtitle }}</p>
      <p v-if="kicker" class="mt-2 text-xs font-medium text-stone-600 dark:text-slate-400">{{ kicker }}</p>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
  </section>
</template>
