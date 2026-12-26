<script setup lang="ts">
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import KpiEditor from '@/Components/Planning/KpiEditor.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import { editableKpi } from '@/lib/planning';
import type { Errors, GoalType, KpiForm, KpiOptions } from '@/types/planning';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{ types: GoalType[]; openType: number | null; options: KpiOptions }>();
const keep = { preserveScroll: true, preserveState: true };
const editing = ref<number | null>(null);
const form = useForm({ name: '', description: '', fields: [] as string[], kpis: [] as KpiForm[] });
const errors = computed(() => form.errors as Errors);
const edit = (type: GoalType) => {
    form.clearErrors();
    Object.assign(form, { name: type.name, description: type.description, fields: [...type.fields], kpis: type.kpi_templates.map(editableKpi) });
    editing.value = type.id;
};
watch(() => props.openType, id => { const type = props.types.find(item => item.id === id); if (type) edit(type); }, { immediate: true });
const save = (id: number) => form.put(route('planning.types.update', id), { ...keep, onSuccess: () => { editing.value = null; } });
const names = (type: GoalType) => new Intl.ListFormat('pt-BR').format(type.kpi_templates.map(kpi => kpi.name));
</script>

<template>
  <PlanningShell title="Tipos de meta">
    <div class="mx-auto max-w-3xl">
      <PageHeader title="Tipos de meta" subtitle="Um tipo define como medir. Ele funciona em qualquer trilha, e mudar um tipo não altera as metas que já existem." />
      <div class="space-y-5">
        <Card v-for="type in types" :key="type.id">
          <form v-if="editing === type.id" class="space-y-5 p-5 sm:p-6" @submit.prevent="save(type.id)">
            <FormField v-model="form.name" label="Nome" maxlength="60" :error="errors.name" />
            <FormField v-model="form.description" label="Descrição" maxlength="255" :error="errors.description" />
            <fieldset><legend class="mb-1.5 text-sm font-semibold">Campos do cadastro</legend><div class="grid gap-2 sm:grid-cols-3"><label v-for="(label, key) in options.fields" :key="key" class="cp-choice"><input v-model="form.fields" type="checkbox" class="cp-check" :value="key" />{{ label }}</label></div></fieldset>
            <KpiEditor v-model="form.kpis" :options="options" :errors="errors" />
            <div class="flex flex-wrap gap-2 border-t border-(--color-border) pt-4"><button class="cp-button" :disabled="form.processing">Salvar tipo</button><button type="button" class="cp-button-quiet" @click="editing = null">Cancelar</button></div>
          </form>
          <div v-else class="p-5 sm:p-6">
            <h2 class="text-lg font-semibold wrap-anywhere">{{ type.name }}<span v-if="!type.is_active" class="cp-hint font-normal"> (desativado)</span></h2>
            <p class="text-sm wrap-anywhere">{{ type.description }}</p>
            <p class="cp-hint mt-1">Indicadores: {{ names(type) }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
              <button type="button" class="cp-button-quiet" @click="edit(type)">Editar<span class="sr-only"> {{ type.name }}</span></button>
              <button type="button" class="cp-button-quiet" @click="router.post(route('planning.types.duplicate', type.id), {}, keep)">Criar a partir deste<span class="sr-only">: {{ type.name }}</span></button>
              <button type="button" class="cp-button-text" @click="router.patch(route('planning.types.toggle', type.id), { active: !type.is_active }, keep)">{{ type.is_active ? 'Desativar' : 'Ativar' }}<span class="sr-only"> {{ type.name }}</span></button>
            </div>
          </div>
        </Card>
      </div>
    </div>
  </PlanningShell>
</template>
