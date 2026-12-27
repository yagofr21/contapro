<script setup lang="ts">
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/Planning/FormField.vue';
import FileForm from '@/Components/Reading/FileForm.vue';
import ReadingShell from '@/Components/Reading/ReadingShell.vue';
import { confirmRemoval } from '@/lib/confirmation';
import { formatDate } from '@/lib/format';
import { formatDuration, plural } from '@/lib/reading';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

type Preview = {
    token: string; files: number; invalid: number; duplicates: number; count: number; ms: number; first: string | null; last: string | null;
    unmatched: number; books: { name: string; count: number; ms: number }[];
};
const props = defineProps<{ preview: Preview | null; batches: { id: string; amount: number; first_day: string; last_day: string }[] }>();
const zone = ref('UTC');
const busy = ref(false);
const options = { preserveScroll: true, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } };
const confirm = () => { if (props.preview) router.post(route('reading.imports.amazon.confirm'), { token: props.preview.token }, options); };
const discard = () => router.delete(route('reading.imports.amazon.discard'), options);
const undo = async (id: string, amount: number) => {
    if (await confirmRemoval(`Remover ${plural(amount, 'sessão', 'sessões')} desta importação?`)) router.delete(route('reading.imports.amazon.undo', id), options);
};
</script>

<template>
  <ReadingShell title="Importar leitura">
    <PageHeader title="Importar leitura" subtitle="Repetir um arquivo não duplica nada. Os arquivos enviados não ficam guardados." />
    <div class="grid items-start gap-5 lg:grid-cols-2">
      <Card title="ReadFlow" subtitle="Livros, capas, marcações, tempo do Kindle, metas e revisões.">
        <div class="space-y-4 px-6 py-5">
          <FileForm field="readflow" :url="route('reading.imports.readflow')" label="Backup ReadFlow-atual.zip, até 18 MB" accept=".zip" button="Trazer do ReadFlow" />
          <p class="cp-hint">O ReadFlow atualiza esse arquivo a cada sincronização do Kindle por USB. Envie de novo quando quiser trazer as novidades.</p>
        </div>
      </Card>
      <Card title="Marcações do Kindle" subtitle="Destaques e notas em português ou inglês.">
        <div class="space-y-4 px-6 py-5">
          <FileForm field="clippings" :url="route('reading.imports.clippings')" label="Arquivo My Clippings.txt" accept=".txt" button="Importar marcações" />
          <p class="cp-hint">Conecte o Kindle por USB e abra a pasta documents.</p>
        </div>
      </Card>
      <Card class="lg:col-span-2" title="Histórico da Amazon" subtitle="Sessões de leitura do pacote de dados que a Amazon envia a pedido.">
        <div v-if="preview" class="space-y-4 px-6 py-5">
          <h3 class="font-semibold">Confira antes de importar</h3>
          <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div><dt class="cp-hint">Sessões novas</dt><dd class="text-xl font-semibold tabular-nums">{{ preview.count }}</dd></div>
            <div><dt class="cp-hint">Tempo</dt><dd class="text-xl font-semibold tabular-nums">{{ formatDuration(preview.ms) }}</dd></div>
            <div><dt class="cp-hint">Repetidas</dt><dd class="text-xl font-semibold tabular-nums">{{ preview.duplicates }}</dd></div>
            <div><dt class="cp-hint">Inválidas</dt><dd class="text-xl font-semibold tabular-nums">{{ preview.invalid }}</dd></div>
          </dl>
          <p v-if="preview.first && preview.last" class="text-sm">De {{ formatDate(preview.first) }} a {{ formatDate(preview.last) }}.<template v-if="preview.unmatched"> {{ plural(preview.unmatched, 'livro aparece', 'livros aparecem') }} pelo ID da Amazon até o título chegar pelo ReadFlow.</template></p>
          <ul v-if="preview.books.length" class="max-h-72 divide-y divide-(--color-border) overflow-y-auto border-y border-(--color-border)" tabindex="0" aria-label="Livros da prévia">
            <li v-for="book in preview.books" :key="book.name" class="flex flex-wrap justify-between gap-2 py-2 text-sm"><span class="min-w-0 flex-1 basis-48 wrap-anywhere">{{ book.name }}</span><span class="tabular-nums">{{ plural(book.count, 'sessão', 'sessões') }} · {{ formatDuration(book.ms) }}</span></li>
          </ul>
          <div class="flex flex-wrap gap-2"><button v-if="preview.count" type="button" class="cp-button" :disabled="busy" @click="confirm">Importar {{ plural(preview.count, 'sessão', 'sessões') }}</button><button type="button" class="cp-button-quiet" :disabled="busy" @click="discard">Descartar prévia</button></div>
          <p class="cp-hint">A prévia vale por 30 minutos.</p>
        </div>
        <div v-else class="max-w-xl px-6 py-5">
          <FileForm field="amazon" :url="route('reading.imports.amazon')" label="Kindle.ReadingSessions em ZIP ou CSV, até 18 MB" accept=".zip,.csv" button="Conferir arquivo" :extra="{ zone }">
            <FormField v-model="zone" label="Fuso das datas que não informam um"><option value="UTC">UTC</option><option value="America/Sao_Paulo">Horário de São Paulo</option></FormField>
          </FileForm>
        </div>
        <ul v-if="batches.length" class="divide-y divide-(--color-border) border-t border-(--color-border) px-6">
          <li v-for="batch in batches" :key="batch.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"><span class="tabular-nums">{{ plural(batch.amount, 'sessão', 'sessões') }}, de {{ formatDate(batch.first_day) }} a {{ formatDate(batch.last_day) }}</span><button type="button" class="cp-button-text" :disabled="busy" @click="undo(batch.id, batch.amount)">Desfazer importação</button></li>
        </ul>
      </Card>
    </div>
  </ReadingShell>
</template>
