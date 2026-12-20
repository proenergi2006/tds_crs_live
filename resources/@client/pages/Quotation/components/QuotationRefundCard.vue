<template>
  <CardSection title="Refund">
    <dl class="flex flex-col gap-3">
      <div v-for="item in refundItems" :key="item.id" class="flex justify-between items-start gap-3">
        <dt class="flex-1 min-w-0">
          <span class="block break-words text-body-strong">{{ item.product?.nama_produk || "-" }}</span>
          <CompositionLine
            :size="item.product?.ukuran?.nama_ukuran"
            :unit="item.product?.ukuran?.satuan?.nama_satuan"
            class="mt-0.5"
          />
        </dt>
        <dd class="text-right whitespace-nowrap shrink-0">
          <span class="block text-caption">
            {{ formatCurrency(item.refund_per_unit) }}/{{ VOLUME_UNIT }} × {{ formatVolume(Number(item.quantity)) }}
          </span>
          <span class="block num-sm">{{ formatCurrency(item.refund_total) }}</span>
        </dd>
      </div>

      <div class="flex justify-between items-baseline gap-3 pt-3 border-line border-t">
        <dt class="text-body-strong">Total refund</dt>
        <dd class="text-right whitespace-nowrap num-md">{{ formatCurrency(quotation.refund_total) }}</dd>
      </div>
    </dl>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { VOLUME_UNIT, formatCurrency, formatVolume } from "@/utils/format";
import type { QuotationDetail, QuotationDetailItem } from "@/types";
import CompositionLine from "./CompositionLine.vue";

const props = defineProps<{ quotation: QuotationDetail }>();

const refundItems = computed<QuotationDetailItem[]>(() =>
  (props.quotation.items ?? []).filter((item) => item.refund_per_unit > 0),
);
</script>
