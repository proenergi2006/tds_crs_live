<template>
  <div class="space-y-4">
    <section
      v-if="showHeader"
      aria-label="Delivery Plan"
      class="bg-surface shadow-sm border border-line rounded-xl overflow-hidden"
    >
      <div class="flex flex-wrap items-stretch gap-5 px-5 py-4 border-line border-b">
        <DateBlock :date="header.planned_date" placeholder="Belum dijadwalkan" />

        <div class="flex flex-col flex-1 justify-center gap-1.5 min-w-0 basis-[360px]">
          <div class="flex flex-wrap items-baseline gap-2.5">
            <span class="text-caption">No. SO</span>
            <h2 class="text-card-title font-mono">{{ header.number }}</h2>
          </div>
          <div class="text-body-strong">{{ header.customer?.company_name || "-" }}</div>
          <div class="flex flex-wrap gap-x-3.5 gap-y-1.5 text-caption">
            <RouterLink
              v-if="poCustomerLinkable"
              :to="{ name: 'po-customers.show', params: { id: header.po_customer.id } }"
              class="!text-primary hover:underline"
            >
              PO Customer <span class="font-mono">{{ header.po_customer.customer_po_number }}</span>
            </RouterLink>
            <span v-else
              >PO Customer <span class="font-mono">{{ header.po_customer.customer_po_number }}</span></span
            >
          </div>
        </div>

        <div class="flex flex-col justify-center items-end gap-0.5 text-right">
          <span class="text-caption">Total muatan · {{ header.items.length }} produk</span>
          <span class="!text-primary num-display">{{ formatVolume(totalVolume) }}</span>
        </div>
      </div>

      <div class="flex flex-wrap items-start gap-x-8 gap-y-3 px-5 py-4">
        <div class="flex flex-col flex-1 gap-1.5 basis-[360px] min-w-0">
          <div class="flex items-center gap-2 !text-primary text-overline">
            <Lucide icon="MapPin" class="w-4 h-4" />
            Tujuan
          </div>
          <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-body-strong">{{ header.lcr?.site_name || "-" }}</span>
            <Button
              v-if="canViewLcr"
              type="button"
              variant="outline-secondary"
              size="sm"
              class="inline-flex items-center gap-1.5 max-lg:min-h-11 max-lg:px-3"
              title="Lihat detail LCR"
              @click="emit('view-lcr')"
            >
              <Lucide icon="Info" class="w-3.5 h-3.5" />
              Info LCR
            </Button>
          </div>
          <div v-if="header.lcr?.address" class="text-caption line-clamp-2" :title="header.lcr.address">
            {{ header.lcr.address }}
          </div>
        </div>

        <div class="flex flex-col gap-1.5 min-w-0">
          <div class="text-overline">Akses</div>
          <div class="flex flex-wrap gap-2">
            <span
              class="inline-flex items-center gap-1.5 bg-muted px-2.5 py-1 rounded-full !text-ink-secondary text-caption"
            >
              <Lucide icon="Truck" class="w-3.5 h-3.5" />
              {{ truckCapacityLabel }}
            </span>
            <span
              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-caption"
              :class="vesselChip.class"
            >
              <Lucide icon="Ship" class="w-3.5 h-3.5" />
              {{ vesselChip.label }}
            </span>
          </div>
        </div>
      </div>

      <div
        v-if="header.notes"
        class="flex items-start gap-2.5 bg-warning-subtle px-5 py-3 border-warning-border border-t !text-warning-text text-caption"
      >
        <Lucide icon="MessageSquare" class="mt-0.5 w-4 h-4 shrink-0" />
        <span><strong class="font-semibold">Catatan Marketing:</strong> {{ header.notes }}</span>
      </div>
    </section>

    <CardSection title="Delivery Order">
      <template v-if="stage !== 'split'" #meta>
        <span class="text-caption">{{ summaryText }}</span>
      </template>

      <template v-if="stage !== 'header'" #action>
        <span class="hidden lg:inline-flex items-center gap-1.5 text-caption">
          <i class="inline-block bg-primary/10 border border-primary/40 rounded-sm w-3 h-3"></i>
          Diisi di tahap ini
        </span>
      </template>

      <slot name="after-header" />

      <div
        v-if="groups.length === 0"
        class="lg:hidden -mx-4 border-t border-line px-4 py-8 text-body text-center"
        :class="$slots.footer ? 'border-b' : '-mb-4'"
      >
        {{ emptyText }}
      </div>

      <div
        v-else
        class="lg:hidden -mx-4 border-t border-line"
        :class="$slots.footer ? 'border-b' : '-mb-4'"
      >
        <div
          v-for="(group, groupIndex) in groups"
          :key="`mobile:${group.itemId}`"
          :class="groupIndex > 0 ? 'border-t-2 border-line-strong' : ''"
        >
          <div class="bg-subtle px-4 py-3.5 border-b border-line">
            <div class="flex justify-between items-start gap-2">
              <div class="min-w-0 text-body-strong">{{ productLabel(group.item.product) }}</div>
              <Badge
                v-if="group.status !== 'none'"
                size="sm"
                class="shrink-0"
                :variant="groupBadgeVariant(group.status)"
                :icon="groupBadgeIcon(group.status)"
              >
                {{ group.statusText }}
              </Badge>
            </div>

            <div class="grid grid-cols-3 gap-2 mt-2.5 pt-2.5 border-t border-line">
              <div>
                <div class="text-caption">Diminta</div>
                <div class="num-sm">{{ formatVolume(group.item.volume) }}</div>
              </div>
              <div>
                <div class="text-caption">Dibagi</div>
                <div class="num-sm">{{ formatVolume(group.splitCents / 100) }}</div>
              </div>
              <div class="text-right">
                <div class="text-caption">{{ group.status === "over" ? "Lebih" : "Sisa" }}</div>
                <div class="num-sm" :class="groupRemainderClass(group.status)">
                  {{ group.status === "complete" ? formatVolume(0) : formatVolume(Math.abs(group.remainingCents) / 100) }}
                </div>
              </div>
            </div>
          </div>

          <div class="divide-y divide-line">
            <div v-if="group.lines[0] === null" class="bg-surface px-4 py-3 text-caption">
              {{ group.emptyText }}
            </div>

            <div
              v-for="row in nonNullLines(group)"
              :key="`mobile:${row.key}`"
              class="px-4 py-3"
              :class="isProcessed(row) ? 'bg-subtle' : 'bg-surface'"
            >
              <div class="flex flex-col gap-2.5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 flex-1">
                  <div v-if="row.saved" class="text-body-strong font-mono leading-tight">
                    {{ row.saved.number }}
                  </div>
                  <div v-else class="text-body-strong">Trip {{ row.tripNo }}</div>

                  <div v-if="isProcessed(row)" class="mt-0.5 flex items-center gap-1 text-caption">
                    <Lucide icon="Lock" class="h-3.5 w-3.5 shrink-0" />
                    <span>Sudah diproses</span>
                  </div>
                  <div v-else-if="editableVolume" class="mt-0.5 text-caption">
                    Trip ke-{{ row.tripNo }} · siap dibagi
                  </div>
                  <div v-else-if="row.saved" class="mt-1 flex flex-col gap-0.5 text-caption">
                    <div v-if="textOf(row, 'location')">
                      Supplier: {{ textOf(row, "location") }}
                      <span v-if="row.saved.stock_allocation?.number" class="font-mono">
                        ({{ row.saved.stock_allocation.number }})
                      </span>
                    </div>
                    <div v-if="textOf(row, 'transporter') || textOf(row, 'po')">
                      <span v-if="textOf(row, 'transporter')">{{ textOf(row, "transporter") }}</span>
                      <template v-if="textOf(row, 'po')">
                        <span v-if="textOf(row, 'transporter')"> · </span>
                        <RouterLink
                          v-if="poTransporterLinkable && row.saved.transport.po_transporter"
                          :to="{ name: 'po-transporters.show', params: { id: row.saved.transport.po_transporter.id } }"
                          class="!text-primary-text font-mono hover:underline"
                        >
                          {{ textOf(row, "po") }}
                        </RouterLink>
                        <span v-else class="font-mono">{{ textOf(row, "po") }}</span>
                      </template>
                    </div>
                  </div>
                </div>

                <div v-if="editableVolume && !row.locked" class="flex items-start gap-2 sm:w-[260px] sm:shrink-0">
                  <label class="min-w-0 flex-1">
                    <span class="sr-only">Volume {{ rowLabel(group, row) }}</span>
                    <NumberField
                      :model-value="row.volume"
                      class="w-full [&_input]:!min-h-11"
                      :decimals="2"
                      :min="0"
                      :suffix="VOLUME_UNIT"
                      :error="rowErrors[row.key]"
                      :disabled="disabled"
                      @update:model-value="emit('update:volume', { key: row.key, value: $event })"
                    />
                  </label>

                  <Button
                    type="button"
                    variant="soft-danger"
                    class="!shadow-none !p-0 !w-11 !min-w-11 !h-11 !min-h-11 shrink-0"
                    :title="`Hapus ${rowName(row)}`"
                    :aria-label="`Hapus ${rowLabel(group, row)}`"
                    :disabled="disabled"
                    @click="emit('remove', row.key)"
                  >
                    <Lucide icon="Trash2" class="w-4 h-4" />
                  </Button>
                </div>

                <div
                  v-else-if="editableVolume && isProcessed(row)"
                  class="flex items-center justify-between gap-2 min-h-11 rounded-md border border-line bg-surface px-3 sm:w-[260px] sm:shrink-0"
                >
                  <span class="inline-flex items-center gap-1.5 text-caption">
                    <Lucide icon="Lock" class="w-4 h-4 shrink-0" />
                    Volume terkunci
                  </span>
                  <span class="num-sm text-body-strong">{{ textOf(row, "volume") ?? "-" }}</span>
                </div>

                <div v-else class="flex items-center justify-between sm:justify-end gap-2 sm:shrink-0">
                  <span class="text-caption sm:sr-only">Volume</span>
                  <span class="num-sm text-body-strong">{{ textOf(row, "volume") ?? "-" }}</span>
                </div>
              </div>
            </div>
          </div>

          <div v-if="editableVolume" class="bg-primary-subtle/45 px-4 py-3 border-t border-line">
            <Button
              type="button"
              variant="soft-primary"
              class="w-full min-h-11 justify-center gap-2 disabled:!opacity-50"
              :disabled="disabled || group.remainingCents <= 0"
              :title="group.addTripHint || undefined"
              @click="emit('auto-split', group.itemId)"
            >
              <Lucide icon="Plus" class="w-4 h-4" />
              {{
                group.remainingCents > 0
                  ? `Tambah trip (sisa ${formatVolume(group.remainingCents / 100)})`
                  : "Tambah trip · volume sudah penuh"
              }}
              <span class="sr-only">untuk {{ productLabel(group.item.product) }}</span>
            </Button>
          </div>
        </div>
      </div>

      <div class="hidden lg:block border border-line rounded-lg overflow-x-auto">
        <table class="w-full min-w-[720px] text-body border-separate border-spacing-0">
          <thead>
            <tr>
              <template v-for="column in visibleColumns" :key="column.key">
                <th v-if="column.collapsed" scope="col" rowspan="2" :class="[headCellClass(column), '!align-middle']">
                  <span class="block !text-inherit text-overline">{{ column.group }}</span>
                </th>
                <th v-else-if="!column.group" scope="col" rowspan="2" :class="headCellClass(column)">
                  <span class="block !text-inherit text-form-label">{{ column.label }}</span>
                </th>
                <th
                  v-else-if="groupSpans[column.key]"
                  scope="colgroup"
                  :colspan="groupSpans[column.key]"
                  :class="headCellClass(column)"
                >
                  <span class="block !text-inherit text-overline">{{ column.group }}</span>
                </th>
              </template>
            </tr>
            <tr>
              <template v-for="column in visibleColumns" :key="column.key">
                <th v-if="column.group && !column.collapsed" scope="col" :class="headCellClass(column)">
                  <span class="block !text-inherit text-form-label">{{ column.label }}</span>
                </th>
              </template>
            </tr>
          </thead>

          <tbody v-if="groups.length === 0">
            <tr>
              <td :colspan="visibleColumns.length" class="px-4 py-8 text-body text-center">{{ emptyText }}</td>
            </tr>
          </tbody>

          <tbody v-for="(group, groupIndex) in groups" :key="group.itemId">
            <tr v-for="(row, rowIndex) in group.lines" :key="row?.key ?? `empty:${group.itemId}`">
              <template v-for="column in visibleColumns" :key="column.key">
                <template v-if="column.key === 'product'">
                  <td v-if="rowIndex === 0" :rowspan="group.rowspan" :class="productCellClass(groupIndex > 0)">
                    <div class="flex justify-between items-center gap-2">
                      <div class="text-body-strong">{{ productLabel(group.item.product) }}</div>
                      <span
                        v-if="group.status !== 'none'"
                        :title="group.statusText"
                        aria-hidden="true"
                        class="shrink-0"
                      >
                        <Lucide v-if="group.status === 'complete'" icon="CheckCircle2" class="w-4 h-4 text-success" />
                        <Lucide
                          v-else
                          icon="AlertTriangle"
                          :class="['w-4 h-4', group.status === 'over' ? 'text-danger' : 'text-warning']"
                        />
                      </span>
                    </div>
                    <dl class="gap-x-3 gap-y-0.5 grid grid-cols-[1fr_auto] mt-1">
                      <dt class="text-caption">Diminta</dt>
                      <dd class="text-right num-sm">{{ formatVolume(group.item.volume) }}</dd>
                      <dt class="text-caption">Dibagi</dt>
                      <dd class="text-right num-sm">{{ formatVolume(group.splitCents / 100) }}</dd>
                      <template v-if="group.status !== 'none'">
                        <dt
                          class="pt-0.5 border-line-strong border-t text-caption"
                          :class="{ '!text-danger': group.status === 'over' }"
                        >
                          {{ group.statusLabel }}
                        </dt>
                        <dd
                          class="pt-0.5 border-line-strong border-t text-right num-sm"
                          :class="{
                            '!text-success': group.status === 'complete',
                            '!text-danger': group.status === 'over',
                          }"
                        >
                          {{ group.statusValue }}
                        </dd>
                      </template>
                    </dl>
                  </td>
                </template>

                <template v-else-if="!row">
                  <td
                    v-if="column.key === 'no'"
                    :colspan="visibleColumns.length - 1"
                    :class="bodyCellClass(column, groupIndex > 0 && rowIndex === 0)"
                  >
                    <span class="text-body">{{ group.emptyText }}</span>
                  </td>
                </template>

                <template v-else-if="column.collapsed">
                  <td
                    v-if="rowIndex === 0"
                    :rowspan="group.rowspan"
                    :class="[bodyCellClass(column, groupIndex > 0), 'text-center']"
                  >
                    <span class="text-ink-disabled">—</span>
                    <span class="sr-only">Belum berjalan</span>
                  </td>
                </template>

                <td v-else :class="bodyCellClass(column, groupIndex > 0 && rowIndex === 0)">
                  <div v-if="column.key === 'no'" class="flex items-center gap-2">
                    <span
                      v-if="isProcessed(row)"
                      title="Delivery Order sudah diproses"
                      class="flex justify-center items-center w-8 h-8 shrink-0"
                    >
                      <Lucide icon="Lock" class="w-4 h-4 text-ink-tertiary" />
                    </span>
                    <button
                      v-else-if="editableVolume"
                      type="button"
                      :title="`Hapus ${rowName(row)}`"
                      :disabled="disabled"
                      class="flex justify-center items-center bg-transparent rounded-md w-8 h-8 max-md:min-w-11 max-md:min-h-11 text-ink-tertiary enabled:hover:text-danger focus-visible:text-danger enabled:hover:bg-danger/10 focus-visible:bg-danger/10 disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-danger shrink-0 disabled:cursor-not-allowed"
                      @click="emit('remove', row.key)"
                    >
                      <Lucide icon="Trash2" class="w-4 h-4" />
                      <span class="sr-only">Hapus {{ rowLabel(group, row) }}</span>
                    </button>
                    <div class="flex flex-col min-w-0">
                      <span v-if="row.saved" class="text-body-strong font-mono leading-tight whitespace-nowrap">{{
                        row.saved.number
                      }}</span>
                      <span v-else class="text-body">Trip {{ row.tripNo }}</span>
                      <span v-if="isProcessed(row)" class="text-caption">Sudah diproses</span>
                    </div>
                  </div>

                  <RouterLink
                    v-else-if="
                      column.key === 'po' &&
                      poTransporterLinkable &&
                      row.saved?.transport.po_transporter &&
                      !showsDash(column, row)
                    "
                    :to="{ name: 'po-transporters.show', params: { id: row.saved.transport.po_transporter.id } }"
                    class="!text-primary text-body-strong font-mono hover:underline"
                  >
                    {{ textOf(row, "po") }}
                  </RouterLink>

                  <div v-else-if="column.key === 'volume'" class="flex justify-center">
                    <label v-if="editableVolume && !row.locked" class="block">
                      <span class="sr-only">Volume {{ rowLabel(group, row) }}</span>
                      <NumberField
                        :model-value="row.volume"
                        class="w-[132px] [&_input]:!py-0 md:[&_input]:!h-8 max-md:[&_input]:!min-h-11"
                        :decimals="2"
                        :min="0"
                        :suffix="VOLUME_UNIT"
                        :error="rowErrors[row.key]"
                        :disabled="disabled"
                        @update:model-value="emit('update:volume', { key: row.key, value: $event })"
                      />
                    </label>
                    <span v-else-if="showsDash(column, row)" class="text-ink-disabled">—</span>
                    <span v-else class="w-[132px] pr-[11px] text-body text-right tabular-nums">{{
                      textOf(row, "volume")
                    }}</span>
                  </div>

                  <div v-else-if="column.key === 'location' && row.saved?.stock_allocation && !showsDash(column, row)">
                    <div class="text-body">{{ textOf(row, "location") }}</div>
                    <div class="flex items-center gap-1.5 text-caption">
                      <RouterLink
                        v-if="linksStockAllocation && row.saved.stock_allocation.number"
                        :to="{ name: 'stock-allocations.show', params: { id: deliveryPlanId } }"
                        class="!text-primary font-mono hover:underline"
                      >
                        {{ row.saved.stock_allocation.number }}
                      </RouterLink>
                      <span v-else class="font-mono">{{ row.saved.stock_allocation.number }}</span>
                    </div>
                  </div>

                  <div v-else-if="column.key === 'invoice' && row.saved?.invoice" class="flex items-center gap-2">
                    <RouterLink
                      v-if="canViewInvoice"
                      :to="{ name: 'invoices.show', params: { id: row.saved.invoice.id } }"
                      class="!text-primary text-caption font-mono hover:underline"
                    >
                      {{ row.saved.invoice.number }}
                    </RouterLink>
                    <span v-else class="font-mono text-caption">{{ row.saved.invoice.number }}</span>
                    <InvoiceStatusBadge
                      :row="{
                        status: 'issued',
                        payment_status: row.saved.invoice.payment_status,
                        is_overdue: row.saved.invoice.is_overdue,
                      }"
                    />
                  </div>

                  <span v-else-if="showsDash(column, row)" class="text-ink-disabled">—</span>

                  <span
                    v-else
                    :class="[
                      STRONG_COLUMNS.includes(column.key) ? 'text-body-strong' : 'text-body',
                      { 'font-mono': column.key === 'po' },
                    ]"
                  >
                    {{ textOf(row, column.key) }}
                  </span>
                </td>
              </template>
            </tr>
            <tr v-if="editableVolume">
              <td
                :colspan="addTripColspan(group)"
                class="px-2.5 py-1.5 border-line border-b align-middle bg-primary/[0.04]"
              >
                <Button
                  type="button"
                  variant="soft-primary"
                  size="sm"
                  class="gap-1.5 max-md:min-h-11 disabled:!opacity-50"
                  :disabled="disabled || group.remainingCents <= 0"
                  :title="group.addTripHint || undefined"
                  @click="emit('auto-split', group.itemId)"
                >
                  <Lucide icon="Plus" class="w-3.5 h-3.5" />
                  Tambah trip
                  <span class="sr-only">untuk {{ productLabel(group.item.product) }}</span>
                </Button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="$slots.footer" class="mt-3">
        <slot name="footer" />
      </div>
    </CardSection>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { RouterLink } from "vue-router";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import DateBlock from "@/components/SystemDesign/Data/DateBlock.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import InvoiceStatusBadge from "@/pages/Invoice/components/InvoiceStatusBadge.vue";
