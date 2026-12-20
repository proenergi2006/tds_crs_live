<template>
  <FormModal
    :open="open"
    :title="modalTitle"
    size="lg"
    :loading="submitting"
    :error="formError"
    :submit-text="modalSubmitText"
    :submit-icon="modalSubmitIcon"
    @close="emit('close')"
    @submit="handleSubmit"
  >
    <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[220px] text-ink-secondary">
      <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
      <span class="text-body">Memuat informasi buka blokir...</span>
    </div>

    <div v-else-if="!context" class="flex flex-col justify-center items-center gap-2 min-h-[220px] text-center">
      <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
        <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
      </div>
      <p class="text-body">Informasi buka blokir tidak dapat dimuat.</p>
    </div>

    <div v-else class="space-y-5">
      <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
          <div class="text-body-strong font-mono">{{ context.po_customer.customer_po_number ?? "-" }}</div>
          <div class="text-caption text-ink-tertiary">
            {{ context.po_customer.customer?.company_name || "-" }} ·
            <span class="font-mono">{{ context.po_customer.customer?.customer_code || "-" }}</span>
          </div>
        </div>
        <Badge
          :variant="poCustomerStatusBadgeVariant(context.po_customer.status_key)"
          size="sm"
          class="whitespace-nowrap"
        >
          {{ context.po_customer.status_label || "-" }}
        </Badge>
      </div>

      <div class="bg-subtle p-5 border border-line rounded-lg">
        <div class="mb-4">
          <p class="text-caption">Penyebab PO Customer terblokir</p>
          <h3 class="text-card-title text-ink">Ringkasan paparan risiko kredit</h3>
        </div>

        <div class="gap-4 grid grid-cols-2 sm:grid-cols-5">
          <div>
            <div class="text-form-label">Limit kredit</div>
            <div class="mt-1 num-sm">{{ formatCurrency(context.po_customer.current_credit_limit) }}</div>
          </div>
          <div>
            <div class="text-form-label">Piutang berjalan</div>
            <div class="mt-1 num-sm">{{ formatCurrency(context.po_customer.exposure) }}</div>
          </div>
          <div>
            <div class="text-form-label">Sisa limit</div>
            <div class="mt-1 num-sm">{{ formatCurrency(context.po_customer.headroom) }}</div>
          </div>
          <div>
            <div class="text-form-label">Nilai PO Customer ini</div>
            <div class="mt-1 num-sm">{{ formatCurrency(context.po_customer.nilai_order) }}</div>
          </div>
          <div v-if="creditExposureStats && creditExposureStats.deficit > 0">
            <div class="!text-danger-text text-form-label">Kelebihan</div>
            <div class="mt-1 !text-danger-text num-sm">{{ formatCurrency(creditExposureStats.deficit) }}</div>
          </div>
        </div>

        <div class="mt-5">
          <div class="flex bg-muted rounded-full w-full h-2.5 overflow-hidden">
            <div class="bg-primary h-full" :style="{ width: `${creditExposureStats?.exposurePercent ?? 0}%` }" />
            <div class="bg-primary/40 h-full" :style="{ width: `${creditExposureStats?.coveredPercent ?? 0}%` }" />
            <div
              class="sc-overlimit-stripe h-full"
              :style="{ width: `${creditExposureStats?.exceededPercent ?? 0}%` }"
            />
          </div>
          <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-caption">
            <span class="inline-flex items-center gap-1.5">
              <span class="bg-primary rounded-sm w-2.5 h-2.5" />
              Piutang berjalan
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="bg-primary/40 rounded-sm w-2.5 h-2.5" />
              Tertutup limit
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="bg-danger rounded-sm w-2.5 h-2.5" />
              Melebihi limit
            </span>
          </div>
        </div>
      </div>

      <div v-if="mode === 'submit'" class="space-y-4">
        <p class="text-body text-ink-secondary">
          Sisa limit kredit customer lebih kecil dari nilai order. Ajukan buka blokir dengan melampirkan dokumen
          pendukung.
        </p>

        <div>
          <div class="mb-1 text-form-label">Alasan (opsional)</div>
          <FormTextarea
            id="unblock-reason"
            v-model="submitForm.reason.value"
            :rows="3"
            placeholder="Alasan pengajuan buka blokir"
            :disabled="submitForm.submitting.value"
          />
        </div>

        <FileUploadField
          :multiple="true"
          v-model="submitForm.attachments.value"
          label="Dokumen Pendukung"
          accept=".pdf,.jpg,.jpeg,.png"
          :max-size-mb="2"
          :error="submitForm.uploadError.value"
          hint="Minimal 1 file. PDF/JPG/PNG, maks 2MB per file."
          :disabled="submitForm.submitting.value"
        />
      </div>

      <div v-else class="flex flex-col items-center gap-2 bg-subtle px-2 py-6 rounded-lg text-center">
        <div class="flex justify-center items-center bg-muted rounded-full w-14 h-14">
          <Lucide icon="Lock" class="w-7 h-7 text-ink-tertiary" />
        </div>
        <p class="text-body text-ink-secondary">Pengajuan buka blokir hanya dapat dilakukan oleh Admin Finance.</p>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from "vue";
import axios from "axios";

