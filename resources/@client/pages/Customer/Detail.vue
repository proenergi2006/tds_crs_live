<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-tertiary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data customer...</span>
      </div>

      <div
        v-else-if="!customerSummary?.id_customer"
        class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center"
      >
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Customer tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
        <Button variant="outline-secondary" @click="goBack">
          <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
          Kembali ke daftar
        </Button>
      </div>

      <template v-else>
        <CustomerDetailHeader :customer="customerSummary">
          <template #actions>
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu variant="labeled" button-variant="white" title="Aksi" hide-when-empty :actions="menuActions" />
          </template>

          <template #phone-actions>
            <ActionMenu button-variant="white" title="Aksi" :actions="phoneMenuActions" />
          </template>
        </CustomerDetailHeader>

        <Alert v-if="isRejected" variant="soft-danger" class="flex items-start gap-2.5">
          <Lucide icon="XCircle" class="mt-0.5 w-4 h-4 shrink-0" />
          <div class="min-w-0">
            <div class="text-body-strong !text-danger-text">Verifikasi ditolak</div>
            <p v-if="verification?.reject_note" class="mt-0.5 text-body !text-danger-text whitespace-pre-line">
              {{ verification.reject_note }}
            </p>
            <p v-if="reviewedInfo" class="mt-1 text-caption !text-danger-text">{{ reviewedInfo }}</p>
          </div>
        </Alert>

        <div
          v-else-if="isInReview"
          role="alert"
          class="flex items-start gap-2.5 rounded-lg border border-info-border bg-info-subtle px-4 py-3 text-body !text-info-text"
        >
          <Lucide icon="Lock" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>{{ inReviewText }}</span>
        </div>

        <ActionCard
          class="print-hide"
          :variant="actionCard.variant"
          :icon="actionCard.icon"
          :overline="actionCard.overline"
          :title="actionCard.title"
          :description="actionCard.description"
        >
          <template v-if="canSubmitVerification" #default>
            <div class="flex flex-wrap justify-end gap-2 w-full">
              <Button
                variant="primary"
                class="inline-flex justify-center items-center gap-2 max-lg:w-full max-lg:min-h-11"
                :disabled="submitDisabled"
                @click="submitVerification"
              >
                <Lucide v-if="submitting" icon="Loader2" class="w-4 h-4 animate-spin" />
                <Lucide v-else icon="ShieldCheck" class="w-4 h-4" />
                {{ submitLabel }}
              </Button>
            </div>
          </template>

          <template v-if="showActionSecondary" #secondary>
            <span v-if="stepProgress" class="text-caption">
              Langkah {{ stepProgress.current }} dari {{ stepProgress.total }}
            </span>
            <Button
              v-if="isBelowDesktop && verificationSteps.length > 0"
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

        <Tab.Group :selected-index="activeIndex" @change="handleTabChange">
          <CustomerIdentityCard hide-header>
            <template #tabs>
              <Tab.List variant="link-tabs" class="flex-nowrap gap-1 px-5 min-w-max">
                <Tab v-for="t in tabItems" :key="t.key" :full-width="false" v-slot="{ selected }">
                  <Tab.Button
                    class="flex items-center gap-2 px-4 py-3 text-body whitespace-nowrap"
                    :class="
                      selected
                        ? 'text-primary-text border-b-primary font-medium'
                        : 'text-ink-tertiary border-b-transparent hover:text-ink-secondary hover:border-b-line-strong'
                    "
                  >
                    <CustomerTabStateIcon v-if="t.status" :state="t.status" />
                    <span>{{ t.label }}</span>
                    <span
                      v-if="t.dirty"
                      class="bg-warning rounded-full w-2 h-2 shrink-0"
                      role="img"
                      title="Ada perubahan belum disimpan"
                      aria-label="Ada perubahan belum disimpan"
                    />
                  </Tab.Button>
                </Tab>
              </Tab.List>
            </template>
          </CustomerIdentityCard>

          <Tab.Panels class="mt-4">
            <Tab.Panel>
              <CustomerOverviewTab
                :customer="customerSummary"
                :dirty="customerDraft.anyDirty.value"
                :locked="isEditLocked"
                :can-download="canDownloadDocument"
                :downloading="downloadingDocument"
                @select-tab="selectTab"
                @document="handleDocumentSelect"
              />
            </Tab.Panel>
            <Tab.Panel>
              <CustomerDataTab
                :id-customer="idCustomer"
                :customer="customerSummary"
                :readonly="isEditLocked"
                :draft="customerDraft"
                @saved="handleSaved"
                @conflict="handleConflict"
              />
            </Tab.Panel>
            <Tab.Panel>
              <SalesReviewDataTab
                :id-customer="idCustomer"
                :is-under-review="isUnderReview"
                :readonly="isEditLocked"
                @saved="refreshCompleteness"
              />
            </Tab.Panel>
            <Tab.Panel>
              <CreditDataTab
                :id-customer="idCustomer"
                :is-under-review="isUnderReview"
                :readonly="isEditLocked"
                :latest-approved-verification="customerSummary?.latest_approved_verification ?? null"
                @saved="refreshCompleteness"
              />
            </Tab.Panel>
            <Tab.Panel>
              <LcrDataTab
                :id-customer="idCustomer"
                :customer-logistik="customerSummary?.logistik"
                :readonly="isEditLocked"
                @saved="refreshCompleteness"
              />
            </Tab.Panel>
          </Tab.Panels>
        </Tab.Group>

        <CustomerHistorySheet :open="historyOpen" :steps="verificationSteps" @close="historyOpen = false" />
      </template>
    </div>

    <CustomerKycPreviewDialog
      :open="kycPreview.open.value"
      :title="kycPreview.title.value"
      :url="kycPreview.url.value"
      :loading="kycPreview.loading.value"
      :downloading="downloadingDocument"
      :error="kycPreview.error.value"
      @close="closeKycPreview"
      @download="downloadActivePreview"
    />

    <DeleteRecordDialog
      :open="deleteDialog.isOpen.value"
      title="Hapus Customer"
      :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false"
      @confirm="submitDelete"
    />

    <ConfirmDialog
      :open="discardDialog.isOpen.value"
      variant="warning"
      icon="AlertTriangle"
      icon-class="bg-warning-subtle text-warning-text"
      title="Buang perubahan?"
      description="Perubahan yang belum disimpan akan hilang."
      confirm-text="Buang perubahan"
      cancel-text="Tetap di halaman"
      @close="settleDiscard(false)"
      @confirm="settleDiscard(true)"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { onBeforeRouteLeave, useRoute, useRouter } from "vue-router";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { Tab } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import type { DocumentAction, DownloadableDocument } from "@/components/SystemDesign/Dialog/DocumentDownloadModal.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import { useCustomerDataDraft } from "@/composables/useCustomerDataDraft";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { formatDateTime } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { downloadPdfBlob } from "@/utils/pdfPreviewTab";
