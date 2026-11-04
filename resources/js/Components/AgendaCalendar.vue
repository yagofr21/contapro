<script setup lang="ts">
import { calendarDays } from '@/lib/agenda';
import { formatDate } from '@/lib/format';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
const props = defineProps<{ month: string; from: string; to: string; today: string; selected: string | null; counts: Record<string, number> }>();
const emit = defineEmits<{ select: [date: string]; month: [offset: number]; today: [] }>();
const calendar = ref<HTMLElement | null>(null);
const days = computed(() => calendarDays(props.month, props.from, props.to));
const title = computed(() => new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${props.month}-01T12:00:00Z`)));
const focusDay = (event: KeyboardEvent, index: number) => {
    const offsets: Record<string, number> = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7, Home: -(index % 7), End: 6 - index % 7 };
    if (!(event.key in offsets)) return;
    event.preventDefault();
    const next = days.value[index + offsets[event.key]];
    if (next?.available) calendar.value?.querySelector<HTMLButtonElement>(`[data-date="${next.date}"]`)?.focus();
};
</script>
<template>
  <section class="cp-card cp-agenda-calendar min-w-0 p-4 sm:p-6" aria-label="Calendário de eventos previstos">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="text-lg font-bold capitalize">{{ title }}</h2>
      <div class="flex items-center gap-1">
        <button type="button" aria-label="Mês anterior" :disabled="month <= from.slice(0, 7)" class="grid h-11 w-11 place-items-center rounded-lg text-stone-700 hover:bg-stone-100 disabled:opacity-30 dark:text-slate-300 dark:hover:bg-slate-800" @click="emit('month', -1)"><ChevronLeft :size="18" /></button>
        <button type="button" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-950" @click="emit('today')">Hoje</button>
        <button type="button" aria-label="Próximo mês" :disabled="month >= to.slice(0, 7)" class="grid h-11 w-11 place-items-center rounded-lg text-stone-700 hover:bg-stone-100 disabled:opacity-30 dark:text-slate-300 dark:hover:bg-slate-800" @click="emit('month', 1)"><ChevronRight :size="18" /></button>
      </div>
    </div>
    <div ref="calendar" class="calendar-grid mt-5 grid grid-cols-7 gap-1" role="group" :aria-label="title">
      <span v-for="day in ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom']" :key="day" class="py-2 text-center text-xs text-stone-600 dark:text-slate-400">{{ day }}</span>
      <template v-for="(day, index) in days" :key="index">
        <button v-if="day" type="button" :data-date="day.date" :disabled="!day.available" :aria-pressed="selected === day.date" :aria-current="day.date === today ? 'date' : undefined" :aria-label="`${formatDate(day.date)}${day.date === today ? ', hoje' : ''}, ${counts[day.date] ?? 0} movimentos${!day.available ? ', fora da janela da projeção' : ''}`" class="calendar-day flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-lg border text-sm tabular-nums transition disabled:opacity-30" :class="selected === day.date ? 'border-brand-600 bg-brand-50 font-bold text-brand-800 dark:bg-brand-950 dark:text-brand-200' : day.date === today ? 'border-brand-300 bg-white font-bold text-brand-700 dark:border-brand-700 dark:bg-slate-900 dark:text-brand-300' : 'border-transparent text-stone-800 enabled:hover:bg-stone-100 dark:text-slate-200 dark:enabled:hover:bg-slate-800'" @click="emit('select', day.date)" @keydown="focusDay($event, index)">
          <span class="day-number">{{ day.number }}</span><span class="min-h-4 text-[11px] font-semibold text-brand-700 dark:text-brand-300">{{ counts[day.date] ? `${counts[day.date]} mov.` : '' }}</span>
        </button>
        <span v-else aria-hidden="true" />
      </template>
    </div>
    <p class="mt-4 text-xs leading-relaxed text-stone-600 dark:text-slate-400">Selecione um dia para ver seus movimentos. Datas esmaecidas ficam fora da janela disponível. Use também as setas do teclado.</p>
  </section>
</template>

<style scoped>
.calendar-grid { gap: 0; border: 1px solid #e6eaf2; border-radius: 14px; overflow: hidden; }
.calendar-grid > span { background: #f6f8fc; }
.calendar-day { min-height: 78px; border-radius: 0; border-width: 0 1px 1px 0; border-color: #e6eaf2; align-items: flex-start; justify-content: space-between; padding: 10px; }
.calendar-day[aria-pressed="true"] { background: #465fff; color: white; box-shadow: inset 0 0 0 2px #465fff; }
.calendar-day[aria-pressed="true"] > span { color: white; }
.day-number { display: grid; place-items: center; width: 25px; height: 25px; font-weight: 600; }
.calendar-day[aria-current="date"] .day-number { border-radius: 50%; background: #e8edff; color: #354bd6; }
:global(.dark .calendar-grid) { border-color: #2b364a; }
:global(.dark .calendar-grid > span) { background: #152138; }
:global(.dark .calendar-day) { border-color: #2b364a; }
@media (max-width: 480px) { .calendar-day { min-height: 65px; padding: 5px; } .calendar-day > span:last-child { font-size: 9px; } }
</style>
