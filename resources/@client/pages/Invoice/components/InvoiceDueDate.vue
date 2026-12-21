<template>
  <div>
    <div class="whitespace-nowrap text-body" :class="showOverdue ? '!text-danger-text' : ''">
      {{ formatDate(row.due_date) }}
    </div>
    <div v-if="caption" class="whitespace-nowrap text-caption" :class="showOverdue ? '!text-danger-text' : ''">
      {{ caption }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { formatDate, toDateKey, todayDateKey } from "@/utils/format";
import type { InvoiceListItem } from "../types";

const MS_PER_DAY = 86_400_000;

const props = defineProps<{
  row: Pick<InvoiceListItem, "status" | "payment_status" | "is_overdue" | "days_overdue" | "due_date" | "po_customer">;
}>();

const isOpen = computed(() => props.row.status === "issued" && props.row.payment_status !== "paid");
const showOverdue = computed(() => isOpen.value && props.row.is_overdue);

const caption = computed(() => {
  if (!isOpen.value) return "";
  if (props.row.is_overdue) return `lewat ${props.row.days_overdue} hari`;
  if (props.row.po_customer.payment_type !== "CREDIT") return props.row.po_customer.payment_type;

  const days = Math.round(
    (new Date(toDateKey(props.row.due_date)).getTime() - new Date(todayDateKey()).getTime()) / MS_PER_DAY,
  );

  return days > 0 ? `${days} hari lagi` : "hari ini";
});
</script>
