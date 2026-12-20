<template>
  <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1">
    <Badge :variant="quotationDisplayStatusBadgeVariant(row.display_status)" v-bind="quotationStatusMarker(row.display_status)" size="sm" class="whitespace-nowrap">
      {{ quotationStatusLabel(row.display_status) }}
    </Badge>

    <Badge
      v-if="!compact && row.period_status === 'expired'"
      :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT"
      :icon="QUOTATION_PERIOD_EXPIRED_ICON"
      size="sm"
      class="whitespace-nowrap"
      :title="expiredHint"
    >
      {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
    </Badge>

    <Badge
      v-if="!compact && row.price_tier"
      :variant="priceTierBadgeVariant(row.price_tier)"
      size="sm"
      class="whitespace-nowrap"
    >
      {{ priceTierLabel(row.price_tier) }}
    </Badge>

    <span v-if="!compact && waitingVerifier" class="text-caption whitespace-nowrap"
      >Menunggu {{ waitingVerifier }}</span
    >
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { QuotationIndexRow } from "@/types";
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

const props = defineProps<{ row: QuotationIndexRow; compact?: boolean }>();

const waitingVerifier = computed(() =>
  props.row.display_status === "waiting_verification" ? props.row.verifier_role || null : null,
);

const expiredHint = computed(() =>
  props.row.display_status === "draft"
    ? "Periode penawaran sudah lewat. Ubah periode ke periode aktif sebelum diajukan."
    : undefined,
);
</script>
