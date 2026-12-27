<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, useId } from 'vue';

const props = defineProps<{ field: string; url: string; label: string; accept: string; button: string; extra?: Record<string, string> }>();
const emit = defineEmits<{ sent: [] }>();
const id = useId();
const input = ref<HTMLInputElement | null>(null);
const form = useForm<{ file: File | null }>({ file: null });
const errors = () => form.errors as Record<string, string | undefined>;
const submit = () => form.transform(data => ({ ...props.extra, [props.field]: data.file })).post(props.url, {
    forceFormData: true, preserveScroll: true, preserveState: true,
    onSuccess: () => { form.reset(); if (input.value) input.value.value = ''; emit('sent'); },
});
</script>

<template>
  <form class="space-y-3" @submit.prevent="submit">
    <slot />
    <div>
      <label :for="id" class="mb-1.5 block text-sm font-semibold">{{ label }}</label>
      <input :id="id" ref="input" type="file" required :accept="accept" :aria-describedby="`${id}-error`" class="block w-full rounded-xl border border-(--color-border-strong) bg-(--cp-input) px-3 py-2 text-sm file:mr-3 file:min-h-9 file:rounded-lg file:border-0 file:bg-slate-950 file:px-3 file:text-xs file:font-semibold file:text-white" @change="form.file = ($event.target as HTMLInputElement).files?.[0] ?? null" />
      <InputError :id="`${id}-error`" class="mt-1" :message="errors()[field] ?? errors().zone" />
    </div>
    <button class="cp-button" :disabled="form.processing || !form.file">{{ form.processing ? 'Enviando…' : button }}</button>
  </form>
</template>
