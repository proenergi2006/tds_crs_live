<template>
  <FormPage
    :title="pageTitle"
    :description="pageDescription"
    size="full"
    surface="plain"
    :show-footer="false"
    :loading="pageLoading || submitting"
    :error="formError"
    @submit="submit"
  >
    <template #action>
      <Button type="button" variant="white" class="inline-flex items-center gap-2" @click="goBack">
        <Lucide icon="ArrowLeft" class="w-4 h-4" />
        Kembali
      </Button>
    </template>

    <SidebarLayout width="wide" sidebar-label="Detail PO customer">
      <template #default>
        <section aria-label="Quotation" class="bg-surface shadow-sm border border-line rounded-xl">
          <div class="gap-0 grid grid-cols-1 sm:grid-cols-2">
            <div class="px-5 py-3 min-w-0">
              <div class="text-overline">Customer</div>
              <div class="mt-1">
                <Combobox
                  :model-value="customerFilter"
                  :options="customerComboboxOptions"
                  placeholder="Pilih customer…"
                  clearable
                  :disabled="isEditMode"
                  @update:model-value="onCustomerSelected"
                />
              </div>
              <small v-if="isEditMode" class="block text-caption !text-ink-tertiary"
                >Customer mengikuti PO Customer dan tidak dapat diubah.</small
              >
            </div>
            <div class="sm:border-line sm:border-l px-5 py-3 border-line border-t sm:border-t-0 min-w-0">
              <div class="text-overline">Nomor Quotation</div>
              <div class="mt-1">
                <Combobox
                  :model-value="String(form.quotation_id)"
                  :options="quotationComboboxOptions"
                  placeholder="Pilih Quotation..."
                  :clearable="false"
                  :invalid="Boolean(fieldError('quotation_id') || serverError('quotation_id'))"
                  @update:model-value="onQuotationSelected"
                />
              </div>
              <small v-if="isEditMode" class="block text-caption !text-ink-tertiary"
                >Hanya Quotation customer ini yang berlaku hari ini.</small
              >
              <small v-if="fieldError('quotation_id')" class="block input-error-text">{{
                fieldError("quotation_id")
              }}</small>
              <small v-if="serverError('quotation_id') || serverError('customer_id')" class="block input-error-text">{{
                serverError("quotation_id") || serverError("customer_id")
              }}</small>
              <Alert v-if="unavailableQuotationAlert" variant="soft-warning" class="flex items-start gap-2 mt-2">
                <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
                <span>Quotation ini tidak tersedia (belum disetujui atau tidak berlaku hari ini).</span>
              </Alert>
            </div>
          </div>

          <dl
            v-if="form.quotation_id && quotationInfoState === 'loaded'"
            class="grid grid-cols-2 sm:grid-cols-[minmax(0,2.2fr)_repeat(3,minmax(0,1fr))] border-line border-t"
          >
            <div class="col-span-2 sm:col-span-1 px-5 py-3 min-w-0">
              <dt class="text-overline">Tujuan pengiriman</dt>
              <dd v-if="destination.kind === 'empty'" class="mt-0.5 text-body italic !text-ink-tertiary">
                Tidak dicantumkan di Quotation
              </dd>
              <template v-else>
                <dd class="mt-0.5 min-w-0">
                  <span
                    class="block text-body-strong break-words whitespace-pre-line"
                    :class="destination.primaryLong && !primaryExpanded ? 'line-clamp-2' : ''"
                    >{{ destination.primary }}</span
                  >
                  <button
                    v-if="destination.primaryLong"
                    type="button"
                    class="!text-ink-secondary text-caption underline"
                    @click="primaryExpanded = !primaryExpanded"
                  >
                    {{ primaryExpanded ? "Ringkas" : "Selengkapnya" }}
                  </button>
                </dd>
                <dd v-if="destination.secondary" class="mt-1 text-caption">
                  <span
                    class="break-words whitespace-pre-line"
                    :class="destination.long && !handoverExpanded ? 'line-clamp-2' : ''"
                    >Titik serah: {{ destination.secondary }}</span
                  >
                  <button
                    v-if="destination.long"
                    type="button"
                    class="!text-ink-secondary text-caption underline"
                    @click="handoverExpanded = !handoverExpanded"
                  >
                    {{ handoverExpanded ? "Ringkas" : "Selengkapnya" }}
                  </button>
                </dd>
              </template>
            </div>
            <div class="sm:border-line sm:border-l px-5 py-3 border-line border-t sm:border-t-0 min-w-0">
              <dt class="text-overline">Berlaku s.d.</dt>
              <dd
                class="flex items-center gap-1 mt-0.5 num-md"
                :class="isQuotationExpiredToday ? '!text-warning-text' : ''"
              >
                <Lucide v-if="isQuotationExpiredToday" icon="AlertTriangle" class="w-4 h-4 shrink-0" />
                {{ validUntilLabel }}
              </dd>
              <dd class="text-caption" :class="isQuotationExpiredToday ? '!text-warning-text' : ''">
                {{ remainingDaysLabel }} · mulai {{ validFromLabel }}
              </dd>
            </div>
            <div class="px-5 py-3 border-line border-t sm:border-t-0 border-l min-w-0">
              <dt class="text-overline">Metode</dt>
              <dd class="mt-0.5 text-body-strong">{{ quotationInfo.metode || "-" }}</dd>
              <dd v-if="quotationInfo.tipePengiriman" class="text-caption">{{ quotationInfo.tipePengiriman }}</dd>
            </div>
            <div class="col-span-2 sm:col-span-1 px-5 py-3 border-line border-t sm:border-t-0 sm:border-l min-w-0">
              <dt class="text-overline">Pembayaran</dt>
              <dd class="mt-0.5 text-body-strong">{{ quotationInfo.pembayaran || "-" }}</dd>
              <dd class="text-caption">dari Quotation</dd>
            </div>
          </dl>
          <p
            v-else-if="form.quotation_id && quotationInfoState === 'failed'"
            class="px-5 py-2.5 border-line border-t text-caption !text-ink-tertiary"
          >
            Info Quotation tidak dapat dimuat
          </p>
        </section>

        <CardSection
          title="Item"
          description="Centang item yang diambil customer dan isi volumenya."
          :content-class="form.quotation_id ? '' : 'opacity-60'"
        >
          <div class="space-y-4">
            <div v-if="isPhone" class="space-y-3">
              <div v-if="rows.length" class="flex items-center justify-between px-1">
                <FormCheck>
                  <FormCheck.Input
                    id="take-all"
                    type="checkbox"
                    :checked="allRowsChecked"
                    :indeterminate="someRowsChecked"
                    :disabled="!rows.length"
                    aria-label="Ambil semua item"
                    @change="toggleAllRows(($event.target as HTMLInputElement).checked)"
                  />
                  <FormCheck.Label htmlFor="take-all">Ambil semua item</FormCheck.Label>
                </FormCheck>
                <span class="text-caption">{{ checkedRows.length }} dari {{ rows.length }} dipilih</span>
              </div>

              <ul v-if="rows.length" class="divide-y divide-line border border-line rounded-lg overflow-hidden">
                <li
                  v-for="(row, i) in rows"
                  :key="row.quotationItemId"
                  class="space-y-3 bg-surface p-3.5"
                  :class="row.checked ? '' : 'opacity-60'"
                >
                  <div class="flex items-start gap-3">
                    <FormCheck class="pt-0.5">
                      <FormCheck.Input
                        :id="'take-' + row.quotationItemId"
                        type="checkbox"
                        :checked="row.checked"
                        @change="toggleRow(row, ($event.target as HTMLInputElement).checked)"
                      />
                    </FormCheck>
                    <div class="min-w-0 flex-1">
                      <label :for="'take-' + row.quotationItemId" class="block text-body-strong cursor-pointer">
                        {{ row.productLabel }}
                      </label>
                      <div v-if="productMeta(row)" class="text-caption">{{ productMeta(row) }}</div>
                      <div v-if="row.overOrderLegacy" class="!text-warning-text text-caption">
                        Melebihi volume Quotation (data lama)
                      </div>
                    </div>
                  </div>

                  <div class="grid grid-cols-2 gap-3 text-body">
                    <div class="min-w-0">
                      <div class="text-caption">Harga unit</div>
                      <div class="num-sm">{{ formatCurrency(row.finalPrice) }}/m³</div>
                      <div class="text-caption">
                        Material {{ formatCurrency(row.unitPrice) }} · Transport
                        {{ formatCurrency(row.transportPrice) }}
                      </div>
                    </div>
                    <div class="min-w-0 text-right">
                      <div class="text-caption">Subtotal</div>
                      <div class="num-sm">
                        <template v-if="row.checked && row.volume > 0">{{
                          formatCurrency(rowLineTotal(row))
                        }}</template>
                        <template v-else>—</template>
                      </div>
                    </div>
                  </div>

                  <div>
                    <FormLabel class="text-form-label !mb-1 block">Volume</FormLabel>
                    <NumberField
                      v-model.number="row.volume"
                      suffix="m³"
                      :decimals="2"
                      :min="0"
                      :max="row.maxVolume"
                      :clamp="false"
                      :disabled="!row.checked"
                      :error="rowVolumeError(i)"
                    />
                    <span v-if="!rowVolumeError(i)" class="mt-1 block text-caption">
                      Volume Quotation {{ formatNumber(row.quantityQuoted) }} m³
                    </span>
                    <small v-if="serverError(`items.${i}.quotation_item_id`)" class="block input-error-text">
                      {{ serverError(`items.${i}.quotation_item_id`) }}
                    </small>
                  </div>
                </li>
              </ul>

              <p v-else class="py-6 text-body text-center border border-line rounded-lg">
                Pilih Quotation untuk menampilkan item
              </p>

              <dl v-if="rows.length" class="space-y-1.5 border-t border-line pt-3">
                <div class="flex items-baseline justify-between gap-4 text-body">
                  <dt class="text-ink-tertiary">Subtotal (DPP)</dt>
                  <dd class="num-sm">{{ formatCurrency(previewTotals.dpp) }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 text-body">
                  <dt class="text-ink-tertiary">PPN {{ formatPercentRate(ppnRate) }}</dt>
                  <dd class="num-sm">{{ formatCurrency(previewTotals.ppn) }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 pt-2 border-t border-line text-body-strong">
                  <dt>Grand total</dt>
                  <dd class="num-lg !text-primary-text">{{ formatCurrency(previewTotals.grand_total) }}</dd>
                </div>
              </dl>
            </div>

            <SimpleTable v-else min-width="560px">
              <template #head>
                <tr>
                  <th class="w-16 text-center">
                    <FormCheck class="justify-center">
                      <FormCheck.Input
                        id="take-all"
                        type="checkbox"
                        :checked="allRowsChecked"
                        :indeterminate="someRowsChecked"
                        :disabled="!rows.length"
                        aria-label="Ambil semua item"
                        @change="toggleAllRows(($event.target as HTMLInputElement).checked)"
                      />
                    </FormCheck>
                  </th>
                  <th class="text-left">Produk</th>
                  <th class="text-right">Harga unit</th>
                  <th class="text-right">Volume</th>
                  <th class="text-right">Subtotal</th>
                </tr>
              </template>

              <template v-for="(row, i) in rows" :key="row.quotationItemId">
                <tr :class="row.checked ? '' : 'opacity-60'">
                  <td class="text-center">
                    <FormCheck class="justify-center">
                      <FormCheck.Input
                        :id="'take-' + row.quotationItemId"
                        type="checkbox"
                        :checked="row.checked"
                        @change="toggleRow(row, ($event.target as HTMLInputElement).checked)"
                      />
                    </FormCheck>
                  </td>
                  <td>
                    <div class="text-body-strong">{{ row.productLabel }}</div>
                    <div v-if="productMeta(row)" class="text-caption">{{ productMeta(row) }}</div>
                    <div v-if="row.overOrderLegacy" class="!text-warning-text text-caption">
                      Melebihi volume Quotation (data lama)
                    </div>
                  </td>
                  <td class="text-right whitespace-nowrap num-sm">
                    <Tippy
                      :content="priceBreakdown(row.unitPrice, row.transportPrice)"
                      :options="{ allowHTML: true }"
                      as="span"
                      class="inline-flex items-center gap-1 border-line-strong border-b border-dotted !cursor-help"
                    >
                      {{ formatCurrency(row.finalPrice) }}/m³
                    </Tippy>
                  </td>
                  <td class="text-right whitespace-nowrap">
                    <div class="flex flex-col items-end gap-0.5">
                      <NumberField
                        v-model.number="row.volume"
                        class="w-36 max-w-[9rem]"
                        suffix="m³"
                        :decimals="2"
                        :min="0"
                        :max="row.maxVolume"
                        :clamp="false"
                        :disabled="!row.checked"
                        :error="rowVolumeError(i)"
                      />
                      <span v-if="!rowVolumeError(i)" class="text-caption"
                        >Volume Quotation {{ formatNumber(row.quantityQuoted) }} m³</span
                      >
                    </div>
                  </td>
                  <td class="text-right whitespace-nowrap num-sm">
                    <template v-if="row.checked && row.volume > 0">{{ formatCurrency(rowLineTotal(row)) }}</template>
                    <template v-else>—</template>
                  </td>
                </tr>
                <tr v-if="serverError(`items.${i}.quotation_item_id`)">
                  <td colspan="5">
                    <small class="input-error-text">{{ serverError(`items.${i}.quotation_item_id`) }}</small>
                  </td>
                </tr>
              </template>

              <tr v-if="!rows.length">
                <td colspan="5" class="!py-6 text-body text-center">Pilih Quotation untuk menampilkan item</td>
              </tr>

              <template v-if="rows.length" #foot>
                <TotalsSummary
                  :label-colspan="4"
                  :dpp="previewTotals.dpp"
                  :ppn="previewTotals.ppn"
                  :ppn-rate="ppnRate"
                  :grand-total="previewTotals.grand_total"
                  :dpp-tooltip="subtotalBreakdown(previewTotals.material_subtotal, previewTotals.transport_total)"
                />
              </template>
            </SimpleTable>

            <small v-if="itemsError" class="block input-error-text">{{ itemsError }}</small>
          </div>
        </CardSection>
      </template>

      <template #sidebar>
        <CardSection title="Detail PO customer">
          <div class="space-y-4">
            <div v-if="!form.quotation_id" class="flex flex-col justify-center items-center gap-2 py-8 text-center">
              <Lucide icon="FileSearch" class="w-8 h-8 text-ink-disabled" />
              <p class="text-body text-ink-tertiary">
                Pilih Quotation terlebih dahulu untuk mengisi detail PO customer.
              </p>
            </div>

            <div v-else class="space-y-4">
              <div>
                <FormLabel for="customer_po_number"
                  >Nomor PO customer
                  <RequiredAsterisk />
                </FormLabel>
                <FormInput
                  id="customer_po_number"
                  v-model="form.customer_po_number"
                  placeholder="mis. PO/2026/001"
                  :class="v$.customer_po_number.$error || serverError('customer_po_number') ? 'input-error' : ''"
                />
                <small v-if="v$.customer_po_number.$error" class="block input-error-text">{{
                  fieldError("customer_po_number")
                }}</small>
                <small v-else-if="serverError('customer_po_number')" class="block input-error-text">{{
                  serverError("customer_po_number")
                }}</small>
              </div>

              <div :class="form.payment_type === 'CREDIT' ? 'gap-4 grid grid-cols-1 sm:grid-cols-2' : ''">
                <Listbox
                  :model-value="form.payment_type"
                  :options="PAYMENT_TYPE_OPTIONS"
                  label="Pembayaran"
                  required
                  placeholder="Pilih…"
                  :error="fieldError('payment_type') || serverError('payment_type')"
                  @update:model-value="form.payment_type = String($event ?? '')"
                />

                <div v-if="form.payment_type === 'CREDIT'">
                  <FormLabel for="payment_term_days"
                    >Termin (hari)
                    <RequiredAsterisk />
                  </FormLabel>
                  <NumberField
                    id="payment_term_days"
                    v-model.number="form.payment_term_days"
                    suffix="hari"
                    :decimals="0"
                    :error="fieldError('payment_term_days') || serverError('payment_term_days')"
                  />
                </div>
              </div>

              <div class="space-y-4">
                <DateField
                  v-model="form.customer_po_date"
                  label="Tanggal PO customer"
                  required
                  placeholder="Pilih tanggal PO customer"
                  :error="fieldError('customer_po_date') || serverError('customer_po_date')"
                />
                <DateField
                  v-model="form.estimated_delivery_date"
                  label="Estimasi tanggal kirim"
                  required
                  placeholder="Pilih estimasi tanggal kirim"
                  :error="fieldError('estimated_delivery_date') || serverError('estimated_delivery_date')"
                />
              </div>

              <div>
                <FileUploadField
                  v-model="form.customer_po_file"
                  :existing-files="existingAttachments"
                  label="File PO customer"
                  accept=".pdf,.jpg,.jpeg,.png"
                  :max-size-mb="2"
                  :hint="
                    isEditMode ? 'Upload file baru untuk mengganti.' : 'Opsional. PDF, JPG, atau PNG maksimal 2MB.'
                  "
                />
                <small v-if="serverError('customer_po_file')" class="block input-error-text">{{
                  serverError("customer_po_file")
                }}</small>
              </div>
            </div>

            <Alert v-if="isQuotationExpiredToday" variant="soft-warning" class="flex items-start gap-2">
              <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
              <span
                >Quotation ini tidak berlaku hari ini (masa berlaku {{ validityRangeLabel }}). PO Customer tidak dapat
                dibuat.</span
              >
            </Alert>

            <Alert v-if="isPoCustomerBlocked" variant="soft-warning" class="flex items-start gap-2">
              <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
              <span
                >PO Customer ini terblokir karena limit kredit tidak mencukupi. Setelah disimpan, PO Customer kembali ke
                status belum diproses dan perlu Ajukan ulang SC.</span
              >
            </Alert>

            <ul class="space-y-0.5">
              <li v-for="req in requirements" :key="req.key" class="flex items-center gap-1.5 text-caption">
                <Lucide
                  :icon="req.done ? 'CheckCircle2' : 'Circle'"
                  class="w-3.5 h-3.5 shrink-0"
                  :class="req.done ? 'text-success-text' : 'text-ink-disabled'"
                />
                {{ req.label }}
              </li>
            </ul>

            <Button
              type="submit"
              variant="primary"
              class="inline-flex justify-center items-center gap-2 w-full max-lg:min-h-11"
              :disabled="pageLoading || submitting || isQuotationExpiredToday || !form.quotation_id"
            >
              <Lucide v-if="pageLoading || submitting" icon="Loader2" class="w-4 h-4 animate-spin" />
              <Lucide v-else icon="Save" class="w-4 h-4" />
              Simpan PO Customer
            </Button>
          </div>
        </CardSection>
      </template>
    </SidebarLayout>
  </FormPage>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, toRefs, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useVuelidate } from "@vuelidate/core";
import { helpers, integer, minValue, required, requiredIf } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormCheck, FormInput, FormLabel } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Tippy from "@/components/Base/Tippy";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import Combobox, { type SelectOption, type SelectOptionValue } from "@/components/SystemDesign/Form/Combobox.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import FormPage from "@/components/SystemDesign/Form/FormPage.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { QUOTATION_STATUS } from "@/pages/Quotation/status";
import {
  DEFAULT_PPN_RATE,
  formatCurrency,
  formatDateRangeShort,
  formatNumber,
  formatPercentRate,
  toDateKey,
  todayDateKey,
} from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type {
  ApiPaginatedResponse,
  ApiResponse,
  QuotationIndexRow,
  PoCustomerDetail,
  PoCustomerItem,
  PoCustomerTotals,
} from "@/types";

