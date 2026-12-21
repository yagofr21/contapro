<script setup lang="ts">
defineProps<{ title: string; description: string; kicker?: string }>();
</script>
<template>
  <section class="cp-finance-intro mt-5 rounded-2xl bg-brand-50 p-5 dark:bg-brand-950/50">
    <div class="max-w-2xl"><h2 class="text-base font-semibold tracking-tight text-stone-900 dark:text-white">{{ title }}</h2><p class="mt-2 max-w-xl text-sm leading-6 text-stone-600 dark:text-slate-400">{{ description }}</p><p v-if="kicker" class="mt-2 text-xs text-stone-600 dark:text-slate-400">{{ kicker }}</p><div v-if="$slots.default" class="mt-4"><slot /></div></div>
  </section>
</template>
