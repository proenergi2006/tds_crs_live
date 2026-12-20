<template>
  <FormModal
    :open="open"
    :title="title"
    :description="periodLabel ? `Periode: ${periodLabel}` : undefined"
    :loading="loading"
    :error="submitError"
    :size="showPricingSection ? 'xl' : 'md'"
    :submit-text="submitText"
    submit-icon="Save"
    @close="handleClose"
    @submit="submit"
  >
    <div class="gap-y-6 grid grid-cols-1" :class="{ 'lg:grid-cols-2': showPricingSection }">
      <section :class="{ 'lg:pr-8': showPricingSection }">
        <div class="mb-3 pb-2 border-line border-b text-overline">Informasi Utama &amp; Modal</div>

        <div class="space-y-4">
          <div class="gap-4 grid grid-cols-1 sm:grid-cols-3">
            <div>
              <FormLabel class="block !mb-1 text-form-label"
                >Cabang
                <RequiredAsterisk />
              </FormLabel>
              <Combobox
                :model-value="form.branch_id"
                :options="cabangOptions"
                placeholder="Pilih cabang..."
                :disabled="procurementLocked"
                :invalid="Boolean(errors.branch_id)"
                @update:model-value="(val) => (form.branch_id = String(val ?? ''))"
              />
              <small v-if="errors.branch_id" class="!text-danger-text text-caption">{{ errors.branch_id }}</small>
            </div>

            <div class="sm:col-span-2">
              <FormLabel class="block !mb-1 text-form-label"
                >Produk
                <RequiredAsterisk />
              </FormLabel>
              <Combobox
                :model-value="form.product_id"
                :options="produkOptions"
                placeholder="Pilih produk..."
                :disabled="procurementLocked"
                :invalid="Boolean(errors.product_id)"
                @update:model-value="(val) => (form.product_id = String(val ?? ''))"
              >
                <template #option="{ option, selected }">
                  <div class="flex flex-1 flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
                    <span class="text-body-strong truncate">{{ option.label }}</span>
                    <span
                      v-if="option.description"
                      class="inline-block bg-subtle px-1.5 py-0.5 border border-line-strong rounded-md text-ink-secondary num-micro"
                    >
                      {{ option.description }}
                    </span>
                  </div>
                  <Lucide v-if="selected" icon="Check" class="h-4 w-4 shrink-0 text-primary-text" />
                </template>
              </Combobox>
              <small v-if="errors.product_id" class="!text-danger-text text-caption">{{ errors.product_id }}</small>
            </div>
          </div>

          <template v-if="showCogs">
            <div>
              <FormLabel class="block !mb-1 text-form-label"
                >Basis Harga Beli
                <RequiredAsterisk />
                <InfoTip :content="PRICE_FIELD_HINTS.cogs_basis" />
              </FormLabel>
              <div class="flex flex-wrap gap-x-6 gap-y-2 pt-1">
                <FormCheck>
                  <FormCheck.Input
                    id="cogs-basis-loco"
                    v-model="form.cogs_basis"
                    type="radio"
                    value="loco"
                    :disabled="isReadonly('cogs_material_price')"
                    @update:model-value="handleCogsBasisChange"
                  />
                  <FormCheck.Label htmlFor="cogs-basis-loco">Loco</FormCheck.Label>
                </FormCheck>
                <FormCheck>
                  <FormCheck.Input
                    id="cogs-basis-franco"
                    v-model="form.cogs_basis"
                    type="radio"
                    value="franco"
                    :disabled="isReadonly('cogs_material_price')"
                    @update:model-value="handleCogsBasisChange"
                  />
                  <FormCheck.Label htmlFor="cogs-basis-franco">Franco</FormCheck.Label>
                </FormCheck>
              </div>
              <small v-if="errors.cogs_basis" class="!text-danger-text text-caption">{{ errors.cogs_basis }}</small>
            </div>

            <div class="flex sm:flex-row flex-col">
              <div class="flex-1 min-w-0">
                <FormLabel class="block !mb-1 text-form-label">
                  COGS Material
                  <RequiredAsterisk v-if="!isReadonly('cogs_material_price')" />
                  <InfoTip :content="PRICE_FIELD_HINTS.cogs_material_price" />
                </FormLabel>
                <NumberField
                  format="currency"
                  :model-value="form.cogs_material_price"
                  placeholder="0"
                  :readonly="isReadonly('cogs_material_price')"
                  :error="errors.cogs_material_price"
                  @update:model-value="updateMoney('cogs_material_price', $event)"
                />
              </div>

              <Transition
                enter-active-class="overflow-hidden transition-all duration-300 ease-out"
                leave-active-class="overflow-hidden transition-all duration-200 ease-in"
                enter-from-class="opacity-0 max-h-0 !mt-0 sm:!ml-0 sm:!basis-0"
                leave-to-class="opacity-0 max-h-0 !mt-0 sm:!ml-0 sm:!basis-0"
              >
                <div
                  v-if="form.cogs_basis === 'franco'"
                  class="sm:flex-none mt-4 sm:mt-0 sm:ml-4 min-w-0 max-h-40 sm:basis-[calc(50%-0.5rem)]"
                >
                  <FormLabel class="block !mb-1 text-form-label whitespace-nowrap">
                    COGS Transport
                    <RequiredAsterisk v-if="!isReadonly('cogs_transport_price')" />
                    <InfoTip :content="PRICE_FIELD_HINTS.cogs_transport_price" />
                  </FormLabel>
                  <NumberField
                    format="currency"
                    :model-value="form.cogs_transport_price"
                    placeholder="0"
                    :readonly="isReadonly('cogs_transport_price')"
                    :error="errors.cogs_transport_price"
                    @update:model-value="updateMoney('cogs_transport_price', $event)"
                  />
                </div>
              </Transition>
            </div>
          </template>

          <Transition
            enter-active-class="overflow-hidden transition-all duration-300 ease-out"
            leave-active-class="overflow-hidden transition-all duration-200 ease-in"
            enter-from-class="opacity-0 max-h-0 !mt-0"
            leave-to-class="opacity-0 max-h-0 !mt-0"
          >
            <div v-if="showCogs && form.cogs_basis === 'franco' && mode === 'edit'" class="max-h-60">
              <div class="gap-3 grid grid-cols-1 sm:grid-cols-2 bg-subtle p-3 border border-line rounded-lg">
                <div>
                  <div class="text-form-label">
                    Margin Transport
                    <InfoTip :content="PRICE_FIELD_HINTS.margin_transport_amount" />
                  </div>
                  <div class="mt-1 num-md">{{ marginTransport !== null ? formatCurrency(marginTransport) : "-" }}</div>
                  <div class="text-caption">Diisi Logistik</div>
                </div>
                <div>
                  <div class="text-form-label">
                    Harga Transport
                    <InfoTip :content="PRICE_FIELD_HINTS.transport_price" />
                  </div>
                  <div class="mt-1 num-md">
                    {{ francoTransportPriceValue !== null ? formatCurrency(francoTransportPriceValue) : "-" }}
                  </div>
                  <div v-if="francoTransportPriceValue === null" class="text-caption">
                    Menunggu margin transport dari Logistik
                  </div>
                  <div v-else class="text-caption">Harga untuk Penawaran</div>
                </div>
              </div>
            </div>
          </Transition>

          <div>
            <FormLabel class="block !mb-1 text-form-label">Catatan (Opsional)</FormLabel>
            <FormTextarea
              v-model="form.notes"
              rows="2"
              placeholder="Catatan tambahan baris harga..."
              :disabled="procurementLocked"
            />
          </div>
        </div>
      </section>

      <section v-if="showPricingSection" class="lg:pl-8 lg:border-line lg:border-l">
        <div class="mb-3 pb-2 border-line border-b">
          <div class="text-overline">Struktur Harga &amp; Tier Approval</div>
        </div>

        <div class="space-y-4">
          <div v-if="showMargin || showPriceList" class="items-start gap-4 grid grid-cols-1 sm:grid-cols-2">
            <div v-if="showMargin">
              <FormLabel class="block !mb-1 text-form-label"
                >Margin Material
                <RequiredAsterisk v-if="canSetPriceList" />
                <InfoTip :content="PRICE_FIELD_HINTS.margin_material_amount" />
              </FormLabel>
              <NumberField
                format="currency"
                :model-value="form.margin_material_amount"
                placeholder="0"
                :readonly="isReadonly('margin_material_amount')"
                :error="errors.margin_material_amount"
                @update:model-value="updateMoney('margin_material_amount', $event)"
              />
            </div>

            <div v-if="showPriceList" class="space-y-4">
              <div v-if="visibleMoneyFields.includes('price_list')">
                <FormLabel class="block !mb-1 text-form-label"
                  >Price List TDS
                  <InfoTip :content="PRICE_FIELD_HINTS.price_list" />
                </FormLabel>
                <NumberField format="currency" :model-value="form.price_list" placeholder="0" readonly />
              </div>

              <div v-if="visibleMoneyFields.includes('price_list_pe')">
                <FormLabel class="block !mb-1 text-form-label">
                  Price List PE
                  <RequiredAsterisk v-if="canSetPriceList" />
                  <InfoTip :content="PRICE_FIELD_HINTS.price_list" />
                </FormLabel>
                <NumberField
                  format="currency"
                  :model-value="form.price_list_pe"
                  placeholder="0"
                  :readonly="isReadonly('price_list_pe')"
                  :error="errors.price_list_pe"
                  @update:model-value="updateMoney('price_list_pe', $event)"
                />
              </div>
            </div>
          </div>

          <div v-if="showApproval" class="bg-subtle p-4 border border-line rounded-lg">
            <div class="mb-3 text-form-label">
              Price Tier Approval
              <InfoTip :content="PRICE_FIELD_HINTS.tier_limits" />
            </div>
            <div class="space-y-3">
              <div class="items-start gap-4 grid grid-cols-3">
                <FormLabel class="!mb-0 pt-3 text-form-label"
                  >Tier I (BM)
                  <RequiredAsterisk v-if="canSetPriceList" />
                </FormLabel>
                <div class="col-span-2">
                  <NumberField
                    format="currency"
                    :model-value="form.bm_price"
                    placeholder="0"
                    :readonly="isReadonly('bm_price')"
                    :error="errors.bm_price"
                    @update:model-value="updateMoney('bm_price', $event)"
                  />
                </div>
              </div>

              <div class="items-start gap-4 grid grid-cols-3">
                <FormLabel class="!mb-0 pt-3 text-form-label"
                  >Tier II (OM)
                  <RequiredAsterisk v-if="canSetPriceList" />
                </FormLabel>
                <div class="col-span-2">
                  <NumberField
                    format="currency"
                    :model-value="form.om_price"
                    placeholder="0"
                    :readonly="isReadonly('om_price')"
                    :error="errors.om_price"
                    @update:model-value="updateMoney('om_price', $event)"
                  />
                </div>
              </div>

              <div class="items-start gap-4 grid grid-cols-3">
                <FormLabel class="!mb-0 pt-3 text-form-label"
                  >Tier III (CEO)
                  <RequiredAsterisk v-if="canSetPriceList" />
                </FormLabel>
                <div class="col-span-2">
                  <NumberField
                    format="currency"
                    :model-value="form.ceo_price"
                    placeholder="0"
                    :readonly="isReadonly('ceo_price')"
                    :error="errors.ceo_price"
                    @update:model-value="updateMoney('ceo_price', $event)"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import axios from "axios";

