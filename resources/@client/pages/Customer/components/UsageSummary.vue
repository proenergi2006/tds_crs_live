<template>
  <div v-if="variant === 'tiles'" class="gap-2 grid grid-cols-2">
    <div
      v-for="tile in tiles"
      :key="tile.key"
      :title="tile.title"
      class="flex flex-col gap-0.5 bg-subtle px-3 py-2 rounded-lg"
    >
      <span class="text-caption !text-ink-tertiary">{{ tile.label }}</span>
      <span class="num-md" :class="tile.count > 0 ? '!text-ink' : '!text-ink-tertiary'">{{ tile.count }}</span>
    </div>
  </div>
  <div v-else-if="chips.length" class="flex items-center gap-1.5 whitespace-nowrap max-md:flex-wrap">
    <Badge
      v-for="chip in chips"
      :key="chip.key"
      :title="chip.title"
      variant="soft-secondary"
      size="sm"
      class="items-center gap-1"
    >
      {{ chip.label }}
      <span class="num-micro text-ink">{{ chip.count }}</span>
    </Badge>
  </div>
  <span v-else class="text-caption">Belum dipakai</span>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Badge from "@/components/SystemDesign/Data/Badge.vue";

const props = withDefaults(defineProps<{ quotations: number; poCustomers: number; variant?: "chips" | "tiles" }>(), {
  variant: "chips",
});

const tiles = computed(() => [
  { key: "quotation", label: "Penawaran", count: props.quotations, title: `${props.quotations} penawaran` },
  { key: "po-customer", label: "PO", count: props.poCustomers, title: `${props.poCustomers} PO Customer` },
]);

const chips = computed(() => tiles.value.filter((chip) => chip.count > 0));
</script>
