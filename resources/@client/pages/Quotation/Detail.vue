<template>
  <div class="page-content-wrapper print-desktop">
    <div class="flex flex-col gap-4 intro-x">
      <div
        v-if="loading && !quotation.id"
        class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary"
      >
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat Quotation…</span>
      </div>

      <div v-else-if="!quotation.id" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Quotation tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
        <Button variant="outline-secondary" @click="goBack">
          <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
          Kembali ke daftar
        </Button>
      </div>

      <template v-else>
        <QuotationDetailHeader :quotation="quotation">
          <template #actions>
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <Button variant="white" @click="previewLangDialogOpen = true">
              <Lucide icon="Printer" class="mr-2 w-4 h-4" />
              Preview PDF
            </Button>
            <ActionMenu variant="labeled" button-variant="white" title="Aksi" hide-when-empty :actions="menuActions" />
          </template>

          <template #phone-actions>
            <ActionMenu button-variant="white" title="Aksi" :actions="phoneMenuActions" />
          </template>
        </QuotationDetailHeader>

        <Alert v-if="pageAlert" :variant="pageAlert.variant" class="flex items-start gap-2 whitespace-pre-line">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>{{ pageAlert.text }}</span>
        </Alert>

        <SidebarLayout
          width="narrow"
          sidebar-first-on-mobile
          sidebar-label="Status dan aksi"
          :sticky="stickySidebar"
          class="print:grid-cols-[minmax(0,1fr)_360px]"
        >
          <template #default>
            <QuotationInfoCard :quotation="quotation" />
            <QuotationProductPriceCard :quotation="quotation" variant="detail" />
            <div v-if="hasRefund" class="grid items-stretch gap-4 lg:grid-cols-2 print:grid-cols-2">
              <div class="flex flex-col gap-4">
                <QuotationDeliveryCard :quotation="quotation" />
                <QuotationTermsCard :quotation="quotation" />
              </div>
              <QuotationRefundCard :quotation="quotation" class="h-full" />
            </div>
            <template v-else>
              <QuotationDeliveryCard :quotation="quotation" />
              <QuotationTermsCard :quotation="quotation" />
            </template>
            <QuotationNotesCard :catatan="quotation.catatan" :syarat-ketentuan="quotation.syarat_ketentuan" />
          </template>

          <template #sidebar>
            <ActionCard
              class="print-hide"
              :variant="actionCard.variant"
              :icon="actionCard.icon"
              :overline="actionCard.overline"
              :title="actionCard.title"
              :description="actionCard.description"
            >
              <template v-if="hasActionButtons" #default>
                <div class="flex flex-wrap justify-end gap-2 w-full">
                  <Button
                    v-if="canReview"
                    :as="RouterLink"
                    :to="{ name: 'verification.quotations.show', params: { id } }"
                    variant="primary"
                    class="inline-flex justify-center items-center gap-2 w-full max-lg:min-h-11"
                  >
                    Tinjau sekarang
                    <Lucide icon="ArrowRight" class="w-4 h-4" />
                  </Button>
                  <Button
                    v-if="canEditRejected"
                    variant="primary"
                    class="inline-flex justify-center items-center gap-2 max-lg:min-h-11"
                    @click="openEdit"
                  >
                    <Lucide icon="Edit3" class="w-4 h-4" />
                    Edit
                  </Button>
                  <Button
                    v-if="canSubmit"
                    :variant="canEditRejected ? 'outline-secondary' : 'primary'"
                    class="inline-flex justify-center items-center gap-2 max-lg:min-h-11"
                    @click="ajukanDialogOpen = true"
                  >
                    <Lucide icon="Send" class="w-4 h-4" />
                    Ajukan
                  </Button>
                  <Button
                    v-if="canCreatePoCustomer"
                    variant="primary"
                    class="inline-flex justify-center items-center gap-2 max-lg:min-h-11"
                    @click="openCreatePoCustomer"
                  >
                    <Lucide icon="ShoppingCart" class="w-4 h-4" />
                    Buat PO Customer
                  </Button>
                  <Button
                    v-if="canClone"
                    :variant="canSubmit ? 'outline-secondary' : 'primary'"
                    class="inline-flex justify-center items-center gap-2 max-lg:min-h-11"
                    @click="openClone"
                  >
                    <Lucide icon="Copy" class="w-4 h-4" />
                    {{ isDraft ? "Buat Quotation baru dari ini" : "Buat dari penawaran ini" }}
                  </Button>
                </div>
              </template>

              <template v-if="stepProgress || canReopen" #secondary>
                <span v-if="stepProgress" class="text-caption">
                  Langkah {{ stepProgress.current }} dari {{ stepProgress.total }}
                </span>
                <Button
                  v-if="isBelowDesktop && historySteps.length > 0"
                  variant="outline-secondary"
                  class="inline-flex items-center gap-1.5 min-h-11"
                  aria-haspopup="dialog"
                  @click="historyOpen = true"
                >
                  Riwayat
                  <Lucide icon="ChevronUp" class="w-4 h-4" />
                </Button>
                <button
                  v-if="canReopen"
                  type="button"
                  class="inline-flex items-center gap-1.5 max-lg:min-h-11 !text-danger-text text-body-strong hover:!text-danger-text/80"
                  @click="reopenDialog.isOpen.value = true"
                >
                  <Lucide icon="Undo2" class="w-3.5 h-3.5" />
                  Kembalikan ke Draft
                </button>
              </template>
            </ActionCard>

            <CardSection
              v-if="historySteps.length > 0"
              title="Riwayat persetujuan"
              :class="isBelowDesktop && 'hidden print:block'"
            >
              <Stepper :steps="historySteps" direction="vertical" size="md" />
            </CardSection>

            <QuotationDetailSummary :quotation="quotation" />
          </template>
        </SidebarLayout>
      </template>
    </div>
  </div>

  <QuotationHistorySheet :open="historyOpen" :steps="historySteps" @close="historyOpen = false" />

  <ConfirmDialog
    :open="ajukanDialogOpen"
    :title="canEditRejected ? 'Ajukan ulang penawaran?' : 'Ajukan Penawaran?'"
    description="Setelah diajukan, penawaran dikirim untuk diverifikasi. Pastikan seluruh data sudah benar."
    confirm-text="Ya, Ajukan"
    icon="Send"
    icon-class="bg-primary-subtle text-primary-text"
    variant="primary"
    :loading="ajukanLoading"
    @close="ajukanDialogOpen = false"
    @confirm="submitQuotation"
  />

  <ConfirmDialog
    :open="reopenDialog.isOpen.value"
    title="Kembalikan ke Draft?"
    description="Penawaran kembali ke Draft dengan nomor yang sama. Riwayat verifikasi ditutup dan penawaran perlu diajukan ulang."
    confirm-text="Ya, kembalikan"
    icon="Undo2"
    icon-class="bg-warning-subtle text-warning-text"
    variant="warning"
    :loading="reopenDialog.isLoading.value"
    :confirm-disabled="!reopenDialog.catatan.value.trim()"
    @close="closeReopenDialog"
    @confirm="submitReopen"
  >
    <FormLabel
      >Alasan
      <RequiredAsterisk />
    </FormLabel>
    <FormTextarea
      v-model="reopenDialog.catatan.value"
      placeholder="Masukkan alasan pengembalian..."
      :rows="3"
      :maxlength="1000"
    />
  </ConfirmDialog>

  <DeleteRecordDialog
    :open="deleteDialog.isOpen.value"
    :title="`Hapus Penawaran ${quotation.nomor_penawaran ?? ''}`"
    :loading="deleteDialog.isLoading.value"
    @close="deleteDialog.isOpen.value = false"
    @confirm="submitDelete"
  />

  <QuotationDetailsEditModal
    :open="detailsEditOpen"
    :quotation="quotation"
    @close="detailsEditOpen = false"
    @saved="onDetailsSaved"
  />

  <QuotationPdfDialog
    :open="previewLangDialogOpen"
    :loading="previewLoading"
    @close="previewLangDialogOpen = false"
    @submit="preview"
  />
