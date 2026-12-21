<script setup lang="ts">
import { formatDecimal, parseDecimalInput } from '@/lib/format';
import { computed } from 'vue';

defineOptions({ inheritAttrs: false });
const props = withDefaults(defineProps<{ currency?: string }>(), { currency: 'BRL' });
const model = defineModel<string>({ required: true });
const symbol = computed(() => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: props.currency })
    .formatToParts(0).find((part) => part.type === 'currency')?.value ?? props.currency);
const normalize = () => {
    const value = parseDecimalInput(model.value);
    if (/^-?\d+(\.\d{0,4})?$/.test(value)) {
        model.value = formatDecimal(value, 2, 4);
    }
};
</script>

<template>
  <div class="cp-money flex items-center rounded-xl border border-stone-200 bg-white shadow-sm focus-within:border-brand-500 dark:border-slate-700 dark:bg-slate-950">
    <span class="pl-3 text-sm text-stone-600 dark:text-slate-400" aria-hidden="true">{{ symbol }}</span>
    <input v-model="model" v-bind="$attrs" type="text" inputmode="decimal" placeholder="0,00" class="min-w-0 w-full rounded-xl border-0 bg-transparent px-3 py-2.5 text-sm focus:ring-0" @blur="normalize" />
  </div>
</template>
