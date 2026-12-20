<template>
  <div>
    <CardSection :title="sectionTitle" id="delivery-plan" flush>
      <div v-if="loading" class="space-y-3 p-4" aria-busy="true">
        <div class="h-16 animate-pulse rounded-lg bg-muted"></div>
        <div class="h-16 animate-pulse rounded-lg bg-muted"></div>
      </div>

      <div v-else-if="loadError" class="space-y-3 p-4">
        <Alert variant="soft-danger" class="flex items-start gap-2">
          <Lucide icon="AlertTriangle" class="mt-0.5 h-4 w-4 shrink-0" />
          <span>{{ loadError }}</span>
        </Alert>

        <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2" @click="load()">
          <Lucide icon="RefreshCw" class="h-4 w-4" />
          Coba lagi
        </Button>
      </div>

      <template v-else-if="planning">
        <div v-if="readOnlyMessage" class="p-4">
          <Alert variant="soft-warning" class="flex items-start gap-2">
            <Lucide icon="Info" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ readOnlyMessage }}</span>
          </Alert>
        </div>

        <div v-else-if="sortedPlans.length === 0" class="p-4 text-center">
          <p class="text-body">Belum ada Delivery Plan.</p>
        </div>

        <template v-else>
          <div v-if="activePlans.length > 0">
            <h3 class="px-4 pb-1 pt-3 text-overline">Aktif · {{ activePlans.length }}</h3>

            <div class="divide-y divide-line">
              <DeliveryPlanRow
                v-for="plan in activePlans"
                :key="plan.id"
                :row-id="rowDomId(plan.id)"
                :plan="plan"
                :focused="focusedPlanId === plan.id"
                :late-days="lateDaysOf(plan)"
                :locked-message="focusedPlanId === plan.id && !plan.abilities.update ? lockedMessageFor(plan) : null"
                :saving="saving || opening"
                @edit="openEdit(plan)"
                @remove="openDeleteDialog(plan)"
              />
            </div>
          </div>

          <div v-if="returnedPlans.length > 0" :class="activePlans.length > 0 ? 'border-t border-line' : ''">
            <h3 class="px-4 pb-1 pt-3 text-overline">Dikembalikan · {{ returnedPlans.length }}</h3>

            <div class="divide-y divide-line">
              <DeliveryPlanRow
                v-for="plan in returnedPlans"
                :key="plan.id"
                :row-id="rowDomId(plan.id)"
                :plan="plan"
                :focused="focusedPlanId === plan.id"
                :late-days="lateDaysOf(plan)"
                :locked-message="focusedPlanId === plan.id && !plan.abilities.update ? lockedMessageFor(plan) : null"
                :saving="saving || opening"
                @edit="openEdit(plan)"
                @remove="openDeleteDialog(plan)"
              />
            </div>
          </div>

          <div
            v-if="completedPlans.length > 0"
            :class="activePlans.length > 0 || returnedPlans.length > 0 ? 'border-t border-line' : ''"
          >
            <button
              type="button"
              class="flex w-full items-center justify-between gap-2 px-4 py-3 text-left"
              :aria-expanded="completedOpen"
              aria-controls="delivery-plan-completed"
              @click="completedOpen = !completedOpen"
            >
              <span class="text-overline">Selesai · {{ completedPlans.length }}</span>
              <Lucide
                icon="ChevronDown"
                class="h-4 w-4 transition-transform"
                :class="completedOpen ? 'rotate-180' : ''"
              />
            </button>

            <div v-show="completedOpen" id="delivery-plan-completed" class="divide-y divide-line">
              <DeliveryPlanRow
                v-for="plan in completedPlans"
                :key="plan.id"
                :row-id="rowDomId(plan.id)"
                :plan="plan"
                :focused="focusedPlanId === plan.id"
                :late-days="lateDaysOf(plan)"
                :locked-message="focusedPlanId === plan.id && !plan.abilities.update ? lockedMessageFor(plan) : null"
                :saving="saving || opening"
                @edit="openEdit(plan)"
                @remove="openDeleteDialog(plan)"
              />
            </div>
          </div>
        </template>

        <button
          v-if="canCreate"
          type="button"
          class="flex w-full items-center justify-center gap-1.5 border-t border-line px-4 py-3 text-body-strong !text-primary-text transition hover:bg-subtle disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-transparent"
          :disabled="saving || opening || !hasRemainingVolume"
          :title="hasRemainingVolume ? 'Tambah Delivery Plan' : 'Semua volume sudah direncanakan'"
          @click="openCreate"
        >
          <Lucide icon="Plus" class="h-4 w-4" />
          Delivery Plan baru
          <span v-if="!hasRemainingVolume" class="text-caption">(volume sudah habis)</span>
        </button>
      </template>
    </CardSection>

    <DeliveryPlanFormModal
      :open="formModal.isOpen.value"
      :plan="selectedPlan"
      :form="form"
      :rows="formRows"
      :lcr-options="lcrOptions"
      :lcr-load-failed="lcrLoadFailed"
      :editable="editable"
      :locked-message="lockedMessage"
      :error="formModal.error.value"
      :errors="formErrors"
      :min-date="minDate"
      :total-volume="totalVolume"
      :dirty="isDirty"
      :saving="saving"
      @close="requestClose"
      @submit="submit"
      @update:field="updateField"
      @update:lcr="updateLcr"
      @update:volume="updateVolume"
    />

    <DeleteRecordDialog
      :open="deleteDialog.isOpen.value"
      :title="`Hapus Delivery Plan ${deleteTarget?.number ?? ''}`"
      description="Delivery Plan beserta itemnya akan dihapus."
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
      confirm-text="Buang"
      @close="settleDiscard(false)"
      @confirm="settleDiscard(true)"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { toCents, toDateKey, todayDateKey } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type {
  ApiResponse,
  DeliveryLcrOption,
  DeliveryPlanForm,
  DeliveryPlanFormErrors,
  DeliveryPlanFormRow,
  DeliveryPlanPayload,
  PoCustomerDeliveryPlan,
  PoCustomerDeliveryPlanning,
  PoCustomerStatusKey,
} from "@/types";