import { useAuthStore } from "@/stores/auth";
import { deliveryProductLabel } from "@/utils/delivery-product";
import { formatCurrency, formatDateTime, formatNumber, formatVolume, toCents, VOLUME_UNIT } from "@/utils/format";
import type {
  DeliveryProduct,
  DeliverySchedule,
  DeliveryScheduleColumnKey as ColumnKey,
  DeliveryScheduleDraftRow,
  DeliveryPlanStatus,
  DeliveryScheduleItem,
  DeliveryScheduleRow,
  DeliveryScheduleStage,
} from "@/types";

interface ScheduleColumn {
  key: ColumnKey;
  group: string;
  label: string;
  owner: number;
  collapsed?: boolean;
}

interface DisplayRow {
  key: string;
  id: number | null;
  itemId: number;
  saved: DeliveryScheduleRow | null;
  volume: number | null;
  locked: boolean;
  tripNo: number;
}

interface ProductGroup {
  itemId: number;
  item: DeliveryScheduleItem;
  lines: (DisplayRow | null)[];
  rowspan: number;
  remainingCents: number;
  complete: boolean;
  splitCents: number;
  status: "none" | "complete" | "remaining" | "over";
  statusLabel: string;
  statusValue: string;
  statusText: string;
  addTripHint: string;
  emptyText: string;
}

