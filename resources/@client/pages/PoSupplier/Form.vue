<template>
  <FormPage
    :title="pageTitle"
    :description="PAGE_DESCRIPTION"
    size="full"
    layout="sidebar"
    sidebar-width="narrow"
    surface="plain"
    footer-placement="sidebar"
    :show-footer="false"
    :loading="pageLoading || submitting"
    :error="formError"
    @submit="submitForm"
    @cancel="goBack"
  >
    <template #action>
      <Button type="button" variant="white" class="inline-flex items-center gap-2" @click="goBack">
        <Lucide icon="ArrowLeft" class="w-4 h-4" />
        Kembali
      </Button>
    </template>

    <CardSection title="PO">
      <div class="gap-4 grid grid-cols-1 sm:grid-cols-2">
        <DocumentNumberField
          label="Nomor"
          :value="poSupplier?.number ?? null"
          :pattern="numberPattern ?? PO_SUPPLIER_UNNUMBERED_LABEL"
          :loading="numberPatternLoading"
          :hint="numberPatternError"
        />

        <DateField
          v-model="form.po_date"
          label="Tanggal PO"
          required
          placeholder="Pilih tanggal PO"
          :error="headerError('po_date')"
        />

        <div>
          <FormLabel for="po-supplier-supplier">
            Supplier
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            v-if="isSupplierLocked"
            id="po-supplier-supplier"
            :model-value="poSupplier?.supplier?.name ?? ''"
            type="text"
            disabled
          />
          <div v-else>
            <TomSelect
              id="po-supplier-supplier"
              :model-value="String(form.supplier_id)"
              :options="{ placeholder: 'Cari supplier...' }"
              class="w-full"
              :class="headerError('supplier_id') ? 'border-danger-border' : ''"
              @update:model-value="setIdField('supplier_id', $event)"
            >
              <option value="">-- Pilih Supplier --</option>
              <option v-for="option in supplierOptions" :key="option.id" :value="option.id">{{ option.label }}</option>
            </TomSelect>
          </div>
          <small v-if="headerError('supplier_id')" class="!text-danger-text text-caption">{{
            headerError("supplier_id")
          }}</small>
        </div>

        <div>
          <FormLabel for="po-supplier-terminal">Terminal (opsional)</FormLabel>
          <TomSelect
            id="po-supplier-terminal"
            :model-value="String(form.terminal_id)"
            :options="{ placeholder: 'Cari terminal...' }"
            class="w-full"
            :class="headerError('terminal_id') ? 'border-danger-border' : ''"
            @update:model-value="setIdField('terminal_id', $event)"
          >
            <option value="">-- Tanpa Terminal --</option>
            <option v-for="option in terminalOptions" :key="option.id" :value="option.id">{{ option.label }}</option>
          </TomSelect>
          <small v-if="headerError('terminal_id')" class="!text-danger-text text-caption">{{
            headerError("terminal_id")
          }}</small>
        </div>

        <div>
          <FormLabel for="po-supplier-term">
            Metode pembayaran
            <RequiredAsterisk />
          </FormLabel>
          <FormSelect
            id="po-supplier-term"
            v-model="form.payment_term"
            class="w-full"
            :class="headerError('payment_term') ? 'border-danger-border' : ''"
          >
            <option value="">-- Pilih Metode Pembayaran --</option>
            <option v-for="option in PAYMENT_TERM_OPTIONS" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </FormSelect>
          <small v-if="headerError('payment_term')" class="!text-danger-text text-caption">{{
            headerError("payment_term")
          }}</small>
        </div>

        <div v-if="form.payment_term === 'TOP'">
          <FormLabel for="po-supplier-term-days">
            Termin bayar
            <RequiredAsterisk />
          </FormLabel>
          <NumberField
            id="po-supplier-term-days"
            v-model.number="form.payment_term_days"
            suffix="hari"
            :decimals="0"
            :min="1"
            :error="headerError('payment_term_days')"
          />
        </div>
      </div>
    </CardSection>

    <CardSection title="Item">
      <template #action>
        <Button type="button" size="sm" variant="soft-primary" class="inline-flex items-center gap-1.5" @click="addRow">
          <Lucide icon="Plus" class="w-4 h-4" />
          Item
        </Button>
      </template>

      <SimpleTable min-width="55rem">
        <template #head>
          <tr>
            <th class="min-w-[16rem] text-left whitespace-nowrap">Produk</th>
            <th class="w-32 text-right whitespace-nowrap">Volume</th>
            <th class="w-44 text-right whitespace-nowrap">Harga satuan</th>
            <th class="w-28 text-left whitespace-nowrap">Kode pajak</th>
            <th class="w-44 text-right whitespace-nowrap">Jumlah</th>
            <th class="w-12" />
          </tr>
        </template>

        <tr v-for="(row, index) in rows" :key="row.key" class="align-top">
          <td>
            <TomSelect
              :model-value="String(row.product_id)"
              :options="{ placeholder: 'Cari produk...', dropdownParent: 'body' }"
              class="w-full"
              aria-label="Produk"
              :class="rowError(index, 'product_id') ? 'border-danger-border' : ''"
              @update:model-value="setRowProduct(row, $event)"
            >
              <option value="">-- Pilih Produk --</option>
              <option v-for="product in productOptionsFor(row)" :key="product.id_produk" :value="product.id_produk">
                {{ productLabel(product) }}
              </option>
            </TomSelect>
            <small v-if="rowError(index, 'product_id')" class="block !text-danger-text text-caption">{{
              rowError(index, "product_id")
            }}</small>
          </td>
          <td>
            <NumberField
              v-model.number="row.volume"
              :decimals="2"
              :min="0"
              :max="99999.99"
              :suffix="VOLUME_UNIT"
              :error="rowError(index, 'volume')"
            />
          </td>
          <td>
            <NumberField
              v-model.number="row.unit_price"
              :decimals="2"
              :min="0"
              prefix="Rp"
              :error="rowError(index, 'unit_price')"
            />
          </td>
          <td>
            <FormSelect
              v-model="row.tax_code"
              class="w-full"
              aria-label="Kode pajak"
              :class="rowError(index, 'tax_code') ? 'border-danger-border' : ''"
            >
              <option value="">—</option>
              <option v-for="option in TAX_CODE_OPTIONS" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </FormSelect>
            <small v-if="rowError(index, 'tax_code')" class="block !text-danger-text text-caption">{{
              rowError(index, "tax_code")
            }}</small>
          </td>
          <td class="text-right whitespace-nowrap num-sm">
            <div class="flex justify-end items-center h-[2.875rem]">{{ formatCurrency(rowAmount(row)) }}</div>
          </td>
          <td>
            <div class="flex justify-center items-center h-[2.875rem]">
              <Button
                type="button"
                variant="soft-danger"
                title="Hapus baris"
                class="!shadow-none !p-0 !w-8 !h-8"
                :disabled="rows.length <= 1"
                @click="removeRow(row.key)"
              >
                <Lucide icon="Trash2" class="w-4 h-4" />
              </Button>
            </div>
          </td>
        </tr>
      </SimpleTable>
    </CardSection>

    <CardSection title="Syarat &amp; ketentuan">
      <RichTextField v-model="form.terms_and_conditions" :error="headerError('terms_and_conditions')" />
      <small class="block mt-1 !text-ink-tertiary text-caption">Tercetak sebagai lampiran di PDF.</small>
    </CardSection>

    <template #sidebar>
      <CardSection title="Total (pratinjau)">
        <div class="space-y-1.5">
          <div class="flex justify-between items-baseline gap-3">
            <span class="!text-ink-tertiary text-body">Subtotal</span>
            <span class="num-sm">{{ formatCurrency(previewTotals.subtotal) }}</span>
          </div>
          <div class="flex justify-between items-baseline gap-3">
            <span class="!text-ink-tertiary text-body">PPN {{ formatPercentRate(ppnRate) }}</span>
            <span class="num-sm">{{ formatCurrency(previewTotals.ppn) }}</span>
          </div>
          <div class="flex justify-between items-baseline gap-3 pt-2 border-line border-t">
            <span class="text-body-strong">Total</span>
            <span class="!text-primary num-lg">{{ formatCurrency(previewTotals.total) }}</span>
          </div>
          <p class="pt-1 text-caption">Nilai final dihitung saat disimpan.</p>
        </div>

        <div class="mt-4 pt-4 border-line border-t">
          <FormLabel for="po-supplier-notes">Catatan untuk approver</FormLabel>
          <FormTextarea
            id="po-supplier-notes"
            v-model="form.notes"
            rows="3"
            :class="headerError('notes') ? 'border-danger-border' : ''"
          />
          <small class="block mt-1 !text-ink-tertiary text-caption"
            >Dibaca approver saat memutuskan. Tidak tercetak di PDF.</small
          >
          <small v-if="headerError('notes')" class="!text-danger-text text-caption">{{ headerError("notes") }}</small>
        </div>

        <div class="flex flex-col gap-3 mt-4">
          <Button
            type="submit"
            variant="primary"
            class="inline-flex justify-center items-center gap-2"
            :disabled="pageLoading || submitting"
          >
            <Lucide v-if="pageLoading || submitting" icon="Loader2" class="w-4 h-4 animate-spin" />
            <Lucide v-else icon="Save" class="w-4 h-4" />
            Simpan draft
          </Button>

          <Button
            type="button"
            variant="outline-secondary"
            class="inline-flex justify-center items-center gap-2"
            :disabled="pageLoading || submitting"
            @click="goBack"
          >
            <Lucide icon="X" class="w-4 h-4" />
            Batal
          </Button>
        </div>
      </CardSection>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, toRefs } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required, requiredIf } from "@vuelidate/validators";
