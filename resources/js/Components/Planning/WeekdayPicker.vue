<script setup lang="ts">
import InputError from '@/Components/InputError.vue';

defineProps<{ error?: string }>();
const model = defineModel<number[]>({ required: true });
const days = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
</script>

<template>
  <fieldset class="min-w-0">
    <legend class="mb-1.5 text-sm font-semibold">Dias da semana</legend>
    <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
      <label v-for="(day, index) in days" :key="day" class="cp-choice justify-center px-2"><input v-model="model" type="checkbox" class="cp-check" :value="index + 1" />{{ day }}</label>
    </div>
    <InputError class="mt-1" :message="error" />
  </fieldset>
</template>
