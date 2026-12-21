import { computed, onMounted, onUnmounted, ref } from 'vue';

/** Keep chart labels and tooltips aligned with the existing application theme. */
export function useChartPalette() {
    const dark = ref(document.documentElement.classList.contains('dark'));
    const media = window.matchMedia('(prefers-reduced-motion: reduce)');
    const reduced = ref(media.matches);
    const syncMotion = () => { reduced.value = media.matches; };
    onMounted(() => media.addEventListener('change', syncMotion));
    onUnmounted(() => media.removeEventListener('change', syncMotion));
    const observer = new MutationObserver(() => {
        dark.value = document.documentElement.classList.contains('dark');
    });
    onMounted(() => {
        dark.value = document.documentElement.classList.contains('dark');
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    });
    onUnmounted(() => observer.disconnect());
    return computed(() => ({
        motion: { animation: !reduced.value, animationDuration: 240, animationDurationUpdate: 180 },
        text: dark.value ? '#cbd5e1' : '#526078',
        grid: dark.value ? '#334155' : '#e8edf4',
        surface: dark.value ? '#111d30' : '#ffffff',
        income: dark.value ? '#6ee7b7' : '#078c72',
        expense: dark.value ? '#fda4af' : '#e55270',
    }));
}