</template>

<script setup lang="ts">
import { ref, computed, watch } from "vue";
import { RouterLink, useRouter, useRoute } from "vue-router";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import Stepper from "@/components/SystemDesign/Stepper/Stepper.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { createResourceApi } from "@/utils/resourceApi";
import { formatDateTime } from "@/utils/format";
import { openPdfLoadingTab } from "@/utils/pdfPreviewTab";
import { FORBIDDEN_ACTION_MESSAGE, actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { canManageQuotationBrand } from "@/utils/quotation-brand";
import type { ApiResponse, QuotationApprovalStep } from "@/types";
import QuotationDeliveryCard from "./components/QuotationDeliveryCard.vue";
import QuotationDetailHeader from "./components/QuotationDetailHeader.vue";
import QuotationDetailsEditModal from "./components/QuotationDetailsEditModal.vue";
import QuotationDetailSummary from "./components/QuotationDetailSummary.vue";
import QuotationHistorySheet from "./components/QuotationHistorySheet.vue";
import QuotationInfoCard from "./components/QuotationInfoCard.vue";
import QuotationNotesCard from "./components/QuotationNotesCard.vue";
import QuotationPdfDialog from "./components/QuotationPdfDialog.vue";
import QuotationProductPriceCard from "./components/QuotationProductPriceCard.vue";
import QuotationRefundCard from "./components/QuotationRefundCard.vue";
import QuotationTermsCard from "./components/QuotationTermsCard.vue";
import { buildQuotationHistorySteps, quotationStepProgress } from "./approvalHistory";
import { buildQuotationRowActions } from "./rowActions";
import { QUOTATION_PERIOD_EXPIRED_ICON, isQuotationSidebarSticky, quotationStatusLabel } from "./status";

const router = useRouter();
const route = useRoute();
const { success, error } = useNotification();
const auth = useAuthStore();
const quotationApi = createResourceApi("/quotations");
const { isPhone, isTabletPortrait } = useViewport();

const QUOTATION_API_BASE = "/api/quotations";

const quotation = ref<any>({});
const loading = ref(true);
const ajukanLoading = ref(false);
const ajukanDialogOpen = ref(false);
const detailsEditOpen = ref(false);
const previewLangDialogOpen = ref(false);
const previewLoading = ref(false);
const historyOpen = ref(false);
const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };
const reopenDialog = { isOpen: ref(false), catatan: ref(""), isLoading: ref(false) };