import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import InfoTip from "@/components/SystemDesign/Data/InfoTip.vue";
import Lucide from "@/components/Base/Lucide";
import { FormCheck, FormLabel, FormTextarea } from "@/components/Base/Form";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { formatCurrency } from "@/utils/format";

import { PRICE_FIELD_HINTS, francoTransportPrice } from "./priceFieldHints";

type MoneyField =
  | "price_list"
  | "price_list_pe"
  | "bm_price"
  | "cogs_material_price"
  | "cogs_transport_price"
  | "margin_material_amount"
  | "om_price"
  | "ceo_price";

type EditableProductPrice = {
  id: number;
  price_period_id: number;
  branch_id: number | string;
  product_id: number | string;
  price_list: string | number | null;
  price_list_pe: string | number | null;
  bm_price: string | number | null;
  cogs_material_price: string | number | null;
  cogs_transport_price: string | number | null;
  margin_material_amount: string | number | null;
  margin_transport_amount?: string | number | null;
  om_price: string | number | null;
  ceo_price: string | number | null;
  cogs_basis: string | null;
  notes: string | null;
};

const props = defineProps<{
  open: boolean;
  mode: "create" | "edit";
  productPrice?: EditableProductPrice | null;
  pricePeriodId: number | null;
  periodLabel?: string;
  cabangs: any[];
  produks: any[];
}>();

