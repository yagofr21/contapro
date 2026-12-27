<script setup lang="ts">
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import BookCover from '@/Components/Reading/BookCover.vue';
import ProgressBar from '@/Components/Reading/ProgressBar.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { formatDuration, plural } from '@/lib/reading';
import type { BookCard } from '@/types/reading';
import { Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Plus, Search } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps<{ search: string; current: string | null; total: number; shelves: { value: string; label: string; count: number }[]; books: BookCard[] }>();
const term = ref(props.search);
const visit = (shelf: string | null, search: string) => router.get(route('reading.books.index'), { ...(shelf ? { estante: shelf } : {}), ...(search ? { busca: search } : {}) }, { preserveScroll: true, preserveState: true });
const clear = () => { term.value = ''; visit(null, ''); };
const adding = ref(false);
const form = useForm<{ title: string; total_pages: string | number | null }>({ title: '', total_pages: null });
const add = () => form.transform(data => ({ ...data, total_pages: data.total_pages || null })).post(route('reading.books.store'));
const status = (book: BookCard) => {
    if (book.finished) return `Concluído em ${book.finished.year}${book.finished.estimated ? ' (estimado)' : ''}`;
    if (book.percent !== null) return `${book.approximate ? 'Cerca de ' : ''}${book.percent}%${book.ms ? ` · ${formatDuration(book.ms)}` : ''}`;
    return book.ms ? formatDuration(book.ms) : book.shelf_label;
};
</script>

<template>
  <ReadingShell title="Biblioteca">
    <PageHeader title="Biblioteca" :subtitle="plural(shelves.reduce((sum, shelf) => sum + shelf.count, 0), 'livro', 'livros')">
      <template #actions><button type="button" class="cp-button" @click="adding = true"><Plus :size="18" aria-hidden="true" />Adicionar livro</button></template>
    </PageHeader>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por estante">
        <button type="button" class="cp-button-quiet" :aria-pressed="current === null" @click="visit(null, term)">Todos ({{ total }})</button>
        <button v-for="shelf in shelves" :key="shelf.value" type="button" class="cp-button-quiet" :aria-pressed="current === shelf.value" @click="visit(shelf.value, term)">{{ shelf.label }} ({{ shelf.count }})</button>
      </div>
      <form role="search" class="flex w-full gap-2 sm:w-80" @submit.prevent="visit(current, term.trim())">
        <input v-model="term" type="search" maxlength="100" class="form-control" aria-label="Buscar livro ou trecho" placeholder="Buscar livro ou trecho…" enterkeyhint="search" />
        <button class="cp-button-quiet shrink-0" aria-label="Buscar"><Search :size="18" aria-hidden="true" /></button>
      </form>
    </div>
    <EmptyState v-if="!books.length" :icon="BookOpen" :title="search || current ? 'Nenhum livro encontrado' : 'Sua biblioteca está vazia'" :description="search ? `Nada corresponde a “${search}” nos títulos e nas marcações.` : current ? 'Esta estante não tem livros.' : 'Importe do Kindle ou adicione um livro.'">
      <template #action><button v-if="search || current" type="button" class="cp-button-quiet" @click="clear">Limpar filtros</button><Link v-else :href="route('reading.imports')" class="cp-button">Importar leitura</Link></template>
    </EmptyState>
    <ul v-else class="grid grid-cols-2 gap-x-4 gap-y-7 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
      <li v-for="book in books" :key="book.id" class="min-w-0">
        <Link :href="route('reading.books.show', book.id)" class="group block rounded-lg">
          <BookCover :title="book.title" :cover="book.cover" />
          <span class="mt-2 line-clamp-2 text-sm font-semibold underline-offset-4 wrap-anywhere group-hover:underline">{{ book.title }}</span>
          <ProgressBar v-if="!book.finished && book.percent !== null" class="mt-2" :value="book.percent" :max="100" />
          <span class="cp-hint mt-1 block tabular-nums">{{ status(book) }}</span>
        </Link>
      </li>
    </ul>
    <Modal :show="adding" title="Adicionar livro" max-width="md" @close="adding = false">
      <form class="space-y-4 p-6" @submit.prevent="add">
        <FormField v-model="form.title" label="Título" hint="Com o autor entre parênteses, como no Kindle: Duna (Frank Herbert)" required maxlength="500" :error="form.errors.title" data-initial-focus />
        <FormField v-model="form.total_pages" label="Total de páginas (opcional)" type="number" min="1" max="99999" inputmode="numeric" :error="form.errors.total_pages" />
        <button class="cp-button w-full" :disabled="form.processing">Adicionar livro</button>
      </form>
    </Modal>
  </ReadingShell>
</template>
