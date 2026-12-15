<template>
  <div class="flex items-center gap-1 whitespace-nowrap max-md:flex-wrap" role="group" :aria-label="ariaLabel">
    <Badge v-for="segment in segments" :key="segment.key" :variant="segment.variant" size="sm"
      class="items-center gap-1" :title="segment.title">
      <Lucide :icon="segment.icon" class="w-3.5 h-3.5 shrink-0" />
      {{ segment.label }}
    </Badge>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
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

const stateVariants: Record<CustomerTabState, BadgeVariant> = {
  complete: "soft-success",
  empty: "soft-secondary",
  in_progress: "soft-warning",
  rejected: "soft-danger",
};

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
      variant: state ? stateVariants[state] : ("soft-secondary" as BadgeVariant),
      title: `${segment.name}: ${state ? stateLabels[state] : "Belum diketahui"}`,
    };
  }),
);

const ariaLabel = computed(() => segments.value.map((segment) => segment.title).join(", "));
</script>