const emit = defineEmits<{ (e: "close"): void; (e: "saved"): void }>();

const auth = useAuthStore();
const { success, error: notifyError } = useNotification();

const loading = ref(false);

const title = computed(() => (props.mode === "edit" ? "Edit Baris Harga Produk" : "Tambah Baris Harga Produk"));
const submitText = computed(() => (props.mode === "edit" ? "Simpan Perubahan" : "Simpan Baris"));

const canSetCogs = computed(() => auth.can("product-price.manage"));
const canSetPriceList = computed(() => auth.can("product-price.verify"));

const form = reactive({
  branch_id: "",
  product_id: "",
  price_list: 0,
  price_list_pe: 0,
  bm_price: 0,
  cogs_material_price: 0,
  cogs_transport_price: 0,
  margin_material_amount: 0,
  om_price: 0,
  ceo_price: 0,
  cogs_basis: "",
  notes: "",
});

const errors = reactive<Record<string, string | undefined>>({});
const submitError = ref<string | null>(null);

const cabangOptions = computed<SelectOption[]>(() =>
  props.cabangs.map((cabang) => ({ value: String(cabang.id_cabang), label: cabang.nama_cabang })),
);

const produkOptions = computed<SelectOption[]>(() =>
  props.produks.map((produk) => {
    const ukuran = produk.ukuran?.nama_ukuran || "";
    const satuan = produk.ukuran?.satuan?.nama_satuan || "";
    const sizeLabel = ukuran ? `${ukuran}${satuan ? " " + satuan : ""}` : "";

    return { value: String(produk.id_produk), label: produk.nama_produk, description: sizeLabel || undefined };
  }),
);