const props = withDefaults(
  defineProps<{
    schedule: DeliverySchedule;
    stage: DeliveryScheduleStage;
    deliveryPlanId: number;
    draft?: DeliveryScheduleDraftRow[] | null;
    rowErrors?: Record<string, string>;
    disabled?: boolean;
    showHeader?: boolean;
    poCustomerLinkable?: boolean;
    poTransporterLinkable?: boolean;
    emptyText?: string;
    columns?: ColumnKey[] | null;
  }>(),
  {
    draft: null,
    rowErrors: () => ({}),
    disabled: false,
    showHeader: true,
    poCustomerLinkable: false,
    poTransporterLinkable: false,
    emptyText: "Belum dibagi menjadi Delivery Order.",
    columns: null,
  },
);

const emit = defineEmits<{
  (e: "update:volume", payload: { key: string; value: number }): void;
  (e: "remove", key: string): void;
  (e: "auto-split", itemId: number): void;
  (e: "view-lcr"): void;
}>();

const auth = useAuthStore();

const STAGE_ORDER: Record<DeliveryScheduleStage, number> = {
  header: 99,
  split: 1,
  allocation: 2,
  transport: 3,
  loading: 4,
  pod: 5,
};

const STATUS_PROGRESS: Record<DeliveryPlanStatus, number> = {
  waiting_split: 1,
  waiting_allocation: 2,
  waiting_transport: 3,
  ready: 3,
  in_delivery: 4,
  completed: 5,
  returned: 1,
};

