<script setup lang="ts">
import { computed, type Component } from 'vue';
const props = withDefaults(defineProps<{
    compact?: boolean;
    label: string;
    value: string;
    icon?: Component;
    tone?: 'default' | 'positive' | 'negative' | 'brand' | 'muted';
    chipClass?: string;
    barClass?: string;
    valueClass?: string;
}>(), { compact: false, tone: 'default', icon: undefined, chipClass: '', barClass: '', valueClass: undefined });
const toneClass = computed(() => ({
    default: 'text-stone-900 dark:text-white',
    positive: 'text-emerald-700 dark:text-emerald-300',
    negative: 'text-rose-700 dark:text-rose-300',
    brand: 'text-brand-700 dark:text-brand-300',
    muted: 'text-slate-600 dark:text-slate-400',
}[props.tone]));
const iconClass = computed(() => ({
    default: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
    positive: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-300',
    negative: 'bg-rose-50 text-rose-600 dark:bg-rose-950 dark:text-rose-300',
    brand: 'bg-brand-50 text-brand-600 dark:bg-brand-950 dark:text-brand-300',
    muted: 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
}[props.tone]));
</script>

<template>
  <article class="cp-stat-card cp-card relative min-w-0 overflow-hidden" :class="compact ? 'p-4 sm:p-5' : 'p-6'">
    <span v-if="barClass" class="absolute inset-y-0 left-0 w-1" :class="barClass" aria-hidden="true" />
    <div class="flex items-start justify-between gap-3">
      <p class="min-w-0 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ label }}</p>
      <span v-if="icon" class="shrink-0 place-items-center rounded-xl" :class="[compact ? 'hidden h-9 w-9 sm:grid' : 'grid h-11 w-11', iconClass, chipClass]" aria-hidden="true"><component :is="icon" :size="compact ? 18 : 22" /></span>
    </div>
    <p class="financial-value font-semibold tracking-tight" :class="[compact ? 'mt-3 text-xl sm:text-2xl' : 'mt-4 text-3xl', valueClass ?? toneClass]">{{ value }}</p>
    <div v-if="$slots.footer" class="mt-3 text-xs leading-5 text-slate-500 dark:text-slate-400"><slot name="footer" /></div>
    <slot name="action" />
  </article>
</template>
