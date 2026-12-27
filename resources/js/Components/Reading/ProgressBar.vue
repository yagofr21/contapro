<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ value: number; max: number }>();
const width = computed(() => (props.max > 0 ? Math.min(100, Math.max(0, (100 * props.value) / props.max)) : 0));
</script>

<template>
  <div class="h-2 overflow-hidden rounded-full bg-stone-200 dark:bg-slate-700" aria-hidden="true"><div class="h-full rounded-full bg-brand-600 dark:bg-brand-400" :style="{ width: `${width}%` }" /></div>
</template>
