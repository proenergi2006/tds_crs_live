<template>
  <div class="page-content-wrapper print-desktop">
    <div class="flex flex-col gap-4 intro-y">
      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data PO Customer...</span>
      </div>

      <div v-else-if="!poCustomer" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">PO Customer tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
        <Button variant="outline-secondary" @click="goBackToIndex">
          <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
          Kembali ke daftar
        </Button>
      </div>

      <template v-else>
        <PoCustomerDetailHeader :po-customer="poCustomer">
          <template #actions>
            <Button variant="white" @click="goBackToIndex">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu variant="labeled" button-variant="white" title="Aksi" hide-when-empty :actions="menuActions" />
          </template>

          <template #phone-actions>
            <ActionMenu button-variant="white" title="Aksi" :actions="phoneMenuActions" />
          </template>
        </PoCustomerDetailHeader>

        <Alert
          v-if="exceptionNotice"
          :variant="poCustomer.exception === 'sc_rejected' ? 'soft-danger' : 'soft-warning'"
          class="flex items-start gap-2.5"
        >
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <div>
            <strong class="font-semibold">{{ exceptionNotice.title }}</strong>{{ exceptionNotice.detail }}
          </div>
        </Alert>

        <Alert v-if="returnedNote" variant="soft-warning" class="flex items-start gap-2.5">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>Dikembalikan oleh Admin Finance: {{ returnedNote }}</span>
        </Alert>

        <SidebarLayout width="narrow" sidebar-first-on-mobile sidebar-label="Status dan aksi" :sticky="false">
          <template #default>
            <PoCustomerSummaryCard :po-customer="poCustomer" />

            <PoCustomerReferenceCard
              :po-customer="poCustomer"
              :pdf-loading="previewLoading"
              @open-quotation-pdf="openQuotationPdf"
            >
              <PoCustomerItemsTable
                :items="poCustomer.items"
                :totals="poCustomer.totals"
                :progress-items="poCustomer.progress.items"
                :show-delivery-progress="isSalesConfirmed"
              />
            </PoCustomerReferenceCard>

            <PoCustomerBillingCard v-if="billing" :billing="billing" :customer-id="poCustomer.customer_id" />

            <DeliveryPlanSection
              v-if="isSalesConfirmed"
              ref="deliveryPlanSection"
              :po-customer-id="poCustomerId"
              :po-customer-status-key="poCustomer.status_key"
              @changed="load"
              @loaded="onPlansLoaded"
            />

            <ClosureHistoryList v-if="decidedClosures.length" :closures="decidedClosures" />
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
              <template v-if="visibleNextAction?.actions.length" #default>
                <div class="flex flex-wrap justify-end gap-2 w-full">
                  <Button
                    v-for="item in visibleNextAction.actions"
                    :key="item.key"
                    :variant="item.primary ? 'primary' : 'outline-secondary'"
                    class="inline-flex justify-center items-center gap-2 max-lg:min-h-11"
                    :disabled="processing"
                    @click="runNextAction(item.key)"
                  >
                    {{ item.label }}
                  </Button>
                </div>
              </template>

              <template v-if="showActionSecondary" #secondary>
                <span v-if="stepProgress" class="text-caption">
                  Langkah {{ stepProgress.current }} dari {{ stepProgress.total }}
                </span>
                <Button
                  v-if="isBelowDesktop && !isSalesConfirmed"
                  variant="outline-secondary"
                  class="inline-flex items-center gap-1.5 min-h-11"
                  aria-haspopup="dialog"
                  @click="historyOpen = true"
                >
                  Riwayat
                  <Lucide icon="ChevronUp" class="w-4 h-4" />
                </Button>
                <Button
                  v-if="poCustomer.can_submit_closure"
                  variant="outline-secondary"
                  class="inline-flex items-center gap-1.5 max-lg:min-h-11"
                  @click="openClosureModal"
                >
                  <Lucide icon="Archive" class="w-4 h-4" />
                  Ajukan Penutupan
                </Button>
              </template>
            </ActionCard>

            <PoCustomerScStatusCard
              v-if="!isSalesConfirmed"
              :po-customer="poCustomer"
              :class="isBelowDesktop && 'hidden print:block'"
            />

            <ClosurePendingPanel v-if="poCustomer.closure" :closure="poCustomer.closure" @decided="load" />
          </template>
        </SidebarLayout>

        <PoCustomerHistorySheet
          v-if="!isSalesConfirmed"
          :open="historyOpen"
          :steps="scSteps"
          @close="historyOpen = false"
        />

        <ClosureSubmitModal
          :open="closureModal.isOpen.value"
          :po-customer-id="poCustomerId"
          :items="poCustomer.items"
          @close="closureModal.isOpen.value = false"
          @saved="load"
        />
      </template>
    </div>

    <DeleteRecordDialog
      :open="deleteDialog.isOpen.value"
      :title="`Hapus PO Customer ${poCustomer?.customer_po_number ?? ''}`"
      description="PO Customer beserta item dan lampirannya akan dihapus."
      :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false"
      @confirm="submitDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { createResourceApi } from "@/utils/resourceApi";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { openPdfLoadingTab } from "@/utils/pdfPreviewTab";
