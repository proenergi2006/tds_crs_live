<template>
  <FormModal
    :open="open"
    :title="`Catat Goods Receipt — ${poSupplierNumberLabel(poSupplier.number)}`"
    size="xl"
    submit-text="Simpan GR"
    :loading="submitting"
    :error="formError"
    :submit-blockers="submitBlockers"
    @close="emit('close')"
    @submit="submit"
  >
    <div class="space-y-4">
      <div class="gap-4 grid grid-cols-1 sm:grid-cols-2">
        <DocumentNumberField label="Nomor" pattern="Terbit otomatis saat disimpan" />

        <div>
          <FormLabel>Supplier</FormLabel>
          <div class="text-body">{{ poSupplier.supplier?.name ?? "-" }}</div>
        </div>

        <div>
          <FormLabel>Terminal</FormLabel>
          <div class="text-body">{{ poSupplier.terminal?.nama_terminal ?? "-" }}</div>
        </div>

        <DateField
          v-model="form.received_at"
          label="Tgl terima"
          required
          placeholder="Pilih tanggal terima"
          :disabled="submitting"
          :error="serverErrors.received_at"
        />

        <div>
          <FormLabel for="goods-receipt-received-by"
            >Diterima oleh
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            id="goods-receipt-received-by"
            v-model="form.received_by_name"
            :disabled="submitting"
            :class="serverErrors.received_by_name ? 'border-danger-border' : ''"
          />
          <small v-if="serverErrors.received_by_name" class="block input-error-text">
            {{ serverErrors.received_by_name }}
          </small>
        </div>
      </div>

      <FileUploadField
        v-model="form.file"
        label="Dokumen GR"
        accept=".pdf,.jpg,.jpeg,.png"
        :max-size-mb="5"
        :disabled="submitting"
        :error="serverErrors.file"
        hint="Opsional. PDF, JPG, atau PNG maksimal 5MB."
      />

      <SimpleTable min-width="720px">
        <template #head>
          <tr>
            <th class="text-left whitespace-nowrap">Produk</th>
            <th class="w-36 text-right whitespace-nowrap">Sisa PO</th>
            <th class="w-48 text-right whitespace-nowrap">Volume diakui</th>
          </tr>
        </template>

        <tr v-for="(row, index) in rows" :key="row.poSupplierItemId" class="align-top">
          <td class="min-w-[14rem]">
            <FormSelect v-model="row.productId" class="w-full" aria-label="Produk" :disabled="submitting">
              <option v-for="product in productOptionsFor(row)" :key="product.id_produk" :value="product.id_produk">
                {{ productLabel(product) }}
              </option>
            </FormSelect>
            <Badge v-if="row.productId !== row.poProductId" variant="soft-pending" class="mt-1">Beda dari PO</Badge>
          </td>
          <td>
            <div class="flex justify-end items-center h-[2.875rem] num-sm whitespace-nowrap">
              {{ remainingLabel(row) }}
            </div>
          </td>
          <td class="min-w-[12rem]">
            <NumberField
              v-model.number="row.receivedVolume"
              :decimals="2"
              :min="0"
              :suffix="VOLUME_UNIT"
              :disabled="submitting"
              :error="rowErrors[index]"
              @update:model-value="clearRowError(index)"
            />
          </td>
        </tr>

        <tr v-if="!rows.length">
          <td colspan="3" class="!py-6 text-body text-center">Tidak ada item dengan sisa PO.</td>
        </tr>
      </SimpleTable>

      <p class="text-caption">Item dengan volume kosong tidak ikut dicatat.</p>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, toRefs, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import { FormInput, FormLabel, FormSelect } from "@/components/Base/Form";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import DocumentNumberField from "@/components/SystemDesign/Form/DocumentNumberField.vue";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { poSupplierNumberLabel } from "@/pages/PoSupplier/status";
import { formatNumber, todayDateKey, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, GoodsReceiptDetail, PoSupplierDetail, SupplyProductOption } from "@/types";

interface GoodsReceiptFormRow {
  poSupplierItemId: number;
  poProductId: number | null;
  poProductLabel: string;
  productId: number | "";
  remaining: number;
  receivedVolume: number | null;
}

const props = defineProps<{ open: boolean; poSupplier: PoSupplierDetail }>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "saved", receipt: GoodsReceiptDetail): void;
  (e: "conflict"): void;
}>();

const { error: notifyError } = useNotification();
const auth = useAuthStore();

const HEADER_ERROR_KEYS = ["received_at", "received_by_name", "file"];
const ROW_ERROR_PATTERN = /^items\.(\d+)\./;

const form = reactive({ received_at: todayDateKey(), received_by_name: "", file: null as File | null });

const rows = ref<GoodsReceiptFormRow[]>([]);
const products = ref<SupplyProductOption[]>([]);
const serverErrors = ref<Record<string, string>>({});
const rowErrors = ref<Record<number, string>>({});
const formError = ref<string | null>(null);
const submitting = ref(false);

const activeProducts = computed<SupplyProductOption[]>(() =>
  products.value.filter((product) => product.is_active === true),
);

const filledRows = computed<GoodsReceiptFormRow[]>(() => rows.value.filter((row) => Number(row.receivedVolume) > 0));