import axios from "axios";

import Button from "@/components/Base/Button";
import { FormInput, FormLabel, FormSelect, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import TomSelect from "@/components/Base/TomSelect";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import DocumentNumberField from "@/components/SystemDesign/Form/DocumentNumberField.vue";
import FormPage from "@/components/SystemDesign/Form/FormPage.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import RichTextField from "@/components/SystemDesign/Form/RichTextField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useDocumentNumberPreview } from "@/composables/useDocumentNumberPreview";
import {
  DEFAULT_PPN_RATE,
  formatCurrency,
  formatPercentRate,
  toDateKey,
  todayDateKey,
  VOLUME_UNIT,
} from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import { createResourceApi } from "@/utils/resourceApi";
import type {
  ApiResponse,
  PoSupplierDetail,
  PoSupplierPaymentTerm,
  PoSupplierTaxCode,
  SupplierListOption,
  SupplyProductOption,
  TerminalListOption,
} from "@/types";
import { PO_SUPPLIER_UNNUMBERED_LABEL } from "./status";

interface PoSupplierFormRow {
  key: string;
  id: number | null;
  product_id: number | "";
  volume: number | null;
  unit_price: number | null;
  tax_code: PoSupplierTaxCode | "";
}

interface SelectOption {
  id: number;
  label: string;
}

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const poSupplierApi = createResourceApi("/po-suppliers");