const visibleMoneyFields = computed<MoneyField[]>(() => {
  if (canSetCogs.value && !canSetPriceList.value) return ["cogs_material_price", "cogs_transport_price"];

  return [
    "cogs_material_price",
    "cogs_transport_price",
    "margin_material_amount",
    "price_list",
    "price_list_pe",
    "bm_price",
    "om_price",
    "ceo_price",
  ];
});

const marginTransport = computed(() =>
  props.mode === "edit" ? (props.productPrice?.margin_transport_amount ?? null) : null,
);
const francoTransportPriceValue = computed(() =>
  form.cogs_basis === "franco" ? francoTransportPrice(form.cogs_transport_price || null, marginTransport.value) : null,
);

const procurementLocked = computed(() => !canSetCogs.value);

const showCogs = computed(() => visibleMoneyFields.value.includes("cogs_material_price"));
const showMargin = computed(() => visibleMoneyFields.value.includes("margin_material_amount"));
const showPriceList = computed(
  () => visibleMoneyFields.value.includes("price_list") || visibleMoneyFields.value.includes("price_list_pe"),
);
const showApproval = computed(() =>
  (["bm_price", "om_price", "ceo_price"] as MoneyField[]).some((f) => visibleMoneyFields.value.includes(f)),
);
const showPricingSection = computed(() => showMargin.value || showPriceList.value || showApproval.value);

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;

    if (props.mode === "edit" && props.productPrice) {
      fillFromRow(props.productPrice);
    } else {
      resetForm();
    }
  },
);

function fillFromRow(row: EditableProductPrice) {
  resetForm();
  form.branch_id = row.branch_id != null ? String(row.branch_id) : "";
  form.product_id = row.product_id != null ? String(row.product_id) : "";
  form.cogs_basis = row.cogs_basis ?? "";
  form.notes = row.notes ?? "";
  form.cogs_material_price = toIntMoney(row.cogs_material_price);
  form.cogs_transport_price = toIntMoney(row.cogs_transport_price);
  form.margin_material_amount = toIntMoney(row.margin_material_amount);
  form.price_list = toIntMoney(row.price_list);
  form.price_list_pe = toIntMoney(row.price_list_pe);
  form.bm_price = toIntMoney(row.bm_price);
  form.om_price = toIntMoney(row.om_price);
  form.ceo_price = toIntMoney(row.ceo_price);
}

function resetForm() {
  form.branch_id = "";
  form.product_id = "";
  form.price_list = 0;
  form.price_list_pe = 0;
  form.bm_price = 0;
  form.cogs_material_price = 0;
  form.cogs_transport_price = 0;
  form.margin_material_amount = 0;
  form.om_price = 0;
  form.ceo_price = 0;
  form.cogs_basis = "";
  form.notes = "";
  Object.keys(errors).forEach((k) => (errors[k] = undefined));
  submitError.value = null;
}

function isReadonly(field: MoneyField) {
  if (field === "price_list") return true;
  if (canSetCogs.value && !canSetPriceList.value) {
    return field !== "cogs_material_price" && field !== "cogs_transport_price";
  }
  if (canSetPriceList.value) return field === "cogs_material_price" || field === "cogs_transport_price";

  return true;
}

