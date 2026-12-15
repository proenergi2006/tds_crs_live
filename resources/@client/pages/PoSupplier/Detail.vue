<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="plain" :title="PAGE_TITLE" :description="PAGE_DESCRIPTION">
        <template #action>
          <div class="flex items-center gap-2">
            <Badge
              v-if="!loading && poSupplier && !hasApprovalHistory"
              :variant="poSupplierStatusBadgeVariant(poSupplier.status)"
              size="sm"
              class="whitespace-nowrap"
            >
              {{ poSupplier.status_label }}
            </Badge>
            <Button variant="white" @click="goBackToIndex">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <Button v-if="!loading && poSupplier?.pdf_url" variant="white" @click="openPdf">
              <Lucide icon="FileText" class="mr-2 w-4 h-4" />
              PDF
            </Button>
            <Button v-if="!loading && poSupplier?.can_reopen" variant="white" @click="openReopenDialog">
              <Lucide icon="Undo2" class="mr-2 w-4 h-4" />
              Buka Revisi
            </Button>
          </div>
        </template>
      </PageHeader>

      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-tertiary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data Supplier PO...</span>
      </div>

      <div v-else-if="!poSupplier" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Supplier PO tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
      </div>

      <SidebarLayout v-else width="narrow" sidebar-first-on-mobile sidebar-label="Ringkasan dan aksi">
        <template #default>
          <CardSection title="PO">
            <DetailList :items="infoItems" :columns="2" :collapse-empty="false">
              <template #value-supplier>
                {{ poSupplier.supplier?.name ?? "-" }}
                <template v-if="poSupplier.supplier?.code"
                  >(<span class="font-mono">{{ poSupplier.supplier.code }}</span
                  >)</template
                >
              </template>
            </DetailList>
          </CardSection>

          <CardSection title="Item">
            <PoSupplierItemsTable
              :items="poSupplier.items"
              :subtotal="poSupplier.subtotal"
              :ppn-rate="poSupplier.ppn_rate"
              :ppn-amount="poSupplier.ppn_amount"
              :total="poSupplier.total"
            />
          </CardSection>

          <CardSection v-if="poSupplier.terms_and_conditions" title="Syarat &amp; ketentuan">
            <div
              v-if="isHtml(poSupplier.terms_and_conditions)"
              class="rich-text-content text-body"
              v-html="poSupplier.terms_and_conditions"
            />
            <p v-else class="text-body whitespace-pre-line">{{ poSupplier.terms_and_conditions }}</p>
          </CardSection>

          <PoSupplierRealizationCard
            v-if="poSupplier.status === 'approved'"
            :items="poSupplier.items"
            :realization="poSupplier.realization"
            @close-item="openCloseModal"
          />

          <PoSupplierReceiptsCard
            v-if="poSupplier.status === 'approved' && canManageReceipts"
            ref="receiptsCard"
            :po-supplier-id="poSupplier.id"
            :can-record="canRecordReceipt"
            @record="openReceiptModal"
          />
        </template>

        <template #sidebar>
          <div class="space-y-4">
            <section
              v-if="nextAction"
              class="space-y-2 p-5 border rounded-lg"
              aria-live="polite"
              :class="CARD_VARIANTS[nextActionVariant].surface"
            >
              <div class="text-overline" :class="CARD_VARIANTS[nextActionVariant].overline">
                {{ nextAction.tone === "done" ? "Selesai" : "Perlu tindakan Anda" }}
              </div>
              <div class="text-card-title">{{ nextAction.title }}</div>
              <p class="text-body">{{ nextAction.description }}</p>
              <div v-if="nextAction.actions.length" class="flex flex-wrap gap-2 pt-1">
                <Button
                  v-for="action in nextAction.actions"
                  :key="action.key"
                  :variant="action.variant"
                  @click="action.run"
                >
                  {{ action.label }}
                </Button>
              </div>
            </section>

            <CardSection v-if="hasApprovalHistory" title="Status">
              <Stepper :steps="steps" direction="vertical" size="sm" :show-status-badge="false" />
            </CardSection>

            <PoSupplierDecisionPanel
              v-if="poSupplier.can_decide"
              :po-supplier-id="poSupplier.id"
              :notes="poSupplier.notes"
              @decided="load"
            />

            <CardSection v-else title="Catatan untuk approver">
              <p v-if="poSupplier.notes" class="text-body whitespace-pre-line">{{ poSupplier.notes }}</p>
              <p v-else class="text-caption">Tidak ada catatan.</p>
            </CardSection>
          </div>
        </template>
      </SidebarLayout>
    </div>

    <ItemCloseModal
      :open="closeModal.isOpen.value"
      :po-supplier-id="poSupplierId"
      :item="closeModal.item.value"
      @close="closeModal.isOpen.value = false"
      @saved="load"
    />

    <GoodsReceiptCreateModal
      v-if="canManageReceipts && poSupplier"
      :open="receiptModal.isOpen.value"
      :po-supplier="poSupplier"
      @close="receiptModal.isOpen.value = false"
      @saved="onReceiptSaved"
      @conflict="load"
    />

    <ConfirmDialog
      :open="submitDialog.isOpen.value"
      title="Ajukan Supplier PO ini ke CEO?"
      description="Supplier PO tidak dapat diubah selama menunggu persetujuan."
      confirm-text="Ya, ajukan"
      icon="Send"
      icon-class="bg-primary/10 text-primary"
      variant="primary"
      :loading="submitDialog.isLoading.value"
      @close="submitDialog.isOpen.value = false"
      @confirm="submitForApproval"
    />

    <DeleteRecordDialog
      :open="deleteDialog.isOpen.value"
      :title="`Hapus Supplier PO ${poSupplier?.number ?? `(${PO_SUPPLIER_UNNUMBERED_LABEL})`}`"
      description="Supplier PO beserta item-nya akan dihapus."
      :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false"
      @confirm="submitDelete"
    />

    <PoSupplierReopenDialog
      :open="reopenDialog.isOpen.value"
      :po-supplier-id="poSupplierId"
      @close="reopenDialog.isOpen.value = false"
      @changed="load"
    />
  </div>