import TotalsSummary from "./components/TotalsSummary.vue";

interface PoCustomerFormRow {
  quotationItemId: number;
  productLabel: string;
  productCaption: string | null;
  sourceBranch: string | null;
  quantityQuoted: number;
  unitPrice: number;
  transportPrice: number;
  finalPrice: number;
  checked: boolean;
  volume: number;
  lastVolume: number;
  maxVolume: number;
  overOrderLegacy: boolean;
}

interface QuotationPickerOption {
  id: number;
  nomor_penawaran: string;
  customer_id: string;
  customer_nama: string;
  lokasi: string;
  produk: string;
  produkSummary: string;
}

interface QuotationInfo {
  lokasi: string;
  metode: string;
  keterangan: string;
  tipePengiriman: string;
  pembayaran: string;
}

interface QuotationDetailItem {
  id: number;
  quantity: number | string | null;
  unit_price: number | string | null;
  transport_price: number | string | null;
  final_price: number | string | null;
  source_branch: { nama_cabang: string } | null;
  product: {
    nama_produk: string;
    ukuran: { nama_ukuran: string; satuan: { nama_satuan: string } | null } | null;
  } | null;
}

interface QuotationDetailResponse {
  id: number;
  customer_id: number;
  branch_id: number | null;
  customer: { company_name: string } | null;
  nomor_penawaran: string | null;
  masa_berlaku: string;
  sampai_dengan: string;
  lokasi_pengiriman: string | null;
  metode: string | null;
  type_pengiriman: string | null;
  keterangan: string | null;
  tipe_pembayaran: string | null;
  repayment_hari: number | string | null;
  ppn_rate: number | string | null;
  items: QuotationDetailItem[];
}

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const { isPhone } = useViewport();

