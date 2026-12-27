<script setup lang="ts">
import Card from '@/Components/Card.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import BookCover from '@/Components/Reading/BookCover.vue';
import FileForm from '@/Components/Reading/FileForm.vue';
import ProgressBar from '@/Components/Reading/ProgressBar.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { confirmRemoval } from '@/lib/confirmation';
import { formatDate } from '@/lib/format';
import { uuid } from '@/lib/planning';
import { formatDuration, plural } from '@/lib/reading';
import type { BookDetail } from '@/types/reading';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type State = { id: number; captured_at: string; last_read: string | null; screen: number | null; screens: number | null; position: number; ms: number | null; words_per_minute: number | null };
const props = defineProps<{
    today: string; book: BookDetail; states: State[];
    finishes: { id: number; year: number; finished_on: string | null; estimated: boolean }[];
    sessions: { id: number; date: string; minutes: number; page: number }[];
    highlights: { id: number; kind: string; kind_label: string; body: string; metadata: string }[];
}>();
const keep = { preserveScroll: true, preserveState: true };
const dialog = ref<'read' | 'finish' | 'edit' | 'cover' | null>(null);
const close = () => { dialog.value = null; };
const latest = computed(() => props.states[0] ?? null);

const reading = useForm<{ date: string; minutes: string | number; page: string | number; client_key: string }>({ date: props.today, minutes: '', page: props.book.page || '', client_key: uuid() });
const openReading = () => { reading.clearErrors(); reading.date = props.today; reading.minutes = ''; reading.page = props.book.page || ''; reading.client_key = uuid(); dialog.value = 'read'; };
const saveReading = () => reading.post(route('reading.sessions.store', props.book.id), { ...keep, onSuccess: close });

const finish = useForm<{ finished_on: string | null; year: number | null }>({ finished_on: props.today, year: null });
const saveFinish = () => finish.transform(data => ({ finished_on: data.finished_on || null })).post(route('reading.finishes.store', props.book.id), { ...keep, onSuccess: close });

const edit = useForm<{ title: string; total_pages: string | number | null }>({ title: props.book.full_title, total_pages: props.book.total_pages });
const saveEdit = () => edit.transform(data => ({ ...data, total_pages: data.total_pages || null })).patch(route('reading.books.update', props.book.id), { ...keep, onSuccess: close });

const remove = async () => {
    close();
    if (await confirmRemoval(`Remover “${props.book.title}” com suas marcações e registros de leitura?`)) router.delete(route('reading.books.destroy', props.book.id));
};
const undoFinish = async (id: number, year: number) => {
    if (await confirmRemoval(`Desfazer a conclusão de ${year}? O livro continua na biblioteca.`)) router.delete(route('reading.finishes.destroy', id), keep);
};
const removeSession = async (id: number) => {
    if (await confirmRemoval('Remover este registro de leitura?')) router.delete(route('reading.sessions.destroy', id), keep);
};
</script>

