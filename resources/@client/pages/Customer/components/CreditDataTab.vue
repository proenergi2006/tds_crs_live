<template>
  <div class="space-y-4">
    <Alert v-if="props.isUnderReview" variant="soft-warning">
      Verifikasi sedang berjalan. Pengajuan kredit tidak bisa diubah sampai Admin Finance memberi keputusan.
    </Alert>

    <CardSection title="Pengajuan Kredit">
      <template #meta>
        <span class="text-caption">Pengajuan limit kredit & TOP</span>
      </template>

      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[120px] text-ink-tertiary">
        <Lucide icon="Loader2" class="w-5 h-5 animate-spin" />
        <span class="text-body">Memuat pengajuan kredit...</span>
      </div>

      <div
        v-else-if="loadFailed"
        class="bg-danger-subtle px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text"
      >
        Gagal memuat pengajuan kredit.
      </div>

      <template v-else>
        <dl v-if="isPhone" class="divide-y divide-line border border-line rounded-xl bg-surface">
          <div class="flex flex-col gap-1.5 px-4 py-3">
            <dt class="text-form-label">
              Produk
              <RequiredAsterisk v-if="!locked" />
            </dt>
            <dd>
              <span v-if="locked" class="text-body-strong">{{ productTitle || "-" }}</span>
              <Listbox
                v-else
                :model-value="productCategory"
                :options="productCategoryOptions"
                placeholder="Pilih produk"
                :disabled="saving"
                @update:model-value="productCategory = String($event ?? '')"
              />
            </dd>
          </div>

          <div class="flex flex-col gap-1.5 px-4 py-3">
            <dt class="text-form-label">
              Volume
              <RequiredAsterisk v-if="!locked" />
            </dt>
            <dd>
              <span v-if="locked" class="text-body-strong tabular-nums">{{ requestedQtyLabel }}</span>
              <NumberField v-else v-model="requestedQty" :suffix="unit" :decimals="2" :disabled="saving" />
            </dd>
          </div>

          <div class="flex flex-col gap-1.5 px-4 py-3">
            <dt class="text-form-label">
              Limit kredit diminta
              <RequiredAsterisk v-if="!locked" />
            </dt>
            <dd>
              <span v-if="locked" class="text-body tabular-nums !text-ink-tertiary">{{
                formatCurrency(requestedLimit)
              }}</span>
              <NumberField v-else format="currency" v-model="requestedLimit" :disabled="saving" />
            </dd>
          </div>

          <div class="flex flex-col gap-1.5 px-4 py-3">
            <dt class="text-form-label">Limit kredit disetujui</dt>
            <dd>
              <slot name="approval-limit">
                <span
                  v-if="locked && props.latestApprovedVerification?.approved_limit != null"
                  class="text-body-strong tabular-nums !text-primary-text"
                >
                  {{ formatCurrency(props.latestApprovedVerification.approved_limit) }}
                </span>
                <span v-else class="text-body !text-ink-tertiary">-</span>
              </slot>
            </dd>
          </div>

          <div class="flex flex-col gap-1.5 px-4 py-3">
            <dt class="text-form-label">
              TOP diminta
              <RequiredAsterisk v-if="!locked" />
            </dt>
            <dd>
              <span v-if="locked" class="text-body tabular-nums !text-ink-tertiary">{{
                formatDays(requestedTop)
              }}</span>
              <NumberField v-else v-model="requestedTop" suffix="hari" :decimals="0" :disabled="saving" />
            </dd>
          </div>

          <div class="flex flex-col gap-1.5 px-4 py-3">
            <dt class="text-form-label">TOP disetujui</dt>
            <dd>
              <slot name="approval-top">
                <span
                  v-if="locked && props.latestApprovedVerification?.approved_top != null"
                  class="text-body-strong tabular-nums !text-primary-text"
                >
                  {{ formatDays(props.latestApprovedVerification.approved_top) }}
                </span>
                <span v-else class="text-body !text-ink-tertiary">-</span>
              </slot>
            </dd>
          </div>
        </dl>

        <div v-else class="border border-line rounded-xl overflow-x-auto">
          <table class="divide-y divide-line w-full min-w-[760px] table-fixed">
            <colgroup>
              <col class="w-[17%]" />
              <col class="w-[13%]" />
              <col class="w-[19%]" />
              <col class="w-[19%]" />
              <col class="w-[16%]" />
              <col class="w-[16%]" />
            </colgroup>
            <thead class="bg-subtle">
              <tr class="divide-x divide-line">
                <th rowspan="2" class="px-3 py-2 text-form-label text-left align-middle">
                  Produk
                  <RequiredAsterisk v-if="!locked" />
                </th>
                <th rowspan="2" class="px-3 py-2 text-form-label text-right align-middle">
                  Volume
                  <RequiredAsterisk v-if="!locked" />
                </th>
                <th colspan="2" class="px-3 py-2 text-form-label text-center">Limit kredit</th>
                <th colspan="2" class="px-3 py-2 text-form-label text-center">TOP</th>
              </tr>
              <tr class="border-line border-t divide-x divide-line">
                <th class="px-3 py-2 text-form-label text-right">
                  Diminta
                  <RequiredAsterisk v-if="!locked" />
                </th>
                <th class="px-3 py-2 text-form-label text-right">Disetujui</th>
                <th class="px-3 py-2 text-form-label text-right">
                  Diminta
                  <RequiredAsterisk v-if="!locked" />
                </th>
                <th class="px-3 py-2 text-form-label text-right">Disetujui</th>
              </tr>
            </thead>
            <tbody class="bg-surface">
              <tr class="divide-x divide-line">
                <td class="px-3 py-2 align-middle">
                  <span v-if="locked" class="text-body-strong">{{ productTitle || "-" }}</span>
                  <Listbox
                    v-else
                    :model-value="productCategory"
                    :options="productCategoryOptions"
                    placeholder="Pilih produk"
                    :disabled="saving"
                    @update:model-value="productCategory = String($event ?? '')"
                  />
                </td>
                <td class="px-3 py-2 align-middle">
                  <span v-if="locked" class="block text-body-strong text-right tabular-nums">
                    {{ requestedQtyLabel }}
                  </span>
                  <NumberField v-else v-model="requestedQty" :suffix="unit" :decimals="2" :disabled="saving" />
                </td>
                <td class="px-3 py-2 align-middle">
                  <span v-if="locked" class="block text-body text-right tabular-nums !text-ink-tertiary">
                    {{ formatCurrency(requestedLimit) }}
                  </span>
                  <NumberField v-else format="currency" v-model="requestedLimit" :disabled="saving" />
                </td>
                <td class="px-3 py-2 align-middle">
                  <slot name="approval-limit">
                    <span
                      v-if="locked && props.latestApprovedVerification?.approved_limit != null"
                      class="block text-body-strong text-right tabular-nums !text-primary-text"
                    >
                      {{ formatCurrency(props.latestApprovedVerification.approved_limit) }}
                    </span>
                    <span v-else class="block text-body text-right !text-ink-tertiary">-</span>
                  </slot>
                </td>
                <td class="px-3 py-2 align-middle">
                  <span v-if="locked" class="block text-body text-right tabular-nums !text-ink-tertiary">
                    {{ formatDays(requestedTop) }}
                  </span>
                  <NumberField v-else v-model="requestedTop" suffix="hari" :decimals="0" :disabled="saving" />
                </td>
                <td class="px-3 py-2 align-middle">
                  <slot name="approval-top">
                    <span
                      v-if="locked && props.latestApprovedVerification?.approved_top != null"
                      class="block text-body-strong text-right tabular-nums !text-primary-text"
                    >
                      {{ formatDays(props.latestApprovedVerification.approved_top) }}
                    </span>
                    <span v-else class="block text-body text-right !text-ink-tertiary">-</span>
                  </slot>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </CardSection>

    <CardSection
      v-if="!loading && ($slots['financial-review'] || props.latestApprovedVerification)"
      title="Review Keuangan"
    >
      <slot name="financial-review">
        <div
          v-if="props.latestApprovedVerification?.financial_review"
          class="rich-text-content text-body"
          v-html="props.latestApprovedVerification.financial_review"
        />
        <div v-else class="text-body">-</div>
        <div class="mt-3 pt-3 border-line border-t">
          <div class="mb-1 text-form-label">Lampiran</div>
          <ul v-if="props.latestApprovedVerification?.finance_attachments?.length" class="space-y-1">
            <li
              v-for="attachment in props.latestApprovedVerification.finance_attachments"
              :key="attachment.path"
              class="flex items-center gap-1.5"
            >
              <Lucide icon="Paperclip" class="w-4 h-4 text-ink-tertiary shrink-0" />
              <a
                v-if="attachment.url"
                :href="attachment.url"
                target="_blank"
                class="text-body-strong text-primary-text"
              >
                {{ attachment.original_name }}
              </a>
              <span v-else class="text-body-strong">{{ attachment.original_name }}</span>
              <span v-if="attachment.size_bytes != null" class="text-caption text-ink-tertiary">
                ({{ formatFileSize(attachment.size_bytes) }})
              </span>
            </li>
          </ul>
          <div v-else class="text-body text-ink-tertiary">Tidak ada lampiran yang diunggah.</div>
        </div>
      </slot>
    </CardSection>

    <div
      v-if="!locked && !loading && !loadFailed"
      class="sticky bottom-0 z-10 flex items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-3 shadow-md"
    >
      <div class="flex flex-wrap items-center gap-x-2">
        <span v-if="dirty" class="text-caption !text-warning-text">ada perubahan belum disimpan</span>
      </div>
      <Button
        variant="primary"
        class="inline-flex items-center gap-2 max-md:min-h-11"
        :disabled="!dirty || saving"
        @click="saveCreditRequest"
      >
        <Lucide v-if="saving" icon="Loader2" class="w-4 h-4 animate-spin" />
        Simpan
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useViewport } from "@/composables/useViewport";
import { formatCurrency, formatNumber } from "@/utils/format";

