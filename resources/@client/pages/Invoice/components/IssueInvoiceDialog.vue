<template>
  <FormModal
    open
    size="xl"
    title="Terbitkan invoice"
    :description="description"
    :loading="submitting"
    :error="errorMessage"
    :submit-text="submitText"
    submit-icon="FileText"
    :submit-disabled="!canSubmit"
    @close="emit('close')"
    @submit="submitIssue"
  >
    <div class="flex flex-col gap-5">
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
          <span class="text-form-label">Cara terbit</span>
          <div
            class="mt-2 inline-flex rounded-md border border-line bg-surface p-0.5"
            role="group"
            aria-label="Cara terbit"
          >
            <button
              v-for="option in MODE_OPTIONS"
              :key="option.value"
              type="button"
              :aria-pressed="mode === option.value"
              :disabled="option.value === 'group' && !canGroup"
              :title="option.value === 'group' && !canGroup ? groupBlockedReason : undefined"
              class="rounded px-4 py-1.5 text-body transition aria-pressed:bg-primary aria-pressed:!text-ink-on-solid disabled:cursor-not-allowed disabled:opacity-40"
              @click="mode = option.value"
            >
              {{ option.label }}
            </button>
          </div>
        </div>

        <div>
          <DateField
            v-model="invoiceDate"
            label="Tanggal invoice"
            required
            :error="dateError"
            :options="{ minDate, maxDate: today }"
          />
          <div class="mt-1 text-caption">Antara {{ formatDate(minDate) }} (DO terakhir diterima) dan hari ini.</div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <span class="text-form-label">Nomor</span>
        <span class="font-mono">{{ preview?.number_pattern ?? "…" }}</span>
        <span class="text-caption">{{ numberCaption }}</span>
      </div>

      <div v-if="previewLoading && !preview" class="py-10 text-center text-body">Menghitung pratinjau...</div>

      <template v-else-if="preview">
        <div :class="previewLoading ? 'opacity-50' : ''">
          <SimpleTable min-width="52rem">
            <template #head>
              <tr>
                <th v-if="isGroupMode" class="text-left">Akhiran</th>
                <th class="text-left">DO</th>
                <th class="text-right">Volume</th>
                <th class="text-right">Harga / m³</th>
                <th class="text-right">DPP</th>
                <th class="text-right">PPN {{ ppnLabel }}</th>
                <th class="text-right">Total</th>
                <th class="text-left">Jatuh tempo</th>
              </tr>
            </template>

            <tr v-for="row in preview.invoices" :key="row.delivery_order.id">
              <td v-if="isGroupMode" class="font-mono">{{ row.suffix ? `-${row.suffix}` : "" }}</td>
              <td class="font-mono whitespace-nowrap">{{ row.delivery_order.number }}</td>
              <td class="num-sm text-right">{{ formatNumber(row.volume) }}</td>
              <td class="num-sm text-right">{{ formatNumber(row.unit_price) }}</td>
              <td class="num-sm text-right">{{ formatNumber(row.dpp) }}</td>
              <td class="num-sm text-right">{{ formatNumber(row.ppn) }}</td>
              <td class="num-sm text-right">{{ formatNumber(row.total) }}</td>
              <td class="whitespace-nowrap">{{ formatDate(row.due_date) }}</td>
            </tr>
          </SimpleTable>
        </div>

        <div v-if="isGroupMode" class="flex justify-end">
          <dl class="grid min-w-[300px] grid-cols-[1fr_auto] items-baseline gap-x-6 gap-y-1">
            <dt class="text-ink-secondary">DPP</dt>
            <dd class="num-sm text-right">{{ formatCurrency(preview.totals.dpp) }}</dd>
            <dt class="text-ink-secondary">PPN {{ ppnLabel }}</dt>
            <dd class="num-sm text-right">{{ formatCurrency(preview.totals.ppn) }}</dd>
            <dt class="text-body-strong">Total kelompok</dt>
            <dd class="num-md text-right">{{ formatCurrency(preview.totals.total) }}</dd>
          </dl>
        </div>
      </template>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import axios from "axios";

import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import { formatCurrency, formatDate, formatNumber, formatPercentRate, toDateKey, todayDateKey } from "@/utils/format";
import { http } from "@/utils/resourceApi";
import type { BillableDeliveryOrder, InvoicePreview, IssueInvoicesRequest, IssueMode, IssuedInvoices } from "../types";

