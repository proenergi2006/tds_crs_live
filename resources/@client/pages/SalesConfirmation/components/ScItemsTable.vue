<template>
  <div class="min-[500px]:hidden">
    <div v-if="!rows.length" class="p-6 border border-line rounded-md text-body text-center">Belum ada item.</div>
    <ul v-else class="border border-line rounded-md divide-y divide-line overflow-hidden">
      <template v-for="row in rows" :key="row.key">
        <li v-if="row.state === 'untaken'" class="bg-subtle/60 p-3">
          <div class="flex justify-between items-start gap-2">
            <div class="min-w-0">
              <div class="text-body-strong !text-ink-tertiary line-through break-words">{{ row.name }}</div>
              <div v-if="untakenMobileSummary(row)" class="text-caption break-words">
                {{ untakenMobileSummary(row) }}
              </div>
            </div>
            <Badge variant="soft-secondary" size="sm" class="shrink-0 whitespace-nowrap">Tidak diambil</Badge>
          </div>
        </li>

        <li v-else class="flex flex-col gap-2 bg-surface p-3">
          <div class="flex justify-between items-start gap-2">
            <div class="min-w-0">
              <div class="text-body-strong break-words">{{ row.name }}</div>
              <div v-if="activeMobileMeta(row)" class="text-caption break-words">{{ activeMobileMeta(row) }}</div>
            </div>
            <Badge :variant="statusBadgeVariant(row.state)" size="sm" class="shrink-0 whitespace-nowrap">
              {{ statusBadgeLabel(row.state) }}
            </Badge>
          </div>

          <dl class="gap-2 grid grid-cols-2 pt-1">
            <div class="min-w-0">
              <dt class="text-overline">Quotation</dt>
              <dd v-if="row.quotation" class="min-w-0">
                <div class="num-sm">{{ formatVolume(row.quotation.quantity) }}</div>
                <div class="num-micro text-ink-tertiary">{{ formatCurrency(row.quotation.final_total) }}</div>
              </dd>
              <dd v-else class="text-caption">—</dd>
            </div>

            <div class="min-w-0">
              <dt class="text-overline">PO Customer</dt>
              <dd v-if="row.po" class="min-w-0">
                <div class="num-sm">{{ formatVolume(row.po.volume) }}</div>
                <div class="num-micro text-ink-tertiary">{{ formatCurrency(row.po.line_total) }}</div>
              </dd>
              <dd v-else class="text-caption">—</dd>
            </div>
          </dl>
        </li>
      </template>
    </ul>
  </div>

  <div class="hidden min-[500px]:block">
    <SimpleTable>
      <template #head>
        <tr>
          <th class="text-left">Produk · harga / {{ VOLUME_UNIT }}</th>
          <th class="w-[22%] text-right">Quotation</th>
          <th class="w-[22%] text-right">PO Customer</th>
          <th class="w-[16%] text-left">Status</th>
        </tr>
      </template>

      <tr
        v-for="row in rows"
        :key="row.key"
        class="align-top"
        :class="row.state === 'untaken' ? 'opacity-65 bg-subtle/50' : ''"
      >
        <td>
          <div class="text-body-strong break-words" :class="row.state === 'untaken' ? 'line-through' : ''">
            {{ row.name }}
          </div>
          <div v-if="desktopMeta(row)" class="text-caption break-words">{{ desktopMeta(row) }}</div>
          <div v-if="desktopPrice(row)" class="text-caption break-words">{{ desktopPrice(row) }}</div>
        </td>

        <td class="text-right">
          <template v-if="row.quotation">
            <div class="num-sm whitespace-nowrap">{{ formatVolume(row.quotation.quantity) }}</div>
            <div class="num-micro text-ink-tertiary whitespace-nowrap">
              {{ formatCurrency(row.quotation.final_total) }}
            </div>
          </template>
          <span v-else class="text-caption">—</span>
        </td>

        <td class="text-right">
          <template v-if="row.po">
            <div class="num-sm whitespace-nowrap">{{ formatVolume(row.po.volume) }}</div>
            <div class="num-micro text-ink-tertiary whitespace-nowrap">{{ formatCurrency(row.po.line_total) }}</div>
          </template>
          <span v-else class="text-caption">—</span>
        </td>

        <td>
          <Badge :variant="statusBadgeVariant(row.state)" size="sm" class="whitespace-nowrap">
            {{ statusBadgeLabel(row.state) }}
          </Badge>
        </td>
      </tr>

      <tr v-if="!rows.length">
        <td colspan="4" class="py-6 text-body text-center">Belum ada item.</td>
      </tr>
    </SimpleTable>
  </div>
</template>

<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import { formatCurrency, formatVolume, VOLUME_UNIT } from "@/utils/format";

import type { ItemRow, ItemRowState } from "../comparison";
import { joinMeta } from "../itemMeta";

defineProps<{ rows: ItemRow[] }>();

const STATE_BADGE_MAP: Record<ItemRowState, { label: string; variant: BadgeVariant }> = {
  full: { label: "Sesuai", variant: "soft-success" },
  partial: { label: "Sebagian", variant: "soft-warning" },
  untaken: { label: "Tidak diambil", variant: "soft-secondary" },
};

function statusBadgeLabel(state: ItemRowState): string {
  return STATE_BADGE_MAP[state].label;
}

function statusBadgeVariant(state: ItemRowState): BadgeVariant {
  return STATE_BADGE_MAP[state].variant;
}

function desktopMeta(row: ItemRow): string {
  if (row.po) {
    return joinMeta(row.po.product?.size ?? row.quotation?.ukuran, row.po.source_branch?.name ?? row.quotation?.satuan);
  }
  return joinMeta(row.quotation?.ukuran, row.quotation?.satuan);
}

function desktopPrice(row: ItemRow): string {
  const source = row.po ?? row.quotation;
  if (!source) return "";
  return priceText(source.final_price, source.unit_price, source.transport_price);
}

function activeMobileMeta(row: ItemRow): string {
  const source = row.po ?? row.quotation;
  const price = source ? `${formatCurrency(source.final_price)}/${VOLUME_UNIT}` : "";
  return joinMeta(desktopMeta(row), price);
}

function untakenMobileSummary(row: ItemRow): string {
  const q = row.quotation;
  if (!q) return "";
  return joinMeta(
    q.ukuran,
    `${formatCurrency(q.final_price)}/${VOLUME_UNIT}`,
    `Quotation: ${formatVolume(q.quantity)}`,
  );
}

function priceText(final: number, material: number, transport: number): string {
  const split =
    Number(transport) > 0
      ? `material ${formatCurrency(material)} + transport ${formatCurrency(transport)}`
      : "material saja (loco)";

  return `${formatCurrency(final)}/${VOLUME_UNIT} · ${split}`;
}
</script>