const poSupplierId = String(route.params.id ?? "");
const isEditMode = poSupplierId !== "";

const PAGE_DESCRIPTION =
  "Isi supplier, terminal tujuan (opsional), dan item yang dipesan. Pengajuan persetujuan dilakukan dari halaman detail.";
const HEADER_ERROR_KEYS = [
  "supplier_id",
  "terminal_id",
  "po_date",
  "payment_term",
  "payment_term_days",
  "notes",
  "terms_and_conditions",
];
const ROW_ERROR_PATTERN = /^items\.\d+\.(product_id|volume|unit_price|tax_code)$/;
const PAYMENT_TERM_OPTIONS: Array<{ value: PoSupplierPaymentTerm; label: string }> = [
  { value: "CBD", label: "CBD" },
  { value: "COD", label: "COD" },
  { value: "TOP", label: "TOP" },
];
const TAX_CODE_OPTIONS: Array<{ value: PoSupplierTaxCode; label: string }> = [
  { value: "E", label: "E" },
  { value: "EC", label: "EC" },
];

let rowCounter = 0;

const pageLoading = ref(false);
const submitting = ref(false);
const rowsTouched = ref(false);
const formError = ref("");
const serverErrors = ref<Record<string, string>>({});
const poSupplier = ref<PoSupplierDetail | null>(null);
const suppliers = ref<SupplierListOption[]>([]);
const terminals = ref<TerminalListOption[]>([]);
const products = ref<SupplyProductOption[]>([]);
const rows = ref<PoSupplierFormRow[]>([]);

