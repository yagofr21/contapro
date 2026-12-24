<script setup lang="ts">
import { confirmRemoval } from '@/lib/confirmation';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import MoneyInput from '@/Components/MoneyInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import type { Category } from '@/types/finance';
import { parseDecimalInput } from '@/lib/format';
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, Zap } from '@lucide/vue';
import { computed, ref } from 'vue';

type Template = { id: number; name: string; type: string; account_id: number; destination_account_id: number | null; category_id: number | null };
type Account = { id: number; name: string; currency: string };
const props = defineProps<{ templates: Template[]; accounts: Account[]; categories: Category[]; today: string }>();
const editorOpen = ref(false);
const editing = ref<Template | null>(null);
const selected = ref<Template | null>(null);
const configuration = useForm({ name: '', type: 'income', account_id: '', destination_account_id: '', category_id: '' });
const launch = useForm({ amount: '', transaction_date: props.today });
const currency = computed(() => props.accounts.find((account) => account.id === selected.value?.account_id)?.currency ?? 'BRL');
const availableCategories = computed(() => props.categories.filter((category) => category.type === configuration.type));
const destinationAccounts = computed(() => props.accounts.filter((account) => account.id !== Number(configuration.account_id)
    && account.currency === props.accounts.find((source) => source.id === Number(configuration.account_id))?.currency));
const accountName = (id: number) => props.accounts.find((account) => account.id === id)?.name ?? 'Conta indisponível';
const typeLabel = (type: string) => ({ income: 'Receita', expense: 'Despesa', transfer: 'Transferência' })[type] ?? type;
const configure = (template: Template | null = null) => {
    configuration.reset();
    configuration.clearErrors();
    editing.value = template;
    if (template) Object.assign(configuration, { name: template.name, type: template.type, account_id: String(template.account_id), destination_account_id: template.destination_account_id ? String(template.destination_account_id) : '', category_id: template.category_id ? String(template.category_id) : '' });
    editorOpen.value = true;
};
const save = () => {
    configuration.transform((data) => ({ ...data,
        category_id: data.type === 'transfer' ? null : data.category_id || null,
        destination_account_id: data.type === 'transfer' ? data.destination_account_id : null,
    }));
    const options = { preserveScroll: true, onSuccess: () => { editorOpen.value = false; } };
    if (editing.value) configuration.put(route('transaction-templates.update', editing.value.id), options);
    else configuration.post(route('transaction-templates.store'), options);
};
const openLaunch = (template: Template) => {
    launch.reset();
    launch.clearErrors();
    selected.value = template;
};
const submit = () => {
    if (!selected.value) return;
    launch.transform((data) => ({ ...data, amount: parseDecimalInput(data.amount) }))
        .post(route('transaction-templates.launch', selected.value.id), {
            preserveScroll: true, onSuccess: () => { selected.value = null; },
        });
};
const remove = async (template: Template) => {
    if (await confirmRemoval(`Remover o atalho “${template.name}”? Os lançamentos existentes serão mantidos.`))
        router.delete(route('transaction-templates.destroy', template.id), { preserveScroll: true });
};
</script>