const TRANSPORT_TYPE_LABEL = { truck: "Truk", vessel: "Kapal" } as const;

const COLUMNS: ScheduleColumn[] = [
  { key: "product", group: "", label: "Produk", owner: 1 },
  { key: "no", group: "Delivery Order", label: "Nomor DO", owner: 1 },
  { key: "volume", group: "Delivery Order", label: "Volume rencana", owner: 1 },
  { key: "location", group: "Stock Allocation", label: "Supplier", owner: 2 },
  { key: "transporter", group: "PO Transporter", label: "Transportir", owner: 3 },
  { key: "type", group: "PO Transporter", label: "Moda", owner: 3 },
  { key: "po", group: "PO Transporter", label: "No. PO Transporter", owner: 3 },
  { key: "rate", group: "PO Transporter", label: "Tarif", owner: 3 },
  { key: "unit", group: "PO Transporter", label: "Plat", owner: 3 },
  { key: "driver", group: "PO Transporter", label: "Driver", owner: 3 },
  { key: "planned_loading", group: "PO Transporter", label: "Est. loading", owner: 3 },
  { key: "loaded_at", group: "Delivery Schedule", label: "Tgl jam loading", owner: 4 },
  { key: "loaded_volume", group: "Delivery Schedule", label: "Volume loading", owner: 4 },
  { key: "received_at", group: "POD", label: "Tgl terima", owner: 5 },
  { key: "received_volume", group: "POD", label: "Volume terima", owner: 5 },
  { key: "shrinkage", group: "POD", label: "Susut", owner: 5 },
  { key: "invoice", group: "Invoice", label: "Invoice", owner: 5 },
];

