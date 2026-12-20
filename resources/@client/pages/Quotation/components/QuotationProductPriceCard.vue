<template>
  <CardSection v-if="isDetail" title="Produk dan harga">
    <template #action>
      <span class="text-caption">{{ items.length }} produk</span>
    </template>

    <div class="flex flex-col gap-4">
      <QuotationTransportBar :quotation="quotation" />

      <SimpleTable min-width="600px">
        <template #head>
          <tr>
            <th class="text-left">Produk</th>
            <th class="text-right">Volume</th>
            <th class="text-right">Material + transport/m³</th>
            <th class="text-right">Final/m³</th>
            <th class="text-right">Subtotal</th>
          </tr>
        </template>

        <tr v-for="item in items" :key="item.id" class="align-middle">
          <td>
            <div class="min-w-[10rem]">
              <div class="break-words text-body-strong">{{ item.product?.nama_produk || "-" }}</div>
              <CompositionLine
                :size="item.product?.ukuran?.nama_ukuran"
                :unit="item.product?.ukuran?.satuan?.nama_satuan"
                class="mt-0.5"
              />
            </div>
          </td>
          <td class="text-right whitespace-nowrap num-sm">{{ formatNumber(item.quantity) }} {{ VOLUME_UNIT }}</td>
          <td class="text-right whitespace-nowrap">
            <span class="inline-flex items-center gap-1">
              <Tippy
                v-if="item.below_ceo_limit === true"
                :content="BELOW_CEO_LIMIT_LABEL"
                as="span"
                class="inline-flex cursor-help"
                :aria-label="BELOW_CEO_LIMIT_LABEL"
              >
                <Lucide icon="AlertCircle" class="w-3.5 h-3.5 text-danger-text" />
              </Tippy>
              <Tippy
                v-if="hasCostData(item)"
                :content="costBreakdownTooltip(item)"
                :options="{ allowHTML: true }"
                as="span"
                class="inline-flex items-center gap-1 cursor-help"
              >
                <span :class="[TOOLTIP_VALUE_CLASS, 'text-ink-secondary num-sm']">{{
                  formatCurrency(item.unit_price)
                }}</span>
                <Lucide icon="Info" class="w-3.5 h-3.5 text-ink-tertiary" />
              </Tippy>
              <span v-else class="text-ink-secondary num-sm">{{ formatCurrency(item.unit_price) }}</span>
            </span>
            <div v-if="item.transport_price != null" class="text-caption">
              <Tippy
                v-if="hasTransportCostData(item)"
                :content="transportCostBreakdownTooltip(item)"
                :options="{ allowHTML: true }"
                as="span"
                class="inline-flex items-center gap-1 cursor-help"
              >
                <span :class="TOOLTIP_VALUE_CLASS">+ {{ formatCurrency(item.transport_price) }} transport</span>
                <Lucide icon="Info" class="w-3.5 h-3.5 text-ink-tertiary" />
              </Tippy>
              <template v-else>+ {{ formatCurrency(item.transport_price) }} transport</template>
            </div>
          </td>
          <td class="text-right whitespace-nowrap">
            <span class="font-semibold num-sm">{{ formatCurrency(item.final_price) }}</span>
          </td>
          <td class="text-right whitespace-nowrap">
            <div class="num-sm">{{ formatCurrency(item.final_total) }}</div>
          </td>
        </tr>

        <template #foot>
          <tr>
            <td :class="[TOTAL_CELL, 'text-body-strong']">Total</td>
            <td :class="[TOTAL_CELL, 'text-right whitespace-nowrap num-md']">{{ formatVolume(totalVolume) }}</td>
            <td :class="TOTAL_CELL" colspan="2"></td>
            <td :class="[TOTAL_CELL, 'text-right whitespace-nowrap']">
              <div class="num-md">{{ formatCurrency(quotation.dpp) }}</div>
            </td>
          </tr>
        </template>
      </SimpleTable>

      <p class="text-caption">Final/m³ = harga material + tarif transport.</p>
    </div>
  </CardSection>

  <CardSection v-else title="Produk dan harga">
    <div class="flex flex-col gap-4">
      <QuotationTransportBar :quotation="quotation" />

      <SimpleTable :min-width="LEGACY_TABLE_MIN_WIDTH">
        <template #head>
          <tr>
            <th class="text-left">Produk</th>
            <th class="w-28 text-right">Volume</th>
            <th class="w-32 text-right">Harga/m³</th>
            <th class="w-32 text-right">Transport/m³</th>
            <th class="w-32 text-right">Final/m³</th>
            <th class="w-36 text-right">Subtotal</th>
          </tr>
        </template>

        <tr v-for="item in items" :key="item.id" class="align-middle">
          <td>
            <div class="min-w-[10rem]">
              <div class="text-body-strong">{{ item.product?.nama_produk || "-" }}</div>
              <CompositionLine
                :size="item.product?.ukuran?.nama_ukuran"
                :unit="item.product?.ukuran?.satuan?.nama_satuan"
                class="mt-0.5"
              />
            </div>
          </td>
          <td class="text-right whitespace-nowrap num-sm">{{ formatNumber(item.quantity) }} {{ VOLUME_UNIT }}</td>
          <td class="text-ink-secondary text-right whitespace-nowrap num-sm">
            <span class="inline-flex items-center gap-1">
              <Tippy
                v-if="item.below_ceo_limit === true"
                :content="BELOW_CEO_LIMIT_LABEL"
                as="span"
                class="inline-flex cursor-help"
                :aria-label="BELOW_CEO_LIMIT_LABEL"
              >
                <Lucide icon="AlertCircle" class="w-3.5 h-3.5 text-danger-text" />
              </Tippy>
              <Tippy
                v-if="hasCostData(item)"
                :content="costBreakdownTooltip(item)"
                :options="{ allowHTML: true }"
                as="span"
                class="inline-flex items-center gap-1 cursor-help"
              >
                <span :class="TOOLTIP_VALUE_CLASS">{{ formatCurrency(item.unit_price) }}</span>
                <Lucide icon="Info" class="w-3.5 h-3.5 text-ink-tertiary" />
              </Tippy>
              <template v-else>{{ formatCurrency(item.unit_price) }}</template>
            </span>
          </td>
          <td class="text-ink-secondary text-right whitespace-nowrap num-sm">
            <Tippy
              v-if="hasTransportCostData(item)"
              :content="transportCostBreakdownTooltip(item)"
              :options="{ allowHTML: true }"
              as="span"
              class="inline-flex items-center gap-1 cursor-help"
            >
              <span :class="TOOLTIP_VALUE_CLASS">{{ formatCurrency(item.transport_price) }}</span>
              <Lucide icon="Info" class="w-3.5 h-3.5 text-ink-tertiary" />
            </Tippy>
            <template v-else>{{ formatCurrency(item.transport_price) }}</template>
          </td>
          <td class="text-right whitespace-nowrap">
            <span class="font-semibold num-sm">{{ formatCurrency(item.final_price) }}</span>
          </td>
          <td class="text-right whitespace-nowrap num-sm">{{ formatCurrency(item.final_total) }}</td>
        </tr>

        <template #foot>
          <tr>
            <td class="text-body-strong">Total</td>
            <td class="text-right whitespace-nowrap num-md">{{ formatVolume(totalVolume) }}</td>
            <td colspan="3"></td>
            <td class="text-right whitespace-nowrap num-md">{{ formatCurrency(quotation.dpp) }}</td>
          </tr>
        </template>
      </SimpleTable>

      <p class="text-caption">Final/m³ = harga material + tarif transport.</p>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import Tippy from "@/components/Base/Tippy";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { VOLUME_UNIT, formatCurrency, formatNumber, formatVolume } from "@/utils/format";
import type { QuotationDetail, QuotationDetailItem } from "@/types";
import {
  BELOW_CEO_LIMIT_LABEL,
  costBreakdownTooltip,
  transportCostBreakdownTooltip,
} from "../status";
import CompositionLine from "./CompositionLine.vue";
import QuotationTransportBar from "./QuotationTransportBar.vue";

const props = withDefaults(defineProps<{ quotation: QuotationDetail; variant?: "detail" | "verification" }>(), {
  variant: "verification",
});

const isDetail = computed<boolean>(() => props.variant === "detail");

const LEGACY_TABLE_MIN_WIDTH = "848px";

const TOTAL_CELL = "border-t border-line-strong";

const TOOLTIP_VALUE_CLASS = "underline decoration-dotted decoration-ink-tertiary underline-offset-4";

const items = computed<QuotationDetailItem[]>(() => props.quotation.items ?? []);

function hasCostData(item: QuotationDetailItem): boolean {
  return "cogs_material_price" in item;
}

function hasTransportCostData(item: QuotationDetailItem): boolean {
  return item.transport_snapshot != null;
}

const totalVolume = computed<number>(() => items.value.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0));
</script>
