<template>
  <div class="flex flex-col gap-4">
    <div class="gap-4 grid grid-cols-1 xl:grid-cols-5">
      <CardSection
        class="xl:col-span-3"
        title="Stok per supplier"
        description="Di mana material berada, dan berapa yang masih dalam pesanan."
      >
        <template #action>
          <div class="flex items-center gap-3 text-caption">
            <span class="flex items-center gap-1.5"
              ><span class="inline-block bg-primary rounded-sm w-3 h-3" />On Hand</span
            >
            <span class="flex items-center gap-1.5"
              ><span class="inline-block bg-primary/40 rounded-sm w-3 h-3" />On Order</span
            >
          </div>
        </template>

        <div v-if="loading" class="py-8 text-body text-center">Memuat data...</div>
        <div v-else-if="!overview || overview.by_supplier.length === 0" class="py-8 text-body text-center">
          Belum ada stok di supplier mana pun.
        </div>
        <div v-else class="flex flex-col gap-3">
          <div
            v-for="row in overview.by_supplier"
            :key="row.id"
            class="items-center gap-3 grid grid-cols-[minmax(7rem,13rem)_minmax(0,1fr)_6.5rem]"
          >
            <div class="min-w-0">
              <div class="line-clamp-1 text-body-strong" :title="row.name">{{ row.name }}</div>
            </div>
            <div class="flex bg-muted rounded-md h-[22px] overflow-hidden">
              <div
                class="bg-primary h-full"
                :style="{ width: barWidth(row.on_hand) }"
                :title="`On Hand ${volumeText(row.on_hand)}`"
              />
              <div
                class="bg-primary/40 h-full"
                :style="{ width: barWidth(row.on_order) }"
                :title="`On Order ${volumeText(row.on_order)}`"
              />
            </div>
            <div class="text-right whitespace-nowrap">
              <span class="font-semibold num-sm">{{ formatNumber(row.on_hand + row.on_order) }}</span>
              <span class="text-caption"> {{ VOLUME_UNIT }}</span>
            </div>
          </div>
        </div>
      </CardSection>

      <CardSection class="xl:col-span-2" title="Komposisi stok per produk" description="Porsi On Hand per produk.">
        <div v-if="loading" class="py-8 text-body text-center">Memuat data...</div>
        <div v-else-if="donutSegments.length === 0" class="py-8 text-body text-center">Belum ada stok On Hand.</div>
        <div v-else class="items-center gap-4 grid grid-cols-1 sm:grid-cols-[minmax(0,11fr)_minmax(0,9fr)]">
          <div class="relative mx-auto w-full max-w-72">
            <svg viewBox="0 0 42 42" class="w-full -rotate-90" role="img" aria-label="Komposisi stok per produk">
              <circle cx="21" cy="21" :r="DONUT_RADIUS" fill="none" class="stroke-muted" stroke-width="6" />
              <circle
                v-for="segment in donutSegments"
                :key="segment.key"
                cx="21"
                cy="21"
                :r="DONUT_RADIUS"
                fill="none"
                :style="{ stroke: segment.color }"
                stroke-width="6"
                pathLength="100"
                :stroke-dasharray="`${segment.length} ${100 - segment.length}`"
                :stroke-dashoffset="-segment.offset"
              >
                <title>{{ segment.label }}: {{ volumeText(segment.value) }} ({{ shareText(segment.share) }})</title>
              </circle>
            </svg>
            <div class="absolute inset-0 flex flex-col justify-center items-center pointer-events-none">
              <div class="num-lg">{{ formatNumber(productTotal) }}</div>
              <div class="text-caption">{{ VOLUME_UNIT }} On Hand</div>
            </div>
          </div>

          <ul class="flex flex-col gap-2 min-w-0">
            <li v-for="segment in donutSegments" :key="segment.key" class="flex items-start gap-2">
              <span class="inline-block mt-1 rounded-sm w-3 h-3 shrink-0" :style="{ backgroundColor: segment.color }" />
              <div class="min-w-0">
                <div class="line-clamp-1 text-body-strong" :title="segment.label">{{ segment.label }}</div>
                <div class="text-caption">{{ volumeText(segment.value) }} · {{ shareText(segment.share) }}</div>
              </div>
            </li>
          </ul>
        </div>
      </CardSection>

      <CardSection
        class="xl:col-span-3"
        title="Aktivitas terbaru"
        description="Kejadian terakhir pada Supplier PO dan Goods Receipt."
      >
        <div v-if="loading" class="py-8 text-body text-center">Memuat data...</div>
        <div v-else-if="!overview || overview.recent_activities.length === 0" class="py-8 text-body text-center">
          Belum ada aktivitas.
        </div>
        <ul v-else class="divide-y divide-line">
          <li
            v-for="(activity, index) in overview.recent_activities"
            :key="`${activity.type}-${activity.link.id}-${index}`"
          >
            <RouterLink
              :to="activityRoute(activity)"
              class="flex items-center gap-3 hover:bg-subtle px-1 py-2.5 rounded-lg"
            >
              <div
                class="flex justify-center items-center rounded-full w-9 h-9 shrink-0"
                :class="ACTIVITY_STYLES[activity.type].class"
              >
                <Lucide :icon="ACTIVITY_STYLES[activity.type].icon" class="w-4 h-4" />
              </div>
              <div class="flex-1 min-w-0">
                <div class="line-clamp-1 text-body-strong" :title="activity.title">{{ activity.title }}</div>
                <div v-if="activity.detail || activity.actor" class="line-clamp-1 text-caption">
                  {{ [activity.detail, activity.actor].filter(Boolean).join(" · ") }}
                </div>
              </div>
              <div class="text-caption whitespace-nowrap">{{ formatRelativeTime(activity.occurred_at) }}</div>
              <Lucide icon="ChevronRight" class="w-4 h-4 text-ink-disabled shrink-0" />
            </RouterLink>
          </li>
        </ul>
      </CardSection>

      <CardSection
        class="xl:col-span-2"
        title="Realisasi PO terbuka"
        description="Volume yang sudah diterima dari PO yang masih berjalan."
      >
        <div v-if="loading" class="py-8 text-body text-center">Memuat data...</div>
        <div v-else-if="!overview || !hasOpenPo" class="py-8 text-body text-center">Tidak ada PO terbuka.</div>
        <div v-else class="flex flex-col gap-5">
          <div class="flex flex-wrap items-center gap-4">
            <div class="relative w-40 shrink-0">
              <svg viewBox="0 0 100 56" class="w-full" role="img" :aria-label="`Diterima ${percentText(gaugeRatio)}`">
                <path
                  d="M10 50 A40 40 0 0 1 90 50"
                  pathLength="100"
                  fill="none"
                  class="stroke-muted"
                  stroke-width="10"
                  stroke-linecap="round"
                />
                <path
                  v-if="gaugeRatio > 0"
                  d="M10 50 A40 40 0 0 1 90 50"
                  pathLength="100"
                  fill="none"
                  stroke="currentColor"
                  class="text-primary"
                  stroke-width="10"
                  stroke-linecap="round"
                  :stroke-dasharray="`${gaugeRatio * 100} 100`"
                />
              </svg>
              <div class="right-0 bottom-0 left-0 absolute text-center">
                <div class="num-lg">{{ percentText(gaugeRatio) }}</div>
                <div class="text-caption">diterima</div>
              </div>
            </div>

            <dl class="flex flex-col gap-1.5 min-w-0 text-body">
              <div class="flex justify-between gap-4">
                <dt>Dipesan</dt>
                <dd class="font-semibold num-sm">{{ volumeText(overview.open_po_realization.ordered) }}</dd>
              </div>
              <div class="flex justify-between gap-4">
                <dt>Diterima</dt>
                <dd class="font-semibold num-sm">{{ volumeText(overview.open_po_realization.received) }}</dd>
              </div>
              <div class="flex justify-between gap-4">
                <dt>Sisa</dt>
                <dd class="font-semibold num-sm">{{ volumeText(overview.open_po_realization.remaining) }}</dd>
              </div>
            </dl>
          </div>

          <div
            v-if="overview.open_po_realization.top_suppliers.length > 0"
            class="flex flex-col gap-3 pt-4 border-line border-t"
          >
            <div class="text-overline">Supplier terbesar</div>
            <div
              v-for="row in overview.open_po_realization.top_suppliers"
              :key="row.supplier.id"
              class="flex flex-col gap-1"
            >
              <div class="flex justify-between items-baseline gap-3">
                <span class="line-clamp-1 text-body-strong" :title="row.supplier.name">{{ row.supplier.name }}</span>
                <span class="num-sm whitespace-nowrap">{{ percentText(row.received_ratio) }}</span>
              </div>
              <div class="bg-muted rounded-full h-1.5 overflow-hidden">
                <div
                  class="bg-primary rounded-full h-full"
                  :style="{ width: `${Math.min(Math.max(row.received_ratio, 0), 1) * 100}%` }"
                  :title="`${volumeText(row.received)} dari ${volumeText(row.ordered)}`"
                />
              </div>
            </div>
          </div>
        </div>
      </CardSection>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { RouterLink, type RouteLocationRaw } from "vue-router";