const STRONG_COLUMNS: ColumnKey[] = ["no", "po"];

const stageIndex = computed(() => STAGE_ORDER[props.stage]);

const selectedColumns = computed(() =>
  COLUMNS.filter((column) => !props.columns || props.columns.includes(column.key)),
);

const reachedIndex = computed(() =>
  Math.max(STATUS_PROGRESS[props.schedule.header.status], props.stage === "header" ? 0 : STAGE_ORDER[props.stage]),
);

const visibleColumns = computed(() => {
  const filledGroups = new Set(
    selectedColumns.value
      .filter((column) => displayRows.value.some((row) => textOf(row, column.key) !== null))
      .map((column) => column.group),
  );
  const collapsedGroups = new Set<string>();

  return selectedColumns.value.flatMap((column) => {
    if (column.owner <= reachedIndex.value || filledGroups.has(column.group)) return [column];
    if (collapsedGroups.has(column.group)) return [];
    collapsedGroups.add(column.group);

    return [{ ...column, collapsed: true }];
  });
});

const canViewInvoice = computed(() => auth.can("invoice.view"));

const linksStockAllocation = computed(() => props.stage !== "allocation" && auth.can("stock-allocation.view"));

const canViewLcr = computed(() => !!props.schedule.header.lcr?.id && auth.can("logistik.lcr.verify"));