const id = computed(() => Number(route.params.id));

const canManage = computed<boolean>(() => quotation.value.can_manage === true);

const canEditDetails = computed<boolean>(() => quotation.value.can_edit_details === true);

const canReopen = computed<boolean>(() => quotation.value.can_reopen === true);

const isDraft = computed<boolean>(() => quotation.value.display_status === "draft");

const canEditRejected = computed<boolean>(
  () =>
    quotation.value.display_status === "rejected" &&
    quotation.value.can_manage === true &&
    quotation.value.is_period_expired !== true,
);

const isPeriodExpiredDraft = computed<boolean>(() => isDraft.value && quotation.value.is_period_expired === true);

const isExpiredInProcess = computed<boolean>(
  () =>
    quotation.value.period_status === "expired" &&
    (quotation.value.display_status === "waiting_verification" || quotation.value.display_status === "approved"),
);

const canClone = computed<boolean>(() =>
  quotation.value.brand
    ? canManageQuotationBrand(auth.can, quotation.value.brand) &&
      ((quotation.value.display_status === "rejected" && !canEditRejected.value) ||
        isExpiredInProcess.value ||
        isPeriodExpiredDraft.value)
    : false,
);

const canCreatePoCustomer = computed<boolean>(
  () =>
    quotation.value.display_status === "approved" &&
    quotation.value.is_period_expired !== true &&
    canManageQuotationBrand(auth.can, quotation.value.brand),
);

const isRejected = computed<boolean>(() => quotation.value.display_status === "rejected");

const canReview = computed<boolean>(() => quotation.value.can_verify === true);

const canSubmit = computed<boolean>(() => (isDraft.value || canEditRejected.value) && canManage.value);

const hasActionButtons = computed<boolean>(
  () => canReview.value || canEditRejected.value || canSubmit.value || canCreatePoCustomer.value || canClone.value,
);

const isBelowDesktop = computed<boolean>(() => isPhone.value || isTabletPortrait.value);

const historySteps = computed(() => (quotation.value.id ? buildQuotationHistorySteps(quotation.value) : []));

const stepProgress = computed(() => quotationStepProgress(historySteps.value));

const submittedText = computed<string>(() => {
  const submittedAt = formatDateTime(quotation.value.submitted_at);

  return [submittedAt ? `Diajukan ${submittedAt}.` : "", "Keputusan diambil di halaman verifikasi."]
    .filter(Boolean)
    .join(" ");
});