const form = reactive({
  supplier_id: "" as number | "",
  terminal_id: "" as number | "",
  po_date: todayDateKey(),
  payment_term: "" as PoSupplierPaymentTerm | "",
  payment_term_days: null as number | null,
  notes: "",
  terms_and_conditions: "",
});

const pageTitle = computed<string>(() => (isEditMode ? "Edit Supplier PO" : "Tambah Supplier PO"));

const ppnRate = computed<number>(() =>
  isEditMode && poSupplier.value ? Number(poSupplier.value.ppn_rate) : DEFAULT_PPN_RATE,
);

const activeProducts = computed<SupplyProductOption[]>(() =>
  products.value.filter((product) => product.is_active === true),
);

const supplierOptions = computed<SelectOption[]>(() => {
  const options = suppliers.value.map((supplier) => ({ id: supplier.id, label: supplier.name }));
  const saved = poSupplier.value?.supplier;
  if (saved && !options.some((option) => option.id === saved.id)) options.push({ id: saved.id, label: saved.name });
  return options;
});

const terminalOptions = computed<SelectOption[]>(() => {
  const options = terminals.value.map((terminal) => ({ id: terminal.id_terminal, label: terminal.nama_terminal }));
  const saved = poSupplier.value?.terminal;
  if (saved && !options.some((option) => option.id === saved.id_terminal)) {
    options.push({ id: saved.id_terminal, label: saved.nama_terminal });
  }
  return options;
});

const isSupplierLocked = computed<boolean>(() => Boolean(poSupplier.value?.number));

const numberPreviewParams = computed((): Record<string, number> | null => {
  if (form.supplier_id === "") return null;
  if (!isEditMode) return { supplier_id: form.supplier_id };

  const order = poSupplier.value;
  if (!order || order.number !== null || !order.can_update) return null;
  return { supplier_id: form.supplier_id, po_supplier_id: order.id };
});

const {
  pattern: numberPattern,
  loading: numberPatternLoading,
  errorMessage: numberPatternError,
} = useDocumentNumberPreview("po", numberPreviewParams);

const previewTotals = computed(() => {
  const subtotal = rows.value.reduce((sum, row) => sum + rowAmount(row), 0);
  const taxable = rows.value.reduce((sum, row) => (row.tax_code === "E" ? sum + rowAmount(row) : sum), 0);
  const ppn = Math.round(taxable * ppnRate.value);

  return { subtotal, ppn, total: subtotal + ppn };
});

const rowClientErrors = computed<Array<Record<string, string>>>(() =>
  rows.value.map((row) => {
    const errors: Record<string, string> = {};
    if (row.product_id === "") errors.product_id = "Produk wajib dipilih.";
    if (!(Number(row.volume) > 0)) errors.volume = "Volume harus lebih dari 0.";
    if (!(Number(row.unit_price) > 0)) errors.unit_price = "Harga satuan harus lebih dari 0.";
    return errors;
  }),
);

const rules = {
  supplier_id: { required: helpers.withMessage("Supplier wajib dipilih.", required) },
  po_date: { required: helpers.withMessage("Tanggal PO wajib diisi.", required) },
  payment_term: { required: helpers.withMessage("Metode pembayaran wajib dipilih.", required) },
  payment_term_days: {
    requiredIfTop: helpers.withMessage(
      "Termin bayar wajib diisi.",
      requiredIf(() => form.payment_term === "TOP"),
    ),
    minDays: helpers.withMessage(
      "Termin bayar minimal 1 hari dan berupa angka bulat.",
      (value: unknown) => form.payment_term !== "TOP" || (Number.isInteger(Number(value)) && Number(value) >= 1),
    ),
  },
};

