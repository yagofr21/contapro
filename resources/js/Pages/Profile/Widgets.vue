<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import ToggleSwitch from '@/Components/ToggleSwitch.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { confirmRemoval } from '@/lib/confirmation';
import { Head, router, useForm, usePoll } from '@inertiajs/vue3';
import { CheckCircle2, Copy, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import scriptTemplate from '../../../scriptable/contapro.js?raw';

type Device = {
    id: number;
    name: string;
    hide_values: boolean;
    financial_goal_id: number | null;
    paired_at: string | null;
    last_used_at: string | null;
};

const props = defineProps<{
    devices: Device[];
    goals: { id: number; name: string }[];
    pairing: { device_id: number; code: string; expires_at: string } | null;
}>();

const form = useForm({
    name: 'Meu iPhone',
    hide_values: false,
    financial_goal_id: '',
    password: '',
});

const activate = () => {
    copied.value = null;
    form.post(route('widgets.store'), {
        preserveScroll: true,
        onFinish: () => { form.password = ''; },
    });
};

const connected = computed(() => props.pairing !== null && props.devices.some(device => device.id === props.pairing?.device_id));
const { start, stop } = usePoll(5000, { only: ['devices'] }, { autoStart: false });
watch(() => props.pairing !== null && !connected.value, waiting => (waiting ? start() : stop()), { immediate: true });

const script = scriptTemplate.replace('__CONTAPRO_URL__', window.location.origin);
const onlyLocal = ['localhost', '127.0.0.1'].includes(window.location.hostname) || window.location.protocol !== 'https:';
const copied = ref<boolean | null>(null);
const copyScript = async () => {
    try {
        await navigator.clipboard.writeText(script);
        copied.value = true;
    } catch {
        copied.value = false;
    }
};

const save = (device: Device, changes: Partial<Device>) => {
    router.patch(route('widgets.update', device.id), {
        name: device.name,
        hide_values: device.hide_values,
        financial_goal_id: device.financial_goal_id,
        ...changes,
    }, { preserveScroll: true });
};

const disconnect = async (device: Device) => {
    if (await confirmRemoval(`Desconectar "${device.name}"? O widget deixará de receber dados.`)) {
        router.delete(route('widgets.destroy', device.id), { preserveScroll: true });
    }
};

const formatMoment = (value: string | null) => (value
    ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value))
    : 'ainda não acessou');
</script>

