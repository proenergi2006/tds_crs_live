<template>
  <div class="space-y-4">
    <CardSection title="Delivery Order" flush>
      <template #meta>
        <span class="text-caption">{{ summary }}</span>
      </template>

      <template #action>
        <DataTableTabs :model-value="activeTab" :tabs="tabs" class="!my-0 !max-w-[55vw] sm:!max-w-none" @update:model-value="changeTab" />
      </template>

      <div v-if="editable && checkedIds.length > 0" class="hidden lg:flex flex-wrap items-center gap-3 bg-primary/5 px-4 py-2.5 border-line border-b">
        <span class="text-body-strong">{{ checkedIds.length }} DO dipilih</span>
        <button type="button" class="ml-auto px-2 text-body !text-ink-secondary hover:!text-ink" @click="selectedIds = []">Batal pilih</button>
        <Button type="button" variant="primary" class="!h-8 !px-3" @click="emit('bulk-schedule', checkedIds)">Atur jadwal</Button>
      </div>

      <div class="lg:hidden">
        <div v-if="visibleRows.length === 0" class="border-t border-line px-4 py-6 text-center text-body text-ink-tertiary">
          {{ EMPTY_TEXT[activeTab] }}
        </div>

        <div v-else class="divide-y divide-line border-t border-line">
          <div
            v-for="row in visibleRows"
            :key="`mobile:${row.deliveryOrder.id}`"
            class="flex flex-col gap-2.5 px-4 py-3.5"
            :class="checkedIds.includes(row.deliveryOrder.id) ? 'bg-primary-subtle/35' : 'bg-surface'"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="num-sm font-mono font-semibold">{{ row.deliveryOrder.number }}</div>
                <div class="mt-0.5 flex items-center gap-1.5 text-caption">
                  <span class="h-[7px] w-[7px] rounded-full" :class="statusDot(row.deliveryOrder).dot"></span>
                  <span>#{{ row.deliveryOrder.trip_no }} · {{ statusDot(row.deliveryOrder).label }}</span>
                </div>
              </div>
              <span class="num-sm shrink-0 font-semibold whitespace-nowrap">{{ formatVolume(row.deliveryOrder.planned_volume) }}</span>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-line pt-2.5">
              <div>
                <div class="text-caption">Muat</div>
                <div
                  v-if="row.deliveryOrder.estimated_loading_at"
                  class="num-sm"
                  :title="formatDateTime(row.deliveryOrder.estimated_loading_at)"
                >
                  {{ formatScheduleMoment(row.deliveryOrder.estimated_loading_at) }}
                </div>
                <div v-else class="text-body !text-ink-tertiary">Belum diatur</div>
              </div>
              <div>
                <div class="text-caption">Bongkar</div>
                <div
                  v-if="row.deliveryOrder.estimated_arrival_at"
                  class="num-sm"
                  :title="formatDateTime(row.deliveryOrder.estimated_arrival_at)"
                >
                  {{ formatScheduleMoment(row.deliveryOrder.estimated_arrival_at) }}
                </div>
                <div v-else class="text-body !text-ink-tertiary">Belum diatur</div>
              </div>
            </div>

            <template v-if="editable">
              <LogisticsSelectionRow
                v-if="isScheduleEditable(row.deliveryOrder)"
                :selected="checkedIds.includes(row.deliveryOrder.id)"
                label="Pilih untuk atur jadwal"
                selected-label="Dipilih untuk atur jadwal"
                :caption="row.deliveryOrder.number"
                :aria-label="`Pilih Delivery Order ${row.deliveryOrder.number}`"
                @toggle="toggle(row.deliveryOrder.id)"
              />
              <div v-else-if="isDeparted(row.deliveryOrder)" class="inline-flex items-center gap-1.5 text-caption !text-ink-secondary">
                <Lucide icon="Truck" class="h-4 w-4" />
                <span>Berangkat</span>
              </div>
              <div v-else class="text-caption !text-ink-tertiary">{{ lockedTitle(row.deliveryOrder) }}</div>

              <Button
                v-if="isScheduleEditable(row.deliveryOrder)"
                type="button"
                variant="outline-secondary"
                class="w-full min-h-11 justify-center"
                @click="emit('edit-delivery-order', row)"
              >
                {{ hasAnyEstimate(row.deliveryOrder) ? "Ubah" : "Atur jadwal" }}
              </Button>
            </template>
          </div>
        </div>

        <div v-if="visibleRows.length > 0" class="flex items-center justify-between border-t border-line bg-subtle px-4 py-3">
          <span class="text-body-strong">Total</span>
          <span class="num-sm !font-semibold">{{ formatVolume(visibleVolume) }}</span>
        </div>
      </div>

      <SimpleTable min-width="36rem" class="hidden lg:block !border-0 !rounded-none">
      <template #head>
        <tr class="text-left">
          <th v-if="editable" class="w-10">
            <input type="checkbox" :class="CHECKBOX_CLASS" :checked="allChecked" :indeterminate="someChecked" :disabled="selectableIds.length === 0"
              aria-label="Pilih semua Delivery Order" @change="toggleAll" />
          </th>
          <th class="whitespace-nowrap">No. DO</th>
          <th class="w-28 text-right whitespace-nowrap">Volume</th>
          <th class="w-40">Muat</th>
          <th class="w-40">Bongkar</th>
          <th v-if="editable" class="w-32"><span class="sr-only">Aksi</span></th>
        </tr>
      </template>

      <tr v-if="visibleRows.length === 0">
        <td :colspan="columnCount" class="!py-6 text-center">{{ EMPTY_TEXT[activeTab] }}</td>
      </tr>

      <tr v-for="row in visibleRows" :key="row.deliveryOrder.id" :class="checkedIds.includes(row.deliveryOrder.id) ? 'bg-primary/5' : ''">
        <td v-if="editable">
          <input type="checkbox" :class="CHECKBOX_CLASS" :checked="checkedIds.includes(row.deliveryOrder.id)"
            :disabled="!isScheduleEditable(row.deliveryOrder)" :title="lockedTitle(row.deliveryOrder)"
            :aria-label="`Pilih Delivery Order ${row.deliveryOrder.number}`" @change="toggle(row.deliveryOrder.id)" />
        </td>
        <td>
          <div class="num-sm font-mono whitespace-nowrap">{{ row.deliveryOrder.number }}</div>
          <div class="flex items-center gap-1.5 text-caption">
            <span class="rounded-full w-[7px] h-[7px]" :class="statusDot(row.deliveryOrder).dot"></span>
            #{{ row.deliveryOrder.trip_no }} · {{ statusDot(row.deliveryOrder).label }}
          </div>
        </td>
        <td class="num-sm text-right whitespace-nowrap">{{ formatVolume(row.deliveryOrder.planned_volume) }}</td>
        <td class="whitespace-nowrap">
          <span v-if="row.deliveryOrder.estimated_loading_at" class="num-sm" :title="formatDateTime(row.deliveryOrder.estimated_loading_at)">
            {{ formatScheduleMoment(row.deliveryOrder.estimated_loading_at) }}
          </span>
          <span v-else class="text-body !text-ink-tertiary">Belum diatur</span>
        </td>
        <td class="whitespace-nowrap">
          <span v-if="row.deliveryOrder.estimated_arrival_at" class="num-sm" :title="formatDateTime(row.deliveryOrder.estimated_arrival_at)">
            {{ formatScheduleMoment(row.deliveryOrder.estimated_arrival_at) }}
          </span>
          <span v-else class="text-body !text-ink-tertiary">Belum diatur</span>
        </td>
        <td v-if="editable" class="text-right whitespace-nowrap">
          <Button v-if="isScheduleEditable(row.deliveryOrder)" type="button" variant="outline-secondary" class="!h-8 !px-3"
            @click="emit('edit-delivery-order', row)">
            {{ hasAnyEstimate(row.deliveryOrder) ? "Ubah" : "Atur jadwal" }}
          </Button>
          <span v-else-if="isDeparted(row.deliveryOrder)" class="inline-flex items-center gap-1.5 text-body !text-ink-secondary">
            <Lucide icon="Truck" class="w-4 h-4" />
            Berangkat
          </span>
        </td>
      </tr>

      <template v-if="visibleRows.length > 0" #foot>
        <tr>
          <td v-if="editable"></td>
          <td class="text-body-strong">Total</td>
          <td class="num-sm !font-semibold text-right whitespace-nowrap">{{ formatVolume(visibleVolume) }}</td>
          <td :colspan="editable ? 3 : 2"></td>
        </tr>
      </template>
      </SimpleTable>
    </CardSection>

    <LogisticsStickyActionBar v-if="isCompactViewport && editable && checkedIds.length > 0" aria-label="Atur jadwal Delivery Order">
      <template #summary>
        <span class="text-body-strong whitespace-nowrap" aria-live="polite">{{ checkedIds.length }} DO dipilih</span>
      </template>

      <template #actions>
        <Button type="button" variant="outline-secondary" class="min-h-11 px-4" @click="selectedIds = []">
          Batal
        </Button>
        <Button type="button" variant="primary" class="min-h-11 px-4" @click="emit('bulk-schedule', checkedIds)">
          Atur jadwal
        </Button>
      </template>
    </LogisticsStickyActionBar>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import LogisticsSelectionRow from "@/components/Logistics/LogisticsSelectionRow.vue";