const v$ = useVuelidate(rules, toRefs(form));

onMounted(async () => {
  pageLoading.value = true;

  try {
    await fetchOptions();

    if (isEditMode) {
      const ok = await loadPoSupplier();
      if (!ok) return;
    } else {
      addRow();
    }
  } finally {
    pageLoading.value = false;
  }
});

async function fetchOptions(): Promise<void> {
  try {
    const [supplierResponse, terminalResponse, productResponse] = await Promise.all([
      axios.get<ApiResponse<SupplierListOption[]>>("/api/suppliers", { params: { as_list: 1 } }),
      axios.get<ApiResponse<TerminalListOption[]>>("/api/terminals", { params: { as_list: 1 } }),
      axios.get<SupplyProductOption[]>("/api/produks", { params: { as_list: 1 } }),
    ]);

    suppliers.value = supplierResponse.data.data ?? [];
    terminals.value = terminalResponse.data.data ?? [];
    products.value = Array.isArray(productResponse.data) ? productResponse.data : [];
  } catch (e: unknown) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat pilihan supplier, terminal, dan produk."));
  }
}

async function loadPoSupplier(): Promise<boolean> {
  try {
    const { data } = await poSupplierApi.getById(poSupplierId);
    const record = (data as ApiResponse<PoSupplierDetail>).data;
    poSupplier.value = record;

    if (!record.can_update) {
      notifyError("Gagal", "Supplier PO yang sudah diajukan atau disetujui tidak dapat diubah.");
      goToShow();
      return false;
    }

    form.supplier_id = record.supplier?.id ?? "";
    form.terminal_id = record.terminal?.id_terminal ?? "";
    form.po_date = toDateKey(record.po_date);
    form.payment_term = record.payment_term;
    form.payment_term_days = record.payment_term === "TOP" ? record.payment_term_days : null;
    form.notes = record.notes ?? "";
    form.terms_and_conditions = termsToHtml(record.terms_and_conditions);
    rows.value = record.items.map((item) => ({
      key: nextRowKey(),
      id: item.id,
      product_id: item.product?.id ?? "",
      volume: item.volume,
      unit_price: item.unit_price,
      tax_code: item.tax_code ?? "",
    }));

    return true;
  } catch (e: unknown) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data Supplier PO."));
    router.push({ name: "po-suppliers.index" });
    return false;
  }
}

function addRow(): void {
  rows.value.push({ key: nextRowKey(), id: null, product_id: "", volume: null, unit_price: null, tax_code: "" });
}

function removeRow(key: string): void {
  if (rows.value.length <= 1) return;
  rows.value = rows.value.filter((row) => row.key !== key);
  serverErrors.value = {};
}

function nextRowKey(): string {
  rowCounter += 1;
  return `row-${rowCounter}`;
}

async function submitForm(): Promise<void> {
  formError.value = "";
  serverErrors.value = {};
  rowsTouched.value = true;

  const valid = await v$.value.$validate();
  const rowsValid = rows.value.length > 0 && rowClientErrors.value.every((errors) => Object.keys(errors).length === 0);
  if (!valid || !rowsValid) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  submitting.value = true;

  try {
    const payload = buildPayload();
    const { data } = isEditMode
      ? await poSupplierApi.update(poSupplierId, payload)
      : await poSupplierApi.store(payload);
    const body = data as ApiResponse<PoSupplierDetail>;

    success(
      "Berhasil",
      body.message || (isEditMode ? "Supplier PO berhasil diperbarui." : "Supplier PO berhasil dibuat."),
    );
    router.push({ name: "po-suppliers.show", params: { id: isEditMode ? poSupplierId : body.data.id } });
  } catch (e: any) {
    const status = e.response?.status;
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors;

    if (status === 422 && errors && Object.keys(errors).length > 0) {
      applyServerErrors(errors);
    } else if (status === 409 && isEditMode) {
      notifyError("Gagal", actionErrorMessage(e, "Supplier PO sudah berubah dan tidak dapat diubah."));
      goToShow();
    } else if (status === 422) {
      formError.value = actionErrorMessage(e, "Terjadi kesalahan saat menyimpan Supplier PO.");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Terjadi kesalahan saat menyimpan Supplier PO."));
    }
  } finally {
    submitting.value = false;
  }
}

