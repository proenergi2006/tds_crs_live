<template>
  <FormPage :guard-unsaved="false" surface="plain" size="full" :title="pageTitle" :description="pageDescription" :loading="saving"
    :error="formError" :show-footer="false" @submit="submit">
    <template #action>
      <Button type="button" variant="white" class="inline-flex items-center gap-2 max-lg:min-h-11" @click="goBack">
        <Lucide icon="ArrowLeft" class="w-4 h-4" />
        Kembali
      </Button>
    </template>

    <div v-if="loading" class="space-y-4 animate-pulse" aria-busy="true">
      <div class="bg-muted rounded-lg h-24"></div>
      <div class="bg-muted rounded-lg h-40"></div>
      <div class="bg-muted rounded-lg h-48"></div>
    </div>

    <div v-else-if="loadError" class="space-y-3">
      <Alert variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>{{ loadError }}</span>
      </Alert>

      <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2" @click="load">
        <Lucide icon="RefreshCw" class="w-4 h-4" />
        Coba lagi
      </Button>
    </div>

    <CardSection v-else-if="noEligibleDeliveryOrders" title="Tidak ada Delivery Order yang bisa dipilih">
      <p class="text-body">Semua Delivery Order pada Delivery Plan ini belum layak atau sudah masuk PO Transporter lain.
      </p>
    </CardSection>

    <div v-else-if="options" class="items-start gap-4 grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)]">
      <aside class="lg:top-4 lg:sticky space-y-4 min-w-0" aria-label="Ringkasan PO Transporter">
        <InfoGrid v-if="planSummary" :items="planInfoItems" direction="vertical" />
        <div v-else class="bg-surface shadow-sm px-5 py-3 border border-line rounded-xl text-body-strong">Delivery
          Plan
          #{{ planId }}</div>

        <div class="hidden lg:block space-y-3 bg-surface shadow-sm px-5 py-4 border border-line rounded-xl">
          <ul class="space-y-0.5">
            <li v-for="req in requirements" :key="req.key" class="flex items-center gap-1.5 text-caption">
              <Lucide :icon="req.done ? 'CheckCircle2' : 'Circle'" class="w-3.5 h-3.5 shrink-0"
                :class="req.done ? 'text-success' : 'text-ink-disabled'" />
              {{ req.label }}
            </li>
          </ul>

          <Button type="submit" variant="primary" class="inline-flex justify-center items-center gap-2 w-full"
            :disabled="saving || !canSubmit">
            <Lucide v-if="saving" icon="Loader2" class="w-4 h-4 animate-spin" />
            <Lucide v-else icon="Save" class="w-4 h-4" />
            {{ isEdit ? "Simpan perubahan" : "Simpan draft" }}
          </Button>
        </div>
      </aside>

      <div class="min-w-0">
        <CardSection title="Delivery Order" flush>
          <PoTransporterDeliveryOrderPicker :delivery-orders="options.trips" :selected-ids="form.tripIds"
            :product-label-of="productLabelOf" :quotation-by-item="quotationByItem" :rate-by-item="rateByItem"
            :delivery-order-errors="deliveryOrderErrors"
            :error="validationError('tripIds') || fieldErrors.trip_ids || ''" :selected-volume="selectedVolume"
            @toggle="toggleDeliveryOrder" @toggle-all="toggleAllDeliveryOrders" />

          <PoTransporterCarrierPicker :transport-type="form.transportType" :transporter-id="form.transporterId"
            :rate-mode="form.rateMode" :tariff-id="form.tariffId" :manual-rate="manualRate" :manual-mixed="manualMixed"
            :franco="rateVariant === 'franco'" :franco-missing="francoMissingNames" :candidates="candidates"
            :tariffs="filteredTariffs" :quotation-legs="quotationLegs"
            :area-label="options.transport_area?.label ?? null" :area-name="options.transport_area?.name ?? null"
            :unusable-messages="unusableMessages" :transport-type-error="fieldErrors.transport_type ?? ''"
            :transporter-error="validationError('transporterId') || fieldErrors.transporter_id || ''"
            :tariff-error="validationError('tariffId') || fieldErrors.transport_tariff_id || ''"
            :manual-rate-error="manualRateError" :other-error="unplacedTariffErrors" :selected-volume="selectedVolume"
            :estimate="estimate" :uniform-rate="uniformRate" :quotation-missing="quotationMissing"
            @update:transport-type="setTransportType" @select-transporter="setTransporter" @select-tariff="setTariff"
            @select-manual="selectManualRate" @update:manual-rate="setManualRate" />
        </CardSection>
      </div>
    </div>

    <LogisticsStickyActionBar
      v-if="isCompactViewport && options && !noEligibleDeliveryOrders"
      aria-label="Ringkasan dan simpan PO Transporter"
    >
      <div class="flex items-center justify-between gap-3">
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-1.5 text-body-strong">
            <Lucide
              :icon="completedRequirementsCount === requirements.length ? 'CheckCircle2' : 'Circle'"
              class="h-4 w-4 shrink-0"
              :class="completedRequirementsCount === requirements.length ? 'text-success' : 'text-ink-disabled'"
            />
            <span>{{ completedRequirementsCount }}/{{ requirements.length }} syarat siap</span>
          </div>
          <div class="truncate text-caption">
            <template v-if="estimate !== null">
              {{ form.tripIds.length }} DO ({{ formatVolume(selectedVolume) }}) · {{ formatCurrency(estimate) }}
            </template>
            <template v-else-if="nextMissingRequirement">
              Berikutnya: {{ nextMissingRequirement }}
            </template>
            <template v-else>
              {{ form.tripIds.length }} DO ({{ formatVolume(selectedVolume) }})
            </template>
          </div>
        </div>

        <Button
          type="submit"
          variant="primary"
          class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 px-4"
          :disabled="saving || !canSubmit"
        >
          <Lucide v-if="saving" icon="Loader2" class="h-4 w-4 animate-spin" />
          <Lucide v-else icon="Save" class="h-4 w-4" />
          {{ isEdit ? "Simpan perubahan" : "Simpan draft" }}
        </Button>
      </div>
    </LogisticsStickyActionBar>

    <ConfirmDialog :open="discardDialog.isOpen.value" variant="warning" icon="AlertTriangle"
      icon-class="bg-warning/10 text-warning" title="Buang perubahan?"
      description="Perubahan yang belum disimpan akan hilang." confirm-text="Buang" @close="settleDiscard(false)"
      @confirm="settleDiscard(true)" />
  </FormPage>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, toRefs, watch } from "vue";
