<script setup lang="ts">
import { ref } from "vue";
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const transportType = ref<string | null>("truck");
const statusFilter = ref<string | null>(null);
const selectedRoles = ref<string[]>(["marketing", "finance"]);
const errorValue = ref<string | null>(null);

const transportOptions: SelectOption[] = [
  { value: "truck", label: "Armada Truck", description: "Pengiriman darat via dump truck", icon: "Truck" },
  { value: "vessel", label: "Kapal / Tongkang", description: "Pengiriman laut muatan besar", icon: "Ship" },
  { value: "pickup", label: "Ambil Sendiri", description: "Customer mengambil di stockpile", icon: "Package" },
  { value: "train", label: "Kereta Logistik", description: "Belum tersedia", icon: "TrainFront", disabled: true },
];

const statusOptions: SelectOption[] = [
  { value: "draft", label: "Draft" },
  { value: "pending", label: "Menunggu Verifikasi" },
  { value: "approved", label: "Disetujui" },
  { value: "rejected", label: "Ditolak" },
];

const roleOptions: SelectOption[] = [
  { value: "marketing", label: "Marketing" },
  { value: "finance", label: "Finance" },
  { value: "logistik", label: "Logistik" },
  { value: "bm", label: "Branch Manager" },
];

const propRows = [
  { name: "modelValue", type: "string | number | (string | number)[] | null", description: "Nilai terpilih (wajib)" },
  { name: "options", type: "SelectOption[]", description: "{ value, label, description?, disabled?, icon? } (wajib)" },
  { name: "label", type: "string", default: '""' },
  { name: "placeholder", type: "string", default: '"Pilih…"' },
  { name: "multiple", type: "boolean", default: "false", description: "Pilihan ganda dengan chip" },
  { name: "clearable", type: "boolean", default: "false", description: "Tombol hapus pilihan" },
  { name: "size", type: '"sm" | "md" | "lg"', default: '"md"' },
  { name: "loading", type: "boolean", default: "false" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "required", type: "boolean", default: "false" },
  { name: "error", type: "string", default: '""' },
];

const slotRows = [{ name: "option", description: "Kustomisasi baris opsi; menerima { option, active, selected }" }];

const emitRows = [{ name: "update:modelValue", description: "Nilai pilihan berubah" }];
</script>

<template>
  <ShowcaseSection id="form-listbox" title="Listbox" source="components/SystemDesign/Form/Listbox.vue" :usage="0">
    <div class="grid gap-4 md:grid-cols-2">
      <Listbox v-model="transportType" :options="transportOptions" label="Jenis Angkutan (ikon & deskripsi)" required />

      <Listbox
        v-model="statusFilter"
        :options="statusOptions"
        label="Filter Status (clearable)"
        placeholder="Semua status"
        clearable
      />

      <Listbox
        v-model="selectedRoles"
        :options="roleOptions"
        label="Multi-select"
        placeholder="Pilih role…"
        multiple
        clearable
      />

      <Listbox
        v-model="errorValue"
        :options="statusOptions"
        label="Dengan galat & disabled"
        error="Status wajib dipilih."
      />
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
