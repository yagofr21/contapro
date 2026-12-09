<script setup lang="ts">
import AppLogo from '@/Components/AppLogo.vue';
import Modal from '@/Components/Modal.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import type { Component } from 'vue';
import {
    AlertCircle,
    ArrowLeftRight,
    CalendarClock,
    CalendarCheck2,
    CalendarRange,
    ChartNoAxesCombined,
    CheckCircle2,
    ChevronDown,
    Gauge,
    Landmark,
    LayoutDashboard,
    Menu,
    Moon,
    PanelLeft,
    PanelLeftClose,
    Repeat,
    Scale,
    Sun,
    Tags,
    Target,
    Upload,
    WalletCards,
    X,
} from '@lucide/vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const page = usePage();
const menuOpen = ref(false);
const isDark = ref(false);
const flashTitle = computed(() => page.props.flash?.success as string | null);
const flashDetail = computed(() => page.props.flash?.detail as string | null);
const flashError = computed(() => page.props.flash?.error as string | null);
const user = computed(() => page.props.auth.user as { name: string; email: string });
const initial = computed(() => user.value.name.charAt(0).toUpperCase());

const toast = ref<{ title: string; detail: string | null; tone: 'success' | 'error' } | null>(null);
let toastTimer: ReturnType<typeof setTimeout> | undefined;

onUnmounted(() => { if (toastTimer) clearTimeout(toastTimer); });

const dismissToast = () => {
    toast.value = null;
    if (toastTimer) clearTimeout(toastTimer);
};

watch([flashTitle, flashDetail, flashError], ([title, detail, error]) => {
    if (!title && !error) return;
    toast.value = {
        title: title ?? (error as string),
        detail,
        tone: title ? 'success' : 'error',
    };
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = null;
    }, 5000);
});

type NavItem = { label: string; route: string; pattern: string; icon: Component };
type NavSection = { key: string; label: string; items: NavItem[] };

const sections: NavSection[] = [
    { key: 'inicio', label: 'Visão geral', items: [
        { label: 'Visão geral', route: 'dashboard', pattern: 'dashboard', icon: LayoutDashboard },
    ] },
    { key: 'finance', label: 'Financeiro', items: [
        { label: 'Lançamentos', route: 'transactions.index', pattern: 'transactions.*', icon: ArrowLeftRight },
        { label: 'Contas e cartões', route: 'accounts.index', pattern: 'accounts.*', icon: WalletCards },
    ] },
    { key: 'planning', label: 'Planejamento', items: [
        { label: 'Agenda', route: 'agenda.index', pattern: 'agenda.*', icon: CalendarClock },
        { label: 'Receitas futuras', route: 'expected-incomes.index', pattern: 'expected-incomes.*', icon: CalendarCheck2 },
        { label: 'Recorrências', route: 'recurring.index', pattern: 'recurring.*', icon: Repeat },
        { label: 'Parcelas', route: 'installments.index', pattern: 'installments.*', icon: CalendarRange },
        { label: 'Orçamentos', route: 'budgets.index', pattern: 'budgets.*', icon: Gauge },
        { label: 'Metas', route: 'goals.index', pattern: 'goals.*', icon: Target },
    ] },
    { key: 'data', label: 'Análises e dados', items: [
        { label: 'Tendências', route: 'trends.index', pattern: 'trends.*', icon: ChartNoAxesCombined },
        { label: 'Relatórios', route: 'reports.index', pattern: 'reports.*', icon: ChartNoAxesCombined },
        { label: 'Importações', route: 'imports.index', pattern: 'imports.*', icon: Upload },
        { label: 'Conciliação', route: 'reconciliations.index', pattern: 'reconciliations.*', icon: Scale },
    ] },
    { key: 'system', label: 'Cadastros', items: [
        { label: 'Categorias', route: 'categories.index', pattern: 'categories.*', icon: Tags },
        { label: 'Bancos', route: 'banks.index', pattern: 'banks.*', icon: Landmark },
    ] },
];

const collapsed = ref(false);
const openSections = ref<Record<string, boolean>>({});

const readSidebarState = () => {
    collapsed.value = localStorage.getItem('sidebar-collapsed') === '1';
    try {
        openSections.value = JSON.parse(localStorage.getItem('sidebar-sections') ?? '{}');
    } catch {
        openSections.value = {};
    }
};

const toggleCollapsed = () => {
    collapsed.value = !collapsed.value;
    localStorage.setItem('sidebar-collapsed', collapsed.value ? '1' : '0');
};

const toggleSection = (key: string) => {
    openSections.value = { ...openSections.value, [key]: !(openSections.value[key] ?? true) };
    localStorage.setItem('sidebar-sections', JSON.stringify(openSections.value));
};