<template>
  <section class="mt-1 rounded-2xl border border-brand-200 bg-brand-50/40 p-5 dark:border-slate-700 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div><h2 class="flex items-center gap-2 text-base font-bold"><Zap :size="18" class="text-brand-600" />Lançamentos rápidos</h2><p class="mt-1 text-sm text-stone-600 dark:text-slate-400">Configure uma vez. No dia a dia, informe apenas valor e data.</p></div>
      <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50" :disabled="accounts.length === 0" @click="configure()"><Plus :size="16" />Novo atalho</button>
    </div>
    <div v-if="templates.length" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <article v-for="template in templates" :key="template.id" class="rounded-xl border border-stone-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-950">
        <button type="button" class="w-full text-left" @click="openLaunch(template)"><span class="block font-bold text-brand-700 dark:text-brand-300">{{ template.name }}</span><span class="mt-1 block text-xs text-stone-600 dark:text-slate-400">{{ typeLabel(template.type) }} · {{ accountName(template.account_id) }}<template v-if="template.destination_account_id"> → {{ accountName(template.destination_account_id) }}</template></span></button>
        <div class="mt-3 flex items-center gap-2"><button type="button" class="mr-auto text-sm font-semibold text-brand-700 dark:text-brand-300" @click="openLaunch(template)">Lançar valor</button><button type="button" class="grid h-11 w-11 place-items-center rounded-lg hover:bg-stone-100 dark:hover:bg-slate-800" :aria-label="`Editar ${template.name}`" @click="configure(template)"><Pencil :size="15" /></button><button type="button" class="grid h-11 w-11 place-items-center rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800" :aria-label="`Remover ${template.name}`" @click="remove(template)"><Trash2 :size="15" /></button></div>
      </article>
    </div>
    <p v-else class="mt-4 text-sm text-stone-600 dark:text-slate-400">Crie atalhos para a caixinha, rendimentos e outros lançamentos frequentes.</p>

    <Modal :show="editorOpen" max-width="lg" @close="editorOpen = false">
      <form class="space-y-4 p-6" @submit.prevent="save">
        <h2 class="text-lg font-bold">{{ editing ? 'Editar atalho' : 'Novo atalho' }}</h2>
        <label class="block text-sm font-semibold">Nome<input v-model="configuration.name" required maxlength="100" placeholder="Ex.: Caixinha" class="mt-2 w-full rounded-xl border-stone-200 bg-transparent dark:border-slate-700" /><InputError :message="configuration.errors.name" /></label>
        <label class="block text-sm font-semibold">Tipo<SelectInput v-model="configuration.type" class="mt-2"><option value="income">Receita</option><option value="expense">Despesa</option><option value="transfer">Transferência</option></SelectInput><InputError :message="configuration.errors.type" /></label>
        <label class="block text-sm font-semibold">{{ configuration.type === 'transfer' ? 'Conta de origem' : 'Conta' }}<SelectInput v-model="configuration.account_id" required class="mt-2"><option value="" disabled>Selecione</option><option v-for="account in accounts" :key="account.id" :value="String(account.id)">{{ account.name }} · {{ account.currency }}</option></SelectInput><InputError :message="configuration.errors.account_id" /></label>
        <label v-if="configuration.type === 'transfer'" class="block text-sm font-semibold">Conta de destino<SelectInput v-model="configuration.destination_account_id" required class="mt-2"><option value="" disabled>Selecione</option><option v-for="account in destinationAccounts" :key="account.id" :value="String(account.id)">{{ account.name }}</option></SelectInput><InputError :message="configuration.errors.destination_account_id" /></label>
        <label v-else class="block text-sm font-semibold">Categoria (opcional)<SelectInput v-model="configuration.category_id" class="mt-2"><option value="">Sem categoria</option><option v-for="category in availableCategories" :key="category.id" :value="String(category.id)">{{ category.name }}</option></SelectInput><InputError :message="configuration.errors.category_id" /></label>
        <div class="flex justify-end gap-3"><button type="button" class="px-3 py-2 text-sm" @click="editorOpen = false">Cancelar</button><button :disabled="configuration.processing" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Salvar atalho</button></div>
      </form>
    </Modal>
    <Modal :show="selected !== null" max-width="md" @close="selected = null">
      <form class="space-y-5 p-6" @submit.prevent="submit">
        <div><h2 class="text-lg font-bold">{{ selected?.name }}</h2><p class="mt-1 text-sm text-stone-600 dark:text-slate-400">{{ selected ? `${typeLabel(selected.type)} · ${accountName(selected.account_id)}` : '' }}</p></div>
        <label class="block text-sm font-semibold">Valor<MoneyInput v-model="launch.amount" :currency="currency" required class="mt-2" /><InputError :message="launch.errors.amount" /></label>
        <label class="block text-sm font-semibold">Data<input v-model="launch.transaction_date" required type="date" class="mt-2 w-full rounded-xl border-stone-200 bg-transparent dark:border-slate-700" /><InputError :message="launch.errors.transaction_date" /></label>
        <p v-for="(error, field) in launch.errors" v-show="!['amount', 'transaction_date'].includes(String(field))" :key="field" class="text-sm text-rose-600">{{ error }}</p>
        <div class="flex justify-end gap-3"><button type="button" class="px-3 py-2 text-sm" @click="selected = null">Cancelar</button><button :disabled="launch.processing" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Registrar lançamento</button></div>
      </form>
    </Modal>
  </section>
</template>
