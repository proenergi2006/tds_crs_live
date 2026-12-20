<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required } from "@vuelidate/validators";

import { FormLabel, FormSwitch, FormTextarea } from "@/components/Base/Form";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";
import { formatCurrency, formatNumber } from "@/utils/format";

import type { EnumOption, FormMode, TransporterRef } from "../types";
import type { TransportAreaRef, TransportTariff, TransportType, VolumeRef } from "./types";

const TRANSPORT_TYPE_OPTIONS: EnumOption<TransportType>[] = [
  { value: "VESSEL", label: "Kapal" },
  { value: "TRUCK", label: "Truk" },
];

const transportTariffApi = createResourceApi("/transport-tariffs");
const transporterApi = createResourceApi("/transporters");
const transportAreaApi = createResourceApi("/transport-areas");
const volumeApi = createResourceApi("/volumes");
const { success, error } = useNotification();

const props = withDefaults(defineProps<{ open: boolean; mode: FormMode; item?: TransportTariff | null }>(), {
  item: null,
});

const emit = defineEmits<{ (e: "close"): void; (e: "success", data: TransportTariff, mode: FormMode): void }>();

const loading = ref(false);
const formError = ref<string | null>(null);

const options = {
  transporters: ref<TransporterRef[]>([]),
  transportAreas: ref<TransportAreaRef[]>([]),
  volumes: ref<VolumeRef[]>([]),
};

const form = reactive({
  transporter_id: "" as number | "",
  transport_type: "" as TransportType | "",
  transport_area_id: "" as number | "",
  volume_id: "" as number | "",
  rate: 0,
  margin: 0 as number | null,
  note: "",
  is_active: true,
});

const serverErrors = reactive({
  transporter_id: "",
  transport_type: "",
  transport_area_id: "",
  volume_id: "",
  rate: "",
  margin: "",
  note: "",
  is_active: "",
});

const rules = {
  transporter_id: { required: helpers.withMessage("Transporter wajib dipilih", required) },
  transport_type: { required: helpers.withMessage("Jenis Angkutan wajib dipilih", required) },
  transport_area_id: { required: helpers.withMessage("Area Angkut wajib dipilih", required) },
  volume_id: { required: helpers.withMessage("Volume wajib dipilih", required) },
  rate: { required: helpers.withMessage("COGS transport wajib diisi", required) },
};

const v$ = useVuelidate(rules, form);

const sellingPrice = computed<number | null>(() =>
  form.margin === null ? null : Number(form.rate) + Number(form.margin),
);

const transporterOptions = computed<SelectOption[]>(() =>
  options.transporters.value.map((t) => ({ value: t.id, label: t.company_name })),
);

const transportAreaOptions = computed<SelectOption[]>(() =>
  options.transportAreas.value.map((w) => ({ value: w.id, label: w.name })),
);

const volumeOptions = computed<SelectOption[]>(() =>
  options.volumes.value.map((v) => ({ value: v.id, label: formatNumber(v.volume) })),
);

watch(
  () => [props.open, props.mode, props.item],
  () => {
    if (props.open) resetForm();
  },
  { immediate: true },
);

onMounted(() => {
  fetchOptions();
});

async function fetchOptions() {
  try {
    const [t, w, v] = await Promise.all([
      transporterApi.getAll({ as_list: true }),
      transportAreaApi.getAll({ as_list: true }),
      volumeApi.getAll({ as_list: true }),
    ]);

    options.transporters.value = t.data.data;
    options.transportAreas.value = w.data.data;
    options.volumes.value = v.data.data;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data pendukung");
  }
}

function resetForm() {
  resetErrors();

  if (props.mode === "edit" && props.item) {
    const item = props.item;
    form.transporter_id = item.transporter?.id ?? "";
    form.transport_type = item.transport_type?.value ?? "";
    form.transport_area_id = item.transport_area?.id ?? "";
    form.volume_id = item.volume?.id ?? "";
    form.rate = Number(item.rate);
    form.margin = item.margin !== null ? Number(item.margin) : null;
    form.note = item.note ?? "";
    form.is_active = item.is_active;
    return;
  }

  form.transporter_id = "";
  form.transport_type = "";
  form.transport_area_id = "";
  form.volume_id = "";
  form.rate = 0;
  form.margin = 0;
  form.note = "";
  form.is_active = true;
}

function resetErrors() {
  formError.value = null;
  v$.value.$reset();
  Object.keys(serverErrors).forEach((key) => {
    serverErrors[key as keyof typeof serverErrors] = "";
  });
}

function getFieldError(field: keyof typeof serverErrors) {
  return serverErrors[field] || (v$.value as any)[field]?.$errors[0]?.$message?.toString() || "";
}

