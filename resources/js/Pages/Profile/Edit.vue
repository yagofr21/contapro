<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Smartphone } from '@lucide/vue';
</script>

<template>
  <Head title="Perfil" />

  <AuthenticatedLayout>
    <PageHeader kicker="Conta e segurança" title="Perfil" subtitle="Gerencie seus dados de acesso e mantenha a conta protegida." />

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(280px,0.65fr)]">
      <div class="space-y-6">
        <div class="cp-list-panel cp-card p-5 sm:p-7">
          <UpdateProfileInformationForm class="max-w-xl" />
        </div>

        <div class="cp-list-panel cp-card p-5 sm:p-7">
          <UpdatePasswordForm class="max-w-xl" />
        </div>
      </div>

      <div class="space-y-6">
        <section class="cp-list-panel cp-card p-5 sm:p-7">
          <h2 class="text-lg font-bold tracking-tight text-stone-950 dark:text-white">Widgets do iPhone</h2>
          <p class="mt-1 text-sm leading-6 text-stone-600 dark:text-slate-400">Veja saldo, fatura e orçamento na tela inicial do celular.</p>
          <Link :href="route('widgets.index')" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-50 px-4 text-sm font-semibold text-brand-700 dark:bg-brand-950/40 dark:text-brand-300"><Smartphone :size="17" aria-hidden="true" />Configurar widgets</Link>
        </section>

        <div class="cp-danger-panel cp-card h-fit p-5 sm:p-7">
          <DeleteUserForm />
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