import { onBeforeRouteLeave, onBeforeRouteUpdate, useRoute, useRouter } from "vue-router";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import LogisticsStickyActionBar from "@/components/Logistics/LogisticsStickyActionBar.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import FormPage from "@/components/SystemDesign/Form/FormPage.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import InfoGrid from "@/components/SystemDesign/Page/InfoGrid.vue";
import { useViewport } from "@/composables/useViewport";
import { formatCurrency, formatDate, formatVolume } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import type {
  ApiResponse,
  DeliveryPlanStatus,
  DeliverySchedule,
  PoTransporterDetail,
  PoTransporterFormInput,
  PoTransporterOptions,
  PoTransporterRateVariant,
  TransportTypeCode,
} from "@/types";
import PoTransporterCarrierPicker, { type CarrierCandidate } from "./components/PoTransporterCarrierPicker.vue";
import PoTransporterDeliveryOrderPicker from "./components/PoTransporterDeliveryOrderPicker.vue";
import { buildPoTransporterPayload } from "./payload";
import { previewPoTransporter } from "./pricing";
import {
  baselineFor,
  pickDefaultLeg,
  supportsTransportType,
  tariffsFor,
  unusableMessagesFor,
  usableLegFor,
  type PriceRange,
} from "./quotationBaseline";
import { toTransportTypeCode } from "./transportType";

interface PlanSummary {
  number: string;
  status: DeliveryPlanStatus | null;
  statusLabel: string | null;
  customer: string | null;
  customerPo: string | null;
  plannedDate: string | null;
  origin: string | null;
  destination: { siteName: string | null; address: string | null } | null;
}

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const { isPhone, isTabletPortrait } = useViewport();

