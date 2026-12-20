<template>
  <div class="min-w-0">
    <div class="whitespace-normal break-words text-body-strong" :title="customerName">{{ customerName }}</div>

    <div class="flex items-start gap-1.5 mt-1 text-caption text-ink-secondary">
      <span class="flex h-[1lh] shrink-0 items-center">
        <Lucide icon="MapPin" class="size-icon-xs text-ink-tertiary" aria-hidden="true" />
      </span>
      <span v-if="trimmedLocation" class="whitespace-normal break-words">{{ trimmedLocation }}</span>
      <span v-else class="whitespace-normal break-words text-ink-tertiary italic">Titik serah terima belum diisi</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import type { QuotationIndexRow } from "@/types";

const props = defineProps<{ row: Pick<QuotationIndexRow, "customer" | "keterangan"> }>();

const customerName = computed(() => props.row.customer?.company_name?.trim() || "-");
const trimmedLocation = computed(() => props.row.keterangan?.trim() || "");
</script>