import type {
  ApiResponse,
  PoCustomerClosure,
  PoCustomerDetail,
  PoCustomerNextAction,
  PoCustomerNextActionKey,
  PoCustomerScStepView,
} from "@/types";
import ClosureHistoryList from "./components/ClosureHistoryList.vue";
import ClosurePendingPanel from "./components/ClosurePendingPanel.vue";
import ClosureSubmitModal from "./components/ClosureSubmitModal.vue";
import DeliveryPlanSection from "./components/DeliveryPlanSection.vue";
import PoCustomerBillingCard from "./components/PoCustomerBillingCard.vue";
import PoCustomerDetailHeader from "./components/PoCustomerDetailHeader.vue";
import PoCustomerHistorySheet from "./components/PoCustomerHistorySheet.vue";
import PoCustomerItemsTable from "./components/PoCustomerItemsTable.vue";
import PoCustomerReferenceCard from "./components/PoCustomerReferenceCard.vue";
import PoCustomerScStatusCard from "./components/PoCustomerScStatusCard.vue";
import PoCustomerSummaryCard from "./components/PoCustomerSummaryCard.vue";
import { buildScSteps, poLifecycleStepProgress, scStepProgress, type PoCustomerStepProgress } from "./progress";
import { buildPoCustomerRowActions } from "./rowActions";
import { poCustomerStatusLabel } from "./status";

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const { isPhone, isTabletPortrait } = useViewport();
const poCustomerApi = createResourceApi("/po-customers");

const poCustomerId = Number(route.params.id);

const poCustomer = ref<PoCustomerDetail | null>(null);
const loading = ref(true);
const processing = ref(false);
const previewLoading = ref(false);
const historyOpen = ref(false);
const deliveryPlanSection = ref<InstanceType<typeof DeliveryPlanSection> | null>(null);
const legacyAnchorPending = ref(false);

const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };

const closureModal = { isOpen: ref(false) };

const isBelowDesktop = computed<boolean>(() => isPhone.value || isTabletPortrait.value);

const isSalesConfirmed = computed<boolean>(() => ["approved", "closed"].includes(poCustomer.value?.status_key ?? ""));
const billing = computed(() => {
  const data = poCustomer.value?.billing;

  return data && data.delivered_volume > 0 ? data : null;
});

const returnedNote = computed<string | null>(() =>
  poCustomer.value?.status_key === "draft" ? poCustomer.value.returned_note : null,
);

const exceptionNotice = computed<{ title: string; detail: string } | null>(() => {
  const order = poCustomer.value;
  if (!order) return null;

  if (order.exception === "blocked") {
    return {
      title: "Limit kredit customer tidak mencukupi.",
      detail: " Nilai PO ini melebihi sisa limit, jadi belum bisa lanjut ke Sales Confirmation.",
    };
  }

  if (order.exception === "sc_rejected") {
    const rejected = order.sales_confirmation?.approval_steps.find((step) => step.status === "rejected");
    const actor = rejected?.actor_name ? ` oleh ${rejected.actor_name}` : "";
    const reason = rejected?.decision_note ? ` Alasan: ${rejected.decision_note}` : "";

    return { title: `Sales Confirmation ditolak${actor}.`, detail: reason };
  }

  return null;
});

const visibleNextAction = computed<PoCustomerNextAction | null>(() => {
  const action = poCustomer.value?.next_action;
  return action && action.key !== "plan_delivery" ? action : null;
});

const scSteps = computed<PoCustomerScStepView[]>(() => (poCustomer.value ? buildScSteps(poCustomer.value) : []));

const stepProgress = computed<PoCustomerStepProgress | null>(() => {
  if (!poCustomer.value) return null;
  if (!isSalesConfirmed.value) return scStepProgress(scSteps.value);
  return poLifecycleStepProgress(poCustomer.value.progress.steps);
});

const showActionSecondary = computed<boolean>(
  () =>
    Boolean(stepProgress.value) ||
    (isBelowDesktop.value && !isSalesConfirmed.value) ||
    Boolean(poCustomer.value?.can_submit_closure),
);

const actionCard = computed<{
  variant: "soft-primary" | "soft-secondary" | "soft-warning";
  icon: string;
  overline: string;
  title: string;
  description: string;
}>(() => {
  const next = visibleNextAction.value;
  if (next) {
    return {
      variant: next.tone === "warning" ? "soft-warning" : "soft-primary",
      icon: next.tone === "warning" ? "AlertTriangle" : next.key === "process_sc" ? "Send" : "ArrowRight",
      overline: "Perlu tindakan Anda",
      title: next.title,
      description: next.description,
    };
  }

  const status = poCustomer.value?.status_key;
  if (status === "in_progress") {
    return {
      variant: "soft-secondary",
      icon: "Clock",
      overline: "Menunggu",
      title: poCustomerStatusLabel(status),
      description: "Belum ada tindakan yang perlu dilakukan.",
    };
  }

  if (status === "approved") {
    return {
      variant: "soft-secondary",
      icon: "CheckCircle2",
      overline: "Status",
      title: poCustomerStatusLabel(status),
      description: "",
    };
  }

  if (status === "closed") {
    return {
      variant: "soft-secondary",
      icon: "Archive",
      overline: "Status",
      title: poCustomerStatusLabel(status),
      description: "",
    };
  }

  return {
    variant: "soft-secondary",
    icon: "Info",
    overline: "Status",
    title: poCustomerStatusLabel(status),
    description: "",
  };
});