import DeliveryPlanFormModal from "./DeliveryPlanFormModal.vue";
import DeliveryPlanRow from "./DeliveryPlanRow.vue";
import { planLateDays } from "../progress";

const props = defineProps<{ poCustomerId: number; poCustomerStatusKey: PoCustomerStatusKey }>();

const emit = defineEmits<{ (e: "changed"): void; (e: "loaded", plans: PoCustomerDeliveryPlan[]): void }>();

const { success, error: notifyError } = useNotification();

const OVER_TOLERANCE = 0.005;

const planning = ref<PoCustomerDeliveryPlanning | null>(null);
const fetchedLcr = ref<DeliveryLcrOption[]>([]);
const lcrLoaded = ref(false);
const lcrLoadFailed = ref(false);
const opening = ref(false);
const completedOpen = ref(false);
const loading = ref(true);
const loadError = ref("");
const initialLoadDone = ref(false);
const focusedPlanId = ref<number | null>(null);
const baseline = ref("");
const serverErrors = ref<DeliveryPlanFormErrors>(emptyErrors());
const rowErrors = ref<Record<number, string>>({});
const sentItemKeys = ref<number[]>([]);
const saving = ref(false);
const deleteTargetId = ref<number | null>(null);

const form = reactive<DeliveryPlanForm>({ plannedDate: "", lcrId: null, notes: "", volumes: {} });

const formModal = { isOpen: ref(false), planId: ref<number | null>(null), error: ref("") };

const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };

const discardDialog = { isOpen: ref(false), resolve: ref<((accepted: boolean) => void) | null>(null) };

const sortedPlans = computed<PoCustomerDeliveryPlan[]>(() =>
  [...(planning.value?.delivery_plans ?? [])].sort(
    (a, b) => toDateKey(a.planned_date).localeCompare(toDateKey(b.planned_date)) || a.id - b.id,
  ),
);

