<script setup lang="ts">
withDefaults(defineProps<{ title?: string; subtitle?: string }>(), {
    title: '',
    subtitle: '',
});
</script>

<template>
  <section class="card cp-card overflow-hidden">
    <header
      v-if="title || subtitle || $slots.actions"
      class="cp-card-heading flex min-h-20 flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-5 dark:border-slate-800"
    >
      <div class="min-w-0">
        <h2 v-if="title" class="text-lg font-semibold leading-7 tracking-tight">{{ title }}</h2>
        <p v-if="subtitle" class="mt-1 max-w-prose text-sm leading-6 text-stone-600 dark:text-slate-400">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2"><slot name="actions" /></div>
    </header>
    <div><slot /></div>
  </section>
</template>
