<template>
  <Table.Tr class="bg-subtle">
    <Table.Td class="text-center">
      <input
        type="checkbox"
        class="h-4 w-4 cursor-pointer rounded border-line-input text-primary focus:ring-primary"
        :checked="checked"
        :indeterminate="indeterminate"
        :aria-label="`Pilih semua DO PO customer ${poNumber}`"
        @change="emit('toggle', ($event.target as HTMLInputElement).checked)"
      />
    </Table.Td>

    <Table.Td :colspan="colspan">
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <span class="text-body-strong">{{ group.customer.name }}</span>
        <span class="text-caption">{{ group.customer.code }}</span>
        <span class="text-caption">·</span>
        <span class="text-body">
          PO customer <span class="font-mono">{{ poNumber }}</span>
        </span>
        <Badge size="sm" variant="soft-secondary">{{ paymentLabel }}</Badge>
        <span class="ml-auto text-caption">{{ group.rows.length }} DO · {{ formatCurrency(estimatedDpp) }}</span>
      </div>
    </Table.Td>
  </Table.Tr>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Table from "@/components/Base/Table";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { formatCurrency } from "@/utils/format";
import type { BillingGroup } from "../types";

const props = defineProps<{ group: BillingGroup; checked: boolean; indeterminate: boolean; colspan: number }>();

const emit = defineEmits<{ (e: "toggle", checked: boolean): void }>();

const poNumber = computed(() => props.group.poCustomer.customer_po_number ?? "-");

const estimatedDpp = computed(() => props.group.rows.reduce((sum, row) => sum + row.estimated_dpp, 0));

const paymentLabel = computed(() => {
  const { payment_type: type, payment_term_days: days } = props.group.poCustomer;

  return type === "CREDIT" && days !== null ? `CREDIT ${days} hari` : type;
});
</script>
