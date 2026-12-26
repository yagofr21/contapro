<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import type { Errors } from '@/types/planning';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Erros de regra que não pertencem a um campo visível. */
const props = defineProps<{ keys: string[] }>();
const page = usePage();
const errors = computed(() => page.props.errors as unknown as Errors);
const messages = computed(() => props.keys.map(key => errors.value?.[key]).filter((message): message is string => Boolean(message)));
</script>

<template>
  <div v-if="messages.length" class="mb-4 space-y-1">
    <InputError v-for="message in messages" :key="message" :message="message" />
  </div>
</template>
