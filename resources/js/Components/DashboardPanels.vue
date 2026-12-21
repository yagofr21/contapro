<script setup lang="ts">
import { panels, readLayout, reorder, type Panel } from '@/lib/dashboard';
import { usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, GripVertical, SlidersHorizontal } from '@lucide/vue';
import { ref, watch } from 'vue';

const key = `contapro:panels:v1:${usePage().props.auth.user.id}`;
const layout = ref(readLayout(localStorage.getItem(key)));
const dragging = ref<Panel>();
const status = ref('');
watch(layout, value => {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        status.value = 'Preferências aplicadas apenas nesta página.';
    }
}, { deep: true });

function move(panel: Panel | undefined, index: number) {
    if (!panel) return;
    layout.value.order = reorder(layout.value.order, panel, index);
    status.value = `${panels[panel]} na posição ${index + 1}.`;
    dragging.value = undefined;
}
</script>

<template>
  <div>
    <details class="mt-5">
      <summary class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-semibold text-brand-700 dark:text-brand-300">
        <SlidersHorizontal :size="16" /> Personalizar painel
      </summary>
      <div class="cp-card mt-2 p-4">
        <p class="mb-3 text-sm">Arraste os blocos ou use as setas. Desmarque para ocultar neste navegador.</p>
        <div v-for="(panel, index) in layout.order" :key="panel" draggable="true"
             class="flex items-center border-b border-stone-200 py-1 dark:border-slate-700"
             :class="{ 'opacity-50': dragging === panel }"
             @dragstart="dragging = panel; $event.dataTransfer?.setData('text/plain', panel)" @dragend="dragging = undefined"
             @dragover.prevent @drop.prevent="move(dragging, index)"
        >
          <GripVertical :size="16" class="mr-2 shrink-0 cursor-grab" />
          <label class="flex min-h-11 flex-1 items-center gap-2 text-sm">
            <input type="checkbox" :checked="!layout.hidden.includes(panel)"
                   @change="layout.hidden = layout.hidden.includes(panel) ? layout.hidden.filter(id => id !== panel) : [...layout.hidden, panel]"
            />
            {{ panels[panel] }}
          </label>
          <button class="grid size-11 place-items-center disabled:opacity-30" :aria-label="'Subir ' + panels[panel]" :disabled="index === 0" @click="move(panel, index - 1)"><ArrowUp :size="17" /></button>
          <button class="grid size-11 place-items-center disabled:opacity-30" :aria-label="'Descer ' + panels[panel]" :disabled="index === layout.order.length - 1" @click="move(panel, index + 1)"><ArrowDown :size="17" /></button>
        </div>
        <button class="mt-3 min-h-11 text-sm font-semibold" @click="layout = readLayout(null); status = 'Ordem e visibilidade restauradas.'">Restaurar padrão</button>
        <p role="status" class="text-xs">{{ status }}</p>
      </div>
    </details>
    <template v-for="panel in layout.order" :key="panel">
      <slot v-if="!layout.hidden.includes(panel)" :name="panel" />
    </template>
  </div>
</template>
