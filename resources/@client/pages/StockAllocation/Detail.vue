<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="plain" title="Detail Stock Allocation">
        <template #action>
          <Button variant="white" @click="goBack">
            <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
            Kembali
          </Button>
        </template>
      </PageHeader>

      <div v-if="loading" class="space-y-4 animate-pulse" aria-busy="true">
        <div class="bg-muted rounded-xl h-40"></div>
        <div class="bg-muted rounded-xl h-32"></div>
      </div>

      <div v-else-if="!plan" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Delivery Plan tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke daftar Stock Allocation.</p>
      </div>

      <div v-else class="flex lg:flex-row flex-col items-start gap-4">
        <div class="flex flex-col flex-1 gap-4 w-full min-w-0">
          <AllocationCard
            :plan="plan"
            :supplier-options="supplierOptions"
            :balances-state="balancesState"
            :submitting="allocating"
            :error-message="allocateError"
            :supplier-error="supplierError"
            @allocate="openAllocateConfirm"
            @cancel="openCancel"
            @retry-balances="fetchBalances"
          />

          <div v-if="plan.abilities.reject_allocation" class="flex justify-end">
            <Button
              type="button"
              variant="soft-danger"
              class="inline-flex items-center gap-2"
              :disabled="allocating"
              @click="rejectDialog = true"
            >
              <Lucide icon="Undo2" class="w-4 h-4" />
              Kembalikan ke Logistik
            </Button>
          </div>

          <DeliveryScheduleTable
            v-if="schedule"
            :schedule="schedule"
            stage="allocation"
            :delivery-plan-id="planId"
            :columns="SCHEDULE_COLUMNS"
            :show-header="false"
            :po-transporter-linkable="auth.can('po-transporter.view')"
          />
          <CardSection v-else title="Delivery Order">
            <div v-if="scheduleFailed" class="flex flex-wrap items-center justify-between gap-3">
              <p class="text-body">Gagal memuat daftar Delivery Order.</p>
              <Button type="button" variant="outline-secondary" size="sm" @click="fetchSchedule">Coba lagi</Button>
            </div>
            <div v-else class="bg-muted rounded-lg h-24 animate-pulse" aria-busy="true"></div>
          </CardSection>

          <CancellationHistoryCard v-if="plan.history.length > 0" :history="plan.history" />
        </div>

        <div class="flex flex-col gap-4 w-full lg:w-[330px] shrink-0">
          <CardSection title="Delivery Plan">
            <DetailList :items="planItems">
              <template #value-number>
                <RouterLink
                  v-if="canOpenDeliveryPlan"
                  :to="{ name: 'delivery-plans.show', params: { id: plan.delivery_plan.id } }"
                  class="!text-primary hover:underline"
                >
                  {{ plan.delivery_plan.number }}
                </RouterLink>
                <template v-else>{{ plan.delivery_plan.number }}</template>
              </template>

              <template #value-status>
                <Badge variant="soft-dark">{{ plan.delivery_plan.status_label }}</Badge>
              </template>

              <template #value-location>
                {{ plan.lcr?.site_name }}
                <div v-if="plan.lcr?.address" class="text-caption">{{ plan.lcr.address }}</div>
              </template>
            </DetailList>
          </CardSection>

          <CardSection title="Kebutuhan per produk" flush>
            <table class="w-full text-body">
              <thead>
                <tr class="bg-subtle text-caption text-left">
                  <th class="px-5 py-2 font-medium">Produk</th>
                  <th class="px-3 py-2 font-medium text-right">Trip</th>
                  <th class="px-5 py-2 font-medium text-right">Volume</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="requirement in plan.requirements" :key="requirement.product.id" class="border-line border-t">
                  <td class="px-5 py-2">{{ requirement.product.label }}</td>
                  <td class="px-3 py-2 text-right num-sm">{{ requirement.trips }}</td>
                  <td class="px-5 py-2 text-right num-sm">{{ formatVolume(Number(requirement.volume)) }}</td>
                </tr>
              </tbody>
              <tfoot>
                <tr class="bg-subtle border-line border-t">
                  <td class="px-5 py-2 text-body-strong">Total</td>
                  <td class="px-3 py-2 text-right num-sm">{{ totalTrips }}</td>
                  <td class="px-5 py-2 text-right num-sm">{{ formatVolume(Number(plan.volume_total)) }}</td>
                </tr>
              </tfoot>
            </table>
          </CardSection>
        </div>
      </div>
    </div>

    <AllocateConfirmDialog
      v-model="allocateDialog.isOpen.value"
      :plan="plan"
      :supplier="allocateSupplierOption"
      :loading="allocating"
      @confirm="confirmAllocate"
    />

    <CancelAllocationDialog v-model="cancelDialog" :plan="plan" @cancelled="onCancelled" @stale="onStale" />

    <RejectAllocationRequestDialog v-model="rejectDialog" :plan="plan" @rejected="onRejected" @stale="onRejectStale" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import DeliveryScheduleTable from "@/pages/DeliveryPlan/components/DeliveryScheduleTable.vue";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { useAuthStore } from "@/stores/auth";
