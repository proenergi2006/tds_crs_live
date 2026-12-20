<template>
  <header class="flex flex-wrap justify-between items-start gap-x-4 gap-y-3">
    <div class="flex flex-col flex-1 gap-1 min-w-0">
      <div
        v-if="$slots['phone-actions']"
        class="print-hide flex justify-end md:hidden max-md:[&_button]:!min-h-11 max-md:[&_button]:!min-w-11"
      >
        <slot name="phone-actions" />
      </div>

      <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
        <h1 class="font-mono break-words text-screen-title !text-ink">
          {{ poCustomer.customer_po_number ?? "-" }}
        </h1>
        <Badge :variant="poCustomerStatusBadgeVariant(poCustomer.status_key)" class="whitespace-nowrap">
          {{ poCustomerStatusLabel(poCustomer.status_key) }}
        </Badge>
      </div>

      <p class="mt-1 text-body-lg !text-ink-secondary break-words">
        {{ poCustomer.customer?.company_name || "-" }}
        <span v-if="poCustomer.customer?.customer_code" class="text-caption">
          · <span class="font-mono">{{ poCustomer.customer.customer_code }}</span>
        </span>
      </p>

      <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-caption">
        <span class="num-sm font-bold !text-primary-text">{{ formatCurrency(poCustomer.totals.grand_total) }}</span>
        <span>(termasuk PPN)</span>
        <span aria-hidden="true">·</span>
        <span class="num-sm">{{ formatVolume(poCustomer.totals.volume) }}</span>
        <span aria-hidden="true">·</span>
        <span>{{ poCustomer.items.length }} produk</span>
      </div>
    </div>

    <div v-if="$slots.actions" class="print-hide flex flex-wrap items-center gap-2 max-md:hidden shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { formatCurrency, formatVolume } from "@/utils/format";
import type { PoCustomerDetail } from "@/types";

import { poCustomerStatusBadgeVariant, poCustomerStatusLabel } from "../status";

defineProps<{ poCustomer: PoCustomerDetail }>();
</script>