const isCompactViewport = computed(() => isPhone.value || isTabletPortrait.value);

const KNOWN_ERROR_KEY =
  /^(transporter_id|transport_type|transport_tariff_id|manual_rates(\.\d+\.(rate|delivery_plan_item_id))?|trip_ids(\.\d+)?)$/;

const isEdit = computed<boolean>(() => route.name === "po-transporters.edit");
const routeId = computed<number>(() => Number(route.params.id));

const form = reactive<PoTransporterFormInput>({
  transporterId: 0,
  transportType: "TRUCK",
  rateMode: "tariff",
  tariffId: null,
  tripIds: [],
});

const options = ref<PoTransporterOptions | null>(null);
const po = ref<PoTransporterDetail | null>(null);
const planSummary = ref<PlanSummary | null>(null);
const loading = ref(true);
const loadError = ref("");
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref<Record<string, string>>({});
const manualTouched = ref(false);
const manualRate = ref<number | null>(null);
const manualMixed = ref(false);
const initialSnapshot = ref("");
let loadToken = 0;
let submitToken = 0;

const discardDialog = {
  isOpen: ref(false),
  resolve: ref<((accepted: boolean) => void) | null>(null),
};

const planId = computed<number>(() => (isEdit.value ? (po.value?.delivery_plan.id ?? 0) : routeId.value));


const pageTitle = computed<string>(() => (isEdit.value ? "Edit PO Transporter" : "Tambah PO Transporter"));

const pageDescription = computed<string>(() =>
  isEdit.value
    ? "Perbarui angkutan dan Delivery Order. Penerbitan dilakukan dari halaman detail."
    : "Pilih Delivery Order dan transportir. Armada dan personel dilengkapi setelah PO tersimpan.",
);

const availableTransporters = computed(() => {
  const savedId = isEdit.value ? (po.value?.transporter.id ?? 0) : 0;

  return (options.value?.transporters ?? []).filter(
    (transporter) => transporter.id === savedId || supportsTransportType(transporter.transport_capability, form.transportType),
  );
});

const filteredTariffs = computed(() => tariffsFor(options.value?.tariffs ?? [], form.transporterId, form.transportType));

const quotationLegs = computed(() => options.value?.quotation_legs ?? []);

const matchingLeg = computed(() => usableLegFor(quotationLegs.value, form.transporterId, form.transportType));

const rateVariant = computed<PoTransporterRateVariant>(() => (options.value?.basis === "franco" ? "franco" : form.rateMode));

const unusableMessages = computed<string[]>(() => unusableMessagesFor(quotationLegs.value, form.transportType));

const candidates = computed<CarrierCandidate[]>(() =>
  availableTransporters.value.map((transporter) => {
    const rates = tariffsFor(options.value?.tariffs ?? [], transporter.id, form.transportType).map((tariff) => tariff.rate);

    return {
      id: transporter.id,
      name: transporter.company_name,
      tariffCount: rates.length,
      minRate: rates.length > 0 ? Math.min(...rates) : null,
      matchesQuotation: usableLegFor(quotationLegs.value, transporter.id, form.transportType) !== null,
    };
  }),
);

const selectedDeliveryOrders = computed(() => (options.value?.trips ?? []).filter((deliveryOrder) => form.tripIds.includes(deliveryOrder.id)));

const selectedItemIds = computed<number[]>(() => [...new Set(selectedDeliveryOrders.value.map((deliveryOrder) => deliveryOrder.delivery_plan_item_id))]);

const allItemIds = computed<number[]>(() => [...new Set((options.value?.trips ?? []).map((deliveryOrder) => deliveryOrder.delivery_plan_item_id))]);

const productLabels = computed<Record<number, string>>(() =>
  Object.fromEntries(
    (options.value?.items ?? []).map((item) => [
      item.delivery_plan_item_id,
      item.product ? [item.product.name, item.product.size].filter(Boolean).join(" ") : `Item #${item.delivery_plan_item_id}`,
    ]),
  ),
);

