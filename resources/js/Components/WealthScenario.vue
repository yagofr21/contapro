<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatMoney } from '@/lib/format';
import { decimalMoney, projectWealth, validMoney } from '@/lib/projections';

const props = defineProps<{ position: string; currency: string }>();
const contribution = ref('0');
const rate = ref('0');
const years = ref(5);
const selected = ref(5);
const rows = computed(() => {
    const deposit = contribution.value.replace(',', '.');
    const interest = rate.value.replace(',', '.');
    if (!validMoney(deposit) || !/^\d(?:\.\d{1,2})?$/.test(interest) || Number(interest) > 5) return [];
    return projectWealth(props.position, deposit, Math.round(Number(interest) * 100), years.value);
});
const max = computed(() => Math.max(1, ...rows.value.map(amount => Math.abs(Number(amount)))));
const money = (amount: bigint) => formatMoney(decimalMoney(amount), props.currency);
</script>

<template>
  <details class="cp-card mt-6 p-5">
    <summary class="cursor-pointer text-lg font-bold">Simular evolução patrimonial · {{ currency }}</summary>
    <p class="my-3 text-sm">Posição financeira de hoje: {{ formatMoney(position, currency) }}. Simulação nominal com taxa fixa sobre saldo positivo e aporte no fim do mês. Sem impostos, inflação ou juros de dívida. Não altera seus lançamentos.</p>
    <div class="grid gap-4 sm:grid-cols-3">
      <label>Aporte mensal<input v-model="contribution" class="form-control mt-1" inputmode="decimal" /></label>
      <label>Taxa mensal (%)<input v-model="rate" class="form-control mt-1" inputmode="decimal" /></label>
      <label>Prazo<select v-model="years" class="form-control mt-1" @change="selected = years"><option v-for="term in [3,5,10,20]" :key="term" :value="term">{{ term }} anos</option></select></label>
    </div>
    <p v-if="!rows.length" role="alert">Use um aporte positivo ou zero e taxa entre 0 e 5% com até duas casas.</p>
    <template v-else>
      <div class="mt-4 flex h-32 items-end gap-1" role="group" aria-label="Posição simulada por ano">
        <button v-for="(amount, index) in rows" :key="index" class="flex h-full min-w-0 flex-1 items-end" :aria-label="'Ano ' + index + ', ' + money(amount)" :aria-pressed="index === selected" @click="selected = index">
          <span class="w-full rounded-t" :class="[amount < 0n ? 'bg-rose-600' : 'bg-brand-600', selected === index ? 'opacity-100' : 'opacity-50']" :style="{ height: Math.max(2, Math.abs(Number(amount)) / max * 100) + '%' }" />
        </button>
      </div>
      <p class="mt-3 text-xs">Altura representa a magnitude. Selecione um ano para consultar o valor com sinal.</p>
      <p role="status" class="financial-value mt-2 text-xl font-semibold">Ano {{ selected }} · {{ money(rows[selected]) }}</p>
    </template>
  </details>
</template>
