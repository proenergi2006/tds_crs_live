<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat Sales Confirmation...</span>
      </div>

      <div v-else-if="!detail" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Sales Confirmation tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
        <Button variant="outline-secondary" @click="backToIndex">
          <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
          Kembali ke daftar
        </Button>
      </div>

      <template v-else>
        <ScDetailHeader :detail="detail">
          <template #actions>
            <Button variant="white" @click="backToIndex">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
          </template>

          <template #phone-actions>
            <ActionMenu button-variant="white" title="Aksi" :actions="phoneMenuActions" />
          </template>
        </ScDetailHeader>

        <div
          v-if="refreshing"
          class="relative bg-muted rounded-full h-[3px] overflow-hidden"
          role="progressbar"
          aria-label="Memperbarui data"
        >
          <div class="top-0 bottom-0 left-0 absolute bg-primary w-1/3 animate-pulse" />
        </div>

        <Alert v-if="rejectedStep" variant="soft-danger" class="flex items-start gap-2.5">
          <Lucide icon="XCircle" class="mt-0.5 w-4 h-4 shrink-0" />
          <div class="min-w-0">
            <div class="text-body-strong !text-danger-text">
              Ditolak {{ rejectedStep.step_name || "-" }} · {{ rejectedStep.actor_name || "-" }} ·
              {{ formatDateTime(rejectedStep.acted_at) || "-" }}
            </div>
            <div v-if="rejectedStep.decision_note" class="text-body !text-danger-text break-words whitespace-pre-line">
              {{ rejectedStep.decision_note }}
            </div>
          </div>
        </Alert>

        <div
          v-if="formError"
          role="alert"
          class="bg-danger-subtle px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text whitespace-pre-line"
        >
          {{ formError }}
        </div>

        <SidebarLayout
          width="narrow"
          sidebar-first-on-mobile
          sidebar-label="Status dan aksi"
          :sticky="!isAdminEditable"
        >
          <template #default>
            <div
              class="items-start gap-4 grid grid-cols-1"
              :class="detail.credit ? 'lg:grid-cols-2' : ''"
              aria-label="Dasar keputusan"
            >
              <ScCompliancePanel :differences="comparison.differences" :checked="comparison.checked" />
              <ScCreditCard
                v-if="detail.credit"
                :credit="detail.credit"
                :credit-limit="Number(detail.customer.credit_limit ?? 0)"
                :buckets="arBuckets"
              />
            </div>

            <ScComparisonCard
              :detail="detail"
              :comparison="comparison"
              :quotation-href="quotationHref"
              :po-customer-href="poCustomerHref"
            />

            <ScPriceRefundSection :detail="detail" />
          </template>

          <template #sidebar>
            <ScSubmitCard
              v-if="isAdminEditable"
              v-model:summary="form.admin_summary"
              v-model:files="newAttachments"
              :resubmit="isRejected"
              :submitting="submitting"
              :returning="returning"
              :disabled="refreshing"
              :existing-files="existingAdminFiles"
              :step-progress="stepProgress"
              :show-history-button="isBelowDesktop && timeline.length > 0"
              @remove-existing="markAdminAttachmentRemoved"
              @submit="submitConfirmOpen = true"
              @return="openReturnDialog"
              @open-history="historyOpen = true"
            />

            <ScDecisionCard
              v-else-if="canDecide"
              :step-name="activeStep?.step_name ?? null"
              :next-step-name="nextStep?.step_name ?? null"
              :submitting="decisionSubmitting || refreshing"
              :note-error="decisionNoteError"
              :step-progress="stepProgress"
              :show-history-button="isBelowDesktop && timeline.length > 0"
              @submit="submitDecision"
              @clear-note-error="decisionNoteError = null"
              @open-history="historyOpen = true"
            />

            <ScActionResult
              v-else-if="actionResult"
              :tone="actionResult.tone"
              :title="actionResult.title"
              :message="actionResult.message"
              :detail="stage.label"
            />

            <ActionCard
              v-if="!isAdminEditable && !canDecide && isBelowDesktop && timeline.length > 0"
              class="print-hide"
              variant="soft-secondary"
              :icon="statusCardIcon"
              overline="Status"
              :title="stage.label"
              :description="stage.since"
            >
              <template #secondary>
                <span v-if="stepProgress" class="text-caption">
                  Langkah {{ stepProgress.current }} dari {{ stepProgress.total }}
                </span>
                <Button
                  variant="outline-secondary"
                  class="inline-flex items-center gap-1.5 min-h-11"
                  aria-haspopup="dialog"
                  @click="historyOpen = true"
                >
                  Riwayat
                  <Lucide icon="ChevronUp" class="w-4 h-4" />
                </Button>
              </template>
            </ActionCard>

            <ScStatusTimeline :steps="timeline" :class="isBelowDesktop && 'hidden print:block'" />

            <ScAdminNoteCard
              v-if="showAdminNote"
              :summary="admSummaryText"
              :author="detail.approval?.adm_pic ?? null"
              :attachments="adminAttachments"
            />
          </template>
        </SidebarLayout>
      </template>
    </div>

    <ScHistorySheet :open="historyOpen" :steps="timeline" @close="historyOpen = false" />

    <ConfirmDialog
      :open="submitConfirmOpen"
      :title="isRejected ? 'Ajukan ulang Sales Confirmation?' : 'Ajukan Sales Confirmation?'"
      description="Sales Confirmation akan diajukan untuk persetujuan. Catatan dan lampiran ikut terkirim."
      :confirm-text="isRejected ? 'Ya, ajukan ulang' : 'Ya, ajukan'"
      icon="Send"
      icon-class="bg-primary-subtle text-primary-text"
      variant="primary"
      :loading="submitting"
      @close="submitConfirmOpen = false"
      @confirm="submitAdmin"
    />

    <ConfirmDialog
      :open="returnDialogOpen"
      variant="warning"
      title="Kembalikan ke Marketing?"
      description="PO Customer akan kembali ke Marketing untuk direvisi. Sales Confirmation yang sedang disiapkan (termasuk catatan Admin Finance) akan dihapus, dan Marketing perlu menjalankan Proses SC ulang setelah revisi."
      confirm-text="Ya, kembalikan"
      :loading="returning"
      :confirm-disabled="returnNote.trim() === '' || returnNote.trim().length > 1000"
      @close="closeReturnDialog"
      @confirm="submitReturn"
    >
      <FormLabel htmlFor="sc-return-note" class="mb-1">
        Catatan pengembalian
        <RequiredAsterisk />
      </FormLabel>
      <FormTextarea
        id="sc-return-note"
        v-model="returnNote"
        :rows="4"
        :disabled="returning"
        placeholder="Apa yang perlu direvisi Marketing"
      />
      <p v-if="returnNoteError" class="mt-1 text-caption !text-danger-text">{{ returnNoteError }}</p>
    </ConfirmDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { formatDateTime } from "@/utils/format";