const hasEligibleDeliveryOrders = computed<boolean>(() => (options.value?.trips ?? []).some((deliveryOrder) => deliveryOrder.eligible));

const noEligibleDeliveryOrders = computed<boolean>(() => options.value !== null && !isEdit.value && !hasEligibleDeliveryOrders.value);

const francoCogs = computed<Record<number, number | null>>(() =>
  Object.fromEntries((options.value?.items ?? []).map((item) => [item.delivery_plan_item_id, item.transport_cogs])),
);

const francoMissingNames = computed<string[]>(() =>
  rateVariant.value === "franco"
    ? selectedItemIds.value.filter((itemId) => francoCogs.value[itemId] == null).map((itemId) => productLabelOf(itemId))
    : [],
);

const derivedManualRates = computed<Record<number, number | null>>(() => manualRatesFor(selectedItemIds.value));

const manualValid = computed<boolean>(
  () =>
    rateVariant.value !== "manual" ||
    selectedItemIds.value.every((itemId) => {
      const rate = derivedManualRates.value[itemId];

      return typeof rate === "number" && rate > 0;
    }),
);

const unplacedTariffErrors = computed<string>(() =>
  Object.entries(fieldErrors.value)
    .filter(
      ([key]) =>
        (key === "transport_tariff_id" && rateVariant.value !== "tariff") ||
        (key.startsWith("manual_rates") && rateVariant.value !== "manual"),
    )
    .map(([, message]) => message)
    .join(" "),
);

const manualRateError = computed<string>(() => {
  const serverKey = Object.keys(fieldErrors.value).find((key) => key.startsWith("manual_rates"));

  if (serverKey) return fieldErrors.value[serverKey] ?? "";

  const valid = typeof manualRate.value === "number" && manualRate.value > 0;

  return manualTouched.value && form.rateMode === "manual" && !valid ? "Tarif harus lebih dari 0." : "";
});

const deliveryOrderErrors = computed<Record<number, string>>(() =>
  Object.fromEntries(
    form.tripIds
      .map((deliveryOrderId, index) => [deliveryOrderId, fieldErrors.value[`trip_ids.${index}`] ?? ""] as const)
      .filter(([, message]) => message !== ""),
  ),
);

const preview = computed(() =>
  previewPoTransporter({
    variant: rateVariant.value,
    deliveryOrders: selectedDeliveryOrders.value.map((deliveryOrder) => ({ itemId: deliveryOrder.delivery_plan_item_id, volume: deliveryOrder.planned_volume })),
    tariffRate: filteredTariffs.value.find((tariff) => tariff.id === form.tariffId)?.rate ?? null,
    manualRates: derivedManualRates.value,
    francoCogs: francoCogs.value,
    ppnPercent: 0,
  }),
);

const rateByItem = computed<Record<number, number | null>>(() => {
  const result = previewPoTransporter({
    variant: rateVariant.value,
    deliveryOrders: allItemIds.value.map((itemId) => ({ itemId, volume: 0 })),
    tariffRate: filteredTariffs.value.find((tariff) => tariff.id === form.tariffId)?.rate ?? null,
    manualRates: manualRatesFor(allItemIds.value),
    francoCogs: francoCogs.value,
    ppnPercent: 0,
  });

  return Object.fromEntries(result.lines.map((line) => [line.itemId, line.rate]));
});

const quotationByItem = computed<Record<number, PriceRange | null>>(() =>
  Object.fromEntries(
    allItemIds.value.map((itemId) => [
      itemId,
      options.value ? baselineFor(options.value, form.transportType, [itemId]) : null,
    ]),
  ),
);

const quotationMissing = computed<boolean>(
  () =>
    options.value !== null &&
    baselineFor(options.value, form.transportType, selectedItemIds.value) === null &&
    (rateVariant.value !== "franco" || selectedItemIds.value.length > 0),
);

const selectedVolume = computed<number>(() => preview.value.lines.reduce((sum, line) => sum + line.volume, 0));

const estimate = computed<number | null>(() => (preview.value.complete ? preview.value.subtotal : null));