const PAYMENT_TYPE_OPTIONS: SelectOption[] = [
  { value: "CBD", label: "CBD" },
  { value: "COD", label: "COD" },
  { value: "CREDIT", label: "Kredit" },
];

const quotationIdFromQuery = String(route.query.quotation_id ?? "");
const poCustomerId = String(route.params.id ?? "");

const HEADER_ERROR_KEYS = [
  "customer_po_number",
  "customer_po_date",
  "estimated_delivery_date",
  "payment_type",
  "payment_term_days",
  "quotation_id",
  "customer_id",
  "customer_po_file",
  "items",
];

const pageLoading = ref(false);
const submitting = ref(false);
const formError = ref("");
const rowsTouched = ref(false);
const unavailableQuotationAlert = ref(false);
const ppnRate = ref<number>(DEFAULT_PPN_RATE);
const rows = ref<PoCustomerFormRow[]>([]);
const serverErrors = ref<Record<string, string>>({});
const quotationOptions = ref<QuotationPickerOption[]>([]);
const customerFilter = ref("");
const quotationInfo = ref<QuotationInfo>(emptyQuotationInfo());
const quotationInfoState = ref<"idle" | "loading" | "loaded" | "failed">("idle");
const primaryExpanded = ref(false);
const handoverExpanded = ref(false);
const poCustomer = ref<PoCustomerDetail | null>(null);
const existingAttachments = ref<Array<{ name: string; url: string }>>([]);

