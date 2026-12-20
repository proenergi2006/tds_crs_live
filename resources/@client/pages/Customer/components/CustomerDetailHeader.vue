<template>
  <header class="flex flex-wrap justify-between items-start gap-x-4 gap-y-3">
    <div class="flex flex-col flex-1 gap-1 min-w-0">
      <div
        v-if="$slots['phone-actions']"
        class="print-hide flex justify-end md:hidden max-md:[&_button]:!min-h-11 max-md:[&_button]:!min-w-11"
      >
        <slot name="phone-actions" />
      </div>

      <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
        <h1 class="break-words text-screen-title !text-ink">
          {{ customer.company_name || "-" }}
        </h1>
        <CustomerVerificationBadge
          :status="verification?.status"
          :needs-reverification="!!customer.needs_reverification"
        />
      </div>

      <p v-if="customer.parent_company" class="mt-1 text-body-lg !text-ink-secondary break-words">
        Bagian dari: {{ customer.parent_company }}
      </p>

      <div v-if="metaParts.length" class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-caption">
        <template v-for="(item, index) in metaParts" :key="item.key">
          <span v-if="index > 0" aria-hidden="true">·</span>
          <span :class="item.mono ? 'font-mono text-ink-secondary' : ''">{{ item.text }}</span>
        </template>
      </div>
    </div>

    <div v-if="$slots.actions" class="print-hide flex flex-wrap items-center gap-2 max-md:hidden shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed } from "vue";

import type { CustomerLatestVerification } from "@/types";

import CustomerVerificationBadge from "./CustomerVerificationBadge.vue";

const props = defineProps<{ customer: any }>();

const verification = computed<CustomerLatestVerification | null>(() => props.customer?.latest_verification ?? null);

const metaParts = computed(() => {
  const parts: { key: string; text: string; mono?: boolean }[] = [];
  if (props.customer?.customer_code) {
    parts.push({ key: "code", text: props.customer.customer_code, mono: true });
  }
  if (props.customer?.cabang?.nama_cabang) {
    parts.push({ key: "branch", text: props.customer.cabang.nama_cabang });
  }
  if (props.customer?.user?.name) {
    parts.push({ key: "owner", text: `Marketing: ${props.customer.user.name}` });
  }

  return parts;
});
</script>
