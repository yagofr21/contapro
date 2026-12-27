<script setup lang="ts">
defineProps<{ title: string; cover: string | null }>();
</script>

<template>
  <span class="grid aspect-[2/3] w-full place-items-center overflow-hidden rounded-lg bg-(--cp-input) ring-1 ring-(--color-border-strong)" aria-hidden="true">
    <img v-if="cover" :src="cover" alt="" loading="lazy" decoding="async" class="h-full w-full object-contain" />
    <span v-else class="text-3xl font-semibold text-(--color-text-secondary)">{{ title.charAt(0).toUpperCase() }}</span>
  </span>
</template>