import type { ApiResponse, CustomerDetailTabKey, CustomerLatestVerification, CustomerTabState } from "@/types";

import CreditDataTab from "./components/CreditDataTab.vue";
import CustomerDataTab from "./components/CustomerDataTab.vue";
import CustomerDetailHeader from "./components/CustomerDetailHeader.vue";
import CustomerHistorySheet from "./components/CustomerHistorySheet.vue";
import CustomerIdentityCard from "./components/CustomerIdentityCard.vue";
import CustomerKycPreviewDialog from "./components/CustomerKycPreviewDialog.vue";
import CustomerOverviewTab from "./components/CustomerOverviewTab.vue";
import CustomerTabStateIcon from "./components/CustomerTabStateIcon.vue";
import LcrDataTab from "./components/LcrDataTab.vue";
import SalesReviewDataTab from "./components/SalesReviewDataTab.vue";
import { buildCustomerVerificationSteps, customerStepProgress } from "./progress";
import { buildCustomerRowActions } from "./rowActions";
import { CUSTOMER_STATUS_GROUP_LABELS, CUSTOMER_TAB_DEFINITIONS } from "./status";

const REQUIREMENT_KEYS = ["data_customer", "review", "credit"] as const;

const DOCUMENT_TITLES: Record<DownloadableDocument, string> = {
  "data-customer": CUSTOMER_STATUS_GROUP_LABELS.data_customer,
  "sales-review": CUSTOMER_STATUS_GROUP_LABELS.review,
  "credit-application": CUSTOMER_STATUS_GROUP_LABELS.credit,
  lcr: CUSTOMER_STATUS_GROUP_LABELS.lcr,
  bulk: "Semua Dokumen KYC",
};

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { success, error: notifyError } = useNotification();
const { isPhone, isTabletPortrait } = useViewport();

const idCustomer = Number(route.params.id);

