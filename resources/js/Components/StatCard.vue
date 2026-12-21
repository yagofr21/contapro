<script setup lang="ts">
import { computed, type Component } from 'vue';
const props = withDefaults(defineProps<{
    compact?: boolean;
    label: string;
    value: string;
    icon?: Component;
    tone?: 'default' | 'positive' | 'negative' | 'brand' | 'muted';
    chipClass?: string;
    valueClass?: string;
}>(), { compact: false, tone: 'default', icon: undefined, chipClass: '', valueClass: undefined });
const toneClass = computed(() => ({
    default: 'text-stone-900 dark:text-white',
    positive: 'text-emerald-700 dark:text-emerald-300',
    negative: 'text-rose-700 dark:text-rose-300',
    brand: 'text-brand-700 dark:text-brand-300',
    muted: 'text-slate-600 dark:text-slate-400',
}[props.tone]));
const iconClass = computed(() => ({
    default: 'text-slate-600 dark:text-slate-300',
    positive: 'text-emerald-700 dark:text-emerald-300',
    negative: 'text-rose-700 dark:text-rose-300',
    brand: 'text-brand-700 dark:text-brand-300',
    muted: 'text-slate-600 dark:text-slate-400',
}[props.tone]));
</script>

<template>
  <article class="cp-stat-card cp-card relative flex h-full min-w-0 flex-col" :class="compact ? 'p-4 sm:p-5' : 'p-6'">
    <div class="cp-stat-label flex min-h-6 items-start justify-between gap-2 sm:min-h-6">
      <p class="min-w-0 text-sm font-medium leading-6 text-slate-600 dark:text-slate-300">{{ label }}</p>
      <span v-if="icon" class="grid shrink-0 place-items-center pt-1" :class="[iconClass, chipClass]" aria-hidden="true"><component :is="icon" :size="18" /></span>
    </div>
    <p class="cp-stat-number financial-value font-semibold tracking-tight" :class="[compact ? 'mt-3 text-xl' : 'mt-4 text-3xl', valueClass ?? toneClass]">{{ value }}</p>
    <div v-if="$slots.footer" class="cp-stat-note mt-2 min-h-10 text-xs leading-5 text-slate-600 dark:text-slate-400"><slot name="footer" /></div>
    <div v-if="$slots.action" class="cp-stat-link mt-auto pt-3"><slot name="action" /></div>
  </article>
</template>