const actionCard = computed<{
  variant: "soft-primary" | "soft-secondary" | "soft-danger";
  icon: string;
  overline: string;
  title: string;
  description: string;
}>(() => {
  const needsAction = canSubmit.value || canCreatePoCustomer.value || canClone.value;
  const status = quotation.value.display_status;

  if (canCreatePoCustomer.value) {
    return {
      variant: "soft-primary",
      icon: "ArrowRight",
      overline: "Perlu tindakan Anda",
      title: "Penawaran disetujui",
      description: "Buat PO Customer selama periode harga masih berlaku.",
    };
  }

  if (isRejected.value) {
    return {
      variant: "soft-danger",
      icon: "XCircle",
      overline: needsAction ? "Perlu tindakan Anda" : "Status",
      title: "Penawaran ditolak",
      description: rejectionReason.value ?? "",
    };
  }

  if (isExpiredInProcess.value || isPeriodExpiredDraft.value) {
    return {
      variant: needsAction ? "soft-primary" : "soft-secondary",
      icon: QUOTATION_PERIOD_EXPIRED_ICON,
      overline: needsAction ? "Perlu tindakan Anda" : "Status",
      title: isExpiredInProcess.value ? "Penawaran kedaluwarsa" : "Periode harga tidak aktif",
      description: needsAction ? "Buat penawaran baru dari penawaran ini." : "",
    };
  }

  if (isDraft.value) {
    return {
      variant: needsAction ? "soft-primary" : "soft-secondary",
      icon: "Send",
      overline: needsAction ? "Perlu tindakan Anda" : "Status",
      title: quotationStatusLabel("draft"),
      description: needsAction ? "Pastikan produk, harga, dan pengiriman sudah benar sebelum diajukan." : "",
    };
  }

  if (status === "waiting_verification" && canReview.value) {
    return {
      variant: "soft-primary",
      icon: "UserCheck",
      overline: "Perlu tindakan Anda",
      title: "Menunggu keputusan Anda",
      description: submittedText.value,
    };
  }

  if (status === "waiting_verification") {
    return {
      variant: "soft-secondary",
      icon: "Clock",
      overline: "Menunggu",
      title: "Sedang ditinjau",
      description: "Belum ada tindakan yang perlu dilakukan.",
    };
  }

  return {
    variant: "soft-secondary",
    icon: "CheckCircle2",
    overline: "Status",
    title: "Penawaran disetujui",
    description: "",
  };
});

const menuActions = computed<RowAction[]>(() => {
  if (!quotation.value.id) return [];

  const managementActions = buildQuotationRowActions(quotation.value, {
    remove: () => (deleteDialog.isOpen.value = true),
  }).filter((action) => action.key !== "create-po-customer");

  return [
    ...managementActions,
    {
      key: "edit-info",
      label: "Edit Info",
      icon: "Edit3",
      onClick: () => (detailsEditOpen.value = true),
      visible: canEditDetails.value,
    },
  ];
});

const phoneMenuActions = computed<RowAction[]>(() => [
  { key: "preview-pdf", label: "Preview PDF", icon: "Printer", onClick: () => (previewLangDialogOpen.value = true) },
  ...menuActions.value,
]);

const rejectionReason = computed<string | null>(() => {
  const attempts: { steps?: QuotationApprovalStep[] }[] = quotation.value.approval_attempts ?? [];
  const steps = attempts[attempts.length - 1]?.steps ?? [];
  const rejected = steps.find((step) => step.status === "rejected");

  return rejected?.note?.trim() || rejected?.description?.trim() || null;
});

const pageAlert = computed<{ variant: "soft-danger" | "soft-warning"; text: string } | null>(() => {
  if (isExpiredInProcess.value) {
    return { variant: "soft-warning", text: "Quotation sudah kedaluwarsa. Buat Quotation baru dari ini." };
  }

  if (isPeriodExpiredDraft.value) {
    return { variant: "soft-warning", text: "Periode harga sudah tidak aktif. Buat Quotation baru dari ini." };
  }

  return null;
});

const stickySidebar = computed<boolean>(() => isQuotationSidebarSticky(quotation.value.approval_attempts));