const activePlans = computed(() => {
  const active = sortedPlans.value.filter((plan) => plan.status !== "completed" && plan.status !== "returned");
  const late = active.filter((plan) => lateDaysOf(plan) !== null);
  const onTime = active.filter((plan) => lateDaysOf(plan) === null);

  return [...late, ...onTime];
});

const completedPlans = computed(() => sortedPlans.value.filter((plan) => plan.status === "completed"));

const returnedPlans = computed(() => sortedPlans.value.filter((plan) => plan.status === "returned"));

const sectionTitle = computed(() =>
  planning.value ? `Delivery Plan · ${sortedPlans.value.length - returnedPlans.value.length}` : "Delivery Plan",
);

const lcrOptions = computed<DeliveryLcrOption[]>(() =>
  planning.value ? mergeLcrOptions(fetchedLcr.value, planning.value) : [...fetchedLcr.value],
);

const isCreating = computed(() => formModal.isOpen.value && formModal.planId.value === null);

const selectedPlan = computed<PoCustomerDeliveryPlan | null>(() =>
  formModal.isOpen.value ? (sortedPlans.value.find((plan) => plan.id === formModal.planId.value) ?? null) : null,
);

const deleteTarget = computed(
  () => planning.value?.delivery_plans.find((plan) => plan.id === deleteTargetId.value) ?? null,
);

const canCreate = computed(() => planning.value?.abilities.create === true);

const editable = computed(() => (isCreating.value ? canCreate.value : selectedPlan.value?.abilities.update === true));

const lockedMessage = computed<string | null>(() =>
  formModal.isOpen.value && !editable.value ? lockedMessageFor(selectedPlan.value) : null,
);

const minDate = computed<string | null>(() => (selectedPlan.value ? null : todayDateKey()));

const mustBeFutureDate = computed(() => {
  const plan = selectedPlan.value;
  if (!plan) return true;

  return toDateKey(form.plannedDate) !== toDateKey(plan.planned_date);
});

const totalVolume = computed(() => {
  const cents = (planning.value?.items ?? []).reduce((sum, item) => sum + toCents(form.volumes[item.id] ?? 0), 0);

  return cents / 100;
});

const isDirty = computed(() => formModal.isOpen.value && editable.value && serializeForm() !== baseline.value);

const formErrors = computed<DeliveryPlanFormErrors>(() => ({
  planned_date: serverErrors.value.planned_date || firstMessage(v$.value.plannedDate.$errors),
  customer_lcr_id: serverErrors.value.customer_lcr_id || firstMessage(v$.value.lcrId.$errors),
  notes: serverErrors.value.notes,
  items: serverErrors.value.items || firstMessage(v$.value.volumes.$errors),
}));

const formRows = computed<DeliveryPlanFormRow[]>(() =>
  (planning.value?.items ?? []).map((item) => {
    const available = item.delivery_progress.remaining_to_plan + savedVolumeOf(item.id);
    const volume = form.volumes[item.id] ?? 0;

    return {
      poCustomerItemId: item.id,
      name: item.product?.name ?? "-",
      caption: [item.product?.size, item.source_branch?.name].filter(Boolean).join(" · ") || null,
      available,
      volume,
      error: rowErrors.value[item.id] ?? "",
    };
  }),
);

const hasRemainingVolume = computed(() =>
  (planning.value?.items ?? []).some((item) => item.delivery_progress.remaining_to_plan > OVER_TOLERANCE),
);

const readOnlyMessage = computed<string | null>(() => {
  const data = planning.value;
  if (!data || data.abilities.create || data.delivery_plans.length > 0) return null;
  if (props.poCustomerStatusKey === "closed") return "PO Customer sudah ditutup.";
  if (data.items.every((item) => item.delivery_progress.remaining_to_plan <= 0))
    return "Semua volume sudah direncanakan.";

  return "Anda tidak dapat menambah Delivery Plan untuk PO Customer ini.";
});