function buildPayload() {
  return {
    transporter_id: form.transporter_id,
    transport_area_id: form.transport_area_id,
    volume_id: form.volume_id,
    transport_type: form.transport_type,
    rate: Number(form.rate),
    margin: form.margin === null ? null : Number(form.margin),
    note: form.note.trim() === "" ? null : form.note.trim(),
    is_active: form.is_active,
  };
}

function handleSubmitError(e: any) {
  const errors = e.response?.data?.errors;

  if (e.response?.status === 422 && errors) {
    Object.entries(errors).forEach(([key, value]: [string, any]) => {
      if (key in serverErrors) {
        serverErrors[key as keyof typeof serverErrors] = value?.[0] || "";
      }
    });
    formError.value = e.response.data.message;
    return;
  }

  const message = e.response?.data?.message ?? "Terjadi kesalahan";
  formError.value = message;
  error("Gagal", message);
}

async function submitForm() {
  resetErrors();

  const isValid = await v$.value.$validate();
  if (!isValid) {
    error("Gagal", "Periksa kembali data yang Anda masukkan");
    return;
  }

  loading.value = true;

  try {
    const payload = buildPayload();
    const { data } =
      props.mode === "create"
        ? await transportTariffApi.store(payload)
        : await transportTariffApi.update(props.item!.id, payload);

    success(
      "Berhasil",
      props.mode === "create" ? "Tarif angkut berhasil ditambahkan" : "Tarif angkut berhasil diperbarui",
    );
    emit("success", data.data, props.mode);
  } catch (e: any) {
    handleSubmitError(e);
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <FormModal
    :open="open"
    :title="mode === 'create' ? 'Tambah Tarif Angkut' : 'Ubah Tarif Angkut'"
    :loading="loading"
    :error="formError"
    :submit-text="mode === 'create' ? 'Tambah' : 'Simpan'"
    :submit-icon="mode === 'create' ? 'PlusCircle' : 'Save'"
    @close="$emit('close')"
    @submit="submitForm"
  >
    <div class="space-y-4">
      <Combobox
        :model-value="form.transporter_id"
        :options="transporterOptions"
        label="Transporter"
        required
        placeholder="Pilih transporter"
        :clearable="false"
        :error="getFieldError('transporter_id')"
        @update:model-value="(val) => (form.transporter_id = val == null || val === '' ? '' : Number(val))"
      />

      <Listbox
        :model-value="form.transport_type"
        :options="TRANSPORT_TYPE_OPTIONS"
        label="Jenis Angkutan"
        required
        placeholder="Pilih jenis angkutan"
        :error="getFieldError('transport_type')"
        @update:model-value="(val) => (form.transport_type = (val as TransportType | null) ?? '')"
      />

      <Combobox
        :model-value="form.transport_area_id"
        :options="transportAreaOptions"
        label="Area Angkut"
        required
        placeholder="Pilih area angkut"
        :clearable="false"
        :error="getFieldError('transport_area_id')"
        @update:model-value="(val) => (form.transport_area_id = val == null || val === '' ? '' : Number(val))"
      />

      <Combobox
        :model-value="form.volume_id"
        :options="volumeOptions"
        label="Volume"
        required
        placeholder="Pilih volume"
        :clearable="false"
        :error="getFieldError('volume_id')"
        @update:model-value="(val) => (form.volume_id = val == null || val === '' ? '' : Number(val))"
      />

      <NumberField
        format="currency"
        id="tariff-rate"
        v-model="form.rate"
        label="COGS Transport/m³"
        required
        :error="getFieldError('rate')"
      />

      <NumberField
        format="currency"
        id="tariff-margin"
        :model-value="form.margin"
        label="Margin/m³"
        placeholder="Belum diisi"
        :error="getFieldError('margin')"
        @update:model-value="(v) => (form.margin = v)"
      />

      <div>
        <FormLabel>Harga Jual/m³</FormLabel>
        <div class="mt-1 text-body-strong">{{ sellingPrice === null ? "-" : formatCurrency(sellingPrice) }}</div>
      </div>

      <div>
        <FormLabel htmlFor="tariff-note">Catatan</FormLabel>
        <FormTextarea id="tariff-note" v-model="form.note" rows="3" placeholder="Catatan" />
      </div>

      <div>
        <FormLabel>Status</FormLabel>
        <div class="flex items-center gap-3 mt-2">
          <FormSwitch>
            <FormSwitch.Input v-model="form.is_active" type="checkbox" />
          </FormSwitch>
          <span class="text-body">{{ form.is_active ? "Aktif" : "Nonaktif" }}</span>
        </div>
        <small v-if="getFieldError('is_active')" class="text-caption !text-danger-text">{{
          getFieldError("is_active")
        }}</small>
      </div>
    </div>
  </FormModal>
</template>