import { FORBIDDEN_ACTION_MESSAGE, actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { poCustomerViewPermissions, quotationPermission } from "@/utils/quotation-brand";
import type {
  ApiResponse,
  ArBucketKey,
  SalesConfirmationAdminAttachment,
  SalesConfirmationApprovalStep,
  SalesConfirmationDetail,
} from "@/types";

import ScActionResult from "./components/ScActionResult.vue";
import ScAdminNoteCard from "./components/ScAdminNoteCard.vue";
import ScComparisonCard from "./components/ScComparisonCard.vue";
import ScCompliancePanel from "./components/ScCompliancePanel.vue";
import ScCreditCard from "./components/ScCreditCard.vue";
import ScDecisionCard from "./components/ScDecisionCard.vue";
import ScDetailHeader from "./components/ScDetailHeader.vue";
import ScHistorySheet from "./components/ScHistorySheet.vue";
import ScPriceRefundSection from "./components/ScPriceRefundSection.vue";
import ScStatusTimeline from "./components/ScStatusTimeline.vue";
import ScSubmitCard from "./components/ScSubmitCard.vue";
import { adminAttachmentName, normalizeAdminSummary } from "./adminSubmission";
import { buildComparison, type Comparison } from "./comparison";
import { resolveArBuckets } from "./credit";
import { SALES_CONFIRMATION_STATUS } from "./status";
import {
  buildStage,
  buildTimelineSteps,
  findActiveStep,
  findNextStep,
  findRejectedStep,
  timelineStepProgress,
  type Stage,
  type StepProgress,
  type TimelineStep,
} from "./workflow";

interface ActionResult {
  tone: "success" | "danger";
  title: string;
  message: string;
}

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { success, error: notifyError } = useNotification();
const { isPhone, isTabletPortrait } = useViewport();

const ROLE_ADMIN_FINANCE = 9;

const poCustomerId = Number(route.params.id);

const detail = ref<SalesConfirmationDetail | null>(null);
const loading = ref(true);
const refreshing = ref(false);
const submitting = ref(false);
const returning = ref(false);
const decisionSubmitting = ref(false);
const formError = ref<string | null>(null);
const actionResult = ref<ActionResult | null>(null);

const historyOpen = ref(false);
const submitConfirmOpen = ref(false);
const returnDialogOpen = ref(false);
const returnNote = ref("");
const returnNoteError = ref<string | null>(null);
const decisionNoteError = ref<string | null>(null);

const form = ref({ admin_summary: "" });
const newAttachments = ref<File[]>([]);
const removedAttachments = ref<string[]>([]);

const scStatus = computed<number | null>(() => (detail.value ? Number(detail.value.sc.disposisi) : null));

const isBelowDesktop = computed<boolean>(() => isPhone.value || isTabletPortrait.value);

const phoneMenuActions = computed<RowAction[]>(() => [
  { key: "back", label: "Kembali", icon: "ArrowLeft", onClick: backToIndex },
]);

const isRejected = computed<boolean>(() => scStatus.value === SALES_CONFIRMATION_STATUS.Rejected);

const isAdminEditable = computed<boolean>(
  () =>
    auth.hasRole(ROLE_ADMIN_FINANCE) &&
    (scStatus.value === SALES_CONFIRMATION_STATUS.PendingAdmin ||
      scStatus.value === SALES_CONFIRMATION_STATUS.Rejected),
);

const canDecide = computed<boolean>(() => detail.value?.approval_flow?.can_decide === true);

const comparison = computed<Comparison>(() => buildComparison(detail.value!));

const stage = computed<Stage>(() => buildStage(detail.value!));

const timeline = computed<TimelineStep[]>(() => buildTimelineSteps(detail.value!));

const stepProgress = computed<StepProgress | null>(() => timelineStepProgress(timeline.value));

const statusCardIcon = computed<string>(() => {
  if (scStatus.value === SALES_CONFIRMATION_STATUS.Confirmed) return "CheckCircle2";
  if (scStatus.value === SALES_CONFIRMATION_STATUS.Rejected) return "XCircle";
  return "Clock";
});

const arBuckets = computed<Record<ArBucketKey, number>>(() => resolveArBuckets(detail.value!));

const rejectedStep = computed<SalesConfirmationApprovalStep | null>(() =>
  detail.value && isRejected.value ? findRejectedStep(detail.value) : null,
);

const activeStep = computed<SalesConfirmationApprovalStep | null>(() =>
  detail.value ? findActiveStep(detail.value) : null,
);

const nextStep = computed<SalesConfirmationApprovalStep | null>(() =>
  detail.value ? findNextStep(detail.value) : null,
);

const adminAttachments = computed<SalesConfirmationAdminAttachment[]>(
  () => detail.value?.approval?.adm_attachments ?? [],
);

const admSummaryText = computed<string>(() => normalizeAdminSummary(detail.value?.approval?.adm_summary));

const showAdminNote = computed<boolean>(
  () => !isAdminEditable.value && (admSummaryText.value !== "" || adminAttachments.value.length > 0),
);

const existingAdminFiles = computed(() =>
  adminAttachments.value
    .filter((file) => !removedAttachments.value.includes(file.path))
    .map((file) => ({
      id: file.path,
      name: adminAttachmentName(file),
      url: file.url ?? undefined,
      size: file.size_bytes ?? undefined,
    })),
);

const quotationHref = computed<string | null>(() => {
  const quotation = detail.value?.quotation;
  if (!quotation?.id || !quotation.brand) return null;

  if (auth.can(quotationPermission(quotation.brand, "viewOwn"))) {
    return router.resolve({ name: "quotations.show", params: { id: quotation.id } }).href;
  }
  if (auth.can(quotationPermission(quotation.brand, "verify"))) {
    return router.resolve({ name: "verification.quotations.show", params: { id: quotation.id } }).href;
  }
  return null;
});

const poCustomerHref = computed<string | null>(() =>
  poCustomerViewPermissions().some((permission) => auth.can(permission))
    ? router.resolve({ name: "po-customers.show", params: { id: detail.value?.po_customer.id ?? poCustomerId } }).href
    : null,
);

watch(isBelowDesktop, (below) => {
  if (!below) historyOpen.value = false;
});

onMounted(load);

async function load(): Promise<void> {
  if (!Number.isInteger(poCustomerId) || poCustomerId <= 0) {
    detail.value = null;
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  const isFirstLoad = detail.value === null;
  if (isFirstLoad) loading.value = true;
  else refreshing.value = true;

  try {
    const { data } = await axios.get<ApiResponse<SalesConfirmationDetail>>(
      `/api/po-customers/${poCustomerId}/sales-confirmation`,
    );
    detail.value = data.data;
    newAttachments.value = [];
    removedAttachments.value = [];
    form.value.admin_summary = normalizeAdminSummary(data.data.approval?.adm_summary);
  } catch (e: any) {
    if (isFirstLoad) detail.value = null;
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat Sales Confirmation."));
  } finally {
    loading.value = false;
    refreshing.value = false;
  }
}

function buildAdminPayload(): FormData {
  const payload = new FormData();
  payload.append("admin_summary", form.value.admin_summary);
  newAttachments.value.forEach((file) => payload.append("attachments[]", file));
  removedAttachments.value.forEach((path) => payload.append("removed_attachments[]", path));
  return payload;
}

function validationMessage(e: any): string {
  const errors = e.response?.data?.errors ?? {};
  const messages = Object.values(errors).flat() as string[];
  return messages.length ? messages.join("\n") : (e.response?.data?.message ?? "Data yang dikirim tidak valid.");
}

function markAdminAttachmentRemoved(file: { id?: string | number }): void {
  if (typeof file.id === "string") removedAttachments.value.push(file.id);
}

async function submitAdmin(): Promise<void> {
  formError.value = null;
  submitting.value = true;
  try {
    const wasRejected = isRejected.value;
    const { data } = await axios.post<ApiResponse<unknown>>(
      `/api/po-customers/${poCustomerId}/sales-confirmation`,
      buildAdminPayload(),
      { headers: { Accept: "application/json" } },
    );
    success("Berhasil", data.message || "Sales Confirmation berhasil diajukan.");
    await load();
    actionResult.value = {
      tone: "success",
      title: "Pengajuan terkirim",
      message: wasRejected ? "Sales Confirmation diajukan ulang." : "Sales Confirmation diajukan.",
    };
  } catch (e: any) {
    const status = e.response?.status;
    if (status === 422) {
      formError.value = validationMessage(e);
    } else if (status === 409) {
      notifyError("Gagal", e.response?.data?.message ?? "Status Sales Confirmation sudah berubah.");
      await load();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menyimpan Sales Confirmation."));
    }
  } finally {
    submitting.value = false;
    submitConfirmOpen.value = false;
  }
}

async function submitDecision(payload: { decision: "approve" | "reject"; note: string }): Promise<void> {
  formError.value = null;
  decisionNoteError.value = null;
  decisionSubmitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<{ disposisi: number; disposisi_label: string }>>(
      `/api/po-customers/${poCustomerId}/sales-confirmation/decision`,
      payload,
    );
    success("Berhasil", data.message || "Keputusan berhasil disimpan.");
    await load();
    actionResult.value = {
      tone: payload.decision === "approve" ? "success" : "danger",
      title: "Keputusan tersimpan",
      message: `Anda ${payload.decision === "approve" ? "menyetujui" : "menolak"} · ${formatDateTime(new Date().toISOString())}`,
    };
  } catch (e: any) {
    const status = e.response?.status;
    if (status === 422) {
      const noteMessage: string | null = e.response?.data?.errors?.note?.[0] ?? null;
      if (noteMessage) {
        decisionNoteError.value = noteMessage;
      } else {
        formError.value = validationMessage(e);
      }
    } else if (status === 409) {
      notifyError("Gagal", e.response?.data?.message ?? "Status Sales Confirmation sudah berubah.");
      await load();
    } else if (status === 403) {
      notifyError("Gagal", FORBIDDEN_ACTION_MESSAGE);
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menyimpan keputusan."));
    }
  } finally {
    decisionSubmitting.value = false;
  }
}

function openReturnDialog(): void {
  returnNote.value = "";
  returnNoteError.value = null;
  returnDialogOpen.value = true;
}

function closeReturnDialog(): void {
  returnDialogOpen.value = false;
  returnNoteError.value = null;
}

async function submitReturn(): Promise<void> {
  if (returnNote.value.trim() === "") return;

  returnNoteError.value = null;
  returning.value = true;
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(
      `/api/po-customers/${poCustomerId}/sales-confirmation/return`,
      { note: returnNote.value.trim() },
    );
    returnDialogOpen.value = false;
    success("Berhasil", data.message || "PO Customer dikembalikan ke Marketing.");
    router.push({ name: "sales-confirmations" });
  } catch (e: any) {
    if (e.response?.status === 422) {
      returnNoteError.value = e.response?.data?.errors?.note?.[0] ?? "Catatan pengembalian tidak valid.";
    } else if (e.response?.status === 409) {
      notifyError("Gagal", e.response?.data?.message ?? "PO Customer belum siap dikembalikan.");
      returnDialogOpen.value = false;
      await load();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal mengembalikan PO Customer ke Marketing."));
    }
  } finally {
    returning.value = false;
  }
}

function backToIndex(): void {
  router.push({ name: "sales-confirmations" });
}
</script>