const rules = computed(() => ({
  plannedDate: {
    required: helpers.withMessage("Tanggal kirim wajib diisi.", (value: string) => value !== ""),
    notPast: helpers.withMessage(
      "Tanggal kirim minimal hari ini.",
      (value: string) => value === "" || !mustBeFutureDate.value || toDateKey(value) >= todayDateKey(),
    ),
  },
  lcrId: {
    required: helpers.withMessage("Lokasi pengiriman wajib dipilih.", (value: number | null) => value !== null),
  },
  volumes: {
    hasVolume: helpers.withMessage("Isi volume minimal satu produk.", (value: Record<number, number>) =>
      Object.values(value).some((volume) => volume > 0),
    ),
  },
}));

const v$ = useVuelidate(rules, form);

onMounted(() => {
  window.addEventListener("beforeunload", handleBeforeUnload);
  void load();
});

onBeforeUnmount(() => {
  window.removeEventListener("beforeunload", handleBeforeUnload);
});

async function load(): Promise<void> {
  if (planning.value === null) loading.value = true;
  loadError.value = "";

  let data: PoCustomerDeliveryPlanning;
  try {
    const response = await axios.get<ApiResponse<PoCustomerDeliveryPlanning>>(
      `/api/po-customers/${props.poCustomerId}/delivery-plans`,
    );
    data = response.data.data;
  } catch (e) {
    loadError.value = actionErrorMessage(e, "Gagal memuat Delivery Plan.");
    loading.value = false;
    return;
  }

  planning.value = data;
  loading.value = false;
  emit("loaded", data.delivery_plans);

  if (formModal.isOpen.value && formModal.planId.value !== null && selectedPlan.value === null) closeModal();

  if (!initialLoadDone.value) {
    initialLoadDone.value = true;
    focusPlanFromHistory();
  }
}

async function ensureLcrOptions(): Promise<void> {
  if (lcrLoaded.value) return;

  try {
    const response = await axios.get<ApiResponse<DeliveryLcrOption[]>>(
      `/api/po-customers/${props.poCustomerId}/delivery-lcr-options`,
    );
    fetchedLcr.value = response.data.data ?? [];
    lcrLoaded.value = true;
    lcrLoadFailed.value = false;
  } catch {
    lcrLoadFailed.value = true;
  }
}

function mergeLcrOptions(fetched: DeliveryLcrOption[], data: PoCustomerDeliveryPlanning): DeliveryLcrOption[] {
  const merged = [...fetched];
  data.delivery_plans.forEach((plan) => {
    const lcr = plan.lcr;
    if (lcr && !merged.some((option) => option.id === lcr.id)) {
      merged.push({
        id: lcr.id,
        site_name: lcr.site_name,
        address: lcr.address,
        supports_vessel_delivery: lcr.supports_vessel_delivery,
      });
    }
  });

  return merged.sort((a, b) => (a.site_name ?? "").localeCompare(b.site_name ?? ""));
}

function focusPlanFromHistory(): void {
  const stateId = window.history.state?.deliveryPlanId;
  if (stateId === undefined) return;

  window.history.replaceState({ ...window.history.state, deliveryPlanId: undefined }, "");
  if (!sortedPlans.value.some((plan) => plan.id === Number(stateId))) return;

  focusedPlanId.value = Number(stateId);
  if (completedPlans.value.some((plan) => plan.id === focusedPlanId.value)) completedOpen.value = true;
  void scrollToRow(focusedPlanId.value);
}

function resetForm(): void {
  const plan = selectedPlan.value;

  form.plannedDate = plan ? toDateKey(plan.planned_date) : "";
  form.lcrId = plan ? (plan.lcr?.id ?? null) : lcrOptions.value.length === 1 ? lcrOptions.value[0].id : null;
  form.notes = plan?.notes ?? "";
  form.volumes = {};
  plan?.items.forEach((item) => {
    form.volumes[item.po_customer_item_id] = item.volume;
  });

  baseline.value = serializeForm();
  serverErrors.value = emptyErrors();
  rowErrors.value = {};
  v$.value.$reset();
}

async function openCreate(): Promise<void> {
  if (opening.value || !canCreate.value) return;

  formModal.planId.value = null;
  await openModal();
}

async function openEdit(plan: PoCustomerDeliveryPlan): Promise<void> {
  if (opening.value || !plan.abilities.update) return;

  formModal.planId.value = plan.id;
  await openModal();
}