import Lucide from "@/components/Base/Lucide";
import { Icon } from "@/components/Base/Lucide/Lucide.vue";
import { FormTextarea } from "@/components/Base/Form";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { formatCurrency } from "@/utils/format";

import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { poCustomerStatusBadgeVariant } from "@/pages/PoCustomer/status";
import { UNBLOCK_ROLE_ADMIN_FINANCE } from "../status";
import type { ApiResponse, UnblockContext, UnblockRequest } from "@/types";

const props = defineProps<{ open: boolean; poCustomerId: number | null }>();

const emit = defineEmits<{ (e: "close"): void; (e: "saved"): void }>();

const auth = useAuthStore();
const { success, error: notifyError } = useNotification();

const loading = ref(false);
const context = ref<UnblockContext | null>(null);
const formError = ref<string | null>(null);
const submitForm = { reason: ref(""), attachments: ref<File[]>([]), uploadError: ref(""), submitting: ref(false) };

const mode = computed<"submit" | "readonly">(() => {
  if (auth.hasRole(UNBLOCK_ROLE_ADMIN_FINANCE) && auth.can("sales-confirmation.manage")) return "submit";
  return "readonly";
});

const creditExposureStats = computed<{
  deficit: number;
  exposurePercent: number;
  coveredPercent: number;
  exceededPercent: number;
} | null>(() => {
  const order = context.value?.po_customer;
  if (!order) return null;

  const limit = order.current_credit_limit;
  const deficit = Math.max(0, order.nilai_order - order.headroom);

  return {
    deficit,
    exposurePercent: limit > 0 ? (order.exposure / limit) * 100 : 0,
    coveredPercent: limit > 0 ? (Math.min(order.nilai_order, Math.max(0, order.headroom)) / limit) * 100 : 0,
    exceededPercent: limit > 0 ? (deficit / limit) * 100 : 0,
  };
});

const modalTitle = computed<string>(() => {
  if (mode.value === "submit") return "Ajukan buka blokir";
  return "Status pengajuan buka blokir";
});

const modalSubmitText = computed<string>(() => {
  if (mode.value === "submit") return "Ajukan";
  return "Tutup";
});

const modalSubmitIcon = computed<Icon>(() => {
  if (mode.value === "submit") return "Send";
  return "X";
});

const submitting = computed<boolean>(() => submitForm.submitting.value);

watch(
  () => props.open,
  (open) => {
    if (open) {
      resetForms();
      fetchContext();
    } else {
      context.value = null;
      resetForms();
    }
  },
);

async function fetchContext(): Promise<void> {
  if (!props.poCustomerId) return;

  loading.value = true;
  try {
    const { data } = await axios.get<ApiResponse<UnblockContext>>(
      `/api/po-customers/${props.poCustomerId}/unblock-context`,
    );
    context.value = data.data;
  } catch (e: any) {
    context.value = null;
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat informasi buka blokir.");
  } finally {
    loading.value = false;
  }
}

function resetForms(): void {
  formError.value = null;
  submitForm.reason.value = "";
  submitForm.attachments.value = [];
  submitForm.uploadError.value = "";
}

function handleSubmit(): void {
  if (mode.value === "submit") {
    submitUnblockRequest();
  } else {
    emit("close");
  }
}

async function submitUnblockRequest(): Promise<void> {
  if (submitForm.attachments.value.length < 1) {
    submitForm.uploadError.value = "Minimal 1 dokumen pendukung.";
    return;
  }
  submitForm.uploadError.value = "";
  formError.value = null;
  submitForm.submitting.value = true;
  try {
    const fd = new FormData();
    fd.append("reason", submitForm.reason.value);
    submitForm.attachments.value.forEach((file) => fd.append("attachments[]", file));
    const { data } = await axios.post<ApiResponse<UnblockRequest>>(
      `/api/po-customers/${props.poCustomerId}/unblock-requests`,
      fd,
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    success("Berhasil", data.message || "Pengajuan buka blokir berhasil.");
    emit("saved");
    emit("close");
  } catch (e: any) {
    const status = e.response?.status;
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors;
    const message: string | undefined = e.response?.data?.message;
    if (status === 422 && errors && Object.keys(errors).length > 0) {
      const attachmentErrors = Object.entries(errors)
        .filter(([key]) => key === "attachments" || key.startsWith("attachments."))
        .flatMap(([, messages]) => messages);
      const otherErrors = Object.entries(errors)
        .filter(([key]) => key !== "attachments" && !key.startsWith("attachments."))
        .flatMap(([, messages]) => messages);
      submitForm.uploadError.value = attachmentErrors.join("\n");
      formError.value = otherErrors.join("\n") || null;
    } else if (status === 422 || status === 409) {
      formError.value = message ?? "Pengajuan buka blokir tidak dapat diproses.";
      if (status === 409) emit("saved");
    } else {
      formError.value = message ?? "Gagal mengirim pengajuan buka blokir.";
    }
  } finally {
    submitForm.submitting.value = false;
  }
}
</script>

<style scoped>
.sc-overlimit-stripe {
  background-image: repeating-linear-gradient(
    135deg,
    rgb(var(--color-danger) / 0.85) 0 4px,
    rgb(var(--color-danger) / 0.45) 4px 8px
  );
}
</style>
