<script setup lang="ts">
defineProps<{ title: string; description: string; kicker?: string }>();
</script>
<template>
  <section class="cp-finance-intro relative mt-6 flex flex-wrap items-center justify-between gap-5 overflow-hidden rounded-[22px] border border-brand-100 bg-brand-50/60 p-6 dark:border-brand-900 dark:bg-brand-950/30 sm:p-7">
    <div class="relative max-w-2xl"><p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-700 dark:text-brand-300">{{ kicker ?? 'Seu dinheiro, com clareza' }}</p><h2 class="mt-2 text-xl font-semibold tracking-tight text-stone-900 dark:text-white">{{ title }}</h2><p class="mt-2 max-w-xl text-sm leading-6 text-stone-600 dark:text-slate-400">{{ description }}</p><div v-if="$slots.default" class="mt-4"><slot /></div></div>
    <svg class="hidden h-20 w-20 shrink-0 text-brand-200 dark:text-brand-800 sm:block" viewBox="0 0 80 80" fill="none" aria-hidden="true"><rect x="6" y="6" width="68" height="68" rx="22" stroke="currentColor" stroke-width="1.5" /><path d="M22 48l13-14 10 7 15-19" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" /><path d="M50 22h10v10" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" /></svg>
  </section>
</template>