import { formatDateShort, formatVolume } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import type {
  ApiResponse,
  DeliverySchedule,
  DeliveryScheduleColumnKey,
  PlanSupplierOption,
  StockAllocationPlanDetail,
  StockBalance,
} from "@/types";

import AllocateConfirmDialog from "./components/AllocateConfirmDialog.vue";
import AllocationCard from "./components/AllocationCard.vue";
import CancelAllocationDialog from "./components/CancelAllocationDialog.vue";
import CancellationHistoryCard from "./components/CancellationHistoryCard.vue";
import RejectAllocationRequestDialog from "./components/RejectAllocationRequestDialog.vue";
import { buildBalanceIndex, planSupplierOptions } from "./stockAvailability";

const SCHEDULE_COLUMNS: DeliveryScheduleColumnKey[] = ["product", "no", "volume", "location", "transporter", "po"];

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const approvalBadge = useApprovalBadgeStore();
const { success, error: notifyError } = useNotification();

const plan = ref<StockAllocationPlanDetail | null>(null);
const loading = ref(true);
const balancesState = ref<"idle" | "loading" | "ready" | "error">("idle");
const balanceIndex = ref<Map<number, StockBalance[]>>(new Map());
const allocating = ref(false);
const allocateError = ref<string | null>(null);
const supplierError = ref("");
const cancelDialog = ref(false);
const rejectDialog = ref(false);
const schedule = ref<DeliverySchedule | null>(null);
const scheduleFailed = ref(false);

const allocateDialog = { isOpen: ref(false), supplierId: ref<number | null>(null) };

let detailSequence = 0;
let balancesSequence = 0;
let scheduleSequence = 0;

const planId = computed<number>(() => Number(route.params.id));
const canOpenDeliveryPlan = computed<boolean>(() => auth.can("logistik.delivery-plan.view"));

const isAllocatable = computed<boolean>(
  () => plan.value !== null && plan.value.allocation === null && plan.value.allocate.can_allocate,
);

const supplierOptions = computed<PlanSupplierOption[]>(() =>
  plan.value ? planSupplierOptions(plan.value.requirements, balanceIndex.value) : [],
);

const allocateSupplierOption = computed<PlanSupplierOption | null>(
  () => supplierOptions.value.find((option) => option.supplier.id === allocateDialog.supplierId.value) ?? null,
);

const totalTrips = computed<number>(() => plan.value?.requirements.reduce((sum, item) => sum + item.trips, 0) ?? 0);

const planItems = computed(() => {
  const detail = plan.value;

  if (!detail) return [];

  return [
    { key: "number", label: "Nomor", value: detail.delivery_plan.number, mono: true },
    { key: "status", label: "Status", value: detail.delivery_plan.status_label },
    { key: "planned_date", label: "Tanggal kirim", value: formatDateShort(detail.delivery_plan.planned_date) },
    { key: "customer", label: "Customer", value: detail.customer.company_name },
    { key: "location", label: "Lokasi", value: detail.lcr?.site_name ?? null },
    { key: "po", label: "PO customer", value: detail.po_customer.customer_po_number, mono: true },
  ];
});

watch(planId, () => {
  if (route.params.id === undefined) return;

  plan.value = null;
  schedule.value = null;
  allocateDialog.isOpen.value = false;
  allocateDialog.supplierId.value = null;
  rejectDialog.value = false;
  loading.value = true;
  loadAll();
});

watch(plan, (next) => {
  if (next) fetchSchedule();
});