import LogisticsStickyActionBar from "@/components/Logistics/LogisticsStickyActionBar.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useViewport } from "@/composables/useViewport";
import { deliveryProductLabel } from "@/utils/delivery-product";
import { formatDateTime, formatVolume } from "@/utils/format";
import type {
  PoTransporterDeliveryOrderRow,
  PoTransporterDeliveryOrderTab,
  PoTransporterLine,
  PoTransporterStatus,
  PoTransporterTrip,
} from "@/types";

import { hasAnyEstimate, isFullyScheduled, isScheduleEditable } from "../deliveryOrderSchedule";

const props = withDefaults(
  defineProps<{
    lines: PoTransporterLine[];
    status: PoTransporterStatus;
    editable?: boolean;
  }>(),
  { editable: false },
);

const selectedIds = defineModel<number[]>("selectedIds", { required: true });

const requestedTab = defineModel<PoTransporterDeliveryOrderTab>("tab", { default: "all" });

const emit = defineEmits<{
  (e: "edit-delivery-order", payload: PoTransporterDeliveryOrderRow): void;
  (e: "bulk-schedule", deliveryOrderIds: number[]): void;
}>();

const { isPhone, isTabletPortrait } = useViewport();
const isCompactViewport = computed(() => isPhone.value || isTabletPortrait.value);