import type { FinanceAttachment } from "../types";

interface CreditRequestSnapshot {
  requested_limit: number | null;
  requested_top: number | null;
  requested_qty: string | number | null;
  product_category: string | null;
}

const props = withDefaults(
  defineProps<{
    idCustomer: number;
    isUnderReview: boolean;
    readonly?: boolean;
    latestApprovedVerification: {
      approved_limit: number | null;
      approved_top: number | null;
      financial_review: string | null;
      finance_attachments: FinanceAttachment[];
      reviewed_at: string | null;
    } | null;
    snapshot?: CreditRequestSnapshot | null;
  }>(),
  { readonly: false, snapshot: null },
);

const emit = defineEmits<{ (e: "saved"): void }>();

const { success, error: notifyError } = useNotification();
const { isPhone } = useViewport();

const CREDIT_PRODUCT_CATEGORIES = [
  { value: "crushed_stone", title: "Crushed Stone", unit: "m³" },
  { value: "polimer", title: "Polimer", unit: "totes" },
];

const productCategoryOptions: SelectOption[] = CREDIT_PRODUCT_CATEGORIES.map((category) => ({
  value: category.value,
  label: category.title,
}));

const loading = ref(true);
const saving = ref(false);
const loadFailed = ref<boolean>(false);
const editSnapshot = ref<string>("");
const requestedLimit = ref<number | null>(null);
const requestedTop = ref<number | null>(null);
const requestedQty = ref<number | null>(null);
const productCategory = ref<string>("");