const planInfoItems = computed(() => [
  { key: "customer", label: "Customer / PO Customer", value: planSummary.value?.customer, caption: planSummary.value?.customerPo, captionMono: true },
  { key: "number", label: "Delivery Plan", value: planSummary.value?.number, mono: true },
  { key: "plannedDate", label: "Tanggal kirim", value: planSummary.value?.plannedDate ? formatDate(planSummary.value.plannedDate) : null, nowrap: true },
  { key: "origin", label: "Asal (Loading Site)", value: planSummary.value?.origin },
  { key: "destination", label: "Tujuan (Unloading Site)", value: planSummary.value?.destination?.siteName, caption: planSummary.value?.destination?.address },
]);

const uniformRate = computed<number | null>(() => {
  const rates = new Set(preview.value.lines.map((line) => line.rate));
  const [rate] = [...rates];

  return rates.size === 1 && typeof rate === "number" ? rate : null;
});

const requirements = computed(() => [
  { key: "trips", label: "Delivery Order dipilih", done: form.tripIds.length > 0 },
  { key: "transporter", label: "Transportir dipilih", done: form.transporterId > 0 },
  { key: "rate", label: "Tarif lengkap", done: estimate.value !== null },
]);

const completedRequirementsCount = computed(() => requirements.value.filter((req) => req.done).length);

const nextMissingRequirement = computed(() => requirements.value.find((req) => !req.done)?.label ?? "");

const isDirty = computed<boolean>(() => initialSnapshot.value !== "" && takeSnapshot() !== initialSnapshot.value);

const canSubmit = computed<boolean>(
  () =>
    !loading.value &&
    !saving.value &&
    options.value !== null &&
    !noEligibleDeliveryOrders.value &&
    francoMissingNames.value.length === 0,
);

const rules = {
  transporterId: {
    selected: helpers.withMessage("Transportir wajib dipilih.", (value: number) => value > 0),
  },
  tripIds: {
    minOne: helpers.withMessage("Pilih minimal satu Delivery Order.", (value: number[]) => value.length >= 1),
  },
  tariffId: {
    selected: helpers.withMessage(
      "Pilih salah satu tarif.",
      (value: number | null) => rateVariant.value !== "tariff" || value !== null || form.transporterId <= 0,
    ),
  },
};

const v$ = useVuelidate(rules, toRefs(form));

onMounted(() => {
  window.addEventListener("beforeunload", handleBeforeUnload);
  void load();
});

onBeforeUnmount(() => {
  loadToken++;
  window.removeEventListener("beforeunload", handleBeforeUnload);
});

watch(
  () => route.fullPath,
  (next, previous) => {
    if (next === previous) return;
    if (route.name !== "po-transporters.create" && route.name !== "po-transporters.edit") return;

    resetState();
    void load();
  },
);

onBeforeRouteLeave(async () => (isDirty.value ? await confirmDiscard() : true));

onBeforeRouteUpdate(async () => (isDirty.value ? await confirmDiscard() : true));

function resetState(): void {
  loadToken++;
  submitToken++;
  form.transporterId = 0;
  form.transportType = "TRUCK";
  form.rateMode = "tariff";
  form.tariffId = null;
  form.tripIds = [];
  options.value = null;
  po.value = null;
  planSummary.value = null;
  loading.value = true;
  loadError.value = "";
  saving.value = false;
  formError.value = "";
  fieldErrors.value = {};
  manualTouched.value = false;
  manualRate.value = null;
  manualMixed.value = false;
  initialSnapshot.value = "";
  discardDialog.isOpen.value = false;
  discardDialog.resolve.value = null;
  v$.value.$reset();
}

function takeSnapshot(): string {
  return JSON.stringify([form, manualRate.value]);
}

function manualRatesFor(itemIds: number[]): Record<number, number | null> {
  return rateVariant.value === "manual" && manualRate.value !== null
    ? Object.fromEntries(itemIds.map((itemId) => [itemId, manualRate.value]))
    : {};
}

