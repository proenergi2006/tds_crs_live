<template>
  <Badge :variant="display.variant" :size="size" class="whitespace-nowrap">{{ display.label }}</Badge>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeSize } from "@/components/SystemDesign/Data/badge";
import type { CustomerVerificationState } from "@/types";

import {
  customerVerificationBadgeLabel,
  customerVerificationBadgeVariant,
  resolveCustomerVerificationBadgeKey,
  type CustomerVerificationBadgeKey,
} from "../status";

const props = withDefaults(
  defineProps<{
    badge?: CustomerVerificationBadgeKey | string | null;
    status?: CustomerVerificationState | null | undefined;
    needsReverification?: boolean;
    size?: BadgeSize;
  }>(),
  { badge: null, status: undefined, needsReverification: false, size: "md" },
);

const display = computed(() => {
  const key = props.badge || resolveCustomerVerificationBadgeKey(props.status, props.needsReverification);

  return { label: customerVerificationBadgeLabel(key), variant: customerVerificationBadgeVariant(key) };
});
</script>
