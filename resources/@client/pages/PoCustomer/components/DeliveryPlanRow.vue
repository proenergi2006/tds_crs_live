<template>
  <div :id="rowId">
    <div
      class="gap-x-4 gap-y-2 grid grid-cols-[76px_minmax(0,1fr)] md:grid-cols-[76px_minmax(0,1fr)_auto] px-4 py-3.5"
      :class="[focused ? 'bg-primary/[0.04]' : 'hover:bg-subtle', isClosed ? 'opacity-70' : '']"
    >
      <DateBlock :date="plan.planned_date" size="md" />

      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-body-strong font-mono truncate" :title="locationLine || undefined">{{ plan.number }}</span>
          <Badge v-if="lateDays !== null" variant="soft-danger" class="shrink-0">Terlambat {{ lateDays }} hari</Badge>
          <Badge v-if="plan.status === 'returned'" variant="soft-secondary" class="shrink-0">Dikembalikan</Badge>
        </div>
        <p
          class="inline-flex items-center gap-1.5 mt-0.5 max-w-full text-caption"
          :title="plan.lcr?.address || undefined"
        >
          <Lucide icon="MapPin" class="w-3.5 h-3.5 shrink-0" />
          <span class="truncate">{{ plan.lcr?.site_name || "Lokasi kirim belum diisi" }}</span>
        </p>
        <p class="mt-0.5 text-body">
          <span class="text-ink-tertiary">Progres: </span>
          <template v-for="(part, index) in statusParts" :key="index">
            <strong v-if="part.who" :class="part.who === 'logistics' ? 'text-warning-text' : 'text-info-text'">{{
              part.text
            }}</strong>
            <template v-else>{{ part.text }}</template>
          </template>
        </p>
        <p v-if="rejectionLine" class="flex items-start gap-1.5 mt-0.5 text-caption !text-danger-text">
          <Lucide icon="AlertCircle" class="mt-0.5 w-3.5 h-3.5 shrink-0" />
          <span class="break-words">{{ rejectionLine }}</span>
        </p>
        <p
          v-for="(entry, index) in plan.volume_returns"
          :key="index"
          class="flex items-start gap-1.5 mt-0.5 text-caption !text-warning-text"
          :title="entry.notes || undefined"
        >
          <Lucide icon="AlertCircle" class="mt-0.5 w-3.5 h-3.5 shrink-0" />
          <span class="break-words">{{ buildVolumeReturnLine(entry) }}</span>
        </p>
      </div>

      <div
        class="flex md:flex-col justify-between md:justify-start items-center md:items-end gap-3 md:gap-1 col-span-2 md:col-span-1"
      >
        <div class="md:text-right">
          <div class="!text-primary-text whitespace-nowrap num-md">{{ formatVolume(plan.total_volume) }}</div>
          <div v-if="requestedVolume !== null" class="whitespace-nowrap text-caption">
            dari {{ formatVolume(requestedVolume) }}
          </div>
        </div>
        <div class="inline-flex items-center gap-2">
          <Button
            v-for="action in visibleActions"
            :key="action.key"
            type="button"
            :variant="action.danger ? 'soft-danger' : 'soft-secondary'"
            class="!shadow-none !p-0 !w-8 !h-8 max-md:!w-11 max-md:!h-11"
            :title="action.label"
            :aria-label="action.label"
            :disabled="action.disabled"
            @click="action.onClick?.()"
          >
            <Lucide :icon="action.icon" class="w-4 h-4" />
          </Button>
        </div>
      </div>
    </div>

    <div v-if="lockedMessage" class="flex items-start gap-2 bg-subtle px-4 py-2.5 border-line border-t text-body">
      <Lucide icon="Info" class="mt-0.5 w-4 h-4 shrink-0" />
      <span>{{ lockedMessage }}</span>
    </div>

    <div
      v-if="plan.notes"
      class="bg-warning-subtle px-4 py-2.5 border-warning-border border-t !text-warning-text text-body break-words whitespace-pre-line"
    >
      Catatan: {{ plan.notes }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DateBlock from "@/components/SystemDesign/Data/DateBlock.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import { formatVolume } from "@/utils/format";
import type { PoCustomerDeliveryPlan } from "@/types";

import {
  buildAllocationRejectionLine,
  buildPlanStatusParts,
  buildVolumeReturnLine,
  requestedPlanVolume,
} from "../progress";

const props = defineProps<{
  rowId: string;
  plan: PoCustomerDeliveryPlan;
  focused: boolean;
  lockedMessage: string | null;
  saving: boolean;
  lateDays: number | null;
}>();

const emit = defineEmits<{ (e: "edit"): void; (e: "remove"): void }>();

const rowActions = computed<RowAction[]>(() => [
  {
    key: "edit",
    label: "Ubah",
    icon: "Edit",
    onClick: () => emit("edit"),
    visible: props.plan.abilities.update,
    disabled: props.saving,
  },
  {
    key: "delete",
    label: "Hapus",
    icon: "Trash2",
    danger: true,
    onClick: () => emit("remove"),
    visible: props.plan.abilities.delete,
    disabled: props.saving,
  },
]);

const visibleActions = computed(() => rowActions.value.filter((action) => action.visible !== false));

const locationLine = computed(() => {
  const products = props.plan.items
    .map((item) => item.product?.name)
    .filter(Boolean)
    .join(" · ");

  return [props.plan.lcr?.site_name, products].filter(Boolean).join(" · ");
});

const statusParts = computed(() => buildPlanStatusParts(props.plan));
const requestedVolume = computed(() => requestedPlanVolume(props.plan));
const rejectionLine = computed(() => buildAllocationRejectionLine(props.plan));
const isClosed = computed(() => props.plan.status === "completed" || props.plan.status === "returned");
</script>
