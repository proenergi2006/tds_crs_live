<template>
  <CardSection title="Pipeline penawaran" flush>
    <template #meta>
      <Badge variant="soft-dark" size="sm">Milik Anda</Badge>
    </template>

    <template #action>
      <RouterLink
        :to="{ name: 'quotations.index' }"
        class="inline-flex items-center gap-1 text-caption font-semibold text-primary-text hover:underline underline-offset-2 max-md:min-h-11"
      >
        Lihat semua
        <Lucide icon="ArrowRight" class="h-3.5 w-3.5" aria-hidden="true" />
      </RouterLink>
    </template>

    <div class="hidden min-[500px]:block">
      <div class="grid grid-cols-4">
        <div class="min-w-0 border-r border-line p-4 pb-3">
          <div class="text-overline truncate">Total penawaran</div>
          <div class="num-display mt-1">{{ formatNumber(quotations.total) }}</div>
          <div class="text-caption mt-1">{{ formatNumber(quotations.unapproved) }} belum disetujui</div>
          <div class="text-caption">
            {{ formatNumber(quotations.my_draft_active) }} draft &middot;
            {{ formatNumber(quotations.my_rejected) }} ditolak
          </div>
        </div>

        <div class="min-w-0 border-r border-line p-4 pb-3">
          <div class="text-overline truncate">Disetujui</div>
          <div class="num-display mt-1">{{ formatNumber(quotations.approved) }}</div>
          <div class="num-sm mt-1 !text-success-text">{{ approvedOfTotalPercent }}% dari Total</div>
          <div class="text-caption">Lolos verifikasi</div>
        </div>

        <div class="min-w-0 border-r border-line p-4 pb-3">
          <div class="text-overline truncate">Masuk jalur PO</div>
          <div class="num-display mt-1">{{ formatNumber(poPipelineCount) }}</div>
          <div class="num-sm mt-1">{{ pipelineOfApprovedPercent }}% dari Disetujui</div>
          <div class="text-caption break-words">
            <span class="font-semibold text-primary-text">{{ readyValueText }}</span> siap jadi PO
          </div>
        </div>

        <div class="min-w-0 p-4 pb-3">
          <div class="text-overline truncate">Jadi PO Customer</div>
          <div class="num-display mt-1 !text-primary-text">{{ formatNumber(quotations.converted_to_po_customer) }}</div>
          <div class="num-sm mt-1 !text-primary-text">{{ convertedOfPipelinePercent }}% dari Jalur PO</div>
          <div class="text-caption">{{ convertedOfApprovedPercent }}% dari Disetujui</div>
        </div>
      </div>

      <div class="relative grid h-28 grid-cols-4 border-t border-dashed border-line/60">
        <div class="h-full border-r border-line" aria-hidden="true"></div>
        <div class="h-full border-r border-line" aria-hidden="true"></div>
        <div class="h-full border-r border-line" aria-hidden="true"></div>
        <div class="h-full" aria-hidden="true"></div>

        <svg
          class="pointer-events-none absolute inset-0 block h-full w-full"
          viewBox="0 0 1000 120"
          preserveAspectRatio="none"
          role="img"
          :aria-label="pipelineAriaLabel"
        >
          <title>{{ pipelineAriaLabel }}</title>
          <defs>
            <linearGradient :id="fillGradientId" x1="0%" y1="0%" x2="100%" y2="0%">
              <stop offset="0%" stop-color="rgb(var(--color-primary))" stop-opacity="0.28" />
              <stop offset="35%" stop-color="rgb(var(--color-primary))" stop-opacity="0.48" />
              <stop offset="70%" stop-color="rgb(var(--color-primary))" stop-opacity="0.72" />
              <stop offset="100%" stop-color="rgb(var(--color-primary))" stop-opacity="0.92" />
            </linearGradient>
            <linearGradient :id="strokeGradientId" x1="0%" y1="0%" x2="100%" y2="0%">
              <stop offset="0%" stop-color="rgb(var(--c-primary-text))" stop-opacity="0.18" />
              <stop offset="100%" stop-color="rgb(var(--c-primary-text))" stop-opacity="0.45" />
            </linearGradient>
          </defs>
          <path :fill="`url(#${fillGradientId})`" :d="ribbonPaths.fill" />
          <path fill="none" :stroke="`url(#${strokeGradientId})`" stroke-width="1.5" :d="ribbonPaths.stroke" />
        </svg>
      </div>
    </div>

    <div class="relative min-[500px]:hidden">
      <div class="flex flex-col divide-y divide-line">
        <div v-for="stage in verticalStages" :key="stage.key" class="flex h-20 items-stretch">
          <div class="w-20 shrink-0 border-r border-dashed border-line/60" aria-hidden="true"></div>

          <div class="flex min-w-0 flex-1 flex-col justify-center px-3 py-1">
            <div class="text-overline break-words">{{ stage.title }}</div>
            <div class="mt-0.5 flex flex-wrap items-baseline gap-x-2">
              <span class="num-md" :class="stage.countClass">{{ formatNumber(stage.count) }}</span>
              <span v-if="stage.percentText" class="text-caption font-medium" :class="stage.percentClass">
                {{ stage.percentText }}
              </span>
            </div>
            <div class="text-caption mt-0.5 break-words">
              <span v-if="stage.highlightValue" class="font-semibold text-primary-text">{{
                stage.highlightValue
              }}</span>{{ stage.caption }}
            </div>
          </div>
        </div>
      </div>

      <svg
        class="pointer-events-none absolute inset-y-0 left-0 block h-full w-20"
        :viewBox="`0 0 ${VERTICAL_SVG_VIEWBOX_WIDTH} ${VERTICAL_SVG_VIEWBOX_HEIGHT}`"
        preserveAspectRatio="none"
        role="img"
        :aria-label="pipelineAriaLabel"
      >
        <title>{{ pipelineAriaLabel }}</title>
        <defs>
          <linearGradient :id="verticalFillGradientId" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="rgb(var(--color-primary))" stop-opacity="0.28" />
            <stop offset="35%" stop-color="rgb(var(--color-primary))" stop-opacity="0.48" />
            <stop offset="70%" stop-color="rgb(var(--color-primary))" stop-opacity="0.72" />
            <stop offset="100%" stop-color="rgb(var(--color-primary))" stop-opacity="0.92" />
          </linearGradient>
          <linearGradient :id="verticalStrokeGradientId" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="rgb(var(--c-primary-text))" stop-opacity="0.18" />
            <stop offset="100%" stop-color="rgb(var(--c-primary-text))" stop-opacity="0.45" />
          </linearGradient>
        </defs>
        <path :fill="`url(#${verticalFillGradientId})`" :d="verticalRibbonPaths.fill" />
        <path
          fill="none"
          :stroke="`url(#${verticalStrokeGradientId})`"
          stroke-width="1.5"
          vector-effect="non-scaling-stroke"
          :d="verticalRibbonPaths.stroke"
        />
      </svg>
    </div>

    <template #footer>
      <span v-if="quotations.ready_for_po_customer > 0" class="text-caption">
        {{ formatNumber(quotations.ready_for_po_customer) }} penawaran siap jadi PO bernilai
        <span class="num-sm font-semibold text-ink">{{ readyValueText }}</span>
        <template v-if="quotations.expiring_soon > 0">
          &middot;
          <span class="text-danger-text">
            {{ formatNumber(quotations.expiring_soon) }} kedaluwarsa &le; {{ quotations.expiring_soon_days }} hari
          </span>
        </template>
      </span>
      <span v-else class="text-caption">Belum ada penawaran yang siap dijadikan PO Customer.</span>
    </template>
  </CardSection>