import axios from "axios";

import Lucide from "@/components/Base/Lucide";
import type { Icon } from "@/components/Base/Lucide/Lucide.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { formatNumber, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, StockOverview, StockOverviewActivity, StockOverviewActivityType } from "@/types";

import { CHART_OTHERS_COLOR, CHART_PALETTE, formatRelativeTime } from "../overview";

const { error: notifyError } = useNotification();

interface DonutSegment {
  key: string;
  label: string;
  value: number;
  color: string;
  share: number;
  length: number;
  offset: number;
}

const DONUT_VISIBLE_COUNT = 5;
const DONUT_SEGMENT_GAP = 0.8;
const DONUT_RADIUS = 16;

const ACTIVITY_STYLES: Record<StockOverviewActivityType, { icon: Icon; class: string }> = {
  goods_receipt_recorded: { icon: "PackageCheck", class: "bg-success-subtle text-success-text" },
  goods_receipt_cancelled: { icon: "PackageX", class: "bg-danger-subtle text-danger-text" },
  po_approved: { icon: "CheckCircle2", class: "bg-info-subtle text-info-text" },
  po_rejected: { icon: "XCircle", class: "bg-warning-subtle text-warning-text" },
  po_item_closed: { icon: "Lock", class: "bg-muted text-ink-secondary" },
};