const groupSpans = computed(() => {
  const spans: Partial<Record<ColumnKey, number>> = {};
  let start: ScheduleColumn | null = null;
  for (const column of visibleColumns.value) {
    if (!column.group || column.collapsed) {
      start = null;
    } else if (start && start.group === column.group) {
      spans[start.key] = (spans[start.key] ?? 1) + 1;
    } else {
      start = column;
      spans[column.key] = 1;
    }
  }
  return spans;
});

const header = computed(() => props.schedule.header);

const savedById = computed(() => new Map(props.schedule.rows.map((row) => [row.id, row])));

const displayRows = computed<DisplayRow[]>(() => {
  if (props.draft) {
    const lastNo = new Map<number, number>();

    for (const row of props.draft) {
      const kept = row.id !== null ? savedById.value.get(row.id) : undefined;
      if (kept) lastNo.set(row.itemId, Math.max(lastNo.get(row.itemId) ?? 0, kept.trip_no));
    }

    return props.draft.map((row) => {
      const saved = row.id !== null ? (savedById.value.get(row.id) ?? null) : null;
      let tripNo = saved?.trip_no ?? 0;

      if (!saved) {
        tripNo = (lastNo.get(row.itemId) ?? 0) + 1;
        lastNo.set(row.itemId, tripNo);
      }

      return {
        key: row.key,
        id: row.id,
        itemId: row.itemId,
        tripNo,
        saved,
        volume: row.volume,
        locked: saved?.is_locked ?? false,
      };
    });
  }

  return props.schedule.rows.map((row) => ({
    key: `trip:${row.id}`,
    id: row.id,
    itemId: row.delivery_plan_item_id,
    saved: row,
    tripNo: row.trip_no,
    volume: row.planned_volume,
    locked: row.is_locked,
  }));
});

