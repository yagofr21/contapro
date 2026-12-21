<script setup lang="ts">
import AppLogo from '@/Components/AppLogo.vue';
</script>

<template>
  <main class="cp-access grid min-h-dvh text-stone-900 dark:text-white lg:grid-cols-2">
    <section class="cp-cover relative isolate flex flex-col overflow-hidden bg-[#102144] p-6 text-white sm:p-10 lg:p-14">
      <div class="flex items-center gap-3">
        <AppLogo class="size-10 rounded-xl ring-1 ring-white/20" />
        <span class="text-2xl font-bold tracking-tight">Conta<span class="text-teal-300">Pro</span></span>
      </div>
      <div class="relative z-10 mt-10 hidden max-w-xl lg:block">
        <p class="text-[clamp(2rem,3.3vw,3.75rem)] font-semibold leading-[1.12] tracking-[-0.04em]">Seu dinheiro hoje.<br /><span class="text-teal-300">Seus planos de amanhã.</span></p>
        <p class="mt-6 max-w-sm leading-7 text-blue-100">Acompanhe saldos, faturas e metas em um só lugar.</p>
      </div>
      <img src="/images/contapro/auth/login-finance.webp" width="960" height="640" alt="" class="cp-illustration mt-auto hidden w-full lg:block" />
    </section>
    <div class="flex items-center justify-center px-6 py-10 sm:px-10">
      <div class="w-full max-w-[420px]"><slot /></div>
    </div>
  </main>
</template>

<style scoped>
.cp-access { background: var(--color-surface); }
.cp-cover { background: linear-gradient(135deg, #11264d, #0b1935); }
.cp-cover .cp-illustration { width: calc(100% + 7rem); max-width: none; margin-inline: -3.5rem; margin-bottom: -3.5rem; mask-image: linear-gradient(transparent, black 24%); }
@media (max-width: 1023px) {
    .cp-access { grid-template-rows: auto 1fr; }
    .cp-cover { background: var(--cp-hero); }
}
</style>