const CHECKBOX_CLASS =
  "h-4 w-4 cursor-pointer rounded border-line-input text-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60";

const EMPTY_TEXT: Record<PoTransporterDeliveryOrderTab, string> = {
  all: "Belum ada Delivery Order.",
  unscheduled: "Semua Delivery Order sudah terjadwal.",
  scheduled: "Belum ada Delivery Order yang siap.",
  ready: "Tidak ada Delivery Order yang siap berangkat.",
  departed: "Belum ada Delivery Order yang berangkat.",
};

const rows = computed<PoTransporterDeliveryOrderRow[]>(() =>
  props.lines
    .flatMap((line) => line.trips.map((deliveryOrder) => ({ line, deliveryOrder })))
    .sort(
      (a, b) =>
        Number(isFullyScheduled(a.deliveryOrder)) - Number(isFullyScheduled(b.deliveryOrder)) ||
        a.deliveryOrder.trip_no - b.deliveryOrder.trip_no,
    ),
);

const scheduledRows = computed(() => rows.value.filter((row) => isFullyScheduled(row.deliveryOrder)));

const unscheduledRows = computed(() => rows.value.filter((row) => !isFullyScheduled(row.deliveryOrder)));

const readyRows = computed(() => rows.value.filter((row) => row.deliveryOrder.status === "ready"));

const departedRows = computed(() => rows.value.filter((row) => isDeparted(row.deliveryOrder)));

const tabs = computed<{ value: PoTransporterDeliveryOrderTab; label: string; count: number }[]>(() =>
  props.status === "draft"
    ? [
        { value: "all", label: "Semua", count: rows.value.length },
        { value: "unscheduled", label: "Belum terjadwal", count: unscheduledRows.value.length },
        { value: "scheduled", label: "Siap", count: scheduledRows.value.length },
      ]
    : [
        { value: "all", label: "Semua", count: rows.value.length },
        { value: "ready", label: "Siap berangkat", count: readyRows.value.length },
        { value: "departed", label: "Berangkat", count: departedRows.value.length },
      ],
);

const activeTab = computed<PoTransporterDeliveryOrderTab>(() =>
  tabs.value.some((tab) => tab.value === requestedTab.value) ? requestedTab.value : "all",
);

