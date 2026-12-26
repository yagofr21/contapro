<script setup lang="ts">
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ErrorList from '@/Components/Planning/ErrorList.vue';
import FormField from '@/Components/Planning/FormField.vue';
import KpiSummary from '@/Components/Planning/KpiSummary.vue';
import PlanningShell from '@/Components/Planning/PlanningShell.vue';
import type { GoalCard, KpiViewData, Track } from '@/types/planning';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Pencil, Plus } from '@lucide/vue';
import { ref } from 'vue';

type Section = { track: Track; main: GoalCard | null; active: number; pending: number; pinned: { id: number; goal: string; view: KpiViewData }[] };
const props = defineProps<{ year: number; years: number[]; sections: Section[]; archived: Track[]; colors: Record<string, string>; suggestions: Record<string, string>; canCopy: boolean; nextReview: string | null }>();

const keep = { preserveScroll: true, preserveState: true };
const busy = ref(false);
const send = (url: string, data: Record<string, string | number> = {}) => router.post(url, data, { ...keep, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } });
const changeYear = (event: Event) => router.get(route('planning.tracks.index'), { ano: (event.target as HTMLSelectElement).value });

const form = useForm({ name: '', color: 'mata' });
const create = () => form.transform(data => ({ ...data, year: props.year })).post(route('planning.tracks.store'), { ...keep, onSuccess: () => form.reset() });
const suggest = (name: string, color: string) => send(route('planning.tracks.store'), { name, color, year: props.year });

const editing = ref<number | null>(null);
const edit = useForm({ name: '', color: '' });
const startEdit = (track: Track) => { edit.clearErrors(); edit.name = track.name; edit.color = track.color; editing.value = track.id; };
const saveEdit = (id: number) => edit.patch(route('planning.tracks.update', id), { ...keep, onSuccess: () => { editing.value = null; } });
</script>