const editableVolume = computed(() => props.stage === "split" && props.draft !== null);

const groups = computed<ProductGroup[]>(() =>
  header.value.items.map((item) => {
    const rows = displayRows.value.filter((row) => row.itemId === item.delivery_plan_item_id);
    if (!props.draft) rows.sort((a, b) => a.tripNo - b.tripNo);

    const volumeCents = toCents(item.volume);
    const splitCents = rows.reduce((sum, row) => sum + toCents(row.volume ?? 0), 0);
    const remainingCents = volumeCents - splitCents;
    const complete = splitCents > 0 && remainingCents === 0;
    const status = resolveStatus(volumeCents, remainingCents, complete);
    const statusLabel = { none: "", complete: "Lengkap", remaining: "Sisa", over: "Lebih" }[status];
    const statusValue = status === "complete" ? "✓" : formatVolume(Math.abs(remainingCents) / 100);

    return {
      itemId: item.delivery_plan_item_id,
      item,
      lines: rows.length > 0 ? rows : [null],
      rowspan: Math.max(rows.length, 1) + (editableVolume.value ? 1 : 0),
      remainingCents,
      complete,
      splitCents,
      status,
      statusLabel,
      statusValue,
      statusText: status === "complete" ? statusLabel : `${statusLabel} ${statusValue}`,
      addTripHint: remainingCents > 0 ? "" : "Nonaktif, tidak ada sisa volume",
      emptyText: emptyGroupText(volumeCents),
    };
  }),
);

const totalVolume = computed(() => header.value.items.reduce((sum, item) => sum + toCents(item.volume), 0) / 100);

const truckCapacityLabel = computed(() => {
  const capacity = header.value.lcr?.truck_capacity;
  const min = capacity?.min ?? null;
  const max = capacity?.max ?? null;

  if (min === null && max === null) return "Kapasitas truk belum disurvei";
  if (min === null || min === max) return `Truk maks. ${formatNumber(max ?? 0)} ${VOLUME_UNIT}`;
  if (max === null) return `Truk min. ${formatNumber(min)} ${VOLUME_UNIT}`;

  return `Truk ${formatNumber(min)} – ${formatNumber(max)} ${VOLUME_UNIT}`;
});

const vesselChip = computed(() => {
  const vessel = header.value.lcr?.supports_vessel_delivery;

  if (vessel == null) return { label: "Akses kapal belum disurvei", class: "bg-muted text-ink-tertiary" };

  return vessel
    ? { label: "Bisa kapal", class: "bg-success-subtle text-success-text" }
    : { label: "Tanpa akses kapal", class: "bg-muted text-ink-tertiary" };
});

const summaryText = computed(() => {
  const rows = props.schedule.rows;
  if (rows.length === 0) return "Belum ada Delivery Order";

  const items = header.value.items;
  const total = items.reduce((sum, item) => sum + toCents(item.volume), 0);
  const split = items.reduce((sum, item) => sum + toCents(item.split_volume), 0);

  return `${rows.length} Delivery Order · dibagi ${formatVolume(split / 100)} dari ${formatVolume(total / 100)}`;
});

function productLabel(product: DeliveryProduct | null): string {
  return deliveryProductLabel(product);
}

function isCurrentStage(column: ScheduleColumn): boolean {
  return column.owner === stageIndex.value;
}

function headCellClass(column: ScheduleColumn): string {
  const sticky = column.key === "product";
  const background = isCurrentStage(column)
    ? "from-primary/15 to-primary/15 text-primary"
    : "from-muted to-muted text-ink-secondary";

  return [
    "whitespace-nowrap border-b border-r border-b-line-strong border-r-line px-2.5 py-2 text-center align-bottom",
    sticky ? "sticky left-0 z-20 bg-surface bg-gradient-to-r" : "bg-gradient-to-r",
    background,
  ].join(" ");
}