const rules = {
  received_at: { required: helpers.withMessage("Tanggal terima wajib diisi.", (value: string) => value !== "") },
  received_by_name: {
    required: helpers.withMessage("Nama penerima wajib diisi.", (value: string) => value.trim() !== ""),
  },
};

const v$ = useVuelidate(rules, toRefs(form));

const submitBlockers = computed<string[]>(() => {
  const blockers = v$.value.$silentErrors.map((error) => String(error.$message));
  if (filledRows.value.length === 0) blockers.push("Isi volume diakui minimal satu item.");
  rows.value.forEach((row, index) => {
    if (exceedsRemaining(row)) blockers.push(`Volume baris ${index + 1} melebihi sisa PO (${remainingLabel(row)}).`);
  });
  return blockers;
});

watch(
  () => props.open,
  async (isOpen) => {
    if (!isOpen) return;
    resetForm();
    await fetchOptions();
  },
);

function resetForm(): void {
  form.received_at = todayDateKey();
  form.received_by_name = auth.user?.name ?? "";
  form.file = null;
  rows.value = props.poSupplier.items
    .filter((item) => item.realization.remaining > 0)
    .map((item) => ({
      poSupplierItemId: item.id,
      poProductId: item.product?.id ?? null,
      poProductLabel: [item.product?.name, item.product?.size].filter(Boolean).join(" ") || "-",
      productId: item.product?.id ?? "",
      remaining: item.realization.remaining,
      receivedVolume: null,
    }));
  serverErrors.value = {};
  rowErrors.value = {};
  formError.value = null;
  v$.value.$reset();
}

function clearRowError(index: number): void {
  if (!rowErrors.value[index]) return;
  const { [index]: _removed, ...rest } = rowErrors.value;
  rowErrors.value = rest;
}

async function fetchOptions(): Promise<void> {
  try {
    const productResponse = await axios.get<SupplyProductOption[]>("/api/produks", { params: { as_list: 1 } });

    products.value = Array.isArray(productResponse.data) ? productResponse.data : [];
  } catch (e: unknown) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat pilihan produk."));
  }
}

async function submit(): Promise<void> {
  serverErrors.value = {};
  rowErrors.value = {};
  formError.value = null;

  if (submitBlockers.value.length > 0) return;

  submitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<GoodsReceiptDetail>>("/api/goods-receipts", buildPayload(), {
      headers: { "Content-Type": "multipart/form-data" },
    });
    emit("saved", data.data);
    emit("close");
  } catch (e: any) {
    const status = e.response?.status;
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors;

    if (status === 422 && errors && Object.keys(errors).length > 0) {
      applyServerErrors(errors);
    } else if (status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Supplier PO tidak dapat menerima Goods Receipt."));
      emit("conflict");
      emit("close");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menyimpan Goods Receipt."));
    }
  } finally {
    submitting.value = false;
  }
}

function buildPayload(): FormData {
  const payload = new FormData();
  payload.append("po_supplier_id", String(props.poSupplier.id));
  payload.append("received_at", form.received_at);
  payload.append("received_by_name", form.received_by_name.trim());

  if (form.file) payload.append("file", form.file);

  filledRows.value.forEach((row, index) => {
    payload.append(`items[${index}][po_supplier_item_id]`, String(row.poSupplierItemId));
    payload.append(`items[${index}][received_volume]`, Number(row.receivedVolume).toFixed(2));
    if (row.productId !== "" && row.productId !== row.poProductId) {
      payload.append(`items[${index}][product_id]`, String(row.productId));
    }
  });

  return payload;
}

function applyServerErrors(errors: Record<string, string[]>): void {
  const nextServerErrors: Record<string, string> = {};
  const nextRowErrors: Record<number, string> = {};
  const unmapped: string[] = [];

  Object.entries(errors).forEach(([key, messages]) => {
    const filledIndex = Number(ROW_ERROR_PATTERN.exec(key)?.[1]);
    const filledRow = Number.isInteger(filledIndex) ? filledRows.value[filledIndex] : undefined;
    const rowIndex = filledRow ? rows.value.indexOf(filledRow) : -1;

    if (rowIndex >= 0) {
      nextRowErrors[rowIndex] = nextRowErrors[rowIndex] ?? messages[0] ?? "";
    } else if (HEADER_ERROR_KEYS.includes(key)) {
      nextServerErrors[key] = messages[0] ?? "";
    } else {
      unmapped.push(...messages);
    }
  });

  serverErrors.value = nextServerErrors;
  rowErrors.value = nextRowErrors;
  formError.value = unmapped.join("\n") || null;
}

function productLabel(product: SupplyProductOption): string {
  return [product.nama_produk, product.ukuran?.nama_ukuran].filter(Boolean).join(" ");
}

function productOptionsFor(row: GoodsReceiptFormRow): SupplyProductOption[] {
  if (row.poProductId === null || activeProducts.value.some((product) => product.id_produk === row.poProductId)) {
    return activeProducts.value;
  }

  return [
    ...activeProducts.value,
    { id_produk: row.poProductId, nama_produk: row.poProductLabel, is_active: false, ukuran: null },
  ];
}

function exceedsRemaining(row: GoodsReceiptFormRow): boolean {
  return Number(row.receivedVolume) > row.remaining;
}

function remainingLabel(row: GoodsReceiptFormRow): string {
  return `${formatNumber(row.remaining)} ${VOLUME_UNIT}`;
}
</script>
