<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowLeftRight, Banknote, BookOpen, Building2, CalendarDays, ChartNoAxesCombined, FileChartColumn, Gauge, Landmark, Layers, PieChart, PiggyBank, Repeat, Route as RouteIcon, Scale, Tags, Target, Upload, UserRound, WalletCards } from '@lucide/vue';

const sections = {
    Accounts: WalletCards, Agenda: CalendarDays, Assets: ChartNoAxesCombined,
    Banks: Landmark, Brokers: Building2, Budgets: Gauge, Categories: Tags,
    ExpectedIncomes: Banknote, Goals: Target, Imports: Upload, Installments: Layers,
    InvestmentTransactions: ArrowLeftRight, Planning: RouteIcon, Portfolios: PieChart, Profile: UserRound,
    Reading: BookOpen, Reconciliations: Scale, Recurring: Repeat, Reports: FileChartColumn, SavingsPots: PiggyBank,
    Transactions: ArrowLeftRight, Trends: ChartNoAxesCombined,
};
const section = usePage().component.split('/')[0] as keyof typeof sections;
</script>

<template>
  <span class="cp-section-icon" aria-hidden="true">
    <component :is="sections[section] ?? WalletCards" :size="24" :stroke-width="1.75" />
  </span>
</template>