<template>
  <ReadingShell :title="book.title">
    <PageHeader :title="book.title" :subtitle="book.shelf_label">
      <template #actions>
        <button type="button" class="cp-button" @click="openReading">Registrar leitura</button>
        <button type="button" class="cp-button-quiet" @click="dialog = 'finish'">{{ book.finished ? 'Corrigir conclusão' : 'Marcar como concluído' }}</button>
        <button type="button" class="cp-button-quiet" @click="dialog = 'edit'">Editar livro</button>
      </template>
    </PageHeader>
    <div class="grid items-start gap-6 md:grid-cols-[12rem_minmax(0,1fr)]">
      <div class="mx-auto w-40 md:w-full">
        <BookCover :title="book.title" :cover="book.cover" />
        <button type="button" class="cp-button-text mx-auto mt-1 flex" @click="dialog = 'cover'">{{ book.cover ? 'Trocar capa' : 'Adicionar capa' }}</button>
      </div>
      <div class="min-w-0 space-y-5">
        <Card title="Andamento">
          <div class="space-y-4 px-6 py-5">
            <div v-if="book.percent !== null">
              <p class="text-2xl font-semibold tabular-nums">{{ book.approximate ? 'Cerca de ' : '' }}{{ book.percent }}%</p>
              <ProgressBar class="mt-2" :value="book.percent" :max="100" />
            </div>
            <p v-else class="text-sm">Ainda não há dados para calcular o progresso.<template v-if="!book.total_pages"> Informe o total de páginas em Editar livro.</template></p>
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
              <div><dt class="cp-hint">Tempo de leitura</dt><dd class="font-semibold tabular-nums">{{ book.ms ? formatDuration(book.ms) : 'Sem medição' }}</dd></div>
              <div><dt class="cp-hint">Página</dt><dd class="font-semibold tabular-nums">{{ book.page || 'Não informada' }}<template v-if="book.total_pages"> de {{ book.total_pages }}</template></dd></div>
              <div><dt class="cp-hint">Última leitura no Kindle</dt><dd class="font-semibold tabular-nums">{{ latest?.last_read ?? 'Sem registro' }}</dd></div>
              <div v-if="latest?.words_per_minute"><dt class="cp-hint">Ritmo no Kindle</dt><dd class="font-semibold tabular-nums">Cerca de {{ latest.words_per_minute }} palavras/min</dd></div>
              <div v-if="latest?.screen"><dt class="cp-hint">Tela no índice do Kindle</dt><dd class="font-semibold tabular-nums">{{ latest.screen }} de {{ latest.screens }}</dd></div>
            </dl>
            <ul v-if="finishes.length" class="divide-y divide-(--color-border) border-t border-(--color-border)">
              <li v-for="item in finishes" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 pt-2 text-sm">
                <span>{{ item.estimated ? 'Conclusão estimada pelo Kindle em' : 'Concluído em' }} {{ item.finished_on ? formatDate(item.finished_on) : `${item.year}, dia não informado` }}</span>
                <button type="button" class="cp-button-text" @click="undoFinish(item.id, item.year)">Desfazer<span class="sr-only"> conclusão de {{ item.year }}</span></button>
              </li>
            </ul>
          </div>
        </Card>

        <Card :title="plural(highlights.length, 'marcação', 'marcações')">
          <ul v-if="highlights.length" class="divide-y divide-(--color-border) px-6">
            <li v-for="item in highlights" :key="item.id" class="py-4">
              <p class="max-w-prose text-base leading-7 whitespace-pre-line wrap-anywhere">{{ item.body }}</p>
              <p class="cp-hint mt-1 wrap-anywhere"><span class="font-semibold">{{ item.kind_label }}</span> · {{ item.metadata }}</p>
            </li>
          </ul>
          <p v-else class="px-6 py-5 text-sm">As marcações deste livro aparecem aqui depois de importar o arquivo do Kindle.</p>
        </Card>

        <Card v-if="sessions.length" title="Registros manuais">
          <ul class="divide-y divide-(--color-border) px-6">
            <li v-for="item in sessions" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm tabular-nums">
              <span>{{ formatDate(item.date) }} · {{ item.minutes }} min · página {{ item.page }}</span>
              <button type="button" class="cp-button-text" @click="removeSession(item.id)">Remover<span class="sr-only"> registro de {{ formatDate(item.date) }}</span></button>
            </li>
          </ul>
        </Card>

        <details v-if="states.length > 1" class="cp-card px-6 py-2">
          <summary class="cp-button-text -ml-2">Evolução entre sincronizações ({{ states.length }})</summary>
          <ul class="divide-y divide-(--color-border)">
            <li v-for="state in states" :key="state.id" class="flex flex-wrap justify-between gap-2 py-3 text-sm tabular-nums"><span>{{ state.captured_at }} · <template v-if="state.screen">tela {{ state.screen }} de {{ state.screens }}</template><template v-else>posição {{ state.position }}</template></span><span>{{ formatDuration(state.ms ?? 0) }}</span></li>
          </ul>
        </details>
      </div>
    </div>

    <Modal :show="dialog === 'read'" title="Registrar leitura" max-width="sm" @close="close">
      <form class="space-y-4 p-6" @submit.prevent="saveReading">
        <FormField v-model="reading.minutes" label="Minutos lidos" type="number" min="0" max="1440" inputmode="numeric" required :error="reading.errors.minutes" data-initial-focus />
        <FormField v-model="reading.page" label="Página em que parou" type="number" min="0" :max="book.total_pages ?? 99999" inputmode="numeric" required :error="reading.errors.page" />
        <FormField v-model="reading.date" label="Data" type="date" :max="today" required :error="reading.errors.date" />
        <button class="cp-button w-full" :disabled="reading.processing">Salvar leitura</button>
      </form>
    </Modal>
    <Modal :show="dialog === 'finish'" title="Marcar como concluído" max-width="sm" @close="close">
      <form class="space-y-4 p-6" @submit.prevent="saveFinish">
        <FormField v-model="finish.finished_on" label="Data de conclusão" type="date" min="1900-01-01" :max="today" required :error="finish.errors.finished_on" data-initial-focus />
        <button class="cp-button w-full" :disabled="finish.processing">Salvar conclusão</button>
      </form>
    </Modal>
    <Modal :show="dialog === 'edit'" title="Editar livro" max-width="md" @close="close">
      <form class="space-y-4 p-6" @submit.prevent="saveEdit">
        <FormField v-model="edit.title" label="Título" required maxlength="500" hint="Mantenha o título do Kindle para as próximas marcações caírem neste livro." :error="edit.errors.title" data-initial-focus />
        <FormField v-model="edit.total_pages" label="Total de páginas (opcional)" type="number" min="1" max="99999" inputmode="numeric" :error="edit.errors.total_pages" />
        <button class="cp-button w-full" :disabled="edit.processing">Salvar livro</button>
        <button type="button" class="cp-button-text mx-auto flex text-rose-700 dark:text-rose-300" @click="remove">Remover livro</button>
      </form>
    </Modal>
    <Modal :show="dialog === 'cover'" title="Capa do livro" max-width="sm" @close="close">
      <div class="p-6"><FileForm field="cover" :url="route('reading.covers.store', book.id)" label="Imagem JPG, PNG ou WebP de até 2 MB" accept="image/jpeg,image/png,image/webp" button="Salvar capa" @sent="close" /></div>
    </Modal>
  </ReadingShell>
</template>