async function openModal(): Promise<void> {
  opening.value = true;
  try {
    await ensureLcrOptions();
  } finally {
    opening.value = false;
  }

  formModal.error.value = "";
  formModal.isOpen.value = true;
  resetForm();

  await nextTick();
  document.querySelector<HTMLInputElement>('[data-dp-form] [data-field="planned_date"] input')?.focus();
}

async function focusFirstError(): Promise<void> {
  await nextTick();

  const target = document.querySelector<HTMLElement>('[data-dp-form] [data-error="true"]');
  if (!target) return;

  const input = target.querySelector<HTMLElement>("input, textarea, select");
  if (input) input.focus();
  else target.scrollIntoView({ behavior: "smooth", block: "nearest" });
}

async function scrollToRow(id: number): Promise<void> {
  await nextTick();
  document.getElementById(rowDomId(id))?.scrollIntoView({ behavior: scrollBehaviorFor(), block: "nearest" });
}

async function scrollToSection(): Promise<void> {
  await nextTick();

  const section = document.getElementById("delivery-plan");
  if (!section) return;

  section.scrollIntoView({ behavior: scrollBehaviorFor(), block: "start" });

  const heading = section.querySelector<HTMLElement>("h2");
  if (!heading) return;

  heading.setAttribute("tabindex", "-1");
  heading.focus({ preventScroll: true });
}

function confirmDiscard(): Promise<boolean> {
  if (!isDirty.value) return Promise.resolve(true);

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

  if (accepted) closeModal();
  resolve?.(accepted);
}

function closeModal(): void {
  formModal.isOpen.value = false;
  formModal.planId.value = null;
  formModal.error.value = "";
  resetForm();
}

async function requestClose(): Promise<void> {
  if (!(await confirmDiscard())) return;

  closeModal();
}

function updateField(payload: { field: "plannedDate" | "notes"; value: string }): void {
  form[payload.field] = payload.value;
  serverErrors.value[payload.field === "plannedDate" ? "planned_date" : "notes"] = "";
}

function updateLcr(value: number | null): void {
  form.lcrId = value;
  serverErrors.value.customer_lcr_id = "";
}

function updateVolume(payload: { poCustomerItemId: number; value: number }): void {
  form.volumes[payload.poCustomerItemId] = payload.value;
  delete rowErrors.value[payload.poCustomerItemId];
  serverErrors.value.items = "";
}

function buildPayload(): DeliveryPlanPayload {
  const items = (planning.value?.items ?? [])
    .filter((item) => (form.volumes[item.id] ?? 0) > 0)
    .map((item) => ({ po_customer_item_id: item.id, volume: (form.volumes[item.id] ?? 0).toFixed(2) }));

  sentItemKeys.value = items.map((item) => item.po_customer_item_id);

  return {
    customer_lcr_id: form.lcrId as number,
    planned_date: toDateKey(form.plannedDate),
    notes: form.notes.trim() || null,
    items,
  };
}

async function submit(): Promise<void> {
  if (saving.value) return;

  serverErrors.value = emptyErrors();
  rowErrors.value = {};
  formModal.error.value = "";

  if (!(await v$.value.$validate())) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    void focusFirstError();
    return;
  }

  const wasCreating = isCreating.value;
  const plan = selectedPlan.value;

  saving.value = true;
  try {
    const payload = buildPayload();

    if (wasCreating) {
      const { data } = await axios.post<ApiResponse<{ id: number; number: string }>>(
        `/api/po-customers/${props.poCustomerId}/delivery-plans`,
        payload,
      );
      success("Berhasil", `Delivery Plan ${data.data.number} dibuat.`);
    } else if (plan) {
      await axios.put(`/api/delivery-plans/${plan.id}`, payload);
      success("Berhasil", "Delivery Plan disimpan.");
    }

    closeModal();
    await load();
    emit("changed");
  } catch (e: any) {
    const status = e.response?.status;
    const message = e.response?.data?.message;

    if (status === 422 && e.response?.data?.errors) {
      applyServerErrors(e.response.data.errors);
      notifyError("Gagal", "Harap periksa isian Anda.");
      void focusFirstError();
    } else if (status === 422) {
      formModal.error.value = message ?? "Gagal menyimpan Delivery Plan.";
      await load();
    } else if (status === 409) {
      formModal.error.value = message ?? "Data sudah berubah.";
      await load();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menyimpan Delivery Plan."));
    }
  } finally {
    saving.value = false;
  }
}