onMounted(() => loadAll());

async function fetchSchedule(): Promise<void> {
  const sequence = ++scheduleSequence;

  scheduleFailed.value = false;

  try {
    const { data } = await axios.get<ApiResponse<DeliverySchedule>>(`/api/delivery-plans/${planId.value}/schedule`);

    if (sequence !== scheduleSequence) return;

    schedule.value = data.data;
  } catch {
    if (sequence !== scheduleSequence) return;

    schedule.value = null;
    scheduleFailed.value = true;
  }
}

async function fetchDetail(): Promise<void> {
  const sequence = ++detailSequence;

  if (!Number.isInteger(planId.value) || planId.value <= 0) {
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  loading.value = plan.value === null;

  try {
    const { data } = await axios.get<ApiResponse<StockAllocationPlanDetail>>(
      `/api/stock-allocation-plans/${planId.value}`,
    );

    if (sequence !== detailSequence) return;

    plan.value = data.data;
  } catch (e: unknown) {
    if (sequence !== detailSequence) return;

    if (redirectToErrorPage(router, axios.isAxiosError(e) ? e.response?.status : undefined)) return;

    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat Stock Allocation."));
  } finally {
    if (sequence === detailSequence) loading.value = false;
  }
}

async function fetchBalances(): Promise<void> {
  const sequence = ++balancesSequence;

  if (!isAllocatable.value) {
    balancesState.value = "idle";
    return;
  }

  balancesState.value = "loading";

  try {
    const { data } = await axios.get<ApiResponse<StockBalance[]>>("/api/stock-balances");

    if (sequence !== balancesSequence) return;

    balanceIndex.value = buildBalanceIndex(data.data ?? []);
    balancesState.value = "ready";
  } catch {
    if (sequence !== balancesSequence) return;

    balancesState.value = "error";
  }
}

async function loadAll(): Promise<void> {
  allocateError.value = null;
  supplierError.value = "";

  await fetchDetail();
  await fetchBalances();
}

function openAllocateConfirm(supplierId: number): void {
  allocateDialog.supplierId.value = supplierId;
  allocateDialog.isOpen.value = true;
}

function openCancel(): void {
  cancelDialog.value = true;
}

function goBack(): void {
  router.push({ name: "stock-allocations.index" });
}

async function allocate(supplierId: number): Promise<void> {
  if (allocating.value) return;

  allocating.value = true;
  allocateError.value = null;
  supplierError.value = "";

  try {
    const { data } = await axios.post<ApiResponse<StockAllocationPlanDetail>>(
      `/api/stock-allocation-plans/${planId.value}/allocate`,
      { supplier_id: supplierId },
    );

    success("Berhasil", data.message);
    plan.value = data.data;

    await Promise.all([approvalBadge.fetch(), fetchBalances()]);
  } catch (e: unknown) {
    const status = axios.isAxiosError(e) ? e.response?.status : undefined;

    if (status === 422) {
      const errors = axios.isAxiosError(e) ? e.response?.data?.errors : undefined;

      if (errors?.supplier_id) {
        supplierError.value = errors.supplier_id[0];
        return;
      }

      const message = actionErrorMessage(e, "Gagal mengalokasikan stok.");

      await loadAll();
      allocateError.value = message;
      return;
    }

    if (status === 409 || status === 403 || status === 404) {
      notifyError("Gagal", actionErrorMessage(e, "Gagal mengalokasikan stok."));
      await loadAll();
      return;
    }

    notifyError("Gagal", "Gagal mengalokasikan stok.");
  } finally {
    allocating.value = false;
  }
}

async function confirmAllocate(): Promise<void> {
  if (!plan.value || allocateDialog.supplierId.value === null) return;

  try {
    await allocate(allocateDialog.supplierId.value);
  } finally {
    allocateDialog.isOpen.value = false;
  }
}

async function onCancelled(next: StockAllocationPlanDetail): Promise<void> {
  plan.value = next;

  await Promise.all([approvalBadge.fetch(), fetchBalances()]);
}

async function onStale(): Promise<void> {
  await loadAll();
}

async function onRejected(): Promise<void> {
  goBack();

  await approvalBadge.fetch();
}

async function onRejectStale(): Promise<void> {
  await Promise.all([approvalBadge.fetch(), loadAll()]);
}
</script>
