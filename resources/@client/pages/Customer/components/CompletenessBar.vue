<template>
  <div class="flex items-center gap-1 whitespace-nowrap" role="group" :aria-label="ariaLabel">
    <span v-for="segment in segments" :key="segment.key"
      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-caption" :class="segment.pillClass"
      :title="segment.title">
      <Lucide :icon="segment.icon" class="w-3.5 h-3.5 shrink-0" />
      {{ segment.label }}
    </span>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import type { Icon } from "@/components/Base/Lucide/Lucide.vue";
import type { CustomerTabState, CustomerTabStatus } from "@/types";

const props = defineProps<{
  status?: CustomerTabStatus | null;
}>();

const stateLabels: Record<CustomerTabState, string> = {
  complete: "Lengkap",
  empty: "Belum lengkap",
  in_progress: "Dalam proses",
  rejected: "Ditolak",
};

const stateIcons: Record<CustomerTabState, Icon> = {
  complete: "CheckCircle",
  empty: "Circle",
  in_progress: "Clock",
  rejected: "XCircle",
};

const statePills: Record<CustomerTabState, string> = {
  complete: "bg-emerald-50 text-emerald-700",
  empty: "bg-slate-100 text-slate-500",
  in_progress: "bg-amber-50 text-amber-700",
  rejected: "bg-red-50 text-red-700",
};

const unknownPill = "bg-slate-50 text-slate-500";

const segmentDefinitions: { key: keyof CustomerTabStatus; label: string; name: string }[] = [
  { key: "data_customer", label: "Data", name: "Data Customer" },
  { key: "review", label: "Review", name: "Sales Review" },
  { key: "credit", label: "Kredit", name: "Credit Application / TOP" },
  { key: "lcr", label: "LCR", name: "LCR" },
];

const segments = computed(() =>
  segmentDefinitions.map((segment) => {
    const raw = props.status?.[segment.key];
    const state = raw && raw in stateLabels ? raw : null;

    return {
      key: segment.key,
      label: segment.label,
      icon: state ? stateIcons[state] : ("Circle" as Icon),
      pillClass: state ? statePills[state] : unknownPill,
      title: `${segment.name}: ${state ? stateLabels[state] : "Belum diketahui"}`,
    };
  }),
);

const ariaLabel = computed(() => segments.value.map((segment) => segment.title).join(", "));
</script>
