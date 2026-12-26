<script setup lang="ts">
import type { Step } from '@/types/planning';
import { router } from '@inertiajs/vue3';

defineProps<{ steps: Step[] }>();
const toggle = (step: Step, event: Event) => {
    const input = event.target as HTMLInputElement;
    router.patch(route('planning.steps.update', step.id), { done: input.checked }, {
        preserveScroll: true, preserveState: true, onFinish: () => { input.checked = step.done; },
    });
};
</script>

<template>
  <fieldset v-if="steps.length" class="mt-3 min-w-0">
    <legend class="cp-hint">Passos curtos</legend>
    <label v-for="step in steps" :key="step.id" class="flex min-h-11 items-center gap-3 text-sm">
      <input type="checkbox" class="cp-check" :checked="step.done" @change="toggle(step, $event)" />
      <span class="wrap-anywhere" :class="step.done ? 'text-stone-600 line-through dark:text-slate-400' : ''">{{ step.title }}</span>
    </label>
  </fieldset>
</template>
