<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        show?: boolean;
        maxWidth?: 'sm' | 'md' | 'lg' | 'xl' | '2xl';
        title?: string;
        closeable?: boolean;
        gradient?: boolean | 'brand' | 'green' | 'rose';
    }>(),
    {
        show: false,
        maxWidth: '2xl',
        title: '',
        closeable: true,
        gradient: false,
    },
);

const emit = defineEmits(['close']);
const dialogRef = ref<HTMLElement | null>(null);
const previouslyFocusedElement = ref<HTMLElement | null>(null);
const titleId = `modal-title-${Math.random().toString(36).slice(2)}`;

watch(
    () => props.show,
    (open) => {
        document.body.style.overflow = open ? 'hidden' : '';

        if (open) {
            previouslyFocusedElement.value = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            nextTick(() => {
                const dialog = dialogRef.value;
                (dialog?.querySelector<HTMLElement>('[data-initial-focus]') ?? dialog)?.focus();
            });
        } else {
            previouslyFocusedElement.value?.focus();
            previouslyFocusedElement.value = null;
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const closeOnEscape = (e: KeyboardEvent) => {
    if (!props.show) return;
    if (e.key === 'Tab' && dialogRef.value) {
        const focusable = [...dialogRef.value.querySelectorAll<HTMLElement>('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex="0"]')].filter((element) => element.getClientRects().length > 0);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (!first) { e.preventDefault(); dialogRef.value.focus(); }
        else if (e.shiftKey && (document.activeElement === first || document.activeElement === dialogRef.value)) { e.preventDefault(); last?.focus(); }
        else if (!e.shiftKey && (document.activeElement === last || document.activeElement === dialogRef.value)) { e.preventDefault(); first.focus(); }
    }
    if (e.key === 'Escape' && props.show) {
        e.preventDefault();
        close();
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.body.style.overflow = '';
});

const maxWidthClass = computed(() => {
    return {
        sm: 'sm:max-w-sm',
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
    }[props.maxWidth];
});

</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="ease-out duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="ease-in duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="fixed inset-0 bg-stone-900/40" @click="close" />
        <div class="relative flex min-h-full items-center justify-center p-4 sm:p-6">
          <div
            ref="dialogRef"
            class="relative w-full overflow-hidden rounded-[26px] bg-white shadow-2xl shadow-stone-900/10 ring-1 ring-stone-900/5 dark:bg-slate-900 dark:ring-white/5"
            :class="maxWidthClass"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="title ? titleId : undefined"
            tabindex="-1"
          >
            <header
              v-if="title || closeable"
              class="relative flex shrink-0 items-center justify-between gap-4 border-b border-stone-100 bg-stone-50/60 px-6 py-5 dark:border-slate-800 dark:bg-slate-900 sm:px-8"
            >
              <h2 v-if="title" :id="titleId" class="text-lg font-bold tracking-tight">
                {{ title }}
              </h2>
              <span v-else />
              <button
                v-if="closeable"
                type="button"
                class="grid h-11 w-11 place-items-center rounded-lg text-stone-600 dark:text-slate-400 transition hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                aria-label="Fechar"
                @click="close"
              >
                <X :size="18" />
              </button>
            </header>

            <div class="relative max-h-[calc(100dvh-10rem)] min-h-0 overflow-y-auto">
              <slot />
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
