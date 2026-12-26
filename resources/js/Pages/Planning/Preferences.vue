<script setup lang="ts">
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{ preferences: { review_day: string; review_time: string; review_reminder: boolean }; timezone: string }>();
const form = useForm({ ...props.preferences });
const suggestTime = () => { form.review_time = form.review_day === 'monday' ? '08:00' : '19:00'; };
</script>

<template>
  <PlanningShell title="Preferências de Metas e Evolução">
    <div class="mx-auto max-w-xl">
      <PageHeader title="Preferências" subtitle="Quando você quer revisar a semana." />
      <form class="cp-card space-y-5 p-5 sm:p-6" @submit.prevent="form.put(route('planning.preferences.update'), { preserveScroll: true, preserveState: true })">
        <fieldset>
          <legend class="mb-1.5 text-sm font-semibold">Revisão semanal</legend>
          <div class="grid gap-2 sm:grid-cols-2">
            <label class="cp-choice"><input v-model="form.review_day" type="radio" class="cp-check" name="review_day" value="sunday" @change="suggestTime" />Domingo à noite</label>
            <label class="cp-choice"><input v-model="form.review_day" type="radio" class="cp-check" name="review_day" value="monday" @change="suggestTime" />Segunda pela manhã</label>
          </div>
        </fieldset>
        <FormField v-model="form.review_time" label="Horário" type="time" :error="form.errors.review_time" :hint="`Fuso da sua conta: ${timezone}`" />
        <label class="flex min-h-11 items-center gap-3 text-sm"><input v-model="form.review_reminder" type="checkbox" class="cp-check" />Mostrar lembrete dentro do app</label>
        <button class="cp-button" :disabled="form.processing">Salvar preferências</button>
      </form>
    </div>
  </PlanningShell>
</template>
