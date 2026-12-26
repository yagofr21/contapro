<script setup lang="ts">
import MoneyInput from '@/Components/MoneyInput.vue';
import InputError from '@/Components/InputError.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDecimal, parseDecimalInput } from '@/lib/format';
import type { Option } from '@/types/finance';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Save } from '@lucide/vue';

type AccountOption = { id: number; name: string; currency: string };
type Goal = { id: number; name: string; description: string | null; target_amount: string; currency: string; account_ids: number[]; target_date: string };

const props = defineProps<{ goal?: Goal; accounts: AccountOption[]; currencies: Option[] }>();
const today = new Date().toISOString().slice(0, 10);

const linkedIds = props.goal?.account_ids ?? [];
const selectedIds = linkedIds.filter(id => props.accounts.some(account => account.id === id && account.currency === props.goal?.currency));

const form = useForm({
    name: props.goal?.name ?? '',
    description: props.goal?.description ?? '',
    target_amount: formatDecimal(props.goal?.target_amount ?? '', 2, 4),
    currency: props.goal?.currency ?? 'BRL',
    account_ids: selectedIds,
    target_date: props.goal?.target_date ?? today,
});

const availableAccounts = computed(() => props.accounts.filter(account => account.currency === form.currency));
const accountError = computed(() => Object.keys(form.errors).some(key => key === 'account_ids' || key.startsWith('account_ids.'))
    ? 'Confira se as contas selecionadas estão disponíveis na moeda da meta.'
    : undefined);

watch(() => form.currency, () => {
    form.account_ids = [];
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        target_amount: parseDecimalInput(data.target_amount),
    }));

    if (props.goal) form.put(route('goals.update', props.goal.id));
    else form.post(route('goals.store'));
};
</script>

<template>
  <form class="mt-8 max-w-2xl rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8" @submit.prevent="submit">
    <div class="grid gap-6 sm:grid-cols-2">
      <label class="sm:col-span-2">
        <span class="mb-2 block text-sm font-semibold">Nome da meta</span>
        <input v-model="form.name" autofocus class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-950" placeholder="Ex.: Reserva de emergencia" />
        <InputError class="mt-2" :message="form.errors.name" />
      </label>
      <label class="sm:col-span-2">
        <span class="mb-2 block text-sm font-semibold">Descrição</span>
        <textarea v-model="form.description" rows="3" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-950" placeholder="Motivo e contexto (opcional)"></textarea>
        <InputError class="mt-2" :message="form.errors.description" />
      </label>
      <label>
        <span class="mb-2 block text-sm font-semibold">Valor da meta</span>
        <MoneyInput v-model="form.target_amount" :currency="form.currency" />
        <p class="mt-2 text-xs text-stone-600 dark:text-slate-400">Use vírgula para os centavos.</p>
        <InputError class="mt-2" :message="form.errors.target_amount" />
      </label>
      <label>
        <span class="mb-2 block text-sm font-semibold">Moeda</span>
        <SelectInput v-model="form.currency">
          <option v-for="currency in currencies" :key="currency.value" :value="currency.value">{{ currency.label }}</option>
        </SelectInput>
        <InputError class="mt-2" :message="form.errors.currency" />
      </label>
      <fieldset class="min-w-0 sm:col-span-2" aria-describedby="accounts-hint accounts-error">
        <legend class="text-sm font-semibold">Contas da meta ({{ form.currency }})</legend>
        <p id="accounts-hint" class="mt-1 text-sm text-stone-600 dark:text-slate-400">
          {{ availableAccounts.length ? 'Marque as contas que deseja somar. Se deixar todas desmarcadas, a meta inclui todas as contas nessa moeda.' : 'Nenhuma conta disponível nessa moeda.' }}
        </p>
        <p v-if="selectedIds.length !== linkedIds.length" class="mt-2 text-sm text-amber-800 dark:text-amber-300">
          Algumas contas vinculadas não estão mais disponíveis nessa moeda. Confira a seleção antes de salvar.
        </p>
        <div v-if="availableAccounts.length" class="mt-3 divide-y divide-stone-200 rounded-xl border border-stone-200 dark:divide-slate-700 dark:border-slate-700">
          <label v-for="account in availableAccounts" :key="account.id" class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2 text-sm">
            <input v-model="form.account_ids" type="checkbox" :value="account.id" class="size-5 shrink-0 rounded border-stone-500 text-brand-600 focus:ring-brand-500 dark:border-slate-400 dark:bg-slate-950 dark:checked:bg-brand-500" />
            <span class="wrap-anywhere">{{ account.name }}</span>
          </label>
        </div>
        <InputError id="accounts-error" class="mt-2" :message="accountError" />
      </fieldset>
      <label>
        <span class="mb-2 block text-sm font-semibold">Prazo</span>
        <input v-model="form.target_date" type="date" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-950" />
        <InputError class="mt-2" :message="form.errors.target_date" />
      </label>
    </div>
    <div class="mt-8 flex flex-col-reverse gap-3 border-t border-stone-100 pt-6 dark:border-slate-800 sm:flex-row sm:justify-end">
      <Link :href="route('goals.index')" class="rounded-xl px-4 py-2.5 text-center text-sm font-semibold text-stone-600 dark:text-slate-400 hover:bg-stone-100 dark:hover:bg-slate-800">Cancelar</Link>
      <button :disabled="form.processing" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 disabled:opacity-50">
        <Save :size="17" /> {{ goal ? 'Salvar alterações' : 'Criar meta' }}
      </button>
    </div>
  </form>
</template>