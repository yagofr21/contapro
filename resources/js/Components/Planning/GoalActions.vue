<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import FormField from '@/Components/Planning/FormField.vue';
import { uuid } from '@/lib/planning';
import type { PageProps } from '@/types';
import type { Errors, GoalCard, Recorder } from '@/types/planning';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Check, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{ goal: GoalCard }>();
const page = usePage<PageProps<{ today: string }>>();
const busy = ref(false);
const failure = ref('');
const act = (method: 'post' | 'patch', url: string, data: Record<string, boolean> = {}) => {
    failure.value = '';
    router.visit(url, {
        method, data, preserveScroll: true, preserveState: true,
        onStart: () => { busy.value = true; },
        onError: errors => { failure.value = Object.values(errors)[0] ?? ''; },
        onFinish: () => { busy.value = false; },
    });
};

const recording = ref<Recorder | null>(null);
const open = ref(false);
const form = useForm({ kind: 'in', value: '', date: '', note: '', client_key: '' });
const errors = computed(() => form.errors as Errors);
const start = (recorder: Recorder) => {
    form.clearErrors();
    Object.assign(form, { kind: 'in', value: '', date: page.props.today, note: '', client_key: uuid() });
    recording.value = recorder;
    open.value = true;
};
const save = () => {
    if (!recording.value || form.processing) return;
    form.post(route('planning.measurements.store', recording.value.id), {
        preserveScroll: true, preserveState: true, onSuccess: () => { open.value = false; },
    });
};
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center gap-2">
      <button v-if="goal.milestone" type="button" class="cp-button cp-button-tone" :disabled="busy" @click="act('patch', route('planning.milestones.update', goal.milestone.id), { done: true })"><Check :size="18" aria-hidden="true" />Concluir etapa</button>
      <button v-else-if="goal.can_complete" type="button" class="cp-button cp-button-tone" :disabled="busy" @click="act('post', route('planning.occurrences.store', goal.id))"><Check :size="18" aria-hidden="true" />Concluir<span class="sr-only">: {{ goal.title }}</span></button>
      <button v-for="recorder in goal.recorders" :key="recorder.id" type="button" :class="recorder.highlight ? 'cp-button cp-button-tone' : 'cp-button-quiet'" @click="start(recorder)"><Plus :size="18" aria-hidden="true" />Registrar {{ recorder.label }}<span class="sr-only">: {{ goal.title }}</span></button>
    </div>
    <InputError class="mt-2" :message="failure" />
    <Modal :show="open" :title="`Registrar ${recording?.label ?? ''}`" max-width="md" @close="open = false">
      <form v-if="recording" class="space-y-4 p-6" @submit.prevent="save">
        <p class="cp-hint wrap-anywhere">{{ props.goal.title }}</p>
        <fieldset v-if="recording.is_sum">
          <legend class="mb-1.5 text-sm font-semibold">Movimento</legend>
          <div class="grid grid-cols-2 gap-2">
            <label class="cp-choice"><input v-model="form.kind" type="radio" class="cp-check" value="in" />Entrada</label>
            <label class="cp-choice"><input v-model="form.kind" type="radio" class="cp-check" value="out" />Retirada ou estorno</label>
          </div>
        </fieldset>
        <FormField v-model="form.value" :label="`Valor em ${recording.unit}`" :error="errors.value" :hint="recording.adds_up ? 'Vários registros no mesmo dia são somados.' : 'Se houver mais de um registro no dia, vale o último.'" inputmode="decimal" data-initial-focus required />
        <FormField v-model="form.date" label="Data" type="date" :max="page.props.today" :error="errors.date" required />
        <FormField v-model="form.note" label="Observação (opcional)" maxlength="160" :error="errors.note" />
        <InputError :message="errors.client_key" />
        <div class="flex flex-wrap justify-end gap-2"><button type="button" class="cp-button-quiet" @click="open = false">Cancelar</button><button class="cp-button" :disabled="form.processing">Salvar registro</button></div>
      </form>
    </Modal>
  </div>
</template>
