<template>
  <FormModal
    :open="open"
    :title="row ? `Berangkatkan Delivery Order ${row.number}` : 'Berangkatkan Delivery Order'"
    :description="row?.product?.name ?? undefined"
    :loading="saving"
    :error="formError"
    :submit-disabled="optionsLoading"
    submit-text="Berangkatkan"
    submit-icon="Truck"
    @close="closeDialog"
    @submit="submit"
  >
    <div class="space-y-4">
      <div class="flex justify-between items-center gap-3 bg-subtle px-4 py-3 border border-line rounded-lg">
        <div>
          <div class="text-overline">Volume muat</div>
          <div class="num-lg">{{ plannedVolumeText }}</div>
        </div>

        <div class="text-caption text-right">
          <div>sesuai rencana Delivery Order</div>
          <div v-if="loadingLocation">dari {{ loadingLocation }}</div>
          <div v-if="poNumber" class="font-mono">{{ poNumber }}</div>
        </div>
      </div>

      <div v-if="optionsLoading" class="flex items-center gap-2 text-caption">
        <Lucide icon="Loader2" class="w-4 h-4 animate-spin" />
        Memuat daftar armada dan sopir
      </div>

      <div v-if="optionsFailed" class="space-y-3">
        <Alert variant="soft-warning" class="flex items-start gap-2">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>Daftar armada dan sopir tidak dapat dimuat. Data yang sudah tersimpan tetap dipakai.</span>
        </Alert>

        <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2" @click="loadOptions">
          <Lucide icon="RefreshCw" class="w-4 h-4" />
          Coba lagi
        </Button>
      </div>

      <template v-else>
        <Alert v-if="unavailableStoredWarning" variant="soft-warning" class="flex items-start gap-2">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>{{ unavailableStoredWarning }}</span>
        </Alert>

        <div v-if="transportType">
          <FormLabel> {{ unitLabel }} <span class="font-normal text-caption">(opsional)</span> </FormLabel>
          <Combobox
            :model-value="form.unitId"
            :options="unitSelectOptions"
            placeholder="Belum dipilih"
            clearable
            :disabled="optionsLoading"
            :error="fieldError('unit')"
            @update:model-value="setUnit"
          />
        </div>

        <div>
          <FormLabel> Sopir <span class="font-normal text-caption">(opsional)</span> </FormLabel>
          <Combobox
            :model-value="form.driverId"
            :options="personnelSelectOptions"
            placeholder="Belum dipilih"
            clearable
            :disabled="optionsLoading"
            :error="fieldError('driver')"
            @update:model-value="setDriver"
          />
        </div>
      </template>

      <div>
        <FormCheck>
          <FormCheck.Input id="delivery-order-dispatch-use-now" v-model="form.useNow" type="checkbox" />
          <FormCheck.Label htmlFor="delivery-order-dispatch-use-now">Berangkat sekarang</FormCheck.Label>
        </FormCheck>
        <small v-if="form.useNow && fieldError('dispatchedAt')" class="text-caption !text-danger-text">
          {{ fieldError("dispatchedAt") }}
        </small>
      </div>

      <div v-if="!form.useNow" class="gap-3 grid grid-cols-1 sm:grid-cols-2">
        <DateField
          v-model="form.date"
          label="Tanggal berangkat"
          :error="fieldError('dispatchedAt')"
          @update:model-value="serverErrors.dispatchedAt = undefined"
        />

        <div>
          <FormLabel for="delivery-order-dispatch-time">Jam</FormLabel>
          <TimeField
            id="delivery-order-dispatch-time"
            v-model="form.time"
            @update:model-value="serverErrors.dispatchedAt = undefined"
          />
        </div>
      </div>

      <div>
        <FormLabel for="delivery-order-dispatch-notes">Catatan</FormLabel>
        <FormTextarea
          id="delivery-order-dispatch-notes"
          v-model="form.notes"
          rows="2"
          placeholder="Opsional"
          :class="fieldError('notes') ? 'border-danger-border' : ''"
          @update:model-value="serverErrors.notes = undefined"
        />
        <small v-if="fieldError('notes')" class="text-caption !text-danger-text">{{ fieldError("notes") }}</small>
      </div>

      <div v-if="row" class="text-caption">
        Nomor <span class="font-mono">{{ row.number }}</span> sudah ada sejak Delivery Order dibuat dan tidak berubah
        saat berangkat.
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormCheck, FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Combobox, { type SelectOption, type SelectOptionValue } from "@/components/SystemDesign/Form/Combobox.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import TimeField from "@/components/SystemDesign/Form/TimeField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { actionErrorMessage } from "@/utils/http-error-route";
import { formatVolume } from "@/utils/format";
import type {
  DeliveryScheduleResponse,
  DeliveryScheduleRow,
  DeliveryTransportType,
  DispatchFormValues,
  LogisticMasterRow,
} from "@/types";