const locked = computed<boolean>(() => props.isUnderReview || props.readonly);
const unit = computed<string>(
  () => CREDIT_PRODUCT_CATEGORIES.find((c) => c.value === productCategory.value)?.unit ?? "",
);
const dirty = computed<boolean>(() => !locked.value && serializeEditable() !== editSnapshot.value);
const productTitle = computed<string>(
  () => CREDIT_PRODUCT_CATEGORIES.find((c) => c.value === productCategory.value)?.title ?? "",
);
const requestedQtyLabel = computed<string>(() =>
  requestedQty.value !== null && requestedQty.value > 0 ? `${formatNumber(requestedQty.value)} ${unit.value}` : "-",
);

onMounted(() => {
  if (props.snapshot) {
    applySnapshot(props.snapshot);
    loading.value = false;
  } else {
    fetchCreditRequest();
  }
});

function applySnapshot(snapshot: CreditRequestSnapshot): void {
  requestedLimit.value = snapshot.requested_limit;
  requestedTop.value = snapshot.requested_top;
  requestedQty.value = toQtyNumber(snapshot.requested_qty);
  productCategory.value = snapshot.product_category ?? "";
  takeSnapshot();
}

function serializeEditable(): string {
  return JSON.stringify({
    requestedLimit: requestedLimit.value || null,
    requestedTop: requestedTop.value || null,
    requestedQty: requestedQty.value || null,
    productCategory: productCategory.value,
  });
}