<template>
  <Head title="Widgets do iPhone" />

  <AuthenticatedLayout>
    <PageHeader kicker="Perfil" title="Widgets do iPhone" subtitle="Acompanhe saldo, fatura e orçamento em reais na tela inicial, pelo app gratuito Scriptable." />

    <p v-if="onlyLocal" role="note" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
      Este endereço só funciona neste computador. Abra o ContaPro no iPhone por um endereço HTTPS válido antes de ativar o widget.
    </p>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
      <section class="cp-list-panel cp-card h-fit p-5 sm:p-7" aria-labelledby="activation-title">
        <h2 id="activation-title" class="text-lg font-bold tracking-tight">Ativar um aparelho</h2>

        <div aria-live="polite">
          <p v-if="connected" class="mt-4 flex items-start gap-2 text-sm font-medium text-emerald-700 dark:text-emerald-300">
            <CheckCircle2 :size="18" class="mt-0.5 shrink-0" aria-hidden="true" />
            Aparelho conectado. Agora adicione o widget do Scriptable à tela inicial e, em Editar Widget, escolha o script ContaPro.
          </p>
        </div>

        <ol v-if="pairing && !connected" class="mt-5 list-decimal space-y-5 pl-5 text-sm leading-6">
          <li>Instale o <strong>Scriptable</strong> pela App Store do iPhone.</li>
          <li>
            Copie o script, crie um novo no Scriptable com o nome <strong>ContaPro</strong> e cole o conteúdo.
            <div class="mt-2"><SecondaryButton @click="copyScript"><Copy :size="16" aria-hidden="true" />Copiar script</SecondaryButton></div>
            <p aria-live="polite" class="mt-2 text-stone-600 dark:text-slate-400">
              <template v-if="copied === true">Script copiado.</template>
              <template v-else-if="copied === false">Não foi possível copiar. Selecione o texto abaixo e copie manualmente.</template>
            </p>
            <textarea v-if="copied === false" readonly rows="6" class="form-control mt-2 w-full font-mono" aria-label="Script do widget" :value="script" />
          </li>
          <li>
            Execute o script e digite este código:
            <p class="mt-2 select-all font-mono text-2xl font-semibold tracking-[0.15em]">{{ pairing.code.slice(0, 4) }}-{{ pairing.code.slice(4) }}</p>
            <p class="text-stone-600 dark:text-slate-400">Vale uma única vez, até {{ formatMoment(pairing.expires_at) }}.</p>
          </li>
        </ol>

        <form v-else class="mt-5 space-y-5" @submit.prevent="activate">
          <div>
            <InputLabel for="device_name" value="Nome do aparelho" />
            <TextInput id="device_name" v-model="form.name" class="mt-2 block w-full" maxlength="60" required />
            <InputError :message="form.errors.name" class="mt-2" />
          </div>
          <div>
            <InputLabel for="device_goal" value="Meta exibida" />
            <SelectInput id="device_goal" v-model="form.financial_goal_id" class="mt-2 block w-full">
              <option value="">Automática: próximo prazo</option>
              <option v-for="goal in goals" :key="goal.id" :value="String(goal.id)">{{ goal.name }}</option>
            </SelectInput>
            <InputError :message="form.errors.financial_goal_id" class="mt-2" />
          </div>
          <div class="flex min-h-11 items-center justify-between gap-4">
            <span class="text-sm font-medium">Ocultar valores em reais</span>
            <ToggleSwitch v-model:checked="form.hide_values" aria-label="Ocultar valores em reais" />
          </div>
          <div>
            <InputLabel for="device_password" value="Confirme sua senha" />
            <TextInput id="device_password" v-model="form.password" type="password" class="mt-2 block w-full" autocomplete="current-password" required />
            <InputError :message="form.errors.password" class="mt-2" />
          </div>
          <PrimaryButton :disabled="form.processing">Ativar widget</PrimaryButton>
        </form>
      </section>

      <section class="cp-list-panel cp-card h-fit p-5 sm:p-7" aria-labelledby="devices-title">
        <h2 id="devices-title" class="text-lg font-bold tracking-tight">Aparelhos conectados</h2>
        <p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Cada aparelho só lê o resumo do widget. As mudanças aparecem na próxima atualização feita pelo iOS.</p>

        <p v-if="!devices.length" class="mt-5 text-sm">Nenhum aparelho conectado.</p>
        <ul v-else class="mt-4 divide-y divide-stone-200 dark:divide-slate-800">
          <li v-for="device in devices" :key="device.id" class="space-y-4 py-5">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <h3 class="break-words font-semibold">{{ device.name }}</h3>
                <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">Último acesso: {{ formatMoment(device.last_used_at) }}</p>
              </div>
              <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-lg text-stone-600 hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-rose-950/30" :aria-label="`Desconectar ${device.name}`" @click="disconnect(device)"><Trash2 :size="17" aria-hidden="true" /></button>
            </div>
            <div>
              <InputLabel :for="`goal_${device.id}`" value="Meta exibida" />
              <SelectInput :id="`goal_${device.id}`" :model-value="String(device.financial_goal_id ?? '')" class="mt-2 block w-full" @update:model-value="value => save(device, { financial_goal_id: value ? Number(value) : null })">
                <option value="">Automática: próximo prazo</option>
                <option v-for="goal in goals" :key="goal.id" :value="String(goal.id)">{{ goal.name }}</option>
              </SelectInput>
            </div>
            <div class="flex min-h-11 items-center justify-between gap-4">
              <span class="text-sm font-medium">Ocultar valores em reais</span>
              <ToggleSwitch :checked="device.hide_values" :aria-label="`Ocultar valores em reais em ${device.name}`" @update:checked="(value: boolean) => save(device, { hide_values: value })" />
            </div>
          </li>
        </ul>
      </section>
    </div>
  </AuthenticatedLayout>
</template>
