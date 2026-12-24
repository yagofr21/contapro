<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDecimal, parseDecimalInput } from '@/lib/format';
import type { SavingsPot } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';

type Option = { id: number; name: string };
const props = defineProps<{ pot: SavingsPot | null; accounts: Option[]; categories: Option[] }>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({
    account_id: props.pot ? String(props.pot.account_id) : '',
    category_id: props.pot?.category_id ? String(props.pot.category_id) : '',
    is_automatic: props.pot?.is_automatic ?? true,
    cdi_percentage: props.pot?.cdi_percentage ? formatDecimal(props.pot.cdi_percentage, 0, 3) : '100',
    tax_rate: props.pot ? String(Number(props.pot.tax_rate)) : '0',
});
const taxes = [
    { value: '0', label: 'Não descontar (rendimento bruto)' },
    { value: '22.5', label: '22,5% · até 180 dias' },
    { value: '20', label: '20% · de 181 a 360 dias' },
    { value: '17.5', label: '17,5% · de 361 a 720 dias' },
    { value: '15', label: '15% · mais de 720 dias' },
];
const save = () => {
    form.transform((data) => ({
        ...data,
        category_id: data.category_id || null,
        cdi_percentage: data.cdi_percentage ? parseDecimalInput(data.cdi_percentage) : null,
    }));
    const options = { preserveScroll: true, onSuccess: () => emit('close') };
    if (props.pot) form.put(route('savings-pots.update', props.pot.id), options);
    else form.post(route('savings-pots.store'), options);
};
</script>

<template>
  <form class="space-y-4 p-6" @submit.prevent="save">
    <label class="block text-sm font-semibold">Conta da caixinha<SelectInput v-model="form.account_id" required class="mt-2"><option value="" disabled>Selecione</option><option v-for="account in accounts" :key="account.id" :value="String(account.id)">{{ account.name }}</option></SelectInput><InputError :message="form.errors.account_id" /></label>
    <label class="block text-sm font-semibold">Categoria do rendimento (opcional)<SelectInput v-model="form.category_id" class="mt-2"><option value="">Sem categoria</option><option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option></SelectInput><InputError :message="form.errors.category_id" /></label>
    <label class="flex min-h-11 items-center gap-3 text-sm font-semibold"><input v-model="form.is_automatic" type="checkbox" class="h-5 w-5 rounded border-stone-300 text-brand-600 dark:border-slate-700" />Lançar o rendimento sozinho nos dias úteis</label>
    <template v-if="form.is_automatic">
      <label class="block text-sm font-semibold">Percentual do CDI<input v-model="form.cdi_percentage" required type="text" inputmode="decimal" placeholder="Ex.: 115" class="form-control mt-2" /><InputError :message="form.errors.cdi_percentage" /></label>
      <label class="block text-sm font-semibold">Imposto de renda<SelectInput v-model="form.tax_rate" class="mt-2"><option v-for="tax in taxes" :key="tax.value" :value="tax.value">{{ tax.label }}</option></SelectInput><InputError :message="form.errors.tax_rate" /></label>
      <p class="text-xs leading-5 text-stone-600 dark:text-slate-400">Use a mesma base do saldo que o banco mostra. O valor é uma estimativa e o saldo conferido corrige a diferença.</p>
    </template>
    <div class="flex justify-end gap-3"><button type="button" class="min-h-11 px-3 text-sm" @click="emit('close')">Cancelar</button><button :disabled="form.processing" class="min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white disabled:opacity-50">Salvar caixinha</button></div>
  </form>
</template>
