<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import { computed, useId } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps<{ label: string; error?: string; hint?: string }>();
const model = defineModel<string | number | null>({ required: true });
const id = useId();
const describedBy = computed(() => (props.error || props.hint ? `${id}-help` : undefined));
</script>

<template>
  <div class="min-w-0">
    <label :for="id" class="mb-1.5 block text-sm font-semibold">{{ label }}</label>
    <select v-if="$slots.default" :id="id" v-model="model" class="form-control" v-bind="$attrs" :aria-invalid="error ? true : undefined" :aria-describedby="describedBy"><slot /></select>
    <input v-else :id="id" v-model="model" class="form-control" autocomplete="off" v-bind="$attrs" :aria-invalid="error ? true : undefined" :aria-describedby="describedBy" />
    <div :id="`${id}-help`">
      <p v-if="hint" class="cp-hint mt-1">{{ hint }}</p>
      <InputError class="mt-1" :message="error" />
    </div>
  </div>
</template>