function takeSnapshot(): void {
  editSnapshot.value = serializeEditable();
}

async function fetchCreditRequest(): Promise<void> {
  loading.value = true;
  loadFailed.value = false;
  try {
    const { data } = await axios.get(`/api/customers/${props.idCustomer}/credit-request`);
    if (data) {
      requestedLimit.value = data.requested_limit;
      requestedTop.value = data.requested_top;
      requestedQty.value = toQtyNumber(data.requested_qty);
      productCategory.value = data.product_category ?? "";
    }
    takeSnapshot();
  } catch (e: any) {
    loadFailed.value = true;
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat pengajuan kredit.");
  } finally {
    loading.value = false;
  }
}

async function saveCreditRequest(): Promise<void> {
  if (locked.value) return;

  const qtyFilled = requestedQty.value !== null && requestedQty.value > 0;
  const categoryFilled = productCategory.value !== "";
  if (qtyFilled !== categoryFilled) {
    notifyError("Gagal", "Kategori produk dan volume harus diisi bersamaan.");
    return;
  }

  saving.value = true;
  try {
    const { data } = await axios.put(`/api/customers/${props.idCustomer}/credit-request`, {
      requested_limit: requestedLimit.value,
      requested_top: requestedTop.value,
      requested_qty: qtyFilled ? requestedQty.value : null,
      product_category: productCategory.value === "" ? null : productCategory.value,
    });
    requestedLimit.value = data.requested_limit;
    requestedTop.value = data.requested_top;
    requestedQty.value = toQtyNumber(data.requested_qty);
    productCategory.value = data.product_category ?? "";
    takeSnapshot();
    success("Berhasil", "Pengajuan kredit tersimpan.");
    emit("saved");
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", "Data terkunci, verifikasi sedang berjalan.");
    } else if (e.response?.status === 422) {
      const errors = e.response?.data?.errors || {};
      notifyError("Gagal", (Object.values(errors)[0] as string[] | undefined)?.[0] ?? "Periksa kembali input Anda.");
    } else {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal menyimpan pengajuan kredit.");
    }
  } finally {
    saving.value = false;
  }
}

function toQtyNumber(value: string | number | null): number | null {
  return value === null ? null : Number(value);
}

function formatDays(value: number | null | undefined): string {
  return value === null || value === undefined ? "-" : `${value} hari`;
}

function formatFileSize(bytes?: number | null): string {
  if (!bytes) return "";

  const units = ["B", "KB", "MB", "GB"];
  let size = bytes;
  let unitIndex = 0;

  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024;
    unitIndex += 1;
  }

  return `${size.toFixed(size >= 10 || unitIndex === 0 ? 0 : 1)} ${units[unitIndex]}`;
}
</script>