const form = reactive({
  customer_id: "" as number | string,
  customer_nama: "",
  quotation_id: quotationIdFromQuery as number | string,
  nomor_penawaran: "",
  masa_berlaku: "",
  sampai_dengan: "",
  customer_po_number: "",
  payment_type: "" as string,
  payment_term_days: "" as string | number,
  customer_po_date: "",
  estimated_delivery_date: "",
  customer_po_file: null as File | null,
});

const isEditMode = computed(() => route.name === "po-customers.edit");

const canEditPoCustomer = computed<boolean>(() => !!poCustomer.value?.can_update && !poCustomer.value.is_locked);
const customerOptions = computed<Array<{ id: string; name: string }>>(() => {
  const unique = new Map<string, string>();
  for (const opt of quotationOptions.value) unique.set(opt.customer_id, opt.customer_nama);
  return [...unique].map(([id, name]) => ({ id, name })).sort((a, b) => a.name.localeCompare(b.name, "id"));
});
const customerComboboxOptions = computed<SelectOption[]>(() =>
  customerOptions.value.map((customer) => ({ value: customer.id, label: customer.name })),
);
const filteredQuotationOptions = computed<QuotationPickerOption[]>(() =>
  customerFilter.value
    ? quotationOptions.value.filter((opt) => opt.customer_id === customerFilter.value)
    : quotationOptions.value,
);
const quotationComboboxOptions = computed<SelectOption[]>(() =>
  filteredQuotationOptions.value.map((opt) => ({
    value: String(opt.id),
    label: customerFilter.value ? opt.nomor_penawaran : `${opt.nomor_penawaran} — ${opt.customer_nama}`,
    description: opt.lokasi || opt.produkSummary || undefined,
    keywords: [opt.lokasi, opt.produk].filter(Boolean).join(" ") || undefined,
  })),
);
const checkedRows = computed(() => rows.value.filter((row) => row.checked));
const allRowsChecked = computed(() => rows.value.length > 0 && checkedRows.value.length === rows.value.length);
const someRowsChecked = computed(() => checkedRows.value.length > 0 && !allRowsChecked.value);
const requirements = computed(() => [
  { key: "quotation", label: "Quotation dipilih", done: !!form.quotation_id },
  {
    key: "items",
    label: "Minimal satu produk diambil",
    done: checkedRows.value.length > 0 && rowErrors.value.every((msg) => !msg),
  },
  { key: "customer_po_number", label: "Nomor PO customer", done: form.customer_po_number.trim() !== "" },
  {
    key: "payment_type",
    label: form.payment_type === "CREDIT" ? "Pembayaran & termin (hari)" : "Pembayaran",
    done:
      Boolean(form.payment_type) &&
      (form.payment_type !== "CREDIT" ||
        (Number.isInteger(Number(form.payment_term_days)) && Number(form.payment_term_days) >= 1)),
  },
  { key: "customer_po_date", label: "Tanggal PO customer", done: Boolean(form.customer_po_date) },
  { key: "estimated_delivery_date", label: "Estimasi tanggal kirim", done: Boolean(form.estimated_delivery_date) },
]);

