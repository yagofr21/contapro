<script setup lang="ts">
import AppLogo from '@/Components/AppLogo.vue';
import { ArrowUpRight, CalendarClock, ChartNoAxesCombined, WalletCards } from '@lucide/vue';
</script>
<template>
  <div class="min-h-screen bg-[#f4f6fa] p-4 text-stone-900 dark:bg-slate-950 dark:text-white sm:p-6">
    <div class="mx-auto grid min-h-[calc(100vh-3rem)] max-w-[1440px] gap-6 lg:grid-cols-[1.05fr_1fr]">
      <section class="relative hidden flex-col justify-between overflow-hidden rounded-[32px] bg-[#101c35] p-12 text-white lg:flex">
        <div class="flex items-center gap-3"><AppLogo class="h-12 w-12 rounded-2xl ring-1 ring-white/10" /><p class="text-2xl font-semibold tracking-tight">contapro<span class="text-[#20d5b0]">.</span></p></div>
        <div class="relative py-12">
          <span class="inline-flex rounded-full border border-white/15 px-3 py-1.5 text-[10px] font-medium uppercase tracking-[0.16em] text-[#74e9cf]">Seu dinheiro, com direção</span><h1 class="mt-7 max-w-lg text-5xl font-medium text-white leading-[1.12] tracking-[-0.05em] xl:text-6xl">Mais clareza.<br />Mais controle.<br /><span class="text-[#20d5b0]">Mais possibilidades.</span></h1><p class="mt-6 max-w-sm text-sm leading-7 text-slate-300">Um espaço para cuidar das suas contas, acompanhar seus planos e decidir o próximo passo.</p>
          <div class="mt-10 flex gap-3" aria-hidden="true"><span class="grid h-16 w-16 place-items-center rounded-[22px] border border-white/10 bg-white/5 text-[#7de8d3]"><WalletCards :size="25" /></span><span class="grid h-16 w-16 place-items-center rounded-[22px] border border-white/10 bg-white/5 text-[#a6b5ff]"><CalendarClock :size="25" /></span><span class="grid h-16 w-16 place-items-center rounded-[22px] border border-white/10 bg-white/5 text-white"><ChartNoAxesCombined :size="25" /></span><span class="grid h-16 w-16 place-items-center rounded-[22px] bg-[#20d5b0] text-[#101c35]"><ArrowUpRight :size="30" /></span></div>
        </div>
        <p class="text-[11px] text-slate-400">Finanças pessoais. Do seu jeito.</p>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -right-32 h-96 w-96 rounded-full border-[60px] border-white/[0.025]" />
      </section>
      <div class="flex flex-col justify-center px-3 py-10 sm:px-12 xl:px-20">
        <div class="mb-12 flex items-center gap-3 lg:hidden"><AppLogo class="h-11 w-11" /><p class="text-2xl font-semibold tracking-tight">contapro<span class="text-brand-600">.</span></p></div>
        <div class="mx-auto w-full max-w-md"><slot /></div><p class="mt-12 text-center text-[10px] font-medium uppercase tracking-[0.16em] text-stone-500 dark:text-slate-500">Organização para o presente. Visão para o futuro.</p>
      </div>
    </div>
  </div>
</template>