</template>

<script setup lang="ts">
import { computed, useId } from "vue";
import { RouterLink } from "vue-router";

import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatCurrency, formatNumber } from "@/utils/format";
import type { MarketingQuotationSummary } from "@/types";

const props = defineProps<{ quotations: MarketingQuotationSummary }>();

const gradientUid = useId();

const SVG_MID_Y = 60;
const SVG_MAX_HALF_HEIGHT = 50;
const SVG_MIN_NONZERO_HALF_HEIGHT = 4;
const SVG_EMPTY_HALF_HEIGHT = 2;

const HORIZONTAL_SVG_STAGE_WIDTH = 250;

const VERTICAL_SVG_VIEWBOX_WIDTH = 120;
const VERTICAL_SVG_VIEWBOX_HEIGHT = 320;
const VERTICAL_SVG_MID_X = 60;
const VERTICAL_SVG_STAGE_HEIGHT = 80;

const RIBBON_CURVE_CONTROL_RATIO = 0.36;

const fillGradientId = `pipeline-fill-${gradientUid}`;
const strokeGradientId = `pipeline-stroke-${gradientUid}`;
const verticalFillGradientId = `pipeline-vertical-fill-${gradientUid}`;
const verticalStrokeGradientId = `pipeline-vertical-stroke-${gradientUid}`;

const poPipelineCount = computed(
  () => props.quotations.converted_to_po_customer + props.quotations.ready_for_po_customer,
);

const approvedOfTotalPercent = computed(() => percentOf(props.quotations.approved, props.quotations.total));
const pipelineOfApprovedPercent = computed(() => percentOf(poPipelineCount.value, props.quotations.approved));
const convertedOfPipelinePercent = computed(() =>
  percentOf(props.quotations.converted_to_po_customer, poPipelineCount.value),
);
const convertedOfApprovedPercent = computed(() =>
  percentOf(props.quotations.converted_to_po_customer, props.quotations.approved),
);

const readyValueText = computed(() => formatCurrency(props.quotations.ready_value, { empty: "Rp 0" }));

const stageHalfHeights = computed(() => {
  const counts = [
    props.quotations.total,
    props.quotations.approved,
    poPipelineCount.value,
    props.quotations.converted_to_po_customer,
  ];
  const total = props.quotations.total;

  return counts.map((count) => {
    if (total <= 0 || count <= 0) return SVG_EMPTY_HALF_HEIGHT;
    const ratio = Math.min(Math.max(count / total, 0), 1);
    return Math.max(SVG_MIN_NONZERO_HALF_HEIGHT, Number((ratio * SVG_MAX_HALF_HEIGHT).toFixed(2)));
  });
});