const previewTotals = computed<PoCustomerTotals>(() => {
  const taken = checkedRows.value;
  const dpp = round2(taken.reduce((sum, row) => sum + rowLineTotal(row), 0));
  const ppn = round2(dpp * ppnRate.value);

  return {
    volume: round2(taken.reduce((sum, row) => sum + row.volume, 0)),
    material_subtotal: round2(taken.reduce((sum, row) => sum + round2(row.volume * row.unitPrice), 0)),
    transport_total: round2(taken.reduce((sum, row) => sum + round2(row.volume * row.transportPrice), 0)),
    dpp,
    ppn_rate: ppnRate.value,
    ppn,
    grand_total: round2(dpp + ppn),
  };
});

const rowErrors = computed<string[]>(() =>
  rows.value.map((row) => {
    if (!row.checked) return "";
    if (!(row.volume > 0)) return "Isi volume atau hapus centang.";
    if (row.volume > row.maxVolume) return `Volume melebihi kuantitas penawaran (${formatNumber(row.quantityQuoted)}).`;
    return "";
  }),
);

const itemsError = computed<string>(() => {
  if (!rowsTouched.value) return serverError("items");
  if (rows.value.length > 0 && checkedRows.value.length === 0) return "Pilih minimal satu item.";
  return serverError("items");
});

const pageTitle = computed(() => (isEditMode.value ? "Edit PO Customer" : "Tambah PO Customer"));
const pageDescription = computed(() =>
  isEditMode.value
    ? "Perbarui detail PO Customer. Quotation hanya dapat diganti dengan Quotation customer yang sama dan masih berlaku."
    : "Pilih Quotation, isi volume item yang diambil customer, lalu lengkapi detail PO customer.",
);
const isPoCustomerBlocked = computed(() => isEditMode.value && poCustomer.value?.status_key === "blocked");
const validityRangeLabel = computed(() => formatDateRangeShort(form.masa_berlaku, form.sampai_dengan));
const isQuotationExpiredToday = computed(() => {
  if (isEditMode.value || !form.quotation_id || !form.masa_berlaku || !form.sampai_dengan) return false;
  const today = todayDateKey();
  return today < toDateKey(form.masa_berlaku) || today > toDateKey(form.sampai_dengan);
});
const validUntilLabel = computed(() => formatShortDate(form.sampai_dengan));
const validFromLabel = computed(() => formatShortDate(form.masa_berlaku));
const remainingDaysLabel = computed(() => {
  const endKey = toDateKey(form.sampai_dengan);
  if (!endKey) return "-";
  const diff = dayNumber(endKey) - dayNumber(todayDateKey());
  if (diff > 0) return `${diff} hari lagi`;
  if (diff === 0) return "berakhir hari ini";
  if (diff === -1) return "berakhir kemarin";
  return `berakhir ${-diff} hari lalu`;
});
const destination = computed(() => {
  const primary = quotationInfo.value.lokasi.trim();
  const secondary = quotationInfo.value.keterangan.trim();
  if (!primary && !secondary) return { kind: "empty", primary: "", primaryLong: false, secondary: "", long: false };
  if (!primary)
    return { kind: "single", primary: secondary, primaryLong: secondary.length > 140, secondary: "", long: false };
  if (!secondary || secondary === primary) {
    return { kind: "single", primary, primaryLong: primary.length > 140, secondary: "", long: false };
  }
  return { kind: "double", primary, primaryLong: primary.length > 140, secondary, long: secondary.length > 140 };
});

const rules = {
  quotation_id: { required: helpers.withMessage("Pilih Quotation terlebih dahulu", required) },
  customer_po_number: { required: helpers.withMessage("Nomor PO customer wajib diisi", required) },
  payment_type: { required: helpers.withMessage("Tipe pembayaran wajib dipilih", required) },
  payment_term_days: {
    requiredIfCredit: helpers.withMessage(
      "Termin (hari) wajib diisi untuk tipe Kredit",
      requiredIf(() => form.payment_type === "CREDIT"),
    ),
    integer: helpers.withMessage("Termin harus berupa angka bulat", integer),
    minValue: helpers.withMessage("Termin harus lebih dari 0", minValue(1)),
  },
  customer_po_date: {
    required: helpers.withMessage("Tanggal PO customer wajib diisi", required),
    withinQuotationValidity: helpers.withMessage(
      () => `Tanggal PO customer harus berada dalam masa berlaku Quotation (${validityRangeLabel.value}).`,
      (value: string) => {
        if (!value || !form.masa_berlaku || !form.sampai_dengan) return true;
        const day = toDateKey(value);
        return day >= toDateKey(form.masa_berlaku) && day <= toDateKey(form.sampai_dengan);
      },
    ),
  },
  estimated_delivery_date: {
    required: helpers.withMessage("Estimasi tanggal kirim wajib diisi", required),
    notBeforeCustomerPoDate: helpers.withMessage(
      "Estimasi tanggal kirim tidak boleh sebelum tanggal PO customer",
      (value: string) => !value || !form.customer_po_date || value >= form.customer_po_date,
    ),
  },
};

const v$ = useVuelidate(rules, toRefs(form));

watch(quotationInfo, () => {
  primaryExpanded.value = false;
  handoverExpanded.value = false;
});

onMounted(async () => {
  if (isEditMode.value) {
    const ok = await loadPoCustomer();
    if (!ok) return;
  }

  await fetchQuotationOptions();

  if (isEditMode.value) {
    applyPoCustomerToForm();
    ensureCurrentQuotationOption();
    await syncRowsWithQuotation(form.quotation_id);
    return;
  }

  if (quotationIdFromQuery) {
    const available = quotationOptions.value.some((opt) => String(opt.id) === quotationIdFromQuery);
    if (available) {
      await fetchQuotationDetail(quotationIdFromQuery);
    } else {
      form.quotation_id = "";
      unavailableQuotationAlert.value = true;
    }
  }
});

