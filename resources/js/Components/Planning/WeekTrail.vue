<script setup lang="ts">
import type { TrailDay } from '@/types/planning';
import { computed } from 'vue';

const props = defineProps<{ days: TrailDay[] }>();
const labels = { done: 'feito', planned: 'previsto', free: 'disponível', off: 'sem previsão' };
const heights = [40, 24, 34, 18, 30, 14, 22];
const points = computed(() => props.days.map((day, index) => ({ ...day, x: 20 + index * 40, y: heights[index] })));
const path = computed(() => points.value.map((point, index, all) => {
    if (index === 0) return `M${point.x} ${point.y}`;
    const previous = all[index - 1];
    return `C${previous.x + 20} ${previous.y} ${point.x - 20} ${point.y} ${point.x} ${point.y}`;
}).join(' '));
const summary = computed(() => props.days.map(day => `${day.day}${day.today ? ' (hoje)' : ''}: ${labels[day.state]}`).join('; '));
</script>

<template>
  <svg viewBox="0 0 280 74" role="img" :aria-label="`Semana. ${summary}.`" class="block w-full max-w-sm">
    <path :d="path" fill="none" stroke="var(--color-border-strong)" stroke-width="4" stroke-linecap="round" />
    <g v-for="point in points" :key="point.date">
      <circle v-if="point.today" :cx="point.x" :cy="point.y" r="13.5" fill="none" stroke="var(--color-text-primary)" stroke-width="1.5" />
      <template v-if="point.state === 'done'">
        <circle :cx="point.x" :cy="point.y" r="10" fill="var(--tone)" />
        <path :d="`m${point.x - 4} ${point.y} 3 3 5.5-6`" fill="none" stroke="var(--color-surface)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
      </template>
      <circle v-else-if="point.state === 'off'" :cx="point.x" :cy="point.y" r="3.5" fill="var(--color-text-muted)" />
      <circle v-else :cx="point.x" :cy="point.y" r="8.5" fill="var(--color-surface)" stroke="var(--tone)" stroke-width="2.5" :stroke-dasharray="point.state === 'free' ? '3 3' : undefined" />
      <text :x="point.x" y="69" text-anchor="middle" font-size="12" fill="var(--color-text-secondary)" :font-weight="point.today ? 700 : 400">{{ point.day.slice(0, 3) }}</text>
    </g>
  </svg>
</template>
