<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import FormField from '@/Components/Planning/FormField.vue';
import { blankKpi } from '@/lib/planning';
import type { Errors, FinancialGoalOption, KpiForm, KpiOptions } from '@/types/planning';
import { Plus } from '@lucide/vue';

const props = withDefaults(defineProps<{ options: KpiOptions; errors: Errors; withTargets?: boolean; financialGoals?: FinancialGoalOption[] }>(), { withTargets: false, financialGoals: () => [] });
const kpis = defineModel<KpiForm[]>({ required: true });

const method = (kpi: KpiForm) => props.options.methods.find(option => option.value === kpi.method);
const error = (index: number, field: string) => props.errors[`kpis.${index}.${field}`];
const canLink = (kpi: KpiForm) => props.withTargets && kpi.is_primary && kpi.method === 'sum' && kpi.unit === 'currency';
const makePrimary = (index: number) => kpis.value.forEach((kpi, position) => {
    kpi.is_primary = position === index;
    kpi.financial_goal_id = null;
});
const unlinkIfNeeded = (kpi: KpiForm) => { if (!canLink(kpi)) kpi.financial_goal_id = null; };
</script>

<template>
  <div class="space-y-4">
    <InputError :message="errors.kpis" />
    <fieldset v-for="(kpi, index) in kpis" :key="kpi.key" class="min-w-0 space-y-4 rounded-2xl border border-(--color-border-strong) p-4">
      <legend class="px-2 text-sm font-semibold">{{ kpi.is_primary ? 'Indicador principal' : 'Indicador complementar' }}</legend>
      <FormField v-model="kpi.name" label="Nome" maxlength="80" :error="error(index, 'name')" />
      <template v-if="withTargets">
        <FormField v-if="canLink(kpi)" v-model="kpi.financial_goal_id" label="De onde vem o valor?" :error="errors.financial_goal_id ?? error(index, 'financial_goal_id')" :hint="kpi.financial_goal_id === null ? 'Você registra os aportes aqui.' : 'Alvo, moeda e saldo vêm da meta financeira. Nada é lançado nas suas contas.'">
          <option :value="null">Vou registrar aqui</option>
          <option v-for="goal in financialGoals" :key="goal.id" :value="goal.id">Meta financeira: {{ goal.name }} ({{ goal.currency }})</option>
        </FormField>
        <FormField v-if="kpi.method === 'sum' && kpi.financial_goal_id === null" v-model="kpi.target" :label="`Alvo em ${kpi.unit === 'currency' ? kpi.currency : kpi.unit_label}${kpi.is_primary ? '' : ' (opcional)'}`" inputmode="decimal" hint="Ex.: 12.000 ou 12.000,50" :error="error(index, 'target')" />
        <div v-else-if="kpi.method === 'baseline'" class="grid gap-4 sm:grid-cols-2">
          <FormField v-model="kpi.initial" :label="`Valor inicial em ${kpi.unit_label}`" inputmode="decimal" :error="error(index, 'initial')" />
          <FormField v-model="kpi.target" :label="`Alvo em ${kpi.unit_label}`" inputmode="decimal" :error="error(index, 'target')" />
        </div>
        <div v-else-if="kpi.method === 'range'" class="grid gap-4 sm:grid-cols-2">
          <FormField v-model="kpi.range_min" :label="`Mínimo em ${kpi.unit_label}`" inputmode="decimal" :error="error(index, 'range_min')" />
          <FormField v-model="kpi.range_max" :label="`Máximo em ${kpi.unit_label}`" inputmode="decimal" :error="error(index, 'range_max')" />
        </div>
      </template>
      <p v-if="kpi.financial_goal_id === null" class="cp-hint">{{ method(kpi)?.label }}. Fonte: {{ method(kpi)?.source.toLocaleLowerCase('pt-BR') }}.</p>
      <details>
        <summary class="cp-button-text">Personalizar cálculo e unidade</summary>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
          <FormField v-model="kpi.method" label="Regra de cálculo" :error="error(index, 'method')" @change="unlinkIfNeeded(kpi)"><option v-for="option in options.methods" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
          <FormField v-model="kpi.role" label="Mede" :error="error(index, 'role')"><option v-for="option in options.roles" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
          <FormField v-model="kpi.unit" label="Tipo de unidade" :error="error(index, 'unit')" @change="unlinkIfNeeded(kpi)"><option v-for="option in options.units" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
          <FormField v-if="kpi.unit === 'currency'" v-model="kpi.currency" label="Moeda" :error="error(index, 'currency')"><option :value="null">Escolha</option><option v-for="currency in options.currencies" :key="currency" :value="currency">{{ currency }}</option></FormField>
          <FormField v-model="kpi.unit_label" label="Nome da unidade" maxlength="30" :error="error(index, 'unit_label')" />
          <FormField v-model="kpi.period" label="Período" :error="error(index, 'period')"><option v-for="option in options.periods" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
          <FormField v-if="kpi.method === 'sum'" v-model="kpi.distribution" label="Ritmo esperado" :error="error(index, 'distribution')"><option v-for="option in options.distributions" :key="option.value" :value="option.value">{{ option.label }}</option></FormField>
          <FormField v-if="kpi.method === 'baseline'" v-model="kpi.aggregation" label="Valor do período" :error="error(index, 'aggregation')"><option value="average">Média dos dias medidos</option><option value="last">Última medição</option></FormField>
          <FormField v-if="kpi.method === 'range' || kpi.method === 'baseline'" v-model="kpi.day_aggregation" label="Vários registros no dia" :error="error(index, 'day_aggregation')"><option value="sum">Somar</option><option value="last">Usar o último</option></FormField>
        </div>
      </details>
      <div v-if="!kpi.is_primary" class="flex flex-wrap gap-2">
        <button v-if="method(kpi)?.primary" type="button" class="cp-button-text" @click="makePrimary(index)">Tornar principal</button>
        <button type="button" class="cp-button-text" @click="kpis.splice(index, 1)">Remover indicador</button>
      </div>
    </fieldset>
    <button v-if="kpis.length < 8" type="button" class="cp-button-quiet" @click="kpis.push(blankKpi())"><Plus :size="18" aria-hidden="true" />Adicionar indicador</button>
  </div>
</template>