function rowsFromQuotationItems(items: QuotationDetailItem[]): PoCustomerFormRow[] {
  return items.map((it) => {
    const quantity = Number(it.quantity ?? 0);
    const unitPrice = Number(it.unit_price ?? 0);
    const transportPrice = Number(it.transport_price ?? 0);

    return {
      quotationItemId: it.id,
      productLabel: it.product?.nama_produk ?? "-",
      productCaption: captionOf(it.product?.ukuran?.nama_ukuran, it.product?.ukuran?.satuan?.nama_satuan),
      sourceBranch: it.source_branch?.nama_cabang ?? null,
      quantityQuoted: quantity,
      unitPrice,
      transportPrice,
      finalPrice: Number(it.final_price ?? round2(unitPrice + transportPrice)),
      checked: true,
      volume: quantity,
      lastVolume: quantity,
      maxVolume: quantity,
      overOrderLegacy: false,
    };
  });
}

function rowsFromPoCustomerItems(items: PoCustomerItem[]): PoCustomerFormRow[] {
  return items.map((it) => ({
    quotationItemId: it.quotation_item_id,
    productLabel: it.product?.name ?? "-",
    productCaption: captionOf(it.product?.size),
    sourceBranch: it.source_branch?.name ?? null,
    quantityQuoted: it.quantity_quoted,
    unitPrice: it.unit_price,
    transportPrice: it.transport_price,
    finalPrice: it.final_price,
    checked: it.volume > 0,
    volume: it.volume,
    lastVolume: it.volume > 0 ? it.volume : it.quantity_quoted,
    maxVolume: Math.max(it.quantity_quoted, it.volume),
    overOrderLegacy: it.volume > it.quantity_quoted,
  }));
}

function mergeRowsWithQuotationItems(
  poItems: PoCustomerItem[],
  quotationItems: QuotationDetailItem[],
): PoCustomerFormRow[] {
  const quotationRows = rowsFromQuotationItems(quotationItems);

  return quotationRows.map((row, index) => {
    const poItem = poItems.find((it) => it.quotation_item_id === quotationItems[index].id);
    if (poItem) return rowsFromPoCustomerItems([poItem])[0];

    return { ...row, checked: false, volume: 0 };
  });
}

async function syncRowsWithQuotation(id: string | number): Promise<void> {
  quotationInfoState.value = "loading";
  const quotation = await fetchQuotationInfo(id);
  if (String(id) !== String(form.quotation_id)) return;

  if (quotation) {
    quotationInfo.value = quotationInfoFrom(quotation);
    quotationInfoState.value = "loaded";
  } else {
    quotationInfo.value = emptyQuotationInfo();
    quotationInfoState.value = "failed";
  }

  if (quotation && poCustomer.value) {
    rows.value = mergeRowsWithQuotationItems(
      poCustomer.value.items,
      Array.isArray(quotation.items) ? quotation.items : [],
    );
    return;
  }

  notifyError("Gagal", "Gagal memuat item penawaran. Produk yang belum dipilih tidak dapat ditambahkan.");
}

function toggleAllRows(checked: boolean): void {
  rows.value.forEach((row) => {
    if (row.checked !== checked) toggleRow(row, checked);
  });
}

function toggleRow(row: PoCustomerFormRow, checked: boolean): void {
  if (checked) {
    row.volume = row.lastVolume;
  } else {
    row.lastVolume = row.volume || row.lastVolume;
    row.volume = 0;
  }
  row.checked = checked;
}

function rowVolumeError(index: number): string {
  const row = rows.value[index];
  const overMax = row?.checked && row.volume > row.maxVolume;
  const local = rowsTouched.value || overMax ? rowErrors.value[index] : "";
  return local || serverError(`items.${index}.volume`);
}

function applyServerErrors(errors: Record<string, string[]>): void {
  serverErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0] ?? ""]));

  const unmapped = Object.entries(errors)
    .filter(([key]) => !HEADER_ERROR_KEYS.includes(key) && !/^items\.\d+\.(volume|quotation_item_id)$/.test(key))
    .flatMap(([, messages]) => messages);
  formError.value = unmapped.join("\n");
}

async function loadPoCustomer(): Promise<boolean> {
  pageLoading.value = true;

  try {
    const { data: body } = await axios.get<ApiResponse<PoCustomerDetail>>(`/api/po-customers/${poCustomerId}`);
    poCustomer.value = body.data;

    if (!canEditPoCustomer.value) {
      notifyError("Gagal", "PO Customer tidak bisa diubah karena sudah masuk proses Sales Confirmation.");
      router.push({ name: "po-customers.show", params: { id: poCustomerId } });
      return false;
    }

    form.quotation_id = body.data.quotation_id;
    return true;
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data PO Customer"));
    router.push({ name: "po-customers.show", params: { id: poCustomerId } });
    return false;
  } finally {
    pageLoading.value = false;
  }
}

function applyQuotationHeaderFromPoCustomer(record: PoCustomerDetail): void {
  form.quotation_id = record.quotation_id;
  form.nomor_penawaran = record.quotation?.nomor_penawaran || "-";
  form.masa_berlaku = record.quotation?.masa_berlaku ?? "";
  form.sampai_dengan = record.quotation?.sampai_dengan ?? "";
}

function applyPoCustomerToForm(): void {
  const record = poCustomer.value;
  if (!record) return;

  form.customer_id = record.customer_id;
  form.customer_nama = record.customer?.company_name || "-";
  customerFilter.value = String(record.customer_id);
  applyQuotationHeaderFromPoCustomer(record);
  ppnRate.value = Number(record.totals.ppn_rate);
  form.customer_po_number = record.customer_po_number ?? "";
  form.customer_po_date = record.customer_po_date ?? "";
  form.estimated_delivery_date = record.estimated_delivery_date ?? "";
  form.payment_type = record.payment_type ?? "";
  form.payment_term_days = record.payment_term_days ?? "";
  rows.value = rowsFromPoCustomerItems(record.items);

  if (record.customer_po_file_path) {
    existingAttachments.value = [
      {
        name: record.customer_po_file_name ?? record.customer_po_file_path,
        url: `/storage/${record.customer_po_file_path}`,
      },
    ];
  }
}

function ensureCurrentQuotationOption(): void {
  const selectedQuotationId = String(form.quotation_id || "");
  if (selectedQuotationId && !quotationOptions.value.some((opt) => String(opt.id) === selectedQuotationId)) {
    quotationOptions.value.push({
      id: Number(form.quotation_id),
      nomor_penawaran: form.nomor_penawaran,
      customer_id: String(form.customer_id),
      customer_nama: form.customer_nama,
      lokasi: "",
      produk: "",
      produkSummary: "",
    });
  }
}