</template>

<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { computed, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { CARD_VARIANTS, type CardVariant } from "@/components/SystemDesign/Page/cardVariants";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { useAuthStore } from "@/stores/auth";
import { createResourceApi } from "@/utils/resourceApi";
import { formatDate, formatDateTime, formatNumber, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { openPrivateFile } from "@/utils/privateFile";
import type { ApiResponse, GoodsReceiptDetail, PoSupplierDetail, PoSupplierItem } from "@/types";
import GoodsReceiptCreateModal from "../GoodsReceipt/components/GoodsReceiptCreateModal.vue";
import ItemCloseModal from "./components/ItemCloseModal.vue";
import PoSupplierDecisionPanel from "./components/PoSupplierDecisionPanel.vue";
import PoSupplierItemsTable from "./components/PoSupplierItemsTable.vue";
import PoSupplierRealizationCard from "./components/PoSupplierRealizationCard.vue";
import PoSupplierReceiptsCard from "./components/PoSupplierReceiptsCard.vue";
import PoSupplierReopenDialog from "./components/PoSupplierReopenDialog.vue";
import { PO_SUPPLIER_UNNUMBERED_LABEL, poSupplierStatusBadgeVariant } from "./status";

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const approvalBadge = useApprovalBadgeStore();
const auth = useAuthStore();
const poSupplierApi = createResourceApi("/po-suppliers");

interface PanelAction {
  key: string;
  label: string;
  variant: "primary" | "soft-primary" | "outline-secondary" | "outline-danger";
  run: () => void;
}

interface PanelNextAction {
  tone: "action" | "done";
  title: string;
  description: string;
  actions: PanelAction[];
}

const PAGE_TITLE = "Detail Supplier PO";
const PAGE_DESCRIPTION = "Rincian Supplier PO beserta item dan status persetujuannya.";
const SUBMIT_PANEL_COPY = {
  draft: { title: "Ajukan untuk persetujuan", description: "Supplier PO belum diajukan ke CEO." },
  reopened: {
    title: "Revisi lalu ajukan ulang",
    description: "Supplier PO dibuka untuk revisi. Ubah data, lalu ajukan kembali.",
  },
  rejected: {
    title: "Perbaiki lalu ajukan ulang",
    description: "Supplier PO ditolak. Perbaiki bila perlu, lalu ajukan kembali.",
  },
};

const poSupplierId = Number(route.params.id);

const poSupplier = ref<PoSupplierDetail | null>(null);
const loading = ref(true);

const submitDialog = { isOpen: ref(false), isLoading: ref(false) };

const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };

const closeModal = { isOpen: ref(false), item: ref<PoSupplierItem | null>(null) };

const receiptModal = { isOpen: ref(false) };

const reopenDialog = { isOpen: ref(false) };

const receiptsCard = ref<InstanceType<typeof PoSupplierReceiptsCard> | null>(null);

const canManageReceipts = computed<boolean>(() => auth.can("good-receipt.manage"));

const canRecordReceipt = computed<boolean>(
  () =>
    poSupplier.value?.status === "approved" && poSupplier.value.realization.remaining > 0 && canManageReceipts.value,
);

const activeStep = computed<number | null>(
  () => poSupplier.value?.approval_steps.find((step) => step.status === "pending")?.step_order ?? null,
);

const isReopenedCycle = computed<boolean>(
  () => poSupplier.value?.approval_steps.some((step) => step.status === "cancelled") ?? false,
);

const steps = computed<StepItem[]>(() => {
  const order = poSupplier.value;
  if (!order) return [];

  const draftStep: StepItem = {
    title: "Draft",
    description: order.creator?.name,
    timestamp: order.created_at ? formatDateTime(order.created_at) : undefined,
    status: "completed",
  };

  const shownSteps = isReopenedCycle.value
    ? order.approval_steps.filter((step) => step.status !== "pending")
    : order.approval_steps;

  const approvalSteps = shownSteps.map((step): StepItem => {
    const base = {
      title: `Verifikasi ${step.step_name || `Step ${step.step_order}`}`,
      description: step.actor_name || undefined,
      note: step.decision_note || undefined,
      timestamp: step.acted_at ? formatDateTime(step.acted_at) : undefined,
    };

    if (step.status === "approved") return { ...base, status: "completed" };
    if (step.status === "rejected") return { ...base, status: "rejected" };
    if (step.status === "cancelled")
      return { ...base, title: "Dibuka untuk revisi", icon: "Undo2", status: "completed" };
    if (step.step_order === activeStep.value) return { ...base, status: "active", note: "Dalam antrian verifikator" };
    return { ...base, status: "pending" };
  });

  if (order.status !== "approved") return [draftStep, ...approvalSteps];

  const lastActedAt = order.approval_steps.at(-1)?.acted_at;
  const issuedStep: StepItem = {
    title: "PO terbit",
    icon: "BadgeCheck",
    note: "Siap dicatat Goods Receipt",
    timestamp: lastActedAt ? formatDateTime(lastActedAt) : undefined,
    status: "completed",
    milestone: true,
  };

  return [draftStep, ...approvalSteps, issuedStep];
});

const hasApprovalHistory = computed<boolean>(() => (poSupplier.value?.approval_steps.length ?? 0) > 0);

const nextAction = computed<PanelNextAction | null>(() => {
  const order = poSupplier.value;
  if (!order) return null;

  if ((order.status === "draft" || order.status === "rejected") && order.can_submit) {
    const actions: PanelAction[] = [
      { key: "submit", label: "Ajukan persetujuan", variant: "primary", run: openSubmitDialog },
    ];
    if (order.can_update) actions.push({ key: "edit", label: "Edit", variant: "soft-primary", run: goToEdit });
    if (order.can_delete)
      actions.push({ key: "delete", label: "Hapus", variant: "outline-danger", run: openDeleteDialog });

    const draftCopy = isReopenedCycle.value ? SUBMIT_PANEL_COPY.reopened : SUBMIT_PANEL_COPY.draft;
    const copy = order.status === "rejected" ? SUBMIT_PANEL_COPY.rejected : draftCopy;
    return { tone: "action", ...copy, actions };
  }

  if (canRecordReceipt.value) {
    const { received, remaining } = order.realization;
    return {
      tone: "action",
      title: received > 0 ? "Lanjutkan penerimaan barang" : "Catat penerimaan barang",
      description: `Sisa ${formatNumber(remaining)} ${VOLUME_UNIT} belum diterima. Catat Goods Receipt saat barang diakui di lokasi stok.`,
      actions: [{ key: "record", label: "Catat GR", variant: "primary", run: openReceiptModal }],
    };
  }

  if (order.status === "approved" && order.realization.status === "complete") {
    const { received, closed } = order.realization;
    const closedText = closed > 0 ? ` dan ${formatNumber(closed)} ${VOLUME_UNIT} ditutup` : "";
    return {
      tone: "done",
      title: "Penerimaan barang selesai",
      description: `${formatNumber(received)} ${VOLUME_UNIT} sudah diterima${closedText}. Tidak ada tindakan lanjutan untuk Supplier PO ini.`,
      actions: [],
    };
  }

  return null;
});

const nextActionVariant = computed<CardVariant>(() =>
  nextAction.value?.tone === "done" ? "soft-success" : "soft-primary",
);

const infoItems = computed(() => {
  const order = poSupplier.value;
  if (!order) return [];

  const destination = order.terminal
    ? [order.terminal.nama_terminal, order.terminal.cabang?.nama_cabang].filter(Boolean).join(" · ")
    : null;

  return [
    {
      label: "Nomor PO",
      value: order.number ?? order.number_preview ?? PO_SUPPLIER_UNNUMBERED_LABEL,
      mono: Boolean(order.number ?? order.number_preview),
    },
    { label: "Tanggal PO", value: formatDate(order.po_date) },
    { key: "supplier", label: "Supplier", value: order.supplier?.name ?? null },
    ...(destination ? [{ label: "Terminal", value: destination }] : []),
    { label: "Metode pembayaran", value: order.payment_term_label },
    ...(order.payment_term === "TOP" && order.payment_term_days
      ? [{ label: "Termin bayar", value: `${order.payment_term_days} hari` }]
      : []),
  ];
});

onMounted(load);

async function load(): Promise<void> {
  if (!Number.isInteger(poSupplierId) || poSupplierId <= 0) {
    poSupplier.value = null;
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  loading.value = true;
  try {
    const { data }: { data: ApiResponse<PoSupplierDetail> } = await poSupplierApi.getById(poSupplierId);
    poSupplier.value = data.data;
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat Supplier PO."));
  } finally {
    loading.value = false;
  }
}

function openPdf(): void {
  if (!poSupplier.value?.pdf_url) return;
  void openPrivateFile(poSupplier.value.pdf_url, "Menyiapkan dokumen PDF...");
}

function openCloseModal(item: PoSupplierItem): void {
  closeModal.item.value = item;
  closeModal.isOpen.value = true;
}

async function onReceiptSaved(receipt: GoodsReceiptDetail): Promise<void> {
  success("Berhasil", `Goods Receipt ${receipt.number} tersimpan.`, {
    action: {
      label: "Lihat GR",
      onClick: () => router.push({ name: "goods-receipts.show", params: { id: receipt.id } }),
    },
  });
  await load();
  await receiptsCard.value?.fetchReceipts();
}

function openSubmitDialog(): void {
  submitDialog.isOpen.value = true;
}

function openReceiptModal(): void {
  receiptModal.isOpen.value = true;
}

function openReopenDialog(): void {
  reopenDialog.isOpen.value = true;
}

async function submitForApproval(): Promise<void> {
  submitDialog.isLoading.value = true;
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(`/api/po-suppliers/${poSupplierId}/submit`);
    success("Berhasil", data.message || "Supplier PO diajukan untuk persetujuan.");
    void approvalBadge.fetch();
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal mengajukan Supplier PO."));
  } finally {
    submitDialog.isLoading.value = false;
    submitDialog.isOpen.value = false;
    await load();
  }
}

function openDeleteDialog(): void {
  deleteDialog.isOpen.value = true;
}

async function submitDelete(): Promise<void> {
  deleteDialog.isLoading.value = true;
  try {
    const { data }: { data: ApiResponse<null> } = await poSupplierApi.destroy(poSupplierId);
    deleteDialog.isOpen.value = false;
    success("Berhasil", data.message || "Supplier PO berhasil dihapus.");
    router.push({ name: "po-suppliers.index" });
  } catch (e: any) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal menghapus Supplier PO."));
    if (e.response?.status === 409) {
      deleteDialog.isOpen.value = false;
      await load();
    }
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

function goToEdit(): void {
  router.push({ name: "po-suppliers.edit", params: { id: poSupplierId } });
}

function goBackToIndex(): void {
  router.push({ name: "po-suppliers.index" });
}

function isHtml(value: string): boolean {
  return /<\/?[a-z][a-z0-9]*\b[^<>]*>/i.test(value);
}
</script>
