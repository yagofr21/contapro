<script setup lang="ts">
import { confirmRemoval } from '@/lib/confirmation';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import MoneyInput from '@/Components/MoneyInput.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate, formatDecimal, formatMoney, parseDecimalInput } from '@/lib/format';
import type { SavingsPot } from '@/types/finance';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Pencil, PiggyBank, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import SavingsPotForm from './Partials/SavingsPotForm.vue';

type Option = { id: number; name: string };
const props = defineProps<{ pots: SavingsPot[]; accounts: Option[]; categories: Option[]; today: string }>();
const editorOpen = ref(false);
const editing = ref<SavingsPot | null>(null);
const typed = ref<Record<number, string>>({});
const form = useForm<{ balances: { savings_pot_id: number; balance: string }[] }>({ balances: [] });
const errors = computed(() => form.errors as Record<string, string>);

const availableAccounts = computed(() => props.accounts.filter((account) => account.id === editing.value?.account_id
    || !props.pots.some((pot) => pot.account_id === account.id)));
const filled = computed(() => props.pots.filter((pot) => typed.value[pot.id]?.trim()));
const difference = (pot: SavingsPot) => {
    const value = typed.value[pot.id]?.trim();
    if (!value) return null;
    const result = Number(parseDecimalInput(value)) - Number(pot.balance);
    return Number.isFinite(result) ? result : null;
};
const isUnusual = (pot: SavingsPot) => {
    const value = difference(pot);
    return value !== null && (value <= -0.005 || value > Math.max(1, Number(pot.balance) * 0.01));
};
const balanceError = (pot: SavingsPot) =>
    errors.value[`balances.${form.balances.findIndex((entry) => entry.savings_pot_id === pot.id)}.balance`];

const openEditor = (pot: SavingsPot | null = null) => {
    editing.value = pot;
    editorOpen.value = true;
};
const submit = () => {
    form.balances = filled.value.map((pot) => ({ savings_pot_id: pot.id, balance: parseDecimalInput(typed.value[pot.id]) }));
    form.post(route('savings-pots.adjust'), {
        preserveScroll: true,
        onSuccess: () => { typed.value = {}; },
    });
};
const remove = async (pot: SavingsPot) => {
    if (await confirmRemoval(`Deixar de acompanhar “${pot.name}”? A conta e os lançamentos serão mantidos.`))
        router.delete(route('savings-pots.destroy', pot.id), { preserveScroll: true });
};
</script>

<template>
  <Head title="Caixinhas" />
  <AuthenticatedLayout>
    <PageHeader title="Caixinhas" subtitle="Digite o saldo que o banco mostra. O ContaPro calcula e lança só a diferença.">
      <template #actions>
        <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-stone-200 px-4 text-sm font-semibold disabled:opacity-50 dark:border-slate-700" :disabled="pots.length === accounts.length" @click="openEditor()"><Plus :size="18" />Nova caixinha</button>
      </template>
    </PageHeader>

    <form v-if="pots.length" class="mt-6" @submit.prevent="submit">
      <Card title="Conferir saldos" :subtitle="`Em ${formatDate(today)} · deixe em branco o que não quiser conferir`">
        <div v-for="pot in pots" :key="pot.id" class="grid gap-3 border-b border-stone-100 px-5 py-4 last:border-0 dark:border-slate-800 sm:grid-cols-[minmax(0,1fr)_16rem] sm:items-start">
          <div class="flex min-w-0 items-start gap-2">
            <div class="min-w-0 flex-1">
              <p class="break-words text-sm font-semibold">{{ pot.name }}</p>
              <p class="mt-0.5 text-sm tabular-nums">{{ formatMoney(pot.balance) }} <span class="text-xs text-stone-600 dark:text-slate-400">no ContaPro</span></p>
              <p class="mt-0.5 text-xs text-stone-600 dark:text-slate-400"><template v-if="pot.is_automatic && pot.cdi_percentage">Automático · {{ formatDecimal(pot.cdi_percentage, 0, 3) }}% do CDI · rendimento até {{ formatDate(pot.accrued_through) }}</template><template v-else>Só pelo saldo conferido</template></p>
            </div>
            <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-lg hover:bg-stone-100 dark:hover:bg-slate-800" :aria-label="`Editar ${pot.name}`" @click="openEditor(pot)"><Pencil :size="16" /></button>
            <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800" :aria-label="`Remover ${pot.name}`" @click="remove(pot)"><Trash2 :size="16" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold" :for="`balance-${pot.id}`">Saldo no banco</label>
            <MoneyInput :id="`balance-${pot.id}`" :model-value="typed[pot.id] ?? ''" class="mt-1" :aria-describedby="`difference-${pot.id}`" @update:model-value="typed[pot.id] = $event" />
            <InputError :message="balanceError(pot)" />
            <div :id="`difference-${pot.id}`" aria-live="polite" class="text-xs">
              <p v-if="difference(pot) !== null" class="mt-1 font-semibold tabular-nums" :class="difference(pot)! < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'">Diferença: {{ formatMoney(String(difference(pot))) }}</p>
              <p v-if="isUnusual(pot)" class="mt-1 leading-5 text-amber-800 dark:text-amber-300">Diferença fora do comum. Se houve depósito ou saque, registre a transferência antes.</p>
            </div>
          </div>
        </div>
        <div class="border-t border-stone-100 px-5 py-4 dark:border-slate-800">
          <InputError :message="errors.balances" />
          <button :disabled="form.processing || filled.length === 0" class="min-h-11 w-full rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50 sm:ml-auto sm:block sm:w-auto">Atualizar saldos</button>
        </div>
      </Card>
    </form>

    <EmptyState v-else class="mt-8" :icon="PiggyBank" title="Configure sua primeira caixinha" :description="accounts.length ? 'Escolha a conta que representa a caixinha e informe quanto ela rende do CDI.' : 'Cadastre primeiro uma conta em reais para representar a caixinha.'">
      <template v-if="accounts.length" #action><button type="button" class="min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white" @click="openEditor()">Configurar caixinha</button></template>
    </EmptyState>

    <Modal :show="editorOpen" max-width="lg" :title="editing ? 'Editar caixinha' : 'Nova caixinha'" @close="editorOpen = false">
      <SavingsPotForm v-if="editorOpen" :pot="editing" :accounts="availableAccounts" :categories="categories" @close="editorOpen = false" />
    </Modal>
  </AuthenticatedLayout>
</template>