async function fetchQuotationOptions(): Promise<void> {
  try {
    const { data } = await axios.get<ApiPaginatedResponse<QuotationIndexRow>>("/api/quotations", {
      params: {
        status: QUOTATION_STATUS.Approved,
        per_page: 200,
        valid_today: 1,
        ...(isEditMode.value && poCustomer.value ? { customer_id: poCustomer.value.customer_id } : {}),
        ...(isEditMode.value && poCustomer.value?.quotation?.brand ? { brand: poCustomer.value.quotation.brand } : {}),
      },
    });
    quotationOptions.value = (data.data ?? []).map((row) => ({
      id: row.id,
      nomor_penawaran: row.nomor_penawaran ?? "-",
      customer_id: String(row.customer?.id_customer ?? ""),
      customer_nama: row.customer?.company_name || "-",
      lokasi: row.lokasi_pengiriman?.trim() ?? "",
      ...summarizeQuotationProducts(row),
    }));
  } catch {
    notifyError("Gagal", "Gagal memuat daftar Quotation");
  }
}

async function fetchQuotationDetail(id: string | number): Promise<void> {
  if (!id) return;

  pageLoading.value = true;
  quotationInfoState.value = "loading";

  try {
    const { data: body } = await axios.get<ApiResponse<QuotationDetailResponse>>(`/api/quotations/${id}`);
    const data = body.data;
    if (String(id) !== String(form.quotation_id)) return;

    form.customer_id = data.customer_id;
    form.customer_nama = data.customer?.company_name || "-";
    form.quotation_id = data.id;
    form.nomor_penawaran = data.nomor_penawaran || "-";
    form.masa_berlaku = data.masa_berlaku;
    form.sampai_dengan = data.sampai_dengan;
    ppnRate.value = Number(data.ppn_rate ?? DEFAULT_PPN_RATE);
    customerFilter.value = String(data.customer_id);
    quotationInfo.value = quotationInfoFrom(data);
    quotationInfoState.value = "loaded";

    if (!isEditMode.value) {
      const { paymentType, paymentTermDays } = deriveDefaultPayment(data.tipe_pembayaran, data.repayment_hari);
      form.payment_type = paymentType;
      form.payment_term_days = paymentTermDays ?? "";
    }

    rows.value = rowsFromQuotationItems(Array.isArray(data.items) ? data.items : []);
    serverErrors.value = {};
    rowsTouched.value = false;
  } catch {
    if (String(id) !== String(form.quotation_id)) return;
    quotationInfoState.value = "failed";
    notifyError("Gagal", "Gagal memuat data Quotation");
  } finally {
    pageLoading.value = false;
  }
}

async function onQuotationSelected(value: SelectOptionValue | SelectOptionValue[] | null): Promise<void> {
  const id = Array.isArray(value) ? value[0] : value;
  if (!id || String(id) === String(form.quotation_id)) return;

  unavailableQuotationAlert.value = false;
  serverErrors.value = {};
  quotationInfo.value = emptyQuotationInfo();
  quotationInfoState.value = "loading";

  if (isEditMode.value && poCustomer.value && String(id) === String(poCustomer.value.quotation_id)) {
    applyQuotationHeaderFromPoCustomer(poCustomer.value);
    ppnRate.value = Number(poCustomer.value.totals.ppn_rate);
    rows.value = rowsFromPoCustomerItems(poCustomer.value.items);
    rowsTouched.value = false;
    await syncRowsWithQuotation(id);
    return;
  }

  const picked = quotationOptions.value.find((opt) => String(opt.id) === String(id));
  if (picked) customerFilter.value = picked.customer_id;

  form.quotation_id = id;
  fetchQuotationDetail(id);
}

function onCustomerSelected(value: SelectOptionValue | SelectOptionValue[] | null): void {
  const name = String((Array.isArray(value) ? value[0] : value) ?? "");
  if (name === customerFilter.value) return;

  customerFilter.value = name;
  unavailableQuotationAlert.value = false;

  const selected = quotationOptions.value.find((opt) => String(opt.id) === String(form.quotation_id));
  const selectedCustomerId = selected?.customer_id ?? String(form.customer_id);
  if (name && form.quotation_id && selectedCustomerId !== name) {
    clearQuotationSelection();
  }
}

function clearQuotationSelection(): void {
  form.quotation_id = "";
  form.customer_id = "";
  form.customer_nama = "";
  form.nomor_penawaran = "";
  form.masa_berlaku = "";
  form.sampai_dengan = "";
  rows.value = [];
  rowsTouched.value = false;
  serverErrors.value = {};
  quotationInfo.value = emptyQuotationInfo();
  quotationInfoState.value = "idle";
}

async function fetchQuotationInfo(id: string | number): Promise<QuotationDetailResponse | null> {
  try {
    const { data: body } = await axios.get<ApiResponse<QuotationDetailResponse>>(`/api/quotations/${id}`);
    return body.data;
  } catch {
    return null;
  }
}

function buildPayload(): FormData {
  const payload = new FormData();

  if (isEditMode.value) {
    payload.append("_method", "PUT");
    if (String(form.quotation_id) !== String(poCustomer.value?.quotation_id)) {
      payload.append("quotation_id", String(form.quotation_id));
    }
  } else {
    payload.append("customer_id", String(form.customer_id));
    payload.append("quotation_id", String(form.quotation_id));
  }

  payload.append("customer_po_number", form.customer_po_number);
  payload.append("payment_type", form.payment_type);
  if (form.payment_type === "CREDIT") {
    payload.append("payment_term_days", String(form.payment_term_days));
  }
  payload.append("customer_po_date", form.customer_po_date);
  payload.append("estimated_delivery_date", form.estimated_delivery_date);

  if (form.customer_po_file) {
    payload.append("customer_po_file", form.customer_po_file);
  }

  rows.value.forEach((row, index) => {
    payload.append(`items[${index}][quotation_item_id]`, String(row.quotationItemId));
    payload.append(`items[${index}][volume]`, (row.checked ? row.volume : 0).toFixed(2));
  });

  return payload;
}

async function reloadAfterConflict(): Promise<void> {
  await fetchQuotationOptions();
  const stillAvailable = quotationOptions.value.some((opt) => String(opt.id) === String(form.quotation_id));
  if (!stillAvailable) {
    clearQuotationSelection();
    unavailableQuotationAlert.value = true;
  }
}