function applyServerErrors(errors: Record<string, string[]>): void {
  const mapped = emptyErrors();
  const rows: Record<number, string> = {};

  Object.entries(errors).forEach(([key, messages]) => {
    const message = messages[0] ?? "";

    if (key === "planned_date" || key === "customer_lcr_id" || key === "notes" || key === "items") {
      mapped[key] = message;
      return;
    }

    const rowMatch = key.match(/^items\.(\d+)\.(volume|po_customer_item_id)$/);
    const itemKey = rowMatch ? sentItemKeys.value[Number(rowMatch[1])] : undefined;
    if (itemKey !== undefined) {
      rows[itemKey] = message;
      return;
    }

    mapped.items = mapped.items || message;
  });

  serverErrors.value = mapped;
  rowErrors.value = rows;
}

function openDeleteDialog(plan: PoCustomerDeliveryPlan): void {
  deleteTargetId.value = plan.id;
  deleteDialog.isOpen.value = true;
}

async function submitDelete(): Promise<void> {
  const plan = deleteTarget.value;
  if (!plan) return;

  deleteDialog.isLoading.value = true;
  try {
    await axios.delete(`/api/delivery-plans/${plan.id}`);
    success("Berhasil", "Delivery Plan dihapus.");
    deleteDialog.isOpen.value = false;
    await load();
    emit("changed");
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", e.response?.data?.message ?? "Delivery Plan tidak bisa dihapus.");
      deleteDialog.isOpen.value = false;
      await load();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menghapus Delivery Plan."));
    }
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
  if (!isDirty.value) return;

  event.preventDefault();
  event.returnValue = "";
}

function savedVolumeOf(poCustomerItemId: number): number {
  const item = selectedPlan.value?.items.find((candidate) => candidate.po_customer_item_id === poCustomerItemId);

  return item?.volume ?? 0;
}

function serializeForm(): string {
  const volumes = Object.entries(form.volumes)
    .filter(([, volume]) => volume > 0)
    .map(([id, volume]) => [Number(id), toCents(volume)])
    .sort((a, b) => a[0] - b[0]);

  return JSON.stringify({ date: form.plannedDate, lcr: form.lcrId, notes: form.notes.trim(), volumes });
}

function lockedMessageFor(plan: PoCustomerDeliveryPlan | null): string {
  if (props.poCustomerStatusKey === "closed") return "PO Customer sudah ditutup.";

  if ((plan?.volume_returns.length ?? 0) > 0) {
    return "Delivery Plan sudah pernah mengembalikan volume ke PO Customer dan tidak bisa diubah. Buat Delivery Plan baru untuk kebutuhan tambahan.";
  }

  if ((plan?.trip_split.trips_count ?? 0) > 0) {
    return "Delivery Plan sudah dibagi menjadi Delivery Order oleh Logistik. Minta Logistik menghapus pembagian Delivery Order bila perlu diubah.";
  }

  return "Delivery Plan ini sudah diproses Logistik dan tidak bisa diubah.";
}

function rowDomId(id: number): string {
  return `dp-row-${id}`;
}

function firstMessage(errors: { $message: unknown }[]): string {
  return errors.length > 0 ? String(errors[0].$message) : "";
}

function emptyErrors(): DeliveryPlanFormErrors {
  return { planned_date: "", customer_lcr_id: "", notes: "", items: "" };
}

function scrollBehaviorFor(): ScrollBehavior {
  return window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth";
}

function lateDaysOf(plan: PoCustomerDeliveryPlan): number | null {
  return planLateDays(plan);
}

defineExpose({ openCreate, scrollToSection, focusedPlanId });
</script>