const loading = ref(true);
const submitting = ref(false);
const customerSummary = ref<any>({});
const downloadingDocument = ref(false);
const historyOpen = ref(false);
const activeTab = ref<CustomerDetailTabKey>(parseTabQuery(route.query.tab) ?? "overview");
const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };
const discardDialog = { isOpen: ref(false), resolve: ref<((accepted: boolean) => void) | null>(null) };
const kycPreview = {
  open: ref(false),
  category: ref<DownloadableDocument | null>(null),
  title: ref(""),
  url: ref<string | null>(null),
  loading: ref(false),
  error: ref<string | null>(null),
};
const leaveGuardBypassed = ref(false);
const customerDraft = useCustomerDataDraft(idCustomer);

const isBelowDesktop = computed<boolean>(() => isPhone.value || isTabletPortrait.value);

const activeIndex = computed(() => CUSTOMER_TAB_DEFINITIONS.findIndex((t) => t.key === activeTab.value));

const tabItems = computed(() =>
  CUSTOMER_TAB_DEFINITIONS.map((t) => ({
    key: t.key,
    label: t.label,
    status: t.statusKey ? ((customerSummary.value?.tab_status?.[t.statusKey] ?? "empty") as CustomerTabState) : null,
    dirty: t.key === "data" && customerDraft.anyDirty.value,
  })),
);

const verification = computed<CustomerLatestVerification | null>(
  () => customerSummary.value?.latest_verification ?? null,
);
const isUnderReview = computed<boolean>(() => verification.value?.status === "in_review");
const isInReview = computed<boolean>(() => isUnderReview.value);
const isRejected = computed<boolean>(() => verification.value?.status === "rejected");
const isVerified = computed<boolean>(() => Boolean(customerSummary.value?.is_verified));
const needsReverification = computed<boolean>(() => Boolean(customerSummary.value?.needs_reverification));
const canSubmitVerification = computed<boolean>(
  () => !isUnderReview.value && (!isVerified.value || needsReverification.value),
);
const canDownloadDocument = computed<boolean>(() =>
  ["in_review", "approved"].includes(verification.value?.status ?? ""),
);
const isEditLocked = computed<boolean>(() => Boolean(customerSummary.value?.is_edit_locked));
const isOwnerEditor = computed<boolean>(
  () => auth.can("customer.manage") && Number(customerSummary.value?.id_user) === Number(auth.user?.id),
);

const isRequirementMet = (key: (typeof REQUIREMENT_KEYS)[number]): boolean => {
  const status = customerSummary.value?.tab_status?.[key];
  return key === "credit" ? Boolean(status) && status !== "empty" : status === "complete";
};

const completeCount = computed(() => REQUIREMENT_KEYS.filter(isRequirementMet).length);
const requirementsComplete = computed(() => completeCount.value === REQUIREMENT_KEYS.length);
const submitDisabled = computed(() => submitting.value || customerDraft.anyDirty.value || !requirementsComplete.value);

const submitLabel = computed(() =>
  isRejected.value || needsReverification.value ? "Ajukan Ulang Verifikasi" : "Proses Verifikasi",
);

const submitBlockedReason = computed(() => {
  if (customerDraft.anyDirty.value) return "Simpan perubahan terlebih dahulu.";
  if (!requirementsComplete.value) return `${completeCount.value} dari ${REQUIREMENT_KEYS.length} syarat lengkap.`;
  return "";
});

const verificationSteps = computed(() => buildCustomerVerificationSteps(customerSummary.value));
const stepProgress = computed(() => customerStepProgress(verificationSteps.value));
const showActionSecondary = computed<boolean>(
  () => Boolean(stepProgress.value) || (isBelowDesktop.value && verificationSteps.value.length > 0),
);

