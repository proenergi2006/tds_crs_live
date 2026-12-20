<template>
  <CardSection flush :class="CARD_BORDER[next.tone]">
    <div class="flex flex-col gap-2 px-4 py-3.5">
      <h3 class="text-screen-title" :class="po.number ? 'font-mono' : ''">{{ po.number ?? "Draft PO Transporter" }}</h3>

      <div class="flex flex-wrap gap-x-6 gap-y-1 text-body !text-ink-secondary">
        <span class="inline-flex items-center gap-1.5">
          <Lucide icon="Truck" class="w-4 h-4" />
          {{ po.transporter.name ?? "-" }} · {{ transportTypeLabel(po.transport_type) }}
        </span>
        <span class="inline-flex items-center gap-1.5">
          <Lucide icon="CalendarDays" class="w-4 h-4" />
          {{ plannedDateText }}
        </span>
        <span v-if="issuedText" class="inline-flex items-center gap-1.5">
          <Lucide icon="FileCheck" class="w-4 h-4" />
          {{ issuedText }}
        </span>
      </div>
    </div>

    <div class="border-line border-t [container-type:inline-size]" aria-live="polite">
      <div class="gap-y-4 grid grid-cols-1 px-4 py-3.5 [@container(min-width:900px)]:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] [@container(min-width:900px)]:gap-x-5">
        <Stepper :steps="steps" direction="horizontal" size="sm" class="[@container(max-width:899px)]:max-w-lg [&_p]:leading-tight [&_p+p]:!mt-0" />

        <div class="flex flex-wrap justify-end items-center gap-3 pt-4 [@container(min-width:900px)]:pt-0 pl-0 [@container(min-width:900px)]:pl-5 border-line border-t [@container(min-width:900px)]:border-t-0 [@container(min-width:900px)]:border-l min-w-0">
          <div class="min-w-0">
            <p class="text-body-strong" :class="TITLE_COLOR[next.tone]">{{ next.title }}</p>
            <p v-if="next.description" class="text-caption whitespace-pre-line">{{ next.description }}</p>
          </div>

          <div v-if="$slots.default" class="flex flex-wrap items-center gap-2 shrink-0">
            <slot />
          </div>
        </div>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDate, formatDateTime } from "@/utils/format";
import type { PoTransporterDetail, PoTransporterNextStep, PoTransporterNextStepTone } from "@/types";

import { transportTypeLabel } from "../transportType";

const props = defineProps<{
  po: PoTransporterDetail;
  steps: StepItem[];
  next: PoTransporterNextStep;
}>();

const CARD_BORDER: Record<PoTransporterNextStepTone, string> = {
  normal: "",
  warn: "!border-warning-border",
  danger: "!border-danger-border",
};

const TITLE_COLOR: Record<PoTransporterNextStepTone, string> = {
  normal: "",
  warn: "!text-warning-text",
  danger: "!text-danger-text",
};

const plannedDateText = computed(() =>
  props.po.delivery_plan.planned_date ? `Kirim ${formatDate(props.po.delivery_plan.planned_date)}` : "Belum dijadwalkan",
);

const issuedText = computed(() => {
  const { issuer, issued_at: issuedAt } = props.po;

  return issuer && issuedAt ? `Diterbitkan ${issuer.name} · ${formatDateTime(issuedAt)}` : "";
});
</script>
