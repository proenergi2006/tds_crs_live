<template>
  <template v-if="isApproved">
    <div class="whitespace-nowrap text-body">
      Total: {{ formatVolume(progress.ordered - progress.closed) }}
    </div>
    <div class="flex items-center gap-1" :title="caption">
      <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
        <div class="bg-primary rounded-full h-full" :style="{ width: `${percent}%` }"></div>
      </div>
      <span class="w-9 tabular-nums text-caption text-slate-600 text-right">{{ percent }}%</span>
    </div>
  </template>
  <template v-else>
    <div class="whitespace-nowrap text-body">
      Total: {{ formatVolume(row.total_volume) }}
    </div>
  </template>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { formatVolume } from "@/utils/format";
import type { PoCustomerIndexRow } from "@/types";

const props = defineProps<{
  row: Pick<
    PoCustomerIndexRow,
    "display_status" | "status_flag" | "total_volume" | "items_count" | "delivery_progress"
  >;
}>();

const isApproved = computed(() => props.row.display_status === "approved");

const progress = computed(() => props.row.delivery_progress);

const percent = computed(() => {
  const target = progress.value.ordered - progress.value.closed;
  if (target <= 0) return 100;
  return Math.min(100, Math.round((progress.value.planned / target) * 100));
});

const caption = computed(() => {
  const closed = props.row.status_flag === "closed";
  if (progress.value.planned === 0) return closed ? "Ditutup" : "Belum direncanakan";
  if (progress.value.remaining_to_plan > 0) {
    const remaining = `Sisa ${formatVolume(progress.value.remaining_to_plan)}`;
    return closed ? `Ditutup · ${remaining}` : remaining;
  }
  return closed ? "Ditutup" : "Terencana penuh";
});
</script>