function originOf(schedule: DeliverySchedule | null): string | null {
  const names = new Set<string>();

  for (const row of schedule?.rows ?? []) {
    const name = row.stock_allocation?.supplier?.name;

    if (name) names.add(name);
  }

  return names.size > 0 ? [...names].join(", ") : null;
}

function destinationOf(
  lcr: { site_name: string | null; address: string | null } | null,
): PlanSummary["destination"] {
  return lcr ? { siteName: lcr.site_name, address: lcr.address } : null;
}

async function load(): Promise<void> {
  const token = ++loadToken;
  loading.value = true;
  loadError.value = "";

  if (!Number.isInteger(routeId.value) || routeId.value <= 0) {
    loading.value = false;
    redirectToErrorPage(router, 404);

    return;
  }

  try {
    if (isEdit.value) {
      const detail = await fetchDetail(routeId.value);
      if (token !== loadToken) return;

      if (!detail.abilities.update) {
        notifyError("Gagal", "PO Transporter ini tidak dapat diubah.");
        void router.replace({ name: "po-transporters.show", params: { id: detail.id } });

        return;
      }

      const [loadedOptions, schedule] = await Promise.all([
        fetchOptions(detail.delivery_plan.id, detail.id),
        fetchSchedule(detail.delivery_plan.id),
      ]);
      if (token !== loadToken) return;

      po.value = detail;
      options.value = loadedOptions;
      planSummary.value = {
        number: detail.delivery_plan.number,
        status: schedule?.header.status ?? null,
        statusLabel: schedule?.header.status_label ?? null,
        customer: detail.delivery_plan.customer?.company_name ?? null,
        customerPo: detail.delivery_plan.po_customer.customer_po_number,
        plannedDate: detail.delivery_plan.planned_date,
        origin: originOf(schedule),
        destination: schedule
          ? destinationOf(schedule.header.lcr)
          : destinationOf(detail.delivery_plan.lcr),
      };
      applyDetailToForm(detail);
    } else {
      const [loadedOptions, schedule] = await Promise.all([fetchOptions(routeId.value, null), fetchSchedule(routeId.value)]);
      if (token !== loadToken) return;

      options.value = loadedOptions;
      planSummary.value = schedule
        ? {
          number: schedule.header.number,
          status: schedule.header.status,
          statusLabel: schedule.header.status_label,
          customer: schedule.header.customer?.company_name ?? null,
          customerPo: schedule.header.po_customer.customer_po_number,
          plannedDate: schedule.header.planned_date,
          origin: originOf(schedule),
          destination: destinationOf(schedule.header.lcr),
        }
        : null;
      preselectDeliveryOrders(loadedOptions);
      applyQuotationDefault(loadedOptions);
    }

    initialSnapshot.value = takeSnapshot();
  } catch (e: any) {
    if (token !== loadToken) return;
    if (redirectToErrorPage(router, e.response?.status)) return;

    loadError.value = actionErrorMessage(e, "Gagal memuat data PO Transporter.");
  } finally {
    if (token === loadToken) loading.value = false;
  }
}

async function fetchOptions(targetPlanId: number, poTransporterId: number | null): Promise<PoTransporterOptions> {
  const { data } = await axios.get<ApiResponse<PoTransporterOptions>>(
    `/api/delivery-plans/${targetPlanId}/po-transporter-options`,
    { params: poTransporterId === null ? {} : { po_transporter_id: poTransporterId } },
  );

  return data.data;
}