async function submit(): Promise<void> {
  formError.value = "";
  serverErrors.value = {};
  rowsTouched.value = true;

  if (isQuotationExpiredToday.value) return;

  const valid = await v$.value.$validate();
  const rowsValid = checkedRows.value.length > 0 && rowErrors.value.every((message) => !message);
  if (!valid || !rowsValid) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  submitting.value = true;

  try {
    const payload = buildPayload();
    const headers = { "Content-Type": "multipart/form-data" };

    if (isEditMode.value) {
      const { data } = await axios.post<ApiResponse<PoCustomerDetail>>(`/api/po-customers/${poCustomerId}`, payload, {
        headers,
      });
      success("Berhasil", data.message || "PO Customer berhasil diperbarui");
      router.push({ name: "po-customers.show", params: { id: poCustomerId } });
    } else {
      const { data } = await axios.post<ApiResponse<PoCustomerDetail>>("/api/po-customers", payload, { headers });
      success("Berhasil", data.message || "PO Customer berhasil dibuat");
      router.push({ name: "po-customers.show", params: { id: data.data.id } });
    }
  } catch (e: any) {
    if (e.response?.status === 422) {
      const errors = e.response?.data?.errors;
      if (errors && Object.keys(errors).length > 0) {
        applyServerErrors(errors);
      } else {
        formError.value = actionErrorMessage(e, "Terjadi kesalahan saat menyimpan PO Customer");
      }
    } else if (e.response?.status === 409) {
      notifyError("Gagal", e.response?.data?.message ?? "Data sudah berubah.");
      if (!isEditMode.value) await reloadAfterConflict();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Terjadi kesalahan saat menyimpan PO Customer"));
    }
  } finally {
    submitting.value = false;
  }
}

function goBack(): void {
  const fromQuery = typeof route.query.from === "string" && route.query.from.startsWith("/") ? route.query.from : null;
  if (fromQuery) {
    router.push(fromQuery);
    return;
  }

  if (window.history.state?.back) {
    router.back();
    return;
  }

  if (isEditMode.value) {
    router.push({ name: "po-customers.show", params: { id: poCustomerId } });
    return;
  }

  router.push({ name: "po-customers.index" });
}

function fieldError(
  field:
    | "quotation_id"
    | "customer_po_number"
    | "payment_type"
    | "payment_term_days"
    | "customer_po_date"
    | "estimated_delivery_date",
): string {
  return v$.value[field].$errors[0]?.$message?.toString() ?? "";
}

function serverError(key: string): string {
  return serverErrors.value[key] ?? "";
}

function productMeta(row: PoCustomerFormRow): string {
  return [row.productCaption, row.sourceBranch].filter(Boolean).join(" · ");
}

function priceBreakdown(unitPrice: number, transportPrice: number): string {
  return `Material/m³: ${formatCurrency(unitPrice)}<br>Transport/m³: ${formatCurrency(transportPrice)}`;
}

function subtotalBreakdown(materialSubtotal: number, transportTotal: number): string {
  return `Subtotal Material: ${formatCurrency(materialSubtotal)}<br>Total Transport: ${formatCurrency(transportTotal)}`;
}

function emptyQuotationInfo(): QuotationInfo {
  return { lokasi: "", metode: "", keterangan: "", tipePengiriman: "", pembayaran: "" };
}

function quotationInfoFrom(data: QuotationDetailResponse): QuotationInfo {
  return {
    lokasi: data.lokasi_pengiriman?.trim() ?? "",
    metode: data.metode ?? "",
    keterangan: data.keterangan?.trim() ?? "",
    tipePengiriman: capitalizeWord(data.type_pengiriman),
    pembayaran: paymentLabelFrom(data.tipe_pembayaran, data.repayment_hari),
  };
}

function capitalizeWord(value: string | null | undefined): string {
  const text = String(value ?? "")
    .trim()
    .toLowerCase();
  return text ? text.charAt(0).toUpperCase() + text.slice(1) : "";
}

function paymentLabelFrom(tipePembayaran: string | null | undefined, repaymentHari: unknown): string {
  const raw = String(tipePembayaran ?? "")
    .trim()
    .toUpperCase();
  if (!raw) return "";
  const { paymentType, paymentTermDays } = deriveDefaultPayment(tipePembayaran, repaymentHari);
  if (paymentType === "CREDIT" && paymentTermDays) return `TOP ${paymentTermDays}`;
  return raw;
}

function formatShortDate(value: string | null | undefined): string {
  const key = toDateKey(value);
  return key ? `${key.slice(8, 10)}/${key.slice(5, 7)}/${key.slice(0, 4)}` : "-";
}

function dayNumber(key: string): number {
  return Date.UTC(Number(key.slice(0, 4)), Number(key.slice(5, 7)) - 1, Number(key.slice(8, 10))) / 86400000;
}

function summarizeQuotationProducts(row: QuotationIndexRow): { produk: string; produkSummary: string } {
  const names = row.items
    .map((item) => {
      const nama = item.product?.nama_produk;
      if (!nama) return "";
      const ukuran = item.product?.ukuran?.nama_ukuran;
      return ukuran ? `${nama} ${ukuran}` : nama;
    })
    .filter(Boolean);
  if (!names.length) return { produk: "", produkSummary: "" };
  return { produk: names.join(" "), produkSummary: names.length > 1 ? `${names[0]} +${names.length - 1}` : names[0] };
}

function round2(n: number): number {
  return Math.round((n + Number.EPSILON) * 100) / 100;
}

function captionOf(...parts: Array<string | null | undefined>): string | null {
  const text = parts.filter(Boolean).join(" ");
  return text || null;
}

function rowLineTotal(row: PoCustomerFormRow): number {
  return row.checked ? round2(row.volume * row.finalPrice) : 0;
}

function deriveDefaultPayment(
  tipePembayaran: string | null | undefined,
  repaymentHari: unknown,
): { paymentType: string; paymentTermDays: number | null } {
  const val = String(tipePembayaran ?? "")
    .trim()
    .toUpperCase();
  if (val === "CBD") return { paymentType: "CBD", paymentTermDays: null };
  if (val === "COD") return { paymentType: "COD", paymentTermDays: null };
  const topMatch = val.match(/^TOP\s*(\d+)$/);
  if (topMatch) return { paymentType: "CREDIT", paymentTermDays: Number(topMatch[1]) };
  if (val === "CUSTOM") return { paymentType: "CREDIT", paymentTermDays: Number(repaymentHari) || null };
  return { paymentType: "CREDIT", paymentTermDays: null };
}
</script>