const MODE_OPTIONS: { value: IssueMode; label: string }[] = [
  { value: "single", label: "Per DO" },
  { value: "group", label: "Kelompok" },
];

const props = defineProps<{ deliveryOrders: BillableDeliveryOrder[]; initialMode: IssueMode }>();

const emit = defineEmits<{ (e: "close"): void; (e: "issued", mode: IssueMode, result: IssuedInvoices): void }>();

const today = todayDateKey();

const mode = ref<IssueMode>(props.initialMode);
const invoiceDate = ref(today);
const preview = ref<InvoicePreview | null>(null);
const previewLoading = ref(false);
const submitting = ref(false);
const errorMessage = ref("");

let previewSequence = 0;

const isGroupMode = computed(() => mode.value === "group");
const first = computed(() => props.deliveryOrders[0]);
const minDate = computed(() =>
  props.deliveryOrders
    .map((order) => toDateKey(order.received_at))
    .reduce((latest, date) => (date > latest ? date : latest), ""),
);
const canGroup = computed(
  () =>
    props.deliveryOrders.length >= 2 &&
    props.deliveryOrders.every((order) => order.po_customer.id === first.value.po_customer.id),
);
const groupBlockedReason = computed(() =>
  props.deliveryOrders.length < 2 ? "Kelompok minimal 2 DO." : "Kelompok hanya untuk DO dari satu PO Customer.",
);
const description = computed(() => {
  const customerNames = [...new Set(props.deliveryOrders.map((order) => order.customer.name))];
  const poNumbers = [...new Set(props.deliveryOrders.map((order) => order.po_customer.customer_po_number ?? "-"))];

  return [customerNames.join(", "), `PO customer ${poNumbers.join(", ")}`].join(" · ");
});
const numberCaption = computed(() =>
  isGroupMode.value
    ? "— nomor urut dibuat saat terbit, akhiran -A, -B, -C mengikuti urutan nomor DO."
    : "— nomor urut dibuat saat terbit, satu nomor per DO.",
);
const ppnLabel = computed(() => formatPercentRate(preview.value?.invoices[0]?.ppn_rate));
const dateError = computed(() => {
  if (!invoiceDate.value) return "Tanggal invoice wajib diisi.";
  if (invoiceDate.value > today) return "Tanggal invoice tidak boleh di masa depan.";
  if (invoiceDate.value < minDate.value) return "Tanggal invoice tidak boleh sebelum DO terakhir diterima.";

  return "";
});
const canSubmit = computed(() => preview.value !== null && !previewLoading.value && dateError.value === "");
const submitText = computed(() => `Terbitkan ${props.deliveryOrders.length} invoice`);

watch([mode, invoiceDate], fetchPreview, { immediate: true });

function buildPayload(): IssueInvoicesRequest {
  return {
    mode: mode.value,
    delivery_order_ids: props.deliveryOrders.map((order) => order.id),
    invoice_date: invoiceDate.value,
  };
}

function messageFrom(error: unknown, fallback: string): string {
  if (axios.isAxiosError(error)) return error.response?.data?.message ?? fallback;

  return fallback;
}

async function fetchPreview() {
  errorMessage.value = "";

  if (dateError.value !== "") {
    preview.value = null;
    return;
  }

  const sequence = ++previewSequence;
  previewLoading.value = true;

  try {
    const response = await http.post("/invoices/preview", buildPayload());
    if (sequence === previewSequence) preview.value = response.data.data;
  } catch (error) {
    if (sequence !== previewSequence) return;

    preview.value = null;
    errorMessage.value = messageFrom(error, "Gagal menghitung pratinjau invoice.");
  } finally {
    if (sequence === previewSequence) previewLoading.value = false;
  }
}

async function submitIssue() {
  if (!canSubmit.value) return;

  submitting.value = true;
  errorMessage.value = "";

  try {
    const response = await http.post("/invoices", buildPayload());
    emit("issued", mode.value, response.data.data);
  } catch (error) {
    errorMessage.value = messageFrom(error, "Gagal menerbitkan invoice.");
  } finally {
    submitting.value = false;
  }
}
</script>