async function fetchDetail(targetPoId: number): Promise<PoTransporterDetail> {
  const { data } = await axios.get<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${targetPoId}`);

  return data.data;
}

async function fetchSchedule(targetPlanId: number): Promise<DeliverySchedule | null> {
  try {
    const { data } = await axios.get<ApiResponse<DeliverySchedule>>(`/api/delivery-plans/${targetPlanId}/schedule`);

    return data.data;
  } catch {
    return null;
  }
}

async function loadOptions(): Promise<void> {
  const token = ++loadToken;
  const wasDirty = isDirty.value;
  let loadedOptions: PoTransporterOptions;
  let refreshedDetail: PoTransporterDetail | null = null;

  try {
    const [fetchedOptions, fetchedDetail] = await Promise.all([
      fetchOptions(planId.value, isEdit.value ? routeId.value : null),
      isEdit.value ? fetchDetail(routeId.value) : Promise.resolve(null),
    ]);

    loadedOptions = fetchedOptions;
    refreshedDetail = fetchedDetail;
  } catch (e: any) {
    if (token !== loadToken) return;

    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat ulang pilihan Delivery Order dan tarif."));

    return;
  }

  if (token !== loadToken) return;

  if (refreshedDetail) {
    if (!refreshedDetail.abilities.update) {
      notifyError("Gagal", "PO Transporter ini tidak dapat diubah.");
      initialSnapshot.value = takeSnapshot();
      void router.replace({ name: "po-transporters.show", params: { id: refreshedDetail.id } });

      return;
    }

    po.value = refreshedDetail;
  }

  options.value = loadedOptions;

  const eligibleIds = new Set(loadedOptions.trips.filter((deliveryOrder) => deliveryOrder.eligible).map((deliveryOrder) => deliveryOrder.id));
  form.tripIds = form.tripIds.filter((id) => eligibleIds.has(id));

  if (form.transporterId > 0 && !availableTransporters.value.some((transporter) => transporter.id === form.transporterId)) {
    form.transporterId = 0;
    applyTariffDefaults();
  } else if (rateVariant.value === "tariff" && !filteredTariffs.value.some((tariff) => tariff.id === form.tariffId)) {
    applyTariffDefaults();
  }

  if (!wasDirty) initialSnapshot.value = takeSnapshot();
}

function preselectDeliveryOrders(loaded: PoTransporterOptions): void {
  form.tripIds = loaded.trips.filter((deliveryOrder) => deliveryOrder.eligible).map((deliveryOrder) => deliveryOrder.id);
}

function applyQuotationDefault(loaded: PoTransporterOptions): void {
  const leg = pickDefaultLeg(loaded.quotation_legs, loaded.transporters);

  if (leg) {
    form.transportType = leg.transport_type;
    form.transporterId = leg.transporter_id ?? 0;
  }

  applyTariffDefaults();
}

function applyDetailToForm(detail: PoTransporterDetail): void {
  form.transporterId = detail.transporter.id;
  form.transportType = detail.transport_type ? toTransportTypeCode(detail.transport_type) : "TRUCK";
  form.tripIds = detail.lines.flatMap((line) => line.trips.map((deliveryOrder) => deliveryOrder.id));
  form.tariffId = detail.lines.find((line) => line.transport_tariff)?.transport_tariff?.id ?? null;
  form.rateMode = "tariff";

  if (options.value?.basis === "franco") return;

  const savedRates = detail.lines.filter((line) => !line.transport_tariff).map((line) => line.rate);

  if (savedRates.length > 0) {
    form.rateMode = "manual";
    manualRate.value = savedRates[0] ?? null;
    manualMixed.value = new Set(savedRates).size > 1;
  }
}

function applyTariffDefaults(): void {
  form.tariffId = null;
  form.rateMode = "tariff";
  manualRate.value = null;
  manualMixed.value = false;
  manualTouched.value = false;
  fieldErrors.value = {};

  if (!options.value || form.transporterId <= 0) return;

  const tariffs = filteredTariffs.value;

  if (tariffs.length === 0) {
    if (options.value.basis !== "franco") form.rateMode = "manual";

    return;
  }

  const legTariff = tariffs.find((tariff) => tariff.id === matchingLeg.value?.transport_tariff_id);

  form.tariffId = legTariff?.id ?? (tariffs.length === 1 ? (tariffs[0]?.id ?? null) : null);
}

function setTransporter(id: number): void {
  if (id === form.transporterId) return;

  form.transporterId = id;
  applyTariffDefaults();
}

function setTransportType(value: TransportTypeCode): void {
  form.transportType = value;

  if (!availableTransporters.value.some((transporter) => transporter.id === form.transporterId)) {
    const referenceLeg = quotationLegs.value.find(
      (leg) => leg.usable && leg.transport_type === value && availableTransporters.value.some((transporter) => transporter.id === leg.transporter_id),
    );

    form.transporterId = referenceLeg?.transporter_id ?? 0;
  }

  applyTariffDefaults();
}

function setTariff(id: number): void {
  form.tariffId = id;
  form.rateMode = "tariff";
}

function selectManualRate(): void {
  form.rateMode = "manual";
  manualRate.value = filteredTariffs.value.find((tariff) => tariff.id === form.tariffId)?.rate ?? null;
  manualMixed.value = false;
}

function setManualRate(value: number | null): void {
  manualRate.value = value !== null && value > 0 ? value : null;
  manualMixed.value = false;
}

function toggleDeliveryOrder(deliveryOrderId: number): void {
  form.tripIds = form.tripIds.includes(deliveryOrderId) ? form.tripIds.filter((id) => id !== deliveryOrderId) : [...form.tripIds, deliveryOrderId];
}

function toggleAllDeliveryOrders(checked: boolean): void {
  form.tripIds = checked ? (options.value?.trips ?? []).filter((deliveryOrder) => deliveryOrder.eligible).map((deliveryOrder) => deliveryOrder.id) : [];
}

async function submit(): Promise<void> {
  if (saving.value) return;

  const token = ++submitToken;

  formError.value = "";
  fieldErrors.value = {};
  manualTouched.value = true;

  const valid = await v$.value.$validate();

  if (token !== submitToken) return;

  if (!valid || !manualValid.value) {
    notifyError("Gagal", "Harap periksa isian Anda.");

    return;
  }

  if (francoMissingNames.value.length > 0) {
    notifyError("Gagal", "COGS transport franco belum tersedia di penawaran.");

    return;
  }

  saving.value = true;

  try {
    const payload = buildPoTransporterPayload(form, rateVariant.value, selectedItemIds.value, derivedManualRates.value);
    const { data } = isEdit.value
      ? await axios.put<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${routeId.value}`, payload)
      : await axios.post<ApiResponse<PoTransporterDetail>>(`/api/delivery-plans/${planId.value}/po-transporters`, payload);

    const saved = data.data;

    initialSnapshot.value = takeSnapshot();
    success("Berhasil", data.message || "PO Transporter berhasil disimpan.");
    await router.push({ name: "po-transporters.show", params: { id: saved.id } });
  } catch (e: any) {
    if (token !== submitToken) return;

    const status = e.response?.status;
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors;

    if (status === 422 && errors && Object.keys(errors).length > 0) {
      applyErrors(errors);
      notifyError("Gagal", actionErrorMessage(e, "Data PO Transporter tidak valid."));
    } else if (status === 422 || status === 409) {
      formError.value = actionErrorMessage(e, "PO Transporter tidak dapat disimpan.");
      await loadOptions();
    } else if (status === 403) {
      notifyError("Gagal", actionErrorMessage(e, "PO Transporter tidak dapat disimpan."));
      await loadOptions();
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Terjadi kesalahan saat menyimpan PO Transporter."));
    }
  } finally {
    if (token === submitToken) saving.value = false;
  }
}

function applyErrors(errors: Record<string, string[]>): void {
  fieldErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0] ?? ""]));

  formError.value = Object.entries(errors)
    .filter(([key]) => !KNOWN_ERROR_KEY.test(key))
    .flatMap(([, messages]) => messages)
    .join("\n");
}

function goBack(): void {
  if (window.history.state?.back) {
    router.back();

    return;
  }

  void router.push(isEdit.value ? { name: "po-transporters.show", params: { id: routeId.value } } : { name: "po-transporters.index" });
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
  if (!isDirty.value) return;

  event.preventDefault();
  event.returnValue = "";
}

function productLabelOf(itemId: number): string {
  return productLabels.value[itemId] ?? `Item #${itemId}`;
}

function validationError(field: keyof PoTransporterFormInput): string {
  const entry = (v$.value as Record<string, any>)[field];

  return entry?.$errors?.[0]?.$message?.toString() ?? "";
}
</script>