function buildPayload(): Record<string, unknown> {
  return {
    supplier_id: form.supplier_id,
    terminal_id: form.terminal_id === "" ? null : form.terminal_id,
    po_date: form.po_date,
    payment_term: form.payment_term,
    ...(form.payment_term === "TOP" ? { payment_term_days: form.payment_term_days } : {}),
    notes: nullable(form.notes),
    terms_and_conditions: nullable(form.terms_and_conditions),
    items: rows.value.map((row) => ({
      ...(row.id !== null ? { id: row.id } : {}),
      product_id: row.product_id,
      volume: row.volume,
      unit_price: row.unit_price,
      tax_code: row.tax_code || null,
    })),
  };
}

function applyServerErrors(errors: Record<string, string[]>): void {
  serverErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0] ?? ""]));

  const unmapped = Object.entries(errors)
    .filter(([key]) => !HEADER_ERROR_KEYS.includes(key) && !ROW_ERROR_PATTERN.test(key))
    .flatMap(([, messages]) => messages);
  formError.value = unmapped.join("\n");
}

function goBack(): void {
  if (isEditMode) {
    goToShow();
    return;
  }
  router.push({ name: "po-suppliers.index" });
}

function goToShow(): void {
  router.push({ name: "po-suppliers.show", params: { id: poSupplierId } });
}

function headerError(field: keyof typeof form): string {
  const vuelidateField = (v$.value as Record<string, any>)[field];
  return vuelidateField?.$errors?.[0]?.$message?.toString() || serverErrors.value[field] || "";
}

function rowError(index: number, field: string): string {
  const local = rowsTouched.value ? (rowClientErrors.value[index]?.[field] ?? "") : "";
  return local || serverErrors.value[`items.${index}.${field}`] || "";
}

function rowAmount(row: PoSupplierFormRow): number {
  return Math.round((Number(row.volume) || 0) * (Number(row.unit_price) || 0));
}

function productLabel(product: SupplyProductOption): string {
  return [product.nama_produk, product.ukuran?.nama_ukuran].filter(Boolean).join(" ");
}

function productOptionsFor(row: PoSupplierFormRow): SupplyProductOption[] {
  if (row.product_id === "" || activeProducts.value.some((product) => product.id_produk === row.product_id)) {
    return activeProducts.value;
  }

  const saved = poSupplier.value?.items.find((item) => item.product?.id === row.product_id)?.product;
  if (!saved) return activeProducts.value;

  return [
    ...activeProducts.value,
    { id_produk: saved.id, nama_produk: saved.name, is_active: false, ukuran: { nama_ukuran: saved.size } },
  ];
}

function setIdField(field: "supplier_id" | "terminal_id", value: string | string[]): void {
  const id = Number(Array.isArray(value) ? value[0] : value);
  form[field] = Number.isInteger(id) && id > 0 ? id : "";
}

function setRowProduct(row: PoSupplierFormRow, value: string | string[]): void {
  const id = Number(Array.isArray(value) ? value[0] : value);
  row.product_id = Number.isInteger(id) && id > 0 ? id : "";
}

function termsToHtml(value: string | null): string {
  if (!value) return "";
  if (/<\/?[a-z][a-z0-9]*\b[^<>]*>/i.test(value)) return value;

  return value
    .split(/\r?\n/)
    .filter((line) => line.trim() !== "")
    .map((line) => `<p>${line.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")}</p>`)
    .join("");
}

function nullable(value: string): string | null {
  const trimmed = value.trim();
  return trimmed === "" ? null : trimmed;
}
</script>
