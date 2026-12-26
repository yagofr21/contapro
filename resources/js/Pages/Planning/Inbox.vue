<script setup lang="ts">
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import { formatDate } from '@/lib/format';
import { uuid } from '@/lib/planning';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

type Item = { id: number; body: string; deferred_until: string | null; goal: { id: number; title: string } | null };
defineProps<{ current: string; lists: { value: string; label: string; count: number }[]; items: Item[]; today: string }>();
const keep = { preserveScroll: true, preserveState: true };
const form = useForm({ text: '', client_key: uuid() });
const capture = () => form.post(route('planning.inbox.store'), { ...keep, onSuccess: () => { form.text = ''; form.client_key = uuid(); } });
const change = (item: Item, status: string) => router.patch(route('planning.inbox.update', item.id), { status }, keep);
const deferring = ref<Item | null>(null);
const later = useForm({ status: 'later', deferred_until: '' });
const defer = () => { if (deferring.value) later.patch(route('planning.inbox.update', deferring.value.id), { ...keep, onSuccess: () => { deferring.value = null; later.reset(); } }); };
</script>

<template>
  <PlanningShell title="Ideias">
    <PageHeader title="Ideias" subtitle="Escreva sem organizar. Depois você decide o que vira meta." />
    <form class="max-w-2xl" @submit.prevent="capture">
      <label for="ideias" class="mb-1.5 block text-sm font-semibold">Uma ideia por linha</label>
      <textarea id="ideias" v-model="form.text" rows="5" class="form-control" placeholder="Treinar toda semana&#10;Guardar dinheiro&#10;Ler mais…"></textarea>
      <InputError class="mt-1" :message="form.errors.text" />
      <button class="cp-button mt-2" :disabled="form.processing">Guardar ideias</button>
    </form>
    <div class="mt-8 mb-4 flex flex-wrap gap-2" role="group" aria-label="Filtrar ideias">
      <button v-for="list in lists" :key="list.value" type="button" class="cp-button-quiet" :aria-pressed="current === list.value" @click="router.get(route('planning.inbox.index'), { lista: list.value }, keep)">{{ list.label }} ({{ list.count }})</button>
    </div>
    <EmptyState v-if="!items.length" :title="current === 'open' ? 'Nada para organizar' : 'Nenhuma ideia nesta lista'" :description="current === 'open' ? 'Guarde a próxima ideia no campo acima.' : undefined" />
    <ul v-else class="cp-card divide-y divide-(--color-border) px-5 sm:px-6">
      <li v-for="item in items" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
        <div class="min-w-0 flex-1 basis-60">
          <p class="wrap-anywhere">{{ item.body }}</p>
          <Link v-if="item.goal" class="cp-button-text -ml-2" :href="route('planning.goals.show', item.goal.id)">Meta: {{ item.goal.title }}</Link>
          <p v-if="item.deferred_until" class="cp-hint">Volta à lista em {{ formatDate(item.deferred_until) }}</p>
        </div>
        <div v-if="current !== 'converted'" class="flex flex-wrap items-center gap-2">
          <template v-if="current === 'open'">
            <Link :href="route('planning.goals.create', { ideia: item.id })" class="cp-button-quiet">Virar meta<span class="sr-only">: {{ item.body }}</span></Link>
            <button type="button" class="cp-button-text" @click="deferring = item">Adiar<span class="sr-only">: {{ item.body }}</span></button>
          </template>
          <button v-else type="button" class="cp-button-text" @click="change(item, 'open')">Voltar para a lista</button>
          <button v-if="current !== 'archived'" type="button" class="cp-button-text" @click="change(item, 'archived')">Arquivar<span class="sr-only">: {{ item.body }}</span></button>
        </div>
      </li>
    </ul>
    <Modal :show="deferring !== null" title="Deixar para depois" max-width="sm" @close="deferring = null">
      <form class="space-y-4 p-6" @submit.prevent="defer">
        <p class="text-sm wrap-anywhere">{{ deferring?.body }}</p>
        <FormField v-model="later.deferred_until" label="Lembrar em (opcional)" type="date" :min="today" :error="later.errors.deferred_until" data-initial-focus />
        <button class="cp-button w-full" :disabled="later.processing">Deixar para depois</button>
      </form>
    </Modal>
  </PlanningShell>
</template>
