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
          {{ detail.po_customer.customer_po_number ?? "-" }}
        </h1>
        <Badge :variant="salesConfirmationBadgeVariant(detail.sc.disposisi)" class="whitespace-nowrap">
          {{ salesConfirmationStatusLabel(detail.sc.disposisi) }}
        </Badge>
      </div>

      <p class="mt-1 text-body-lg !text-ink-secondary break-words">
        {{ detail.customer.company_name || "-" }}
        <span v-if="detail.customer.customer_code" class="text-caption">
          · <span class="font-mono">{{ detail.customer.customer_code }}</span>
        </span>
      </p>

      <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-caption">
        <span class="num-sm font-bold !text-primary-text">{{
          formatCurrency(detail.po_customer.totals.grand_total)
        }}</span>
        <span>(termasuk PPN)</span>
        <span aria-hidden="true">·</span>
        <span class="num-sm">{{ formatVolume(detail.po_customer.totals.volume) }}</span>
        <span aria-hidden="true">·</span>
        <span>{{ takenCount }} dari {{ quotationCount }} produk Quotation</span>
      </div>
    </div>

    <div v-if="$slots.actions" class="print-hide flex flex-wrap items-center gap-2 max-md:hidden shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { formatCurrency, formatVolume } from "@/utils/format";
import type { SalesConfirmationDetail } from "@/types";

import { salesConfirmationBadgeVariant, salesConfirmationStatusLabel } from "../status";

const props = defineProps<{ detail: SalesConfirmationDetail }>();

const quotationCount = computed<number>(() => props.detail.quotation?.items?.length ?? 0);

const takenCount = computed<number>(
  () => props.detail.po_customer.items.filter((item) => Number(item.volume) > 0).length,
);
</script>
