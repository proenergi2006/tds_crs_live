<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <div v-if="loading" class="space-y-4 animate-pulse" aria-busy="true">
        <div class="bg-muted rounded-xl h-32"></div>
        <div class="bg-muted rounded-xl h-48"></div>
        <div class="bg-muted rounded-xl h-72"></div>
      </div>

      <div v-else-if="!po" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">PO Transporter tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke daftar PO Transporter.</p>
        <Button variant="outline-secondary" @click="goBack">
          <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
          Kembali ke daftar
        </Button>
      </div>

      <template v-else>
        <header class="flex flex-wrap justify-between items-start gap-x-4 gap-y-3">
          <div class="flex flex-col flex-1 gap-1 min-w-0">
            <div class="print-hide flex justify-end md:hidden max-md:[&_button]:!min-h-11 max-md:[&_button]:!min-w-11">
              <ActionMenu button-variant="white" title="Aksi" hide-when-empty :actions="phoneMenuActions" />
            </div>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
              <h1 class="break-words text-screen-title !text-ink" :class="po.number ? 'font-mono' : ''">
                {{ po.number ?? "Draft PO Transporter" }}
              </h1>
              <PoTransporterStatusBadge :status="po.status" :label="po.status_label" />
            </div>

            <p class="mt-1 text-body-lg !text-ink-tertiary">
              {{ po.transporter.name ?? "-" }} · {{ transportTypeLabel(po.transport_type) }}
            </p>
          </div>

          <div class="print-hide flex flex-wrap items-center gap-2 max-md:hidden shrink-0">
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>

            <Menu v-if="po.status !== 'cancelled' && pdfItems.length > 0">
              <Menu.Button :as="Button" variant="white" title="Unduh PDF">
                <Lucide icon="FileDown" class="mr-2 w-4 h-4" />
                {{ po.number === null ? "PDF draft" : "Unduh PDF" }}
                <Lucide icon="ChevronDown" class="ml-2 w-4 h-4" />
              </Menu.Button>
              <Menu.Items class="w-64" placement="bottom-end">
                <Menu.Item v-for="item in pdfItems" :key="item.key" as="a" @click="openPdf(item.withPpn)">
                  <Lucide icon="FileText" class="mr-2 w-4 h-4" />
                  {{ item.label }}
                </Menu.Item>
              </Menu.Items>
            </Menu>

            <ActionMenu
              v-if="hasActions"
              variant="labeled"
              button-variant="white"
              :actions="actionItems"
              title="Aksi"
            />
          </div>
        </header>

        <Alert v-if="po.warnings.length > 0" variant="soft-warning" class="flex items-start gap-2">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <ul class="flex flex-col gap-0.5">
            <li v-for="(warning, index) in po.warnings" :key="index">{{ warning }}</li>
          </ul>
        </Alert>

        <PoTransporterSummaryCard :po="po" :steps="progressSteps" :next="nextStep">
          <Button
            v-if="readiness?.canIssue"
            :variant="readiness.issueReady ? 'primary' : 'outline-secondary'"
            :disabled="acting !== null || !readiness.issueReady"
            @click="openIssueDialog"
          >
            <Lucide icon="Send" class="mr-2 w-4 h-4" />
            Terbitkan
          </Button>

          <Button
            v-if="readiness?.focusUnscheduled && po.abilities.manage_transport_details"
            variant="outline-secondary"
            @click="focusUnscheduledOrders"
          >
            <Lucide icon="CalendarClock" class="mr-2 w-4 h-4" />
            Atur jadwal
          </Button>

          <Button
            v-if="readiness?.scheduleTab"
            variant="primary"
            :as="RouterLink"
            :to="{
              name: 'delivery-schedules.index',
              query: { tab: readiness.scheduleTab, search: po.number ?? undefined },
            }"
          >
            <Lucide icon="ExternalLink" class="mr-2 w-4 h-4" />
            Buka Delivery Schedule
          </Button>
        </PoTransporterSummaryCard>

        <SidebarLayout width="narrow" sidebar-label="Informasi PO">
          <template #default>
            <PoTransporterReferenceCard :po="po" />

            <CardSection v-if="po.status === 'cancelled'" title="Delivery Order">
              <div class="flex flex-col items-center gap-1 py-6 text-center">
                <Lucide icon="Unlink" class="w-6 h-6 text-ink-tertiary" />
                <p class="text-body-strong">Tidak ada DO di PO ini</p>
                <p class="text-body !text-ink-secondary">
                  DO dilepas saat pembatalan dan kembali tersedia di Delivery Plan {{ po.delivery_plan.number }}.
                </p>
              </div>
            </CardSection>

            <PoTransporterDeliveryOrderStatusTable
              v-else
              ref="deliveryOrderTable"
              v-model:selected-ids="selectedOrderIds"
              v-model:tab="deliveryOrderTab"
              :lines="po.lines"
              :status="po.status"
              :editable="po.abilities.manage_transport_details"
              @edit-delivery-order="openDeliveryOrderDialog"
              @bulk-schedule="openBulkScheduleDialog"
            />

            <CardSection v-if="po.notes" title="Catatan PO">
              <p class="text-body whitespace-pre-line">{{ po.notes }}</p>
            </CardSection>
          </template>

          <template #sidebar>
            <PoTransporterRouteCard :groups="routeGroups" :destination="routeDestination" />

            <PoTransporterCostSummary
              :total-volume="totalVolume"
              :subtotal="po.subtotal"
              :ppn-percent="ppnRateToPercent(po.ppn_rate)"
              :ppn-amount="po.ppn_amount"
              :total="po.total"
              :rate-label="tariffSummary.label"
              :rate-note="tariffSummary.note"
              :cancelled="po.status === 'cancelled'"
            />
          </template>
        </SidebarLayout>
      </template>
    </div>

    <DeliveryOrderTransportDialog
      v-if="po"
      :open="deliveryOrderDialog.isOpen.value"
      :delivery-order="deliveryOrderDialog.deliveryOrder.value"
      :transport-type="deliveryOrderDialog.line.value?.transport_type ?? 'truck'"
      :transporter-id="po.transporter.id"
      schedule-only
      @close="deliveryOrderDialog.isOpen.value = false"
      @saved="load"
    />

    <PoTransporterBulkScheduleDialog
      v-if="po"
      :open="bulkScheduleDialog.isOpen.value"
      :po-transporter-id="po.id"
      :delivery-orders="bulkScheduleOrders"
      @close="bulkScheduleDialog.isOpen.value = false"
      @saved="applyBulkSchedule"
      @stale="reloadAfterStaleSchedule"
    />

    <ConfirmDialog
      :open="issueDialog.isOpen.value"
      icon="Send"
      title="Terbitkan PO Transporter?"
      description="Nomor PO dibuat dan dokumen siap diunduh. PO yang sudah terbit tidak bisa diubah, hanya dibatalkan."
      confirm-text="Terbitkan"
      :loading="acting === 'issue'"
      @close="issueDialog.isOpen.value = false"
      @confirm="issuePo"
    >
      <template v-if="issueDialog.error.value" #default>
        <small class="block mt-1.5 text-caption !text-danger-text whitespace-pre-line">
          {{ issueDialog.error.value }}
        </small>
      </template>
    </ConfirmDialog>

    <ConfirmDialog
      :open="cancelDialog.isOpen.value"
      icon="XCircle"
      variant="danger"
      icon-class="bg-danger/10 text-danger"
      title="Batalkan PO Transporter?"
      description="PO yang dibatalkan tidak dapat diaktifkan kembali."
      confirm-text="Batalkan PO"
      :loading="acting === 'cancel'"
      :confirm-disabled="cancelDialog.reason.value.trim() === '' || cancelReasonTooLong"
      @close="cancelDialog.isOpen.value = false"
      @confirm="cancelPo"
    >
      <div class="flex flex-col gap-1.5">
        <FormLabel for="tpo-cancel-reason">Alasan pembatalan</FormLabel>
        <FormTextarea
          id="tpo-cancel-reason"
          v-model="cancelDialog.reason.value"
          rows="3"
          :maxlength="REASON_MAX_LENGTH"
          :class="cancelDialog.error.value ? 'border-danger-border' : ''"
        />
        <small v-if="cancelDialog.error.value" class="text-caption !text-danger-text whitespace-pre-line">
          {{ cancelDialog.error.value }}
        </small>
      </div>
    </ConfirmDialog>

    <DeleteRecordDialog
      :open="deleteDialog.isOpen.value"
      title="Hapus draft PO Transporter"
      description="Draft PO Transporter akan dihapus."
      :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false"
      @confirm="deletePo"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import { Menu } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import type { StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { useAuthStore } from "@/stores/auth";
import { canViewDeliverySchedule } from "@/utils/delivery-schedule-access";
import { formatCurrency, formatDateTime, formatVolume, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { openPrivateFile } from "@/utils/privateFile";
import type {
  ApiResponse,
  DeliveryScheduleTab,
  PoTransporterDeliveryOrderRow,
  PoTransporterDetail,
  PoTransporterLine,
  PoTransporterDeliveryOrderTab,
  PoTransporterNextStep,
  PoTransporterRouteDestination,
  PoTransporterRouteGroup,
  PoTransporterTrip,
} from "@/types";

import DeliveryOrderTransportDialog from "./components/DeliveryOrderTransportDialog.vue";
import PoTransporterBulkScheduleDialog from "./components/PoTransporterBulkScheduleDialog.vue";
import PoTransporterCostSummary from "./components/PoTransporterCostSummary.vue";
import PoTransporterDeliveryOrderStatusTable from "./components/PoTransporterDeliveryOrderStatusTable.vue";
import PoTransporterReferenceCard from "./components/PoTransporterReferenceCard.vue";
import PoTransporterRouteCard from "./components/PoTransporterRouteCard.vue";
import PoTransporterStatusBadge from "./components/PoTransporterStatusBadge.vue";
import PoTransporterSummaryCard from "./components/PoTransporterSummaryCard.vue";
import { isFullyScheduled } from "./deliveryOrderSchedule";
import { ppnRateToPercent } from "./payload";
import { transportTypeLabel } from "./transportType";

type ActingName = "issue" | "cancel" | "delete";

interface PdfItem {
  key: string;
  label: string;
  withPpn: boolean;
}

interface ReadinessState {
  title: string;
  description: string;
  canIssue: boolean;
  issueReady: boolean;
  focusUnscheduled: boolean;
  scheduleTab: DeliveryScheduleTab | null;
}

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { success, error: notifyError } = useNotification();

const REASON_MAX_LENGTH = 1000;

const poId = computed(() => Number(route.params.id));

const po = ref<PoTransporterDetail | null>(null);
const loading = ref(true);
const acting = ref<ActingName | null>(null);

const issueDialog = { isOpen: ref(false), error: ref("") };

const cancelDialog = { isOpen: ref(false), reason: ref(""), error: ref("") };

const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };

const deliveryOrderDialog = {
  isOpen: ref(false),
  line: ref<PoTransporterLine | null>(null),
  deliveryOrder: ref<PoTransporterTrip | null>(null),
};

const bulkScheduleDialog = { isOpen: ref(false), deliveryOrderIds: ref<number[]>([]) };

const selectedOrderIds = ref<number[]>([]);

const deliveryOrderTab = ref<PoTransporterDeliveryOrderTab>("all");

const deliveryOrderTable = ref<{ $el: HTMLElement } | null>(null);

const canOpenDeliverySchedule = computed(() => canViewDeliverySchedule(auth.can));

const cancelReasonTooLong = computed(() => cancelDialog.reason.value.trim().length > REASON_MAX_LENGTH);

const actionItems = computed<RowAction[]>(() => {
  const current = po.value;
  if (!current) return [];

  if (current.status === "cancelled") return [];

  const busy = acting.value !== null;
  const cancelBlockedByDeparture =
    current.status === "issued" && departedCount.value > 0 && auth.can("po-transporter.manage");

  return [
    {
      key: "update",
      label: "Ubah",
      icon: "Edit",
      visible: current.abilities.update && auth.can("po-transporter.manage"),
      disabled: busy,
      onClick: goToEdit,
    },
    {
      key: "cancel",
      label: "Batalkan",
      hint: cancelBlockedByDeparture ? `Tidak bisa: ${departedCount.value} DO sudah berangkat` : "Wajib isi alasan",
      icon: "XCircle",
      visible: current.abilities.cancel || cancelBlockedByDeparture,
      danger: true,
      disabled: busy || !current.abilities.cancel,
      onClick: openCancelDialog,
    },
    {
      key: "delete",
      label: "Hapus",
      hint: "DO dilepas, tidak ikut terhapus",
      icon: "Trash2",
      visible: current.abilities.delete,
      danger: true,
      disabled: busy,
      onClick: () => {
        deleteDialog.isOpen.value = true;
      },
    },
  ];
});

const hasActions = computed(() => actionItems.value.some((action) => action.visible !== false));

const pdfItems = computed<PdfItem[]>(() => {
  const current = po.value;
  if (!current) return [];

  return [
    { key: "ppn", label: "Dengan PPN", withPpn: true },
    { key: "no-ppn", label: "Tanpa PPN", withPpn: false },
  ];
});

const phoneMenuActions = computed<RowAction[]>(() => {
  const current = po.value;
  if (!current) return [];

  const pdfActions: RowAction[] =
    current.status !== "cancelled"
      ? pdfItems.value.map((item) => ({
          key: `pdf-${item.key}`,
          label: `${current.number === null ? "PDF draft" : "Unduh PDF"} (${item.label})`,
          icon: "FileDown",
          onClick: () => openPdf(item.withPpn),
        }))
      : [];

  return [...pdfActions, ...actionItems.value];
});

const deliveryOrders = computed(() => (po.value?.lines ?? []).flatMap((line) => line.trips));

const scheduledCount = computed(() => deliveryOrders.value.filter(isFullyScheduled).length);

const allocatedCount = computed(
  () =>
    deliveryOrders.value.filter(
      (deliveryOrder) => deliveryOrder.status !== "planned" && deliveryOrder.status !== "rejected",
    ).length,
);

const readyCount = computed(
  () => deliveryOrders.value.filter((deliveryOrder) => deliveryOrder.status === "ready").length,
);

const departedCount = computed(
  () =>
    deliveryOrders.value.filter(
      (deliveryOrder) => deliveryOrder.status === "in_transit" || deliveryOrder.status === "delivered",
    ).length,
);

const readiness = computed<ReadinessState | null>(() => {
  const current = po.value;
  if (!current || current.status === "cancelled") return null;

  const total = deliveryOrders.value.length;

  if (current.status === "draft") {
    if (current.abilities.issue) {
      const isComplete = total > 0 && allocatedCount.value === total && scheduledCount.value === total;
      const unscheduled = total - scheduledCount.value;
      const unallocated = total - allocatedCount.value;

      if (!isComplete && total > 0 && unscheduled > 0) {
        return {
          title: `${unscheduled} dari ${total} DO belum punya jadwal`,
          description: [
            "Lengkapi jadwal muat dan bongkar sebelum PO bisa diterbitkan.",
            unallocated > 0 ? `${unallocated} dari ${total} DO belum mendapat alokasi stok.` : "",
          ]
            .filter(Boolean)
            .join(" "),
          canIssue: true,
          issueReady: false,
          focusUnscheduled: true,
          scheduleTab: null,
        };
      }

      return {
        title: isComplete ? "Siap diterbitkan" : "Belum bisa diterbitkan",
        description: isComplete
          ? "Nomor PO dibuat dan PDF bisa diunduh. Setelah terbit, PO tidak bisa diubah lagi."
          : draftBlockerText(total),
        canIssue: true,
        issueReady: isComplete,
        focusUnscheduled: false,
        scheduleTab: null,
      };
    }

    return {
      title:
        allocatedCount.value < total
          ? "Menunggu Procurement mengalokasikan stok"
          : "Menunggu PO Transporter diterbitkan",
      description: "Menunggu pihak lain.",
      canIssue: false,
      issueReady: false,
      focusUnscheduled: false,
      scheduleTab: null,
    };
  }

  if (current.status === "issued" && readyCount.value > 0) {
    return {
      title: `${readyCount.value} Delivery Order siap diberangkatkan`,
      description: "Catat keberangkatan di Delivery Schedule.",
      canIssue: false,
      issueReady: false,
      focusUnscheduled: false,
      scheduleTab: canOpenDeliverySchedule.value ? "ready" : null,
    };
  }

  return {
    title:
      total > 0 && departedCount.value === total
        ? "Semua Delivery Order sudah berangkat"
        : "Menunggu Delivery Order siap diberangkatkan",
    description: "",
    canIssue: false,
    issueReady: false,
    focusUnscheduled: false,
    scheduleTab: canOpenDeliverySchedule.value ? "all" : null,
  };
});

const nextStep = computed<PoTransporterNextStep>(() => {
  const current = po.value;

  if (current?.status === "cancelled") {
    const actor = current.canceller ? `oleh ${current.canceller.name}` : "";
    const moment = current.cancelled_at ? `· ${formatDateTime(current.cancelled_at)}` : "";
    const reason = current.cancel_reason ? `Alasan: ${current.cancel_reason}\n` : "";

    return {
      title: ["Dibatalkan", actor, moment].filter(Boolean).join(" "),
      description: `${reason}DO sudah dilepas dari PO ini.`,
      tone: "danger",
    };
  }

  const state = readiness.value;

  return {
    title: state?.title ?? "",
    description: state?.description ?? "",
    tone: state?.canIssue && !state.issueReady ? "warn" : "normal",
  };
});

const progressSteps = computed<StepItem[]>(() => {
  const current = po.value;
  if (!current) return [];

  const total = deliveryOrders.value.length;
  const isDraft = current.status === "draft";
  const isIssued = !isDraft && current.status !== "cancelled";
  const allScheduled = total > 0 && scheduledCount.value === total;
  const allDeparted = total > 0 && departedCount.value === total;

  if (current.status === "cancelled") {
    return [
      { title: "Jadwal", status: "completed" },
      { title: "Terbit", description: "Dibatalkan", status: "rejected" },
      { title: "Berangkat", description: "—", status: "pending" },
    ];
  }

  const issueReady = readiness.value?.issueReady === true;
  const stages = [
    { title: "Jadwal", done: allScheduled, description: `${scheduledCount.value} dari ${total} DO` },
    {
      title: "Terbit",
      done: isIssued,
      description: current.issued_at ? formatDateTime(current.issued_at) : issueReady ? "Siap" : "—",
    },
    { title: "Berangkat", done: allDeparted, description: isIssued ? `${departedCount.value} dari ${total} DO` : "—" },
  ];

  const nowIndex = stages.findIndex((stage) => !stage.done);

  return stages.map((stage, index) => ({
    title: stage.title,
    description: stage.description,
    status: stage.done ? "completed" : index === nowIndex ? "active" : "pending",
  }));
});

const bulkScheduleOrders = computed(() =>
  deliveryOrders.value.filter((deliveryOrder) => bulkScheduleDialog.deliveryOrderIds.value.includes(deliveryOrder.id)),
);

const totalVolume = computed<number>(() => (po.value?.lines ?? []).reduce((sum, line) => sum + line.volume, 0));

const tariffSummary = computed<{ label: string | null; note: string | null }>(() => {
  const lines = po.value?.lines ?? [];
  if (lines.length === 0) return { label: null, note: null };

  const tariffKeys = new Set(
    lines.map(
      (line) =>
        `${line.rate}|${line.transport_tariff?.transport_area ?? ""}|${line.transport_tariff?.volume_class ?? ""}`,
    ),
  );

  if (tariffKeys.size > 1) return { label: `${tariffKeys.size} tarif berbeda`, note: null };

  const [first] = lines;
  const tariff = first.transport_tariff;
  const noteParts: string[] = [];

  if (tariff?.transport_area) noteParts.push(tariff.transport_area);
  if (tariff && tariff.volume_class !== null) noteParts.push(`Kelas ${formatVolume(tariff.volume_class)}`);

  return { label: `${formatCurrency(first.rate)} / ${VOLUME_UNIT}`, note: noteParts.join(" · ") || null };
});

const routeGroups = computed<PoTransporterRouteGroup[]>(() => {
  const groups = new Map<string | number, PoTransporterRouteGroup>();

  for (const deliveryOrder of deliveryOrders.value) {
    const key = deliveryOrder.supplier?.id ?? "unallocated";
    let group = groups.get(key);

    if (!group) {
      group = { key, supplier: deliveryOrder.supplier?.name ?? "Belum dialokasikan", orderCount: 0, volume: 0 };
      if (deliveryOrder.supplier) group.address = deliveryOrder.supplier.address;
      groups.set(key, group);
    }

    group.orderCount += 1;
    group.volume += Number(deliveryOrder.planned_volume);
  }

  return [...groups.values()].sort((a, b) => {
    if (a.key === "unallocated") return 1;
    if (b.key === "unallocated") return -1;
    return a.supplier.localeCompare(b.supplier, "id");
  });
});

const routeDestination = computed<PoTransporterRouteDestination>(() => ({
  siteName: po.value?.delivery_plan.lcr?.site_name ?? null,
  address: po.value?.delivery_plan.lcr?.address ?? null,
}));

onMounted(load);

async function load(): Promise<void> {
  if (!Number.isInteger(poId.value) || poId.value <= 0) {
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  loading.value = po.value === null;

  try {
    const { data } = await axios.get<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${poId.value}`);
    po.value = data.data;
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat PO Transporter."));
  } finally {
    loading.value = false;
  }
}

function closeAllDialogs(): void {
  issueDialog.isOpen.value = false;
  cancelDialog.isOpen.value = false;
  deleteDialog.isOpen.value = false;
}

function applyActionFailure(e: any, fallback: string): Promise<void> | void {
  const status = e.response?.status;

  if (status === 409 || status === 403) {
    closeAllDialogs();
    notifyError("Gagal", actionErrorMessage(e, fallback));
    return load();
  }

  if (!redirectToErrorPage(router, status === 404 ? 404 : undefined)) {
    notifyError("Gagal", actionErrorMessage(e, fallback));
  }
}

function validationMessage(e: any): string {
  const errors = e.response?.data?.errors as Record<string, string[]> | undefined;
  if (!errors) return "";

  return errors.reason?.[0] ?? Object.values(errors).flat().join("\n");
}

function openIssueDialog(): void {
  issueDialog.error.value = "";
  issueDialog.isOpen.value = true;
}

function openCancelDialog(): void {
  cancelDialog.reason.value = "";
  cancelDialog.error.value = "";
  cancelDialog.isOpen.value = true;
}

async function issuePo(): Promise<void> {
  if (!po.value || acting.value) return;

  issueDialog.error.value = "";
  acting.value = "issue";

  try {
    const { data } = await axios.post<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${po.value.id}/issue`);
    po.value = data.data;
    issueDialog.isOpen.value = false;
    success("Berhasil", data.message || "PO Transporter diterbitkan.");
  } catch (e: any) {
    if (e.response?.status === 422) {
      issueDialog.error.value =
        validationMessage(e) || actionErrorMessage(e, "PO Transporter belum dapat diterbitkan.");
      notifyError("Gagal", actionErrorMessage(e, "PO Transporter belum dapat diterbitkan."));
    } else {
      await applyActionFailure(e, "Gagal menerbitkan PO Transporter.");
    }
  } finally {
    acting.value = null;
  }
}

async function cancelPo(): Promise<void> {
  if (!po.value || acting.value) return;

  const reason = cancelDialog.reason.value.trim();
  cancelDialog.error.value = "";

  if (reason === "" || cancelReasonTooLong.value) {
    cancelDialog.error.value =
      reason === "" ? "Alasan pembatalan wajib diisi." : `Alasan maksimal ${REASON_MAX_LENGTH} karakter.`;
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  acting.value = "cancel";

  try {
    const { data } = await axios.post<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${po.value.id}/cancel`, {
      reason,
    });
    po.value = data.data;
    cancelDialog.isOpen.value = false;
    success("Berhasil", data.message || "PO Transporter dibatalkan.");
  } catch (e: any) {
    if (e.response?.status === 422) {
      cancelDialog.error.value =
        validationMessage(e) || actionErrorMessage(e, "PO Transporter belum dapat dibatalkan.");
      notifyError("Gagal", actionErrorMessage(e, "PO Transporter belum dapat dibatalkan."));
    } else {
      await applyActionFailure(e, "Gagal membatalkan PO Transporter.");
    }
  } finally {
    acting.value = null;
  }
}

async function deletePo(): Promise<void> {
  if (!po.value || acting.value) return;

  acting.value = "delete";
  deleteDialog.isLoading.value = true;

  try {
    const { data } = await axios.delete<ApiResponse<null>>(`/api/po-transporters/${po.value.id}`);
    deleteDialog.isOpen.value = false;
    success("Berhasil", data.message || "PO Transporter berhasil dihapus.");
    router.push({ name: "po-transporters.index" });
  } catch (e: any) {
    await applyActionFailure(e, "Gagal menghapus PO Transporter.");
  } finally {
    deleteDialog.isLoading.value = false;
    acting.value = null;
  }
}

function openPdf(withPpn: boolean): void {
  if (!po.value) return;

  void openPrivateFile(
    `/api/po-transporters/${po.value.id}/pdf?with_ppn=${withPpn ? "1" : "0"}`,
    "Menyiapkan dokumen PDF...",
  );
}

function openDeliveryOrderDialog(payload: PoTransporterDeliveryOrderRow): void {
  deliveryOrderDialog.line.value = payload.line;
  deliveryOrderDialog.deliveryOrder.value = payload.deliveryOrder;
  deliveryOrderDialog.isOpen.value = true;
}

function openBulkScheduleDialog(deliveryOrderIds: number[]): void {
  bulkScheduleDialog.deliveryOrderIds.value = [...deliveryOrderIds];
  bulkScheduleDialog.isOpen.value = true;
}

function applyBulkSchedule(detail: PoTransporterDetail): void {
  po.value = detail;
  selectedOrderIds.value = [];
}

function reloadAfterStaleSchedule(): void {
  selectedOrderIds.value = [];
  void load();
}

function goToEdit(): void {
  if (!auth.can("po-transporter.manage") || !po.value) return;

  void router.push({ name: "po-transporters.edit", params: { id: po.value.id } });
}

async function focusUnscheduledOrders(): Promise<void> {
  deliveryOrderTab.value = "unscheduled";
  selectedOrderIds.value = [];
  await nextTick();
  deliveryOrderTable.value?.$el.scrollIntoView({ behavior: "smooth", block: "start" });
}

function goBack(): void {
  router.push({ name: "po-transporters.index" });
}

function draftBlockerText(total: number): string {
  if (total === 0) return "Belum ada Delivery Order.";

  const unscheduled = total - scheduledCount.value;
  const unallocated = total - allocatedCount.value;

  return [
    unscheduled > 0 ? `${unscheduled} dari ${total} DO belum punya jadwal muat & bongkar.` : "",
    unallocated > 0 ? `${unallocated} dari ${total} DO belum mendapat alokasi stok.` : "",
  ]
    .filter(Boolean)
    .join(" ");
}
</script>