import { combineDateTime } from "../../PoTransporter/payload";
import { TRANSPORT_TYPE_LABEL } from "../../PoTransporter/transportType";
import { buildDispatchPayload, buildInitialDispatchForm } from "../delivery";

interface DispatchUnitOption {
  id: number;
  label: string;
}

interface DispatchPersonnelOption {
  id: number;
  label: string;
}

type DispatchFieldKey = "unit" | "driver" | "dispatchedAt" | "notes";

const props = defineProps<{ open: boolean; row: DeliveryScheduleRow | null }>();

const emit = defineEmits<{ (e: "close"): void; (e: "done"): void; (e: "stale"): void }>();

const { success, error: notifyError } = useNotification();

const NOTES_MAX_LENGTH = 1000;

const form = reactive<DispatchFormValues>(buildInitialDispatchForm(null, null));
const unitOptions = ref<DispatchUnitOption[]>([]);
const personnelOptions = ref<DispatchPersonnelOption[]>([]);
const optionsLoading = ref(false);
const optionsFailed = ref(false);
const saving = ref(false);
const formError = ref<string | null>(null);
const serverErrors = ref<Partial<Record<DispatchFieldKey, string>>>({});
const conflicted = ref(false);

let loadToken = 0;

const transportType = computed<DeliveryTransportType | null>(() => props.row?.transport.transport_type ?? null);
const transporterId = computed(() => props.row?.transport.transporter?.id ?? null);
const unitLabel = computed(() => (transportType.value ? TRANSPORT_TYPE_LABEL[transportType.value] : "Armada"));
const unitSelectOptions = computed<SelectOption[]>(() =>
  unitOptions.value.map((option) => ({ value: option.id, label: option.label })),
);
const personnelSelectOptions = computed<SelectOption[]>(() =>
  personnelOptions.value.map((option) => ({ value: option.id, label: option.label })),
);
const plannedVolumeText = computed(() => (props.row ? formatVolume(props.row.planned_volume) : ""));
const loadingLocation = computed(() => props.row?.stock_allocation?.supplier?.name ?? null);
const poNumber = computed(() => props.row?.transport.po_transporter?.number ?? null);

const unavailableStoredWarning = computed(() => {
  if (optionsLoading.value || optionsFailed.value) return "";

  const unit = props.row?.transport.unit;
  const driver = props.row?.transport.driver;
  const isUnitDropped =
    !!transportType.value && form.unitId === null && isUnavailable(storedUnitId(), unitOptions.value);
  const isDriverDropped = form.driverId === null && isUnavailable(storedDriverId(), personnelOptions.value);

  const names = [
    isUnitDropped ? `${unitLabel.value} ${unit?.label ?? ""}` : null,
    isDriverDropped ? `Sopir ${driver?.name ?? ""}` : null,
  ].filter(Boolean);

  return names.length > 0 ? `${names.join(" dan ")} tidak lagi tersedia dan akan dikosongkan.` : "";
});

const rules = {
  date: {
    required: helpers.withMessage("Tanggal berangkat wajib diisi.", (value: string) => form.useNow || value !== ""),
    notFuture: helpers.withMessage("Waktu berangkat tidak boleh di masa depan.", () => {
      if (form.useNow) return true;

      const at = combineDateTime(form.date, form.time);

      return at === null || new Date(at.replace(" ", "T")).getTime() <= Date.now();
    }),
  },
  time: { required: helpers.withMessage("Jam berangkat wajib diisi.", (value: string) => form.useNow || value !== "") },
  notes: {
    maxLength: helpers.withMessage(
      "Catatan maksimal 1.000 karakter.",
      (value: string) => value.length <= NOTES_MAX_LENGTH,
    ),
  },
};

const v$ = useVuelidate(rules, form);

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;

    resetForm();
    void loadOptions();
  },
);

function fieldError(field: DispatchFieldKey): string {
  if (serverErrors.value[field]) return serverErrors.value[field] as string;

  if (field === "unit" || field === "driver") return "";

  const errors = { dispatchedAt: [...v$.value.date.$errors, ...v$.value.time.$errors], notes: v$.value.notes.$errors }[
    field
  ];

  return errors[0]?.$message?.toString() ?? "";
}

function storedUnitId(): number | null {
  const unit = props.row?.transport.unit ?? null;

  return unit?.truck_id ?? unit?.vessel_id ?? null;
}

function storedDriverId(): number | null {
  return props.row?.transport.driver?.personnel_id ?? null;
}

function isUnavailable(id: number | null, options: { id: number }[]): boolean {
  return id !== null && !options.some((option) => option.id === id);
}

function selectableId(id: number | null, options: { id: number }[]): number | null {
  return isUnavailable(id, options) ? null : id;
}

