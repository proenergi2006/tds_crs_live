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
        <h1 class="font-mono break-words text-screen-title !text-ink">{{ quotation.nomor_penawaran || "-" }}</h1>
        <Badge :variant="quotationDisplayStatusBadgeVariant(quotation.display_status)" v-bind="quotationStatusMarker(quotation.display_status)" class="whitespace-nowrap">
          {{ quotationStatusLabel(quotation.display_status) }}
        </Badge>
        <Badge
          v-if="quotation.period_status === 'expired'"
          :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT"
          :icon="QUOTATION_PERIOD_EXPIRED_ICON"
          class="whitespace-nowrap"
        >
          {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
        </Badge>
        <Badge
          v-if="quotation.price_tier"
          :variant="priceTierBadgeVariant(quotation.price_tier)"
          class="whitespace-nowrap"
        >
          {{ priceTierLabel(quotation.price_tier) }}
        </Badge>
      </div>

      <div class="mt-1 text-body-lg !text-ink-tertiary">
        <p class="break-words">{{ quotation.customer?.company_name || "-" }}</p>

        <p v-if="handoverPoint" class="flex items-start gap-1.5">
          <Lucide icon="MapPin" class="mt-1 w-3.5 h-3.5 shrink-0" />
          <span class="max-w-[60ch] break-words line-clamp-2">{{ handoverPoint }}</span>
        </p>
      </div>
    </div>

    <div v-if="$slots.actions" class="print-hide flex flex-wrap items-center gap-2 max-md:hidden shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { QuotationDetail } from "@/types";
import {
  QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT,
  QUOTATION_PERIOD_EXPIRED_ICON,
  QUOTATION_PERIOD_EXPIRED_LABEL,
  priceTierBadgeVariant,
  priceTierLabel,
  quotationDisplayStatusBadgeVariant,
  quotationStatusLabel,
  quotationStatusMarker,
} from "../status";

const props = defineProps<{ quotation: QuotationDetail }>();

const handoverPoint = computed<string>(() => props.quotation.keterangan?.trim() ?? "");
</script>
