<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { PageProps } from '@/types';
import type { Undo } from '@/types/planning';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CalendarCheck2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

defineProps<{ title: string }>();

const page = usePage<PageProps<{ dueReview: { week: string; label: string } | null; undo: Undo | null }>>();
const links = [
    { label: 'Hoje', route: 'planning.today', pattern: 'planning.today' },
    { label: 'Trilhas', route: 'planning.tracks.index', pattern: 'planning.tracks.*' },
    { label: 'Revisão', route: 'planning.review', pattern: 'planning.review' },
    { label: 'Ideias', route: 'planning.inbox.index', pattern: 'planning.inbox.*' },
    { label: 'Tipos', route: 'planning.types.index', pattern: 'planning.types.*' },
    { label: 'Preferências', route: 'planning.preferences.edit', pattern: 'planning.preferences.*' },
];
const current = computed(() => {
    void page.props;
    return links.find(link => route().current(link.pattern))?.route ?? 'planning.tracks.index';
});

const undo = ref<Undo | null>(page.props.undo);
watch(() => page.props.undo, value => { if (value) undo.value = value; });
const undoing = ref(false);
const undoLast = () => {
    if (!undo.value) return;
    const { method, url, data } = undo.value;
    router.visit(url, {
        method, data, preserveScroll: true, preserveState: true,
        onStart: () => { undoing.value = true; },
        onSuccess: () => { undo.value = null; },
        onFinish: () => { undoing.value = false; },
    });
};
</script>

<template>
  <Head :title="title" />
  <AuthenticatedLayout>
    <nav aria-label="Metas e Evolução" class="mb-6 flex flex-wrap gap-1 border-b border-(--color-border) pb-2">
      <Link
        v-for="link in links"
        :key="link.route"
        :href="route(link.route)"
        :aria-current="current === link.route ? 'page' : undefined"
        class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold"
        :class="current === link.route ? 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' : 'text-stone-600 hover:bg-stone-100 dark:text-slate-300 dark:hover:bg-slate-800'"
      >
        {{ link.label }}
      </Link>
    </nav>
    <div v-if="page.props.dueReview && current !== 'planning.review'" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-brand-50 px-5 py-3 text-brand-900 dark:bg-brand-950 dark:text-brand-100">
      <p class="flex items-center gap-2 text-sm font-semibold"><CalendarCheck2 :size="18" aria-hidden="true" />A semana de {{ page.props.dueReview.label }} está pronta para revisão.</p>
      <Link :href="route('planning.review', page.props.dueReview.week)" class="cp-button-text">Fazer revisão</Link>
    </div>
    <slot />
    <div role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 bottom-24 z-40 lg:bottom-6">
      <div v-if="undo" class="pointer-events-auto mx-auto flex max-w-lg flex-wrap items-center justify-between gap-x-3 rounded-2xl bg-[#101c35] px-4 py-1.5 text-white shadow-xl ring-1 ring-white/15">
        <p class="min-w-0 flex-1 py-2 text-sm wrap-anywhere">{{ undo.message }}</p>
        <div class="flex gap-1">
          <button type="button" class="min-h-11 rounded-lg px-3 text-sm font-bold underline underline-offset-4" :disabled="undoing" @click="undoLast">Desfazer</button>
          <button type="button" class="min-h-11 rounded-lg px-3 text-sm" @click="undo = null">Fechar</button>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