const actionCard = computed<{
  variant: "soft-primary" | "soft-secondary" | "soft-warning";
  icon: string;
  overline: string;
  title: string;
  description: string;
}>(() => {
  if (canSubmitVerification.value) {
    if (customerDraft.anyDirty.value || !requirementsComplete.value) {
      return {
        variant: isRejected.value || needsReverification.value ? "soft-warning" : "soft-secondary",
        icon: isRejected.value || needsReverification.value ? "AlertTriangle" : "ClipboardList",
        overline: "Perlu tindakan Anda",
        title: isRejected.value
          ? "Ajukan ulang verifikasi"
          : needsReverification.value
            ? "Perlu verifikasi ulang"
            : "Lengkapi syarat verifikasi",
        description: submitBlockedReason.value,
      };
    }

    return {
      variant: needsReverification.value ? "soft-warning" : "soft-primary",
      icon: needsReverification.value ? "RefreshCw" : "Send",
      overline: "Perlu tindakan Anda",
      title: isRejected.value
        ? "Siap diajukan ulang"
        : needsReverification.value
          ? "Perlu verifikasi ulang"
          : "Siap diajukan verifikasi",
      description: needsReverification.value
        ? "Masa berlaku verifikasi telah jatuh tempo. Ajukan verifikasi ulang ke Admin Finance."
        : "Semua syarat lengkap. Ajukan verifikasi customer ke Admin Finance.",
    };
  }

  if (isInReview.value) {
    return {
      variant: "soft-secondary",
      icon: "Clock",
      overline: "Menunggu",
      title: "Menunggu review Admin Finance",
      description: "Data tidak dapat diubah selama proses review.",
    };
  }

  return {
    variant: "soft-secondary",
    icon: "CheckCircle2",
    overline: "Customer terverifikasi",
    title: "Terverifikasi",
    description: "Data terkunci. Pengajuan perubahan belum tersedia; verifikasi ulang saat jatuh tempo.",
  };
});

const menuActions = computed<RowAction[]>(() => {
  if (!customerSummary.value?.id_customer) return [];
  return buildCustomerRowActions(customerSummary.value, { remove: () => (deleteDialog.isOpen.value = true) });
});

const phoneMenuActions = computed<RowAction[]>(() => [
  { key: "back", label: "Kembali", icon: "ArrowLeft", onClick: goBack },
  ...menuActions.value,
]);

const reviewedInfo = computed(() => {
  const reviewer = verification.value?.reviewed_by?.name;
  const at = formatDateTime(verification.value?.reviewed_at);
  return [reviewer && `Oleh ${reviewer}`, at].filter(Boolean).join(" · ");
});

const inReviewText = computed(() => {
  const submitter = verification.value?.submitted_by?.name;
  const at = formatDateTime(verification.value?.submitted_at);
  const since = at ? ` sejak ${at}` : "";
  const by = submitter ? ` (diajukan oleh ${submitter})` : "";
  return `Menunggu review Admin Finance${since}${by}. Data tidak dapat diubah selama review.`;
});

watch(
  () => route.query.tab,
  (value) => {
    const key = parseTabQuery(value);
    if (key && key !== activeTab.value) activeTab.value = key;
  },
);

watch(isBelowDesktop, (below) => {
  if (!below) historyOpen.value = false;
});

onMounted(() => {
  window.addEventListener("beforeunload", handleBeforeUnload);
  void loadCustomer();
});

onBeforeUnmount(() => {
  window.removeEventListener("beforeunload", handleBeforeUnload);
  revokePreviewUrl();
});

onBeforeRouteLeave(async () =>
  leaveGuardBypassed.value || !customerDraft.anyDirty.value ? true : await confirmDiscard(),
);

function parseTabQuery(value: unknown): CustomerDetailTabKey | null {
  const raw = Array.isArray(value) ? value[0] : value;
  return CUSTOMER_TAB_DEFINITIONS.find((t) => t.key === raw)?.key ?? null;
}

function resolveDefaultTab(): CustomerDetailTabKey {
  const summary = customerSummary.value;
  const needsData = !summary?.latest_verification || !summary?.tab_completeness?.data_customer;

  return isOwnerEditor.value && !isEditLocked.value && needsData ? "data" : "overview";
}

function selectTab(key: CustomerDetailTabKey): void {
  activeTab.value = key;
  if (route.query.tab !== key) void router.replace({ query: { ...route.query, tab: key } });
}

function handleTabChange(index: number): void {
  const key = CUSTOMER_TAB_DEFINITIONS[index]?.key;
  if (key) selectTab(key);
}

async function loadCustomer() {
  loading.value = true;
  await fetchCustomer();
  if (!parseTabQuery(route.query.tab) && customerSummary.value?.id_customer) {
    activeTab.value = resolveDefaultTab();
  }
  loading.value = false;
}

async function fetchCustomer(force = false) {
  if (!Number.isInteger(idCustomer) || idCustomer <= 0) {
    customerSummary.value = {};
    redirectToErrorPage(router, 404);
    return;
  }

  try {
    const { data } = await axios.get<ApiResponse<any>>(`/api/customers/${idCustomer}`);
    customerSummary.value = data.data || {};
    if (!customerDraft.anyDirty.value || force) customerDraft.seed(customerSummary.value);
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data customer."));
  }
}

function handleSaved(customer: any): void {
  customerSummary.value = customer;
}

