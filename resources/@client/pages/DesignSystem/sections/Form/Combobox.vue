<script setup lang="ts">
import { ref } from "vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const selectedCustomer = ref<number | null>(1);
const selectedArea = ref<string | null>(null);
const selectedProducts = ref<string[]>(["split-12", "abu-batu"]);
const errorCustomer = ref<number | null>(null);

const customerOptions: SelectOption[] = [
  { value: 1, label: "PT Semen Nusantara", description: "Jakarta Selatan · Customer Aktif" },
  { value: 2, label: "CV Karya Beton Mandiri", description: "Bekasi · Termin 30 Hari" },
  { value: 3, label: "PT Wijaya Infrastruktur", description: "Tangerang · Proyek Tol" },
  { value: 4, label: "PT Jaya Konstruksi Pratama", description: "Bogor · Prioritas" },
  { value: 5, label: "CV Mitra Bangun Persada", description: "Depok · Nonaktif", disabled: true },
];

const areaOptions: SelectOption[] = [
  { value: "jkt", label: "DKI Jakarta", icon: "MapPin" },
  { value: "bks", label: "Bekasi", icon: "MapPin" },
  { value: "tgr", label: "Tangerang", icon: "MapPin" },
  { value: "bgr", label: "Bogor", icon: "MapPin" },
  { value: "krw", label: "Karawang", icon: "MapPin" },
];

const productOptions: SelectOption[] = [
  { value: "split-12", label: "Batu Split 1/2", description: "Ukuran 10–20 mm" },
  { value: "split-23", label: "Batu Split 2/3", description: "Ukuran 20–30 mm" },
  { value: "abu-batu", label: "Abu Batu", description: "Ukuran 0–5 mm" },
  { value: "base-course", label: "Base Course A", description: "Lapis pondasi jalan" },
  { value: "screening", label: "Screening", description: "Ukuran 5–10 mm" },
];

const propRows = [
  { name: "modelValue", type: "string | number | (string | number)[] | null", description: "Nilai terpilih (wajib)" },
  { name: "options", type: "SelectOption[]", description: "{ value, label, description?, disabled?, icon? } (wajib)" },
  { name: "label", type: "string", default: '""' },
  { name: "placeholder", type: "string", default: '"Cari atau pilih…"' },
  { name: "multiple", type: "boolean", default: "false", description: "Pilihan ganda dengan chip & backspace" },
  { name: "clearable", type: "boolean", default: "true" },
  { name: "remote", type: "boolean", default: "false", description: "Nonaktifkan filter lokal untuk pencarian API" },
  { name: "immediate", type: "boolean", default: "true", description: "Langsung buka daftar saat input fokus" },
  { name: "size", type: '"sm" | "md" | "lg"', default: '"md"' },
  { name: "loading", type: "boolean", default: "false" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "required", type: "boolean", default: "false" },
  { name: "error", type: "string", default: '""' },
];

const slotRows = [{ name: "option", description: "Kustomisasi baris opsi; menerima { option, active, selected }" }];

const emitRows = [
  { name: "update:modelValue", description: "Nilai pilihan berubah" },
  { name: "search", description: "Teks pencarian berubah (berguna saat remote=true)" },
];
</script>

<template>
  <ShowcaseSection id="form-combobox" title="Combobox" source="components/SystemDesign/Form/Combobox.vue" :usage="0">
    <div class="grid gap-4 md:grid-cols-2">
      <Combobox
        v-model="selectedCustomer"
        :options="customerOptions"
        label="Customer (searchable + subteks)"
        required
      />

      <Combobox
        v-model="selectedArea"
        :options="areaOptions"
        label="Area Tujuan (dengan ikon)"
        placeholder="Cari kota atau kabupaten…"
      />

      <Combobox
        v-model="selectedProducts"
        :options="productOptions"
        label="Produk (multi-select chips)"
        placeholder="Tambah produk…"
        multiple
      />

      <Combobox
        v-model="errorCustomer"
        :options="customerOptions"
        label="Dengan galat"
        error="Customer wajib dipilih."
      />
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
