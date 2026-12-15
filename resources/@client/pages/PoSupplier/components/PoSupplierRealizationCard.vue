<template>
  <CardSection title="Realisasi">
    <template #meta>
      <span class="num-sm">{{ summary }}</span>
      <span class="ml-1 text-caption">diterima</span>
    </template>

    <template #action>
      <Badge :variant="realizationBadgeVariant(realization.status)">{{ realization.status_label }}</Badge>
    </template>

    <SimpleTable min-width="560px">
      <template #head>
        <tr>
          <th class="text-left">Produk</th>
          <th class="w-1/3 text-left">Progres</th>
          <th class="text-right">Diterima / Dipesan</th>
          <th class="text-right">Sisa</th>
          <th class="text-center">Aksi</th>
        </tr>
      </template>

      <tr v-for="item in items" :key="item.id">
        <td class="text-body-strong">{{ productLabel(item) }}</td>
        <td>
          <StackedBar size="md" :total="item.realization.ordered" :segments="segments(item)" />
        </td>
        <td class="num-sm text-right whitespace-nowrap">
          {{ volumeLabel(item.realization.received) }} / {{ volumeLabel(item.realization.ordered) }}
        </td>
        <td class="num-sm text-right whitespace-nowrap">
          <template v-if="item.realization.remaining > 0">sisa {{ volumeLabel(item.realization.remaining) }}</template>
          <template v-else>selesai</template>
        </td>
        <td class="text-center">
          <Button
            v-if="item.can_close"
            type="button"
            size="sm"
            variant="outline-secondary"
            @click="emit('close-item', item)"
          >
            Tutup sisa
          </Button>
        </td>
      </tr>

      <tr v-if="!items.length">
        <td colspan="5" class="!py-6 text-body text-center">Belum ada item.</td>
      </tr>
    </SimpleTable>

    <div class="flex flex-wrap gap-x-4 gap-y-1 mt-3 pt-3 border-line border-t border-dashed text-caption">
      <span class="inline-flex items-center gap-1.5"><i class="bg-success rounded-sm w-2.5 h-2"></i>Diterima</span>
      <span v-if="hasClosedVolume" class="inline-flex items-center gap-1.5"
        ><i class="bg-ink-tertiary rounded-sm w-2.5 h-2"></i>Ditutup</span
      >
      <span class="inline-flex items-center gap-1.5"
        ><i class="bg-muted border border-line rounded-sm w-2.5 h-2"></i>Sisa</span
      >
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import StackedBar from "@/components/SystemDesign/Data/StackedBar.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDateTime, formatNumber, VOLUME_UNIT } from "@/utils/format";
import type { PoSupplierItem, PoSupplierRealization, ProgressBarSegment } from "@/types";
import { realizationBadgeVariant } from "../status";

const props = defineProps<{ items: PoSupplierItem[]; realization: PoSupplierRealization }>();

const emit = defineEmits<{ (e: "close-item", item: PoSupplierItem): void }>();

const hasClosedVolume = computed<boolean>(() => props.items.some((item) => item.realization.closed > 0));

const summary = computed<string>(
  () => `${formatNumber(props.realization.received)} / ${formatNumber(props.realization.ordered)} ${VOLUME_UNIT}`,
);

function segments(item: PoSupplierItem): ProgressBarSegment[] {
  const result: ProgressBarSegment[] = [
    {
      id: "received",
      value: item.realization.received,
      class: "bg-success",
      title: `Diterima ${volumeLabel(item.realization.received)}`,
    },
  ];

  if (item.realization.closed > 0) {
    result.push({ id: "closed", value: item.realization.closed, class: "bg-ink-tertiary", title: closedTooltip(item) });
  }

  return result;
}

function closedTooltip(item: PoSupplierItem): string {
  return ["Ditutup", item.closer?.name, item.closed_at ? formatDateTime(item.closed_at) : null, item.close_reason]
    .filter(Boolean)
    .join(" · ");
}

function productLabel(item: PoSupplierItem): string {
  return [item.product?.name, item.product?.size].filter(Boolean).join(" ") || "-";
}

function volumeLabel(value: number): string {
  return `${formatNumber(value)} ${VOLUME_UNIT}`;
}
</script>