const isSectionOpen = (key: string) => openSections.value[key] ?? true;
const sectionVisible = (key: string) => collapsed.value || isSectionOpen(key);

const applyTheme = (dark: boolean) => {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.classList.toggle('light', !dark);
    document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light';
    localStorage.setItem('theme', dark ? 'dark' : 'light');
};

const currentContext = computed(() => {
    void page.props;
    for (const section of sections) {
        for (const item of section.items) {
            if (route().current(item.pattern)) {
                return { section: section.label, item: item.label };
            }
        }
    }
    return null;
});

onMounted(() => {
    readSidebarState();
    const stored = localStorage.getItem('theme');
    applyTheme(stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);
});
</script>

<template>
  <div class="cp-app-shell relative min-h-screen text-slate-900 dark:text-slate-100">
    <a href="#main-content" class="fixed left-4 top-2 z-[70] -translate-y-24 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-brand-700 shadow focus:translate-y-0">Ir para o conteúdo</a>
    <aside class="cp-sidebar fixed bottom-4 left-4 top-4 z-40 hidden flex-col overflow-hidden rounded-[26px] text-slate-300 transition-[width] duration-200 lg:flex" :class="collapsed ? 'w-20' : 'w-[248px]'">
      <Link :href="route('dashboard')" aria-label="ContaPro — início" class="flex h-24 shrink-0 items-center" :class="collapsed ? 'justify-center' : 'gap-3 px-6'">
        <AppLogo class="h-11 w-11 ring-1 ring-white/10 rounded-[14px]" />
        <span v-if="!collapsed"><span class="block text-xl font-semibold tracking-tight text-white">conta<span class="text-[#20d5b0]">pro</span><span class="text-[#20d5b0]">.</span></span><span class="mt-0.5 block text-[9px] font-medium uppercase tracking-[0.2em] text-slate-400">Seu dinheiro, com direção</span></span>
      </Link>
      <nav aria-label="Menu principal" class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
        <section v-for="section in sections" :key="section.key" class="mb-3">
          <button v-if="!collapsed" class="flex w-full items-center justify-between px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400 hover:text-white" :aria-expanded="isSectionOpen(section.key)" @click="toggleSection(section.key)"><span>{{ section.label }}</span><ChevronDown :size="11" class="transition" :class="isSectionOpen(section.key) ? '' : '-rotate-90'" /></button>
          <Link v-for="item in sectionVisible(section.key) ? section.items : []" :key="item.route" :href="route(item.route)" :aria-current="route().current(item.pattern) ? 'page' : undefined" class="cp-nav-link mb-1 flex min-h-11 items-center rounded-[13px] text-[13px] font-medium transition" :class="[collapsed ? 'justify-center' : 'gap-3 px-3', route().current(item.pattern) ? 'cp-nav-active' : 'text-slate-300 hover:bg-white/5 hover:text-white']" :title="collapsed ? item.label : undefined" :aria-label="collapsed ? item.label : undefined"><component :is="item.icon" :size="18" class="shrink-0" aria-hidden="true" /><span v-if="!collapsed" class="truncate">{{ item.label }}</span><span v-if="!collapsed && route().current(item.pattern)" class="ml-auto h-1.5 w-1.5 rounded-full bg-[#101c35]" /></Link>
        </section>
      </nav>
      <div class="m-3 rounded-2xl border border-white/10 bg-white/5 p-3" :class="collapsed ? 'grid place-items-center' : 'flex items-center gap-3'"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#20d5b0]/15 text-xs font-bold text-[#55e4c7]">{{ initial }}</span><div v-if="!collapsed" class="min-w-0"><p class="truncate text-xs font-semibold text-white">{{ user.name }}</p><p class="mt-1 truncate text-[10px] text-slate-400">{{ user.email }}</p></div></div>
    </aside>
    <div class="relative transition-[padding] duration-200" :class="collapsed ? 'lg:pl-[112px]' : 'lg:pl-[280px]'">
      <header class="cp-app-header sticky top-0 z-30 flex h-20 items-center justify-between gap-3 px-4 sm:px-7 lg:px-9">
        <div class="flex min-w-0 items-center gap-3">
          <button class="cp-header-control lg:hidden" aria-label="Abrir menu" @click="menuOpen = true"><Menu :size="19" /></button>
          <AppLogo class="h-8 w-8 lg:hidden" />
          <button class="cp-header-control hidden lg:grid" aria-label="Alternar menu lateral" @click="toggleCollapsed"><PanelLeftClose v-if="!collapsed" :size="18" /><PanelLeft v-else :size="18" /></button>
          <div v-if="currentContext" class="hidden min-w-0 items-center gap-2 text-xs sm:flex"><span v-if="currentContext.section !== currentContext.item" class="text-slate-500 dark:text-slate-400">{{ currentContext.section }} <span class="mx-1 text-slate-300">/</span></span><span class="truncate font-semibold text-slate-700 dark:text-slate-200">{{ currentContext.item }}</span></div>
        </div>
        <div class="flex items-center gap-2 sm:gap-4">
          <button class="cp-header-control" aria-label="Alternar tema" @click="applyTheme(!isDark)"><Sun v-if="isDark" :size="18" /><Moon v-else :size="18" /></button>
          <div class="hidden h-7 w-px bg-slate-200 dark:bg-slate-700 sm:block" />
          <Dropdown align="right" width="48"><template #trigger><button class="flex min-h-11 items-center gap-2.5 rounded-xl px-1 text-sm font-semibold"><span class="grid h-10 w-10 place-items-center rounded-[14px] bg-[#e4eaf5] text-sm font-semibold text-[#273c62] dark:bg-slate-800 dark:text-slate-200">{{ initial }}</span><span class="hidden text-left sm:block"><span class="block text-xs font-semibold">{{ user.name }}</span><span class="mt-0.5 block text-[10px] font-normal text-slate-500 dark:text-slate-400">Minha conta</span></span><ChevronDown :size="13" class="text-slate-500" /></button></template><template #content><DropdownLink :href="route('profile.edit')">Meu perfil</DropdownLink><DropdownLink :href="route('logout')" method="post" as="button">Sair</DropdownLink></template></Dropdown>
        </div>
      </header>
      <div v-if="toast" role="status" aria-live="polite" aria-atomic="true" class="fixed right-4 top-24 z-[60] flex w-[calc(100%-2rem)] max-w-sm gap-3 rounded-2xl border bg-white p-5 shadow-xl dark:bg-slate-900" :class="toast.tone === 'error' ? 'border-rose-200 dark:border-rose-900' : 'border-emerald-200 dark:border-emerald-900'"><span class="mt-0.5" :class="toast.tone === 'error' ? 'text-rose-600' : 'text-emerald-600'"><AlertCircle v-if="toast.tone === 'error'" :size="21" /><CheckCircle2 v-else :size="21" /></span><div class="min-w-0 flex-1"><p class="text-sm font-semibold">{{ toast.title }}</p><p v-if="toast.detail" class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ toast.detail }}</p></div><button aria-label="Fechar notificação" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800" @click="dismissToast"><X :size="17" /></button></div>
      <main id="main-content" tabindex="-1" class="mx-auto max-w-[1500px] px-4 pb-32 pt-5 sm:px-7 lg:px-9 lg:pb-10 lg:pt-7"><slot /></main>
    </div>
    <nav aria-label="Atalhos no celular" class="cp-mobile-nav fixed inset-x-3 bottom-3 z-30 grid grid-cols-5 rounded-[22px] border px-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-2 lg:hidden">
      <Link v-for="item in [{ label: 'Início', route: 'dashboard', pattern: 'dashboard', icon: LayoutDashboard }, { label: 'Movimentos', route: 'transactions.index', pattern: 'transactions.*', icon: ArrowLeftRight }, { label: 'Agenda', route: 'agenda.index', pattern: 'agenda.*', icon: CalendarClock }, { label: 'Contas', route: 'accounts.index', pattern: 'accounts.*', icon: WalletCards }]" :key="item.route" :href="route(item.route)" :aria-current="route().current(item.pattern) ? 'page' : undefined" class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-2xl text-[11px] font-semibold" :class="route().current(item.pattern) ? 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' : 'text-slate-500 dark:text-slate-400'"><component :is="item.icon" :size="19" aria-hidden="true" />{{ item.label }}</Link><button class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-2xl text-[11px] font-semibold text-slate-500 dark:text-slate-400" @click="menuOpen = true"><Menu :size="19" aria-hidden="true" />Mais</button>
    </nav>
    <Modal :show="menuOpen" max-width="sm" title="Seu espaço financeiro" @close="menuOpen = false"><nav aria-label="Menu principal no celular" class="px-4 pb-5"><section v-for="section in sections" :key="section.key"><h2 class="px-3 pb-2 pt-5 text-[10px] font-semibold uppercase tracking-widest text-slate-500 dark:text-slate-400">{{ section.label }}</h2><Link v-for="item in section.items" :key="item.route" :href="route(item.route)" :aria-current="route().current(item.pattern) ? 'page' : undefined" class="flex min-h-12 items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium" :class="route().current(item.pattern) ? 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800'" @click="menuOpen = false"><component :is="item.icon" :size="18" aria-hidden="true" />{{ item.label }}</Link></section></nav></Modal>
  </div>
</template>
