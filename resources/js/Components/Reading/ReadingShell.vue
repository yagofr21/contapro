<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ title: string }>();

const page = usePage();
const links = [
    { label: 'Hoje', route: 'reading.today', pattern: 'reading.today' },
    { label: 'Biblioteca', route: 'reading.books.index', pattern: 'reading.books.*' },
    { label: 'Histórico', route: 'reading.history', pattern: 'reading.history' },
    { label: 'Revisão', route: 'reading.review', pattern: 'reading.review' },
    { label: 'Metas', route: 'reading.goals', pattern: 'reading.goals' },
    { label: 'Importar', route: 'reading.imports', pattern: 'reading.imports' },
];
const current = computed(() => {
    void page.props;
    return links.find(link => route().current(link.pattern))?.route;
});
</script>

<template>
  <Head :title="title" />
  <AuthenticatedLayout>
    <nav aria-label="Leitura" class="mb-6 flex flex-wrap gap-1 border-b border-(--color-border) pb-2">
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
    <slot />
  </AuthenticatedLayout>
</template>