function bodyCellClass(column: ScheduleColumn, groupStart = false): string {
  return [
    "whitespace-nowrap border-b border-r border-line px-2.5 align-middle last:border-r-0",
    editableVolume.value ? "py-1.5" : "py-2",
    groupStart ? "border-t-2 border-t-line-strong" : "",
    isCurrentStage(column) ? "bg-primary/[0.04]" : "",
  ].join(" ");
}

function productCellClass(groupStart: boolean): string {
  const mine = stageIndex.value === 1;

  return [
    props.columns ? "w-[180px] min-w-[180px] max-w-[180px]" : "w-[250px] min-w-[250px] max-w-[250px]",
    "sticky left-0 z-10 border-b border-r border-line bg-surface px-2.5 py-3 align-top",
    groupStart ? "border-t-2 border-t-line-strong" : "",
    mine ? "bg-gradient-to-r from-primary/[0.04] to-primary/[0.04]" : "",
  ].join(" ");
}

function emptyGroupText(volumeCents: number): string {
  if (!editableVolume.value) return props.emptyText;

  return volumeCents > 0 ? "Belum dibagi menjadi Delivery Order." : "Seluruh volume sudah dikembalikan.";
}

function resolveStatus(volumeCents: number, remainingCents: number, complete: boolean): ProductGroup["status"] {
  if (volumeCents <= 0) return "none";
  if (remainingCents < 0) return "over";

  return complete ? "complete" : "remaining";
}

function addTripColspan(group: ProductGroup): number {
  const trailing = visibleColumns.value.filter((column) => column.key !== "product");

  return (group.lines[0] === null ? trailing : trailing.filter((column) => !column.collapsed)).length;
}

function isProcessed(row: DisplayRow): boolean {
  return row.locked && props.stage !== "allocation";
}

function rowName(row: DisplayRow): string {
  return row.saved ? row.saved.number : `Trip ${row.tripNo}`;
}

function rowLabel(group: ProductGroup, row: DisplayRow): string {
  return `Trip ${row.tripNo} ${productLabel(group.item.product)}`;
}

function textOf(row: DisplayRow, key: ColumnKey): string | null {
  const saved = row.saved;

  switch (key) {
    case "volume":
      return row.volume !== null ? formatVolume(row.volume) : null;
    case "location":
      return saved?.stock_allocation?.supplier?.name ?? null;
    case "transporter":
      return saved?.transport.transporter?.name ?? null;
    case "type": {
      const type = saved?.transport.transport_type;
      return type ? TRANSPORT_TYPE_LABEL[type] : null;
    }
    case "po":
      return saved?.transport.po_transporter?.number ?? null;
    case "rate":
      return saved?.transport.rate != null ? `${formatCurrency(saved.transport.rate)}/${VOLUME_UNIT}` : null;
    case "unit":
      return saved?.transport.unit?.label ?? null;
    case "driver":
      return saved?.transport.driver?.name ?? null;
    case "planned_loading":
      return formatDateTime(saved?.transport.planned_loading_at) ?? null;
    case "loaded_at":
      return formatDateTime(saved?.loading.loaded_at) ?? null;
    case "loaded_volume":
      return saved?.loading.loaded_volume != null ? formatVolume(saved.loading.loaded_volume) : null;
    case "received_at":
      return formatDateTime(saved?.pod.received_at) ?? null;
    case "received_volume":
      return saved?.pod.received_volume != null ? formatVolume(saved.pod.received_volume) : null;
    case "shrinkage":
      return saved?.pod.shrinkage_volume != null ? formatVolume(saved.pod.shrinkage_volume) : null;
    case "invoice":
      return saved?.invoice?.number ?? (saved?.status === "delivered" ? "Belum ditagih" : null);
    default:
      return null;
  }
}

function showsDash(column: ScheduleColumn, row: DisplayRow): boolean {
  return textOf(row, column.key) === null;
}

function nonNullLines(group: ProductGroup): DisplayRow[] {
  return group.lines.filter((row): row is DisplayRow => row !== null);
}

function groupBadgeVariant(status: ProductGroup["status"]): BadgeVariant {
  if (status === "complete") return "soft-success";
  if (status === "over") return "soft-danger";

  return "soft-warning";
}

function groupBadgeIcon(status: ProductGroup["status"]): "CheckCircle2" | "AlertTriangle" {
  return status === "complete" ? "CheckCircle2" : "AlertTriangle";
}

function groupRemainderClass(status: ProductGroup["status"]): string {
  if (status === "complete") return "!text-success-text";
  if (status === "over") return "!text-danger-text";
  if (status === "remaining") return "!text-warning-text";

  return "";
}
</script>