const ribbonPaths = computed(() =>
  buildRibbonPaths(stageHalfHeights.value, SVG_MID_Y, HORIZONTAL_SVG_STAGE_WIDTH, false),
);

const verticalRibbonPaths = computed(() =>
  buildRibbonPaths(stageHalfHeights.value, VERTICAL_SVG_MID_X, VERTICAL_SVG_STAGE_HEIGHT, true),
);

const pipelineAriaLabel = computed(() => {
  const q = props.quotations;
  return [
    `Pita pipeline penawaran:`,
    `Total ${formatNumber(q.total)},`,
    `Disetujui ${formatNumber(q.approved)} (${approvedOfTotalPercent.value}%),`,
    `Masuk jalur PO ${formatNumber(poPipelineCount.value)} (${readyValueText.value} siap jadi PO),`,
    `Jadi PO Customer ${formatNumber(q.converted_to_po_customer)} (${convertedOfPipelinePercent.value}% dari jalur PO).`,
  ].join(" ");
});

const verticalStages = computed(() => {
  const q = props.quotations;
  return [
    {
      key: "total",
      title: "Total penawaran",
      count: q.total,
      countClass: "",
      percentText: "",
      percentClass: "",
      highlightValue: "",
      caption: `${formatNumber(q.unapproved)} belum disetujui (${formatNumber(q.my_draft_active)} draft · ${formatNumber(q.my_rejected)} ditolak)`,
    },
    {
      key: "approved",
      title: "Disetujui",
      count: q.approved,
      countClass: "",
      percentText: `${approvedOfTotalPercent.value}% dari Total`,
      percentClass: "!text-success-text",
      highlightValue: "",
      caption: "Lolos verifikasi",
    },
    {
      key: "po-pipeline",
      title: "Masuk jalur PO",
      count: poPipelineCount.value,
      countClass: "",
      percentText: `${pipelineOfApprovedPercent.value}% dari Disetujui`,
      percentClass: "!text-ink-secondary",
      highlightValue: readyValueText.value,
      caption: " siap jadi PO",
    },
    {
      key: "converted",
      title: "Jadi PO Customer",
      count: q.converted_to_po_customer,
      countClass: "!text-primary-text",
      percentText: `${convertedOfPipelinePercent.value}% dari Jalur PO`,
      percentClass: "!text-primary-text",
      highlightValue: "",
      caption: `Konversi ${convertedOfApprovedPercent.value}% dari Disetujui`,
    },
  ];
});

function buildRibbonPaths(halfExtents: number[], mid: number, stageLength: number, vertical: boolean) {
  const near = halfExtents.map((h) => Number((mid - h).toFixed(2)));
  const far = halfExtents.map((h) => Number((mid + h).toFixed(2)));
  const centers = [0, 1, 2, 3].map((index) => (index + 0.5) * stageLength);
  const totalLength = stageLength * 4;
  const controlOffset = Number((stageLength * RIBBON_CURVE_CONTROL_RATIO).toFixed(2));
  const point = (flow: number, cross: number) => (vertical ? `${cross},${flow}` : `${flow},${cross}`);

  const forwardCurve = (edges: number[]) =>
    `M ${point(0, edges[0])} L ${point(centers[0], edges[0])} ` +
    `C ${point(centers[0] + controlOffset, edges[0])} ${point(centers[1] - controlOffset, edges[1])} ${point(centers[1], edges[1])} ` +
    `C ${point(centers[1] + controlOffset, edges[1])} ${point(centers[2] - controlOffset, edges[2])} ${point(centers[2], edges[2])} ` +
    `C ${point(centers[2] + controlOffset, edges[2])} ${point(centers[3] - controlOffset, edges[3])} ${point(centers[3], edges[3])} L ${point(totalLength, edges[3])}`;

  const nearCurve = forwardCurve(near);
  const farCurveForward = forwardCurve(far);
  const farCurveReverse =
    `L ${point(totalLength, far[3])} L ${point(centers[3], far[3])} ` +
    `C ${point(centers[3] - controlOffset, far[3])} ${point(centers[2] + controlOffset, far[2])} ${point(centers[2], far[2])} ` +
    `C ${point(centers[2] - controlOffset, far[2])} ${point(centers[1] + controlOffset, far[1])} ${point(centers[1], far[1])} ` +
    `C ${point(centers[1] - controlOffset, far[1])} ${point(centers[0] + controlOffset, far[0])} ${point(centers[0], far[0])} L ${point(0, far[0])} Z`;

  return { fill: `${nearCurve} ${farCurveReverse}`, stroke: `${nearCurve} ${farCurveForward}` };
}

function percentOf(part: number, whole: number): number {
  if (whole <= 0 || part <= 0) return 0;
  return Math.min(Math.round((part / whole) * 100), 100);
}
</script>