<template>
  <PlanningShell title="Trilhas">
    <PageHeader :title="`Trilhas de ${year}`" subtitle="Até três áreas da vida por ano, com uma prioridade em cada.">
      <template #actions><label class="flex items-center gap-2 text-sm font-semibold">Ano<select class="form-control w-28" :value="year" @change="changeYear"><option v-for="option in years" :key="option" :value="option">{{ option }}</option></select></label></template>
    </PageHeader>
    <ErrorList :keys="['track']" />
    <div class="space-y-5">
      <Card v-for="(section, index) in sections" :key="section.track.id" :class="`cp-tone-${section.track.color}`">
        <div class="p-5 sm:p-6">
          <form v-if="editing === section.track.id" class="grid items-end gap-4 sm:grid-cols-[1fr_12rem_auto]" @submit.prevent="saveEdit(section.track.id)">
            <FormField v-model="edit.name" label="Nome da trilha" maxlength="60" :error="edit.errors.name" />
            <FormField v-model="edit.color" label="Cor" :error="edit.errors.color"><option v-for="(label, key) in colors" :key="key" :value="key">{{ label }}</option></FormField>
            <div class="flex gap-2"><button class="cp-button" :disabled="edit.processing">Salvar</button><button type="button" class="cp-button-quiet" @click="editing = null">Cancelar</button></div>
          </form>
          <div v-else class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl font-semibold tracking-tight text-(--tone) wrap-anywhere"><Link :href="route('planning.tracks.show', section.track.id)" class="underline-offset-4 hover:underline">{{ section.track.name }}</Link></h2>
            <div class="flex">
              <button v-if="index > 0" type="button" class="grid size-11 place-items-center rounded-lg hover:bg-stone-100 dark:hover:bg-slate-800" :disabled="busy" :aria-label="`Mover ${section.track.name} para cima`" @click="send(route('planning.tracks.move', section.track.id), { direction: -1 })"><ArrowUp :size="18" /></button>
              <button v-if="index < sections.length - 1" type="button" class="grid size-11 place-items-center rounded-lg hover:bg-stone-100 dark:hover:bg-slate-800" :disabled="busy" :aria-label="`Mover ${section.track.name} para baixo`" @click="send(route('planning.tracks.move', section.track.id), { direction: 1 })"><ArrowDown :size="18" /></button>
              <button type="button" class="grid size-11 place-items-center rounded-lg hover:bg-stone-100 dark:hover:bg-slate-800" :aria-label="`Renomear ${section.track.name}`" @click="startEdit(section.track)"><Pencil :size="18" /></button>
              <button type="button" class="cp-button-text" :disabled="busy" @click="send(route('planning.tracks.archive', section.track.id))">Arquivar<span class="sr-only"> {{ section.track.name }}</span></button>
            </div>
          </div>
          <template v-if="section.main">
            <p class="mt-2 text-lg font-semibold wrap-anywhere">{{ section.main.commitment }}</p>
            <KpiSummary class="mt-3 max-w-xl" :view="section.main.primary" />
          </template>
          <p v-else class="mt-2 text-sm">Sem meta prioritária.</p>
          <div v-if="section.pinned.length" class="mt-4 grid gap-4 border-t border-(--color-border) pt-4 sm:grid-cols-2">
            <div v-for="pin in section.pinned" :key="pin.id"><KpiSummary :view="pin.view" /><p class="cp-hint">{{ pin.goal }}</p></div>
          </div>
          <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-(--color-border) pt-3">
            <ul class="cp-hint flex flex-wrap gap-x-5">
              <li>{{ section.active }} {{ section.active === 1 ? 'meta em foco' : 'metas em foco' }}</li>
              <li>{{ section.pending }} {{ section.pending === 1 ? 'pendência' : 'pendências' }}</li>
              <li>{{ nextReview ? `Revisão: ${nextReview}` : 'Revisão pronta para fazer' }}</li>
            </ul>
            <div class="flex flex-wrap gap-2">
              <Link class="cp-button-quiet" :href="route('planning.tracks.show', section.track.id)">Abrir trilha</Link>
              <Link :class="section.main ? 'cp-button-quiet' : 'cp-button'" :href="route('planning.goals.create', { trilha: section.track.id })"><Plus :size="18" aria-hidden="true" />Nova meta</Link>
            </div>
          </div>
        </div>
      </Card>
      <Card v-if="sections.length < 3" :title="sections.length ? 'Adicionar trilha' : 'Comece por uma trilha'">
        <div class="space-y-4 p-5 sm:p-6">
          <div class="flex flex-wrap gap-2">
            <button v-if="canCopy" type="button" class="cp-button-quiet" :disabled="busy" @click="send(route('planning.tracks.copy'), { year })">Trazer trilhas de {{ year - 1 }}</button>
            <button v-for="(color, name) in suggestions" :key="name" type="button" class="cp-button-quiet" :disabled="busy" @click="suggest(String(name), color)"><Plus :size="18" aria-hidden="true" />{{ name }}</button>
          </div>
          <form class="grid items-end gap-4 sm:grid-cols-[1fr_12rem_auto]" @submit.prevent="create">
            <FormField v-model="form.name" label="Outro nome" maxlength="60" :error="form.errors.name" />
            <FormField v-model="form.color" label="Cor" :error="form.errors.color"><option v-for="(label, key) in colors" :key="key" :value="key">{{ label }}</option></FormField>
            <button class="cp-button" :disabled="form.processing">Criar trilha</button>
          </form>
        </div>
      </Card>
      <Card v-if="archived.length" title="Trilhas arquivadas">
        <ul class="divide-y divide-(--color-border) px-5 sm:px-6">
          <li v-for="track in archived" :key="track.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
            <Link class="cp-button-text -ml-2" :href="route('planning.tracks.show', track.id)">{{ track.name }}</Link>
            <button type="button" class="cp-button-text" :disabled="busy" @click="send(route('planning.tracks.activate', track.id))">Reativar<span class="sr-only"> {{ track.name }}</span></button>
          </li>
        </ul>
      </Card>
    </div>
  </PlanningShell>
</template>