function toIntMoney(value: unknown): number {
  if (value === null || value === undefined || value === "") return 0;
  if (typeof value === "number") return Math.trunc(value);

  const text = String(value).trim();

  if (/^\d+\.\d{1,2}$/.test(text)) {
    return Math.trunc(Number.parseFloat(text));
  }

  const normalized = text.split(",")[0].replace(/[^\d]/g, "");
  return normalized ? parseInt(normalized, 10) : 0;
}

function recomputePriceList() {
  const total = toIntMoney(form.cogs_material_price) + toIntMoney(form.margin_material_amount);
  form.price_list = total;
  form.price_list_pe = total;
}

function updateMoney(field: MoneyField, value: number) {
  if (isReadonly(field)) return;

  form[field] = toIntMoney(value);

  if (field === "cogs_material_price" || field === "cogs_transport_price" || field === "margin_material_amount") {
    recomputePriceList();
  }
}

function handleCogsBasisChange() {
  if (form.cogs_basis === "loco") {
    form.cogs_transport_price = 0;
  }
  recomputePriceList();
}

function validate(): boolean {
  Object.keys(errors).forEach((k) => (errors[k] = undefined));

  if (!form.branch_id) errors.branch_id = "Cabang wajib dipilih";
  if (!form.product_id) errors.product_id = "Produk wajib dipilih";
  if (!form.cogs_basis) errors.cogs_basis = "Basis Harga Beli wajib dipilih";

  if (showCogs.value && !isReadonly("cogs_material_price") && toIntMoney(form.cogs_material_price) <= 0) {
    errors.cogs_material_price = "COGS Material wajib diisi";
  }

  if (
    form.cogs_basis === "franco" &&
    !isReadonly("cogs_transport_price") &&
    toIntMoney(form.cogs_transport_price) <= 0
  ) {
    errors.cogs_transport_price = "COGS Transport wajib diisi";
  }

  if (canSetPriceList.value) {
    if (toIntMoney(form.margin_material_amount) <= 0) errors.margin_material_amount = "Margin Material wajib diisi";
    if (toIntMoney(form.price_list_pe) <= 0) errors.price_list_pe = "Price List PE wajib diisi";
    if (toIntMoney(form.price_list) <= 0) errors.price_list = "Price List TDS wajib diisi";
    if (toIntMoney(form.bm_price) <= 0) errors.bm_price = "Tier I wajib diisi";
    if (toIntMoney(form.om_price) <= 0) errors.om_price = "Tier II wajib diisi";
    if (toIntMoney(form.ceo_price) <= 0) errors.ceo_price = "Tier III wajib diisi";
  }

  return !Object.values(errors).some(Boolean);
}

async function submit() {
  submitError.value = null;

  if (!validate()) return;

  const periodId = props.productPrice?.price_period_id ?? props.pricePeriodId;
  if (!periodId) {
    submitError.value = "Periode harga tidak ditemukan.";
    return;
  }

  const payload: Record<string, any> = {
    price_period_id: periodId,
    branch_id: Number(form.branch_id),
    product_id: Number(form.product_id),
    cogs_basis: form.cogs_basis,
    notes: form.notes || null,
  };

  if (canSetCogs.value) {
    payload.cogs_material_price = toIntMoney(form.cogs_material_price);
    payload.cogs_transport_price = form.cogs_basis === "franco" ? toIntMoney(form.cogs_transport_price) : null;
  }

  if (canSetPriceList.value) {
    payload.price_list = toIntMoney(form.price_list);
    payload.price_list_pe = toIntMoney(form.price_list_pe);
    payload.margin_material_amount = toIntMoney(form.margin_material_amount);
    payload.bm_price = toIntMoney(form.bm_price);
    payload.om_price = toIntMoney(form.om_price);
    payload.ceo_price = toIntMoney(form.ceo_price);
  }

  loading.value = true;
  try {
    if (props.mode === "edit" && props.productPrice) {
      await axios.put(`/api/product-prices/${props.productPrice.id}`, payload);
    } else {
      await axios.post("/api/product-prices", payload);
    }

    success(
      "Berhasil",
      props.mode === "edit" ? "Baris harga produk berhasil diperbarui." : "Baris harga produk berhasil ditambahkan.",
    );
    emit("saved");
    emit("close");
  } catch (e: any) {
    const message = e.response?.data?.message ?? "Gagal menyimpan baris harga produk.";
    submitError.value = message;
    notifyError("Gagal", message);
  } finally {
    loading.value = false;
  }
}

function handleClose() {
  if (loading.value) return;
  emit("close");
}
</script>
