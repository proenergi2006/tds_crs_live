<template>
  <Badge :size="size" :variant="badge.variant">{{ badge.label }}</Badge>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import type { InvoiceListItem } from "../types";

const props = withDefaults(
  defineProps<{ row: Pick<InvoiceListItem, "status" | "payment_status" | "is_overdue">; size?: "md" | "sm" }>(),
  { size: "sm" },
);

const badge = computed<{ label: string; variant: BadgeVariant }>(() => {
  const { status, payment_status: paymentStatus, is_overdue: isOverdue } = props.row;

  if (status === "cancelled") return { label: "Batal", variant: "soft-secondary" };
  if (paymentStatus === "paid") return { label: "Lunas", variant: "soft-success" };
  if (isOverdue) return { label: "Jatuh tempo", variant: "soft-danger" };

  return { label: "Belum Dibayar", variant: "soft-secondary" };
});
</script>
