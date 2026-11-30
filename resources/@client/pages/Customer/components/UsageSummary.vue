<template>
  <div v-if="variant === 'tiles'" class="gap-2 grid grid-cols-2">
    <div
      v-for="tile in tiles"
      :key="tile.key"
      :title="tile.title"
      class="flex flex-col gap-0.5 bg-slate-50 px-3 py-2 rounded-lg"
    >
      <span class="text-caption !text-slate-500">{{ tile.label }}</span>
      <span class="num-md" :class="tile.count > 0 ? '!text-slate-900' : '!text-slate-500'">{{ tile.count }}</span>
    </div>
  </div>
  <div v-else-if="chips.length" class="flex items-center gap-1.5 whitespace-nowrap">
    <span
      v-for="chip in chips"
      :key="chip.key"
      :title="chip.title"
      class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-caption text-slate-600"
    >
      {{ chip.label }}
      <span class="num-micro text-slate-800">{{ chip.count }}</span>
    </span>
  </div>
  <span v-else class="text-caption">Belum dipakai</span>
</template>

<script setup lang="ts">
import { computed } from "vue";

const props = withDefaults(
  defineProps<{
    quotations: number;
    poCustomers: number;
    variant?: "chips" | "tiles";
  }>(),
  { variant: "chips" },
);

const tiles = computed(() => [
  { key: "quotation", label: "Penawaran", count: props.quotations, title: `${props.quotations} penawaran` },
  { key: "po-customer", label: "PO", count: props.poCustomers, title: `${props.poCustomers} PO Customer` },
]);

const chips = computed(() => tiles.value.filter((chip) => chip.count > 0));
</script>