const overview = ref<StockOverview | null>(null);
const loading = ref(true);

const supplierMax = computed<number>(() =>
  Math.max(0, ...(overview.value?.by_supplier ?? []).map((row) => row.on_hand + row.on_order)),
);

const productTotal = computed<number>(() =>
  (overview.value?.by_product ?? []).reduce((sum, row) => sum + row.on_hand, 0),
);

const donutSegments = computed<DonutSegment[]>(() => {
  const products = overview.value?.by_product ?? [];
  const total = productTotal.value;

  if (total <= 0) return [];

  const entries = products
    .slice(0, DONUT_VISIBLE_COUNT)
    .map((row, index) => ({
      key: String(row.id),
      label: row.size ? `${row.name} ${row.size}` : row.name,
      value: row.on_hand,
      color: CHART_PALETTE[index] as string,
    }));
  const othersValue = products.slice(DONUT_VISIBLE_COUNT).reduce((sum, row) => sum + row.on_hand, 0);

  if (othersValue > 0) {
    entries.push({ key: "others", label: "Lainnya", value: othersValue, color: CHART_OTHERS_COLOR });
  }

  const gap = entries.length > 1 ? DONUT_SEGMENT_GAP : 0;
  let offset = 0;

  return entries.map((entry) => {
    const share = (entry.value / total) * 100;
    const segment = { ...entry, share, length: Math.max(share - gap, 0), offset };

    offset += share;

    return segment;
  });
});

const gaugeRatio = computed<number>(() =>
  Math.min(Math.max(overview.value?.open_po_realization.received_ratio ?? 0, 0), 1),
);

const hasOpenPo = computed<boolean>(() => (overview.value?.open_po_realization.ordered ?? 0) > 0);

onMounted(() => {
  fetchData();
});

async function fetchData(): Promise<void> {
  loading.value = true;
  try {
    const { data } = await axios.get<ApiResponse<StockOverview>>("/api/stock-overview");
    overview.value = data.data ?? null;
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat ringkasan stok."));
  } finally {
    loading.value = false;
  }
}

function barWidth(value: number): string {
  return supplierMax.value > 0 ? `${(value / supplierMax.value) * 100}%` : "0%";
}

function percentText(ratio: number): string {
  return `${(ratio * 100).toLocaleString("id-ID", { maximumFractionDigits: 0 })}%`;
}

function shareText(share: number): string {
  return `${share.toLocaleString("id-ID", { maximumFractionDigits: 1 })}%`;
}

function volumeText(value: number): string {
  return `${formatNumber(value)} ${VOLUME_UNIT}`;
}

function activityRoute(activity: StockOverviewActivity): RouteLocationRaw {
  return activity.link.type === "goods_receipt"
    ? { name: "goods-receipts.show", params: { id: activity.link.id } }
    : { name: "po-suppliers.show", params: { id: activity.link.id } };
}
</script>
