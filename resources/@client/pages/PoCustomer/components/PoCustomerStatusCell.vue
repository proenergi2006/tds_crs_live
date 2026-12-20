<template>
  <div class="flex flex-col items-start gap-1">
    <Badge :variant="poCustomerStatusBadgeVariant(row.status_key)" size="sm" class="whitespace-nowrap">
      {{ poCustomerStatusLabel(row.status_key) }}
    </Badge>
  </div>
</template>

<script setup lang="ts">
import type { PoCustomerIndexRow } from "@/types";

import Badge from "@/components/SystemDesign/Data/Badge.vue";

import { poCustomerStatusBadgeVariant, poCustomerStatusLabel } from "../status";

defineProps<{ row: Pick<PoCustomerIndexRow, "status_key"> }>();
</script>
