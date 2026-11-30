<template>
  <div class="flex flex-col items-start gap-1">
    <span
      class="inline-flex items-center rounded-full px-3 py-1 text-form-label whitespace-nowrap"
      :class="poCustomerStatusBadgeClass(row.status_key)"
    >
      {{ row.status_label }}
    </span>
  </div>
</template>

<script setup lang="ts">
import type { PoCustomerIndexRow } from "@/types";

import { poCustomerStatusBadgeClass } from "../status";

defineProps<{
  row: Pick<PoCustomerIndexRow, "status_key" | "status_label">;
}>();
</script>
