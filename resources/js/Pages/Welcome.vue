<script setup lang="ts">
import AppLogo from '@/Components/AppLogo.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight, CalendarClock, ChartNoAxesCombined, WalletCards } from '@lucide/vue';
defineProps<{ canLogin?: boolean; canRegister?: boolean }>();
</script>
<template>
  <Head title="ContaPro — seu dinheiro, com direção" />
  <main class="min-h-screen bg-[#f4f6fa] px-5 py-6 text-[#17243d] dark:bg-slate-950 dark:text-white sm:px-10">
    <div class="mx-auto max-w-7xl">
      <header class="flex items-center justify-between gap-4"><div class="flex items-center gap-3"><AppLogo class="h-12 w-12" /><span class="text-2xl font-semibold tracking-tight">contapro<span class="text-brand-600">.</span></span></div><nav v-if="canLogin" class="flex items-center gap-4"><Link v-if="$page.props.auth.user" :href="route('dashboard')" class="cp-button">Abrir painel <ArrowRight :size="16" /></Link><template v-else><Link :href="route('login')" class="text-sm font-semibold">Entrar</Link><Link v-if="canRegister" :href="route('register')" class="cp-button hidden sm:inline-flex">Criar conta <ArrowUpRight :size="17" /></Link></template></nav></header>
      <section class="grid items-center gap-12 pb-12 pt-20 lg:grid-cols-[1.1fr_1fr] lg:py-24">
        <div><p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-brand-700 dark:text-brand-300">Seu espaço financeiro</p><h1 class="mt-6 text-5xl font-medium leading-[1.07] tracking-[-0.06em] sm:text-6xl xl:text-7xl">Seu dinheiro.<br />Seus planos.<br /><span class="text-brand-600 dark:text-brand-300">Uma visão clara.</span></h1><p class="mt-7 max-w-md text-base leading-8 text-stone-600 dark:text-slate-400">Contas, compromissos e objetivos em um só lugar. Transforme a organização de hoje em possibilidades para amanhã.</p><div v-if="canLogin" class="mt-8"><Link :href="$page.props.auth.user ? route('dashboard') : route('login')" class="cp-button">{{ $page.props.auth.user ? 'Ir para meu painel' : 'Começar a organizar' }} <ArrowUpRight :size="18" /></Link></div></div>
        <div class="relative overflow-hidden rounded-[36px] bg-[#101c35] p-8 text-white sm:p-12"><p class="text-[10px] font-medium uppercase tracking-[0.2em] text-slate-400">Tudo conectado</p><AppLogo class="mx-auto my-12 h-32 w-32 rounded-[38px] ring-1 ring-white/15 sm:h-40 sm:w-40" /><div class="grid grid-cols-3 gap-3"><div v-for="item in [{icon:WalletCards,label:'Contas'},{icon:CalendarClock,label:'Agenda'},{icon:ChartNoAxesCombined,label:'Visão geral'}]" :key="item.label" class="flex flex-col items-center gap-3 rounded-[20px] border border-white/10 bg-white/5 px-2 py-5"><component :is="item.icon" :size="23" class="text-[#20d5b0]" aria-hidden="true" /><span class="text-xs font-medium">{{ item.label }}</span></div></div><p class="mt-8 text-center text-sm text-slate-300">Menos dispersão. Mais direção.</p></div>
      </section>
      <footer class="border-t border-stone-200 py-6 text-xs text-stone-500 dark:border-slate-800">ContaPro · Finanças pessoais, do seu jeito.</footer>
    </div>
  </main>
</template>