const menuActions = computed<RowAction[]>(() => {
  if (!poCustomer.value) return [];
  return buildPoCustomerRowActions(poCustomer.value, { remove: openDeleteDialog });
});

const phoneMenuActions = computed<RowAction[]>(() => [
  { key: "back", label: "Kembali", icon: "ArrowLeft", onClick: goBackToIndex },
  ...menuActions.value,
]);

const decidedClosures = computed<PoCustomerClosure[]>(
  () => poCustomer.value?.closures.filter((closure) => closure.status !== "pending") ?? [],
);

watch(isBelowDesktop, (below) => {
  if (!below) historyOpen.value = false;
});

onMounted(load);

async function load(): Promise<void> {
  if (!Number.isInteger(poCustomerId) || poCustomerId <= 0) {
    poCustomer.value = null;
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  const isFirstLoad = !poCustomer.value;
  if (isFirstLoad) loading.value = true;
  try {
    const { data }: { data: ApiResponse<PoCustomerDetail> } = await poCustomerApi.getById(poCustomerId);
    poCustomer.value = data.data;
    if (isFirstLoad) {
      legacyAnchorPending.value =
        isSalesConfirmed.value && (route.hash === "#delivery-plan" || route.query.tab === "delivery-plan");
      if (!isSalesConfirmed.value) clearLegacyTabQuery();
    }
  } catch (e: any) {
    if (isFirstLoad) poCustomer.value = null;
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat PO Customer."));
  } finally {
    loading.value = false;
  }
}

async function processSalesConfirmation(): Promise<void> {
  processing.value = true;
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(
      `/api/po-customers/${poCustomerId}/sales-confirmation/process`,
    );
    success("Berhasil", data.message || "Pengajuan SC selesai.");
    await load();
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Status PO Customer sudah berubah."));
      await load();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal mengajukan SC."));
    }
  } finally {
    processing.value = false;
  }
}

function runNextAction(key: PoCustomerNextActionKey): void {
  switch (key) {
    case "process_sc":
    case "reprocess_sc":
      void processSalesConfirmation();
      break;
    case "edit_po":
      router.push({ name: "po-customers.edit", params: { id: poCustomerId } });
      break;
    case "open_sc":
      router.push({ name: "sales-confirmations-detail", params: { id: poCustomerId } });
      break;
  }
}

async function openQuotationPdf(): Promise<void> {
  const quotationId = poCustomer.value?.quotation?.id;
  if (!quotationId) return;

  previewLoading.value = true;
  const previewTab = openPdfLoadingTab();
  try {
    const response = await axios.get(`/api/quotations/${quotationId}/preview`, {
      params: { lang: "id" },
      responseType: "blob",
    });
    const url = URL.createObjectURL(new Blob([response.data], { type: "application/pdf" }));
    if (previewTab) {
      previewTab.location.href = url;
    } else {
      window.open(url, "_blank");
    }
    setTimeout(() => URL.revokeObjectURL(url), 60000);
  } catch (e: any) {
    previewTab?.close();
    notifyError("Gagal", actionErrorMessage(e, "Gagal membuka preview PDF."));
  } finally {
    previewLoading.value = false;
  }
}

function goBackToIndex(): void {
  router.push({ name: "po-customers.index" });
}

function openDeleteDialog(): void {
  deleteDialog.isOpen.value = true;
}

function openClosureModal(): void {
  closureModal.isOpen.value = true;
}

async function submitDelete(): Promise<void> {
  deleteDialog.isLoading.value = true;
  try {
    const { data } = await axios.delete<ApiResponse<null>>(`/api/po-customers/${poCustomerId}`);
    deleteDialog.isOpen.value = false;
    success("Berhasil", data.message || "PO Customer berhasil dihapus.");
    router.push({ name: "po-customers.index" });
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "PO Customer sudah terkunci."));
      deleteDialog.isOpen.value = false;
      await load();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menghapus PO Customer."));
    }
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

async function onPlansLoaded(): Promise<void> {
  if (!legacyAnchorPending.value) return;

  legacyAnchorPending.value = false;
  await nextTick();
  if (!deliveryPlanSection.value?.focusedPlanId) await deliveryPlanSection.value?.scrollToSection();
  clearLegacyTabQuery();
}

function clearLegacyTabQuery(): void {
  const { tab, ...query } = route.query;
  if (tab === undefined) return;

  const keepAnchor = tab === "delivery-plan" && isSalesConfirmed.value;
  router.replace({ query, hash: keepAnchor ? "#delivery-plan" : route.hash });
}
</script>
