<template>
  <div>
    <div v-if="isPhone">
      <ul v-if="items.length" class="divide-y divide-line">
        <li
          v-for="item in items"
          :key="item.id"
          class="flex flex-col gap-2 px-4 py-3"
          :class="isNotTaken(item) ? 'opacity-60' : ''"
        >
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-body-strong">{{ item.product?.name || "-" }}</span>
            <span v-if="isNotTaken(item)" class="inline-block bg-muted px-2 rounded-full text-caption"
              >Tidak diambil</span
            >
          </div>
          <div v-if="productMeta(item)" class="text-caption">{{ productMeta(item) }}</div>

          <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
            <div class="min-w-0">
              <dt class="text-caption">Volume</dt>
              <dd class="num-sm break-words">{{ formatNumber(item.volume) }} {{ VOLUME_UNIT }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-caption">Harga/{{ VOLUME_UNIT }}</dt>
              <dd class="num-sm break-words">{{ formatCurrency(item.final_price) }}</dd>
              <dd class="text-caption break-words">Material {{ formatCurrency(item.unit_price) }}</dd>
              <dd class="text-caption break-words">Transport {{ formatCurrency(item.transport_price) }}</dd>
            </div>
            <div class="col-span-2 min-w-0">
              <dt class="text-caption">Subtotal</dt>
              <dd class="num-sm break-words">{{ formatCurrency(item.line_total) }}</dd>
            </div>
          </dl>

          <SegmentedProgress
            v-if="progressOf(item)"
            show-percent
            remainder-label="sisa"
            :total="progressOf(item)!.total"
            :segments="progressOf(item)!.segments"
          />
        </li>
      </ul>
      <p v-else class="py-6 text-body text-center">Belum ada item.</p>

      <div v-if="items.length" class="border-t border-line">
        <PoCustomerValueBreakdown :totals="totals" />
      </div>
    </div>

    <SimpleTable v-else min-width="520px" class="!border-0 !rounded-none">
      <template #head>
        <tr>
          <th class="text-left">Produk</th>
          <th class="text-left">{{ showDeliveryProgress ? "Volume dan realisasi" : "Volume" }}</th>
          <th class="text-right">Harga/{{ VOLUME_UNIT }}</th>
          <th class="text-right">Subtotal</th>
        </tr>
      </template>

      <tr v-for="item in items" :key="item.id" :class="isNotTaken(item) ? 'opacity-60' : ''">
        <td>
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-body-strong">{{ item.product?.name || "-" }}</span>
            <Badge v-if="isNotTaken(item)" variant="soft-secondary" size="sm">Tidak diambil</Badge>
          </div>
          <div v-if="productMeta(item)" class="text-caption">{{ productMeta(item) }}</div>
        </td>
        <td class="min-w-[230px] text-left">
          <div class="whitespace-nowrap num-sm">{{ formatNumber(item.volume) }} {{ VOLUME_UNIT }}</div>
          <template v-if="progressOf(item)">
            <SegmentedProgress
              class="mt-1.5"
              show-percent
              remainder-label="sisa"
              :total="progressOf(item)!.total"
              :segments="progressOf(item)!.segments"
            />
          </template>
        </td>
        <td class="text-right whitespace-nowrap num-sm">
          <Tippy
            :content="priceBreakdown(item)"
            :options="{ allowHTML: true }"
            as="span"
            class="inline-flex items-center gap-1 border-line-strong border-b border-dotted !cursor-help"
          >
            {{ formatCurrency(item.final_price) }}
          </Tippy>
        </td>
        <td class="text-right whitespace-nowrap num-sm">{{ formatCurrency(item.line_total) }}</td>
      </tr>

      <tr v-if="!items.length">
        <td colspan="4" class="!py-6 text-body text-center">Belum ada item.</td>
      </tr>

      <template v-if="items.length" #foot>
        <tr>
          <td colspan="4" class="!p-0">
            <PoCustomerValueBreakdown :totals="totals" />
          </td>
        </tr>
      </template>
    </SimpleTable>
  </div>
</template>

<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import Tippy from "@/components/Base/Tippy";
import SegmentedProgress from "@/components/SystemDesign/Data/SegmentedProgress.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import { useViewport } from "@/composables/useViewport";
import { formatCurrency, formatNumber, VOLUME_UNIT } from "@/utils/format";
import type { PoCustomerItem, PoCustomerItemProgressView, PoCustomerProgressItem, PoCustomerTotals } from "@/types";

import PoCustomerValueBreakdown from "./PoCustomerValueBreakdown.vue";
import { buildItemProgress } from "../progress";

const props = defineProps<{
  items: PoCustomerItem[];
  totals: PoCustomerTotals;
  progressItems: PoCustomerProgressItem[];
  showDeliveryProgress: boolean;
}>();

const { isPhone } = useViewport();

function priceBreakdown(item: PoCustomerItem): string {
  return `Material/${VOLUME_UNIT}: ${formatCurrency(item.unit_price)}<br>Transport/${VOLUME_UNIT}: ${formatCurrency(item.transport_price)}`;
}

function isNotTaken(item: PoCustomerItem): boolean {
  return Number(item.volume) <= 0;
}

function productMeta(item: PoCustomerItem): string {
  return [item.product?.size, item.source_branch?.name].filter(Boolean).join(" · ");
}

function progressOf(item: PoCustomerItem): PoCustomerItemProgressView | null {
  return props.showDeliveryProgress ? buildItemProgress(item, props.progressItems) : null;
}
</script>