const hasRefund = computed<boolean>(() =>
  (quotation.value.items ?? []).some((item: { refund_per_unit: number }) => item.refund_per_unit > 0),
);

watch(isBelowDesktop, (below) => {
  if (!below) historyOpen.value = false;
});

watch(
  () => route.fullPath,
  () => {
    if (route.params.id === undefined) return;
    if (Number.isInteger(id.value) && id.value > 0) fetchQuotation();
    else redirectToErrorPage(router, 404);
  },
  { immediate: true },
);

async function fetchQuotation() {
  loading.value = true;
  try {
    const { data }: { data: ApiResponse<any> } = await quotationApi.getById(id.value);
    quotation.value = data.data;
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return;
    error("Gagal", e.response?.data?.message || "Gagal memuat detail penawaran");
  } finally {
    loading.value = false;
  }
}

async function submitQuotation() {
  ajukanLoading.value = true;
  try {
    const { data } = await axios.patch<ApiResponse<null>>(`${QUOTATION_API_BASE}/${id.value}/submit`);
    ajukanDialogOpen.value = false;
    success("Berhasil Diajukan", data.message || "Penawaran berhasil diajukan untuk verifikasi.");
    await fetchQuotation();
  } catch (e: any) {
    error("Gagal", actionErrorMessage(e, "Gagal mengajukan penawaran"));
  } finally {
    ajukanLoading.value = false;
  }
}

async function submitReopen() {
  const catatan = reopenDialog.catatan.value.trim();
  if (!catatan) {
    error("Gagal", "Alasan wajib diisi.");
    return;
  }

  reopenDialog.isLoading.value = true;
  try {
    const { data } = await axios.patch<ApiResponse<unknown>>(`${QUOTATION_API_BASE}/${id.value}/reopen`, { catatan });
    closeReopenDialog();
    success("Berhasil", data.message || "Penawaran dikembalikan ke Draft.");
    await fetchQuotation();
  } catch (e: any) {
    closeReopenDialog();
    error(
      "Gagal",
      e.response?.data?.errors?.catatan?.[0] ?? actionErrorMessage(e, "Gagal mengembalikan penawaran ke Draft."),
    );
    if ([403, 409].includes(e.response?.status)) await fetchQuotation();
  } finally {
    reopenDialog.isLoading.value = false;
  }
}

async function submitDelete() {
  deleteDialog.isLoading.value = true;
  try {
    const { data } = await axios.delete<ApiResponse<null>>(`${QUOTATION_API_BASE}/${id.value}`);
    deleteDialog.isOpen.value = false;
    success("Berhasil", data.message || "Penawaran berhasil dihapus.");
    router.push({ name: "quotations.index" });
  } catch (e: any) {
    deleteDialog.isOpen.value = false;
    error("Gagal", actionErrorMessage(e, "Gagal menghapus penawaran."));
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

function closeReopenDialog() {
  reopenDialog.isOpen.value = false;
  reopenDialog.catatan.value = "";
}

async function preview(payload: { lang: "id" | "en" }) {
  previewLoading.value = true;
  const previewTab = openPdfLoadingTab();
  try {
    const response = await axios.get(`${QUOTATION_API_BASE}/${id.value}/preview`, {
      params: { lang: payload.lang },
      responseType: "blob",
    });
    const url = URL.createObjectURL(new Blob([response.data], { type: "application/pdf" }));
    if (previewTab) {
      previewTab.location.href = url;
    } else {
      window.open(url, "_blank");
    }
    setTimeout(() => URL.revokeObjectURL(url), 60000);
    previewLangDialogOpen.value = false;
  } catch (e: any) {
    previewTab?.close();
    error("Gagal", e.response?.status === 403 ? FORBIDDEN_ACTION_MESSAGE : "Gagal membuka preview PDF");
  } finally {
    previewLoading.value = false;
  }
}

async function onDetailsSaved() {
  detailsEditOpen.value = false;
  await fetchQuotation();
}

function goBack() {
  router.push({ name: "quotations.index" });
}

function openEdit() {
  router.push({ name: "quotations.edit", params: { id: id.value } });
}

function openClone() {
  router.push({ name: "quotations.create", query: { clone_from: String(id.value) } });
}

function openCreatePoCustomer() {
  router.push({ name: "po-customers.create", query: { quotation_id: String(id.value) } });
}
</script>