async function handleConflict(): Promise<void> {
  await fetchCustomer(true);
}

async function refreshCompleteness() {
  try {
    const { data: body } = await axios.get<ApiResponse<any>>(`/api/customers/${idCustomer}/tab-completeness`);
    if (!customerSummary.value) return;
    const { tab_status, tab_missing, ...tabCompleteness } = body.data;
    customerSummary.value.tab_completeness = tabCompleteness;
    customerSummary.value.tab_status = tab_status;
    customerSummary.value.tab_missing = tab_missing;
  } catch {}
}

async function submitVerification(): Promise<void> {
  submitting.value = true;
  try {
    await axios.post(`/api/customers/${idCustomer}/verification`, {});
    success("Berhasil", "Verifikasi customer berhasil diajukan.");
    await fetchCustomer();
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", e.response?.data?.message ?? "Verifikasi customer ini sedang dalam review.");
    } else if (e.response?.status === 422) {
      const incompleteGroups = e.response?.data?.incomplete_groups ?? [];
      const labels = incompleteGroups
        .map(
          (group: string) => CUSTOMER_STATUS_GROUP_LABELS[group as keyof typeof CUSTOMER_STATUS_GROUP_LABELS] ?? group,
        )
        .join(", ");
      notifyError("Gagal", `Data belum lengkap: ${labels}`);
    } else {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal memproses verifikasi.");
    }
  } finally {
    submitting.value = false;
  }
}

function revokePreviewUrl(): void {
  if (kycPreview.url.value) {
    URL.revokeObjectURL(kycPreview.url.value);
    kycPreview.url.value = null;
  }
}

function closeKycPreview(): void {
  kycPreview.open.value = false;
  kycPreview.loading.value = false;
  kycPreview.error.value = null;
  revokePreviewUrl();
}

async function openDocument(category: DownloadableDocument, action: DocumentAction): Promise<void> {
  const verificationId = verification.value?.id_verification;
  if (!verificationId) return;

  if (action === "preview") {
    revokePreviewUrl();
    kycPreview.category.value = category;
    kycPreview.title.value = DOCUMENT_TITLES[category] ?? "Dokumen KYC";
    kycPreview.error.value = null;
    kycPreview.loading.value = true;
    kycPreview.open.value = true;
  }

  try {
    const response = await axios.get(`/api/customer-verifications/${verificationId}/document/${category}`, {
      responseType: "blob",
    });

    if (action === "download") {
      downloadPdfBlob(response.data, response.headers["content-disposition"], `${category}.pdf`);
      return;
    }

    if (!kycPreview.open.value || kycPreview.category.value !== category) return;
    kycPreview.url.value = URL.createObjectURL(new Blob([response.data], { type: "application/pdf" }));
  } catch {
    if (action === "preview") {
      kycPreview.error.value = "Gagal memuat dokumen KYC.";
    } else {
      notifyError("Gagal", "Gagal mengunduh dokumen KYC.");
    }
  } finally {
    if (action === "preview") {
      kycPreview.loading.value = false;
    }
  }
}

async function handleDocumentSelect(category: DownloadableDocument, action: DocumentAction): Promise<void> {
  downloadingDocument.value = true;
  try {
    await openDocument(category, action);
  } finally {
    downloadingDocument.value = false;
  }
}

async function downloadActivePreview(): Promise<void> {
  if (!kycPreview.category.value) return;
  await handleDocumentSelect(kycPreview.category.value, "download");
}

async function submitDelete(): Promise<void> {
  deleteDialog.isLoading.value = true;
  try {
    await axios.delete(`/api/customers/${idCustomer}`);
    deleteDialog.isOpen.value = false;
    success("Berhasil", "Customer berhasil dihapus.");
    leaveGuardBypassed.value = true;
    router.push({ name: "customers-list" });
  } catch (e: any) {
    deleteDialog.isOpen.value = false;
    notifyError("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

function confirmDiscard(): Promise<boolean> {
  discardDialog.resolve.value?.(false);

  return new Promise<boolean>((resolve) => {
    discardDialog.resolve.value = resolve;
    discardDialog.isOpen.value = true;
  });
}

function settleDiscard(accepted: boolean): void {
  const resolve = discardDialog.resolve.value;

  discardDialog.isOpen.value = false;
  discardDialog.resolve.value = null;
  resolve?.(accepted);
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
  if (!customerDraft.anyDirty.value) return;

  event.preventDefault();
  event.returnValue = "";
}

function goBack() {
  router.push({ name: "customers-list" });
}
</script>
