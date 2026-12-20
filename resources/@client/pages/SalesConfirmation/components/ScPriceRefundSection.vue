<template>
  <CardSection title="Rincian Harga PO">
    <ScTotals :totals="poSummary" />

    <RefundLines
      :lines="detail.quotation?.refund_lines ?? []"
      :total="detail.quotation?.refund_total ?? 0"
      title="Refund (volume PO)"
      class="mt-3 pt-3 border-line border-t"
    />
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import RefundLines from "@/pages/Quotation/components/RefundLines.vue";
import type { SalesConfirmationDetail } from "@/types";

import { poTotals, type ScTotals as ScTotalsData } from "../comparison";
import ScTotals from "./ScTotals.vue";

const props = defineProps<{ detail: SalesConfirmationDetail }>();

const poSummary = computed<ScTotalsData>(() => poTotals(props.detail.po_customer.totals));
</script>