const visibleRows = computed(() => {
  if (activeTab.value === "scheduled") return scheduledRows.value;
  if (activeTab.value === "unscheduled") return unscheduledRows.value;
  if (activeTab.value === "ready") return readyRows.value;
  if (activeTab.value === "departed") return departedRows.value;

  return rows.value;
});

const visibleVolume = computed(() => sumVolume(visibleRows.value));

const selectableIds = computed(() => visibleRows.value.filter((row) => isScheduleEditable(row.deliveryOrder)).map((row) => row.deliveryOrder.id));

const checkedIds = computed(() => selectableIds.value.filter((id) => selectedIds.value.includes(id)));

const allChecked = computed(() => selectableIds.value.length > 0 && checkedIds.value.length === selectableIds.value.length);

const someChecked = computed(() => checkedIds.value.length > 0 && !allChecked.value);

const columnCount = computed(() => (props.editable ? 6 : 4));

const productLabels = computed(() => [...new Set(rows.value.map((row) => deliveryProductLabel(row.deliveryOrder.product)))]);

const supplierNames = computed(() => [
  ...new Map(rows.value.flatMap(({ deliveryOrder: { supplier } }) => (supplier ? [[supplier.id, supplier.name] as const] : []))).values(),
]);

const unallocatedCount = computed(() => rows.value.filter((row) => row.deliveryOrder.supplier === null).length);

const summary = computed(() => {
  if (rows.value.length === 0) return "Belum ada Delivery Order.";

  const volume = formatVolume(sumVolume(rows.value));
  const hasSingleProduct = productLabels.value.length === 1 && productLabels.value[0] !== "-";
  const parts = [`${rows.value.length} DO`, hasSingleProduct ? `${volume} ${productLabels.value[0]}` : volume];

  if (productLabels.value.length > 1) parts.push(`${productLabels.value.length} produk`);

  if (supplierNames.value.length === 0) parts.push("belum dialokasikan");
  else if (supplierNames.value.length === 1) parts.push(`muat di ${supplierNames.value[0]}`);
  else parts.push(`muat di ${supplierNames.value.length} supplier`);

  if (supplierNames.value.length > 0 && unallocatedCount.value > 0) parts.push(`${unallocatedCount.value} DO belum dialokasikan`);

  return parts.join(" · ");
});

function changeTab(tab: PoTransporterDeliveryOrderTab): void {
  requestedTab.value = tab;
  selectedIds.value = [];
}

function toggle(deliveryOrderId: number): void {
  selectedIds.value = selectedIds.value.includes(deliveryOrderId)
    ? selectedIds.value.filter((id) => id !== deliveryOrderId)
    : [...selectedIds.value, deliveryOrderId];
}

function toggleAll(event: Event): void {
  selectedIds.value = (event.target as HTMLInputElement).checked ? [...selectableIds.value] : [];
}

function sumVolume(items: PoTransporterDeliveryOrderRow[]): number {
  return items.reduce((sum, row) => sum + Number(row.deliveryOrder.planned_volume), 0);
}

function isDeparted(deliveryOrder: PoTransporterTrip): boolean {
  return deliveryOrder.status === "in_transit" || deliveryOrder.status === "delivered";
}

function statusDot(deliveryOrder: PoTransporterTrip): { dot: string; label: string } {
  if (isDeparted(deliveryOrder)) return { dot: "bg-info", label: "Berangkat" };

  if (props.status === "draft") {
    if (deliveryOrder.status === "planned" || deliveryOrder.status === "rejected") return { dot: "bg-line-strong", label: "Belum dialokasikan" };

    return isFullyScheduled(deliveryOrder) ? { dot: "bg-success", label: "Siap" } : { dot: "bg-warning", label: "Belum terjadwal" };
  }

  return deliveryOrder.status === "ready"
    ? { dot: "bg-success", label: "Siap berangkat" }
    : { dot: "bg-line-strong", label: deliveryOrder.status_label };
}

function lockedTitle(deliveryOrder: PoTransporterTrip): string | undefined {
  return isScheduleEditable(deliveryOrder) ? undefined : `${deliveryOrder.status_label}: jadwal tidak bisa diubah`;
}

function formatScheduleMoment(value: string): string {
  const moment = new Date(value);
  const date = moment.toLocaleDateString("id-ID", { day: "2-digit", month: "short" });
  const time = moment.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" });

  return `${date} · ${time}`;
}
</script>