function resetForm(): void {
  Object.assign(form, buildInitialDispatchForm(storedUnitId(), storedDriverId()));

  serverErrors.value = {};
  formError.value = null;
  conflicted.value = false;
  optionsFailed.value = false;
  v$.value.$reset();
}

function closeDialog(): void {
  if (saving.value) return;

  if (conflicted.value) emit("stale");

  emit("close");
}

async function fetchRows(path: string): Promise<LogisticMasterRow[]> {
  const { data } = await axios.get<{ data: LogisticMasterRow[] }>(path, { params: { as_list: true } });

  return data.data;
}

async function loadOptions(): Promise<void> {
  if (!props.row) return;

  const token = ++loadToken;
  const isTruck = transportType.value !== "vessel";
  const ownerId = transporterId.value;
  const isOwnActive = (row: LogisticMasterRow): boolean => row.transporter?.id === ownerId && row.is_active;

  optionsLoading.value = true;
  optionsFailed.value = false;

  try {
    const [unitRows, personnelRows] = await Promise.all([
      fetchRows(isTruck ? "/api/trucks" : "/api/vessels"),
      fetchRows("/api/personnels"),
    ]);

    if (token !== loadToken) return;

    unitOptions.value = unitRows
      .filter(isOwnActive)
      .map((row) => ({ id: row.id, label: (isTruck ? row.license_plate : row.name) ?? `#${row.id}` }));

    personnelOptions.value = personnelRows
      .filter(isOwnActive)
      .map((row) => ({ id: row.id, label: row.name ?? `#${row.id}` }));

    form.unitId = selectableId(storedUnitId(), unitOptions.value);
    form.driverId = selectableId(storedDriverId(), personnelOptions.value);
  } catch {
    if (token !== loadToken) return;

    form.unitId = storedUnitId();
    form.driverId = storedDriverId();
    optionsFailed.value = true;
  } finally {
    if (token === loadToken) optionsLoading.value = false;
  }
}

function setUnit(value: SelectOptionValue | SelectOptionValue[] | null): void {
  const single = Array.isArray(value) ? value[0] : value;
  form.unitId = single === null || single === undefined || single === "" ? null : Number(single);
  serverErrors.value.unit = undefined;
}

function setDriver(value: SelectOptionValue | SelectOptionValue[] | null): void {
  const single = Array.isArray(value) ? value[0] : value;
  form.driverId = single === null || single === undefined || single === "" ? null : Number(single);
  serverErrors.value.driver = undefined;
}

function applyServerErrors(errors: Record<string, string[]>): void {
  const first = (key: string): string | undefined => errors[key]?.[0];

  const mapped: Partial<Record<DispatchFieldKey, string>> = {
    unit: first("truck_id") ?? first("vessel_id"),
    driver: first("driver_personnel_id"),
    dispatchedAt: first("dispatched_at"),
    notes: first("notes"),
  };

  serverErrors.value = mapped;

  const selectKeys = optionsFailed.value ? [] : ["truck_id", "vessel_id", "driver_personnel_id"];
  const known = [...selectKeys, "dispatched_at", "notes"];
  const unmapped = Object.entries(errors)
    .filter(([key]) => !known.includes(key))
    .map(([, messages]) => messages[0])
    .filter(Boolean);

  formError.value = unmapped.length > 0 ? unmapped.join(" ") : "Harap periksa isian Anda.";
}

async function submit(): Promise<void> {
  if (saving.value || optionsLoading.value || !props.row) return;

  serverErrors.value = {};
  formError.value = null;
  conflicted.value = false;

  saving.value = true;

  if (!(await v$.value.$validate())) {
    saving.value = false;
    notifyError("Gagal", "Harap periksa isian Anda.");

    return;
  }

  try {
    const payload = buildDispatchPayload(form, transportType.value);
    const { data } = await axios.post<DeliveryScheduleResponse>(
      `/api/delivery-orders/${props.row.id}/dispatch`,
      payload,
    );

    success("Berhasil", data.message);
    emit("done");
    emit("close");
  } catch (e: unknown) {
    const status = axios.isAxiosError(e) ? e.response?.status : undefined;
    const errors = axios.isAxiosError(e) && status === 422 ? e.response?.data?.errors : null;

    if (errors) {
      applyServerErrors(errors);
      notifyError("Gagal", "Harap periksa isian Anda.");
    } else if (status === 422) {
      formError.value = actionErrorMessage(e, "Gagal memberangkatkan Delivery Order.");
      notifyError("Gagal", formError.value);
    } else if (status === 409) {
      formError.value = actionErrorMessage(e, "Delivery Order tidak bisa diberangkatkan.");
      conflicted.value = true;
    } else if (status === 403 || status === 404) {
      notifyError("Gagal", actionErrorMessage(e, "Delivery Order tidak bisa diberangkatkan."));
      emit("stale");
      emit("close");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal memberangkatkan Delivery Order."));
    }
  } finally {
    saving.value = false;
  }
}
</script>
