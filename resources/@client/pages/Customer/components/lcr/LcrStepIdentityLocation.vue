<template>
  <div class="space-y-5">
    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Nama Lokasi
          <RequiredAsterisk />
        </FormLabel>
      </label>

      <div class="sm:col-span-9">
        <FormInput
          v-model="form.site_name"
          placeholder="cth. Gudang Site Cikarang"
          :class="siteNameError ? 'input-error' : ''"
          @blur="emit('touch-site-name')"
        />
        <small v-if="siteNameError" class="input-error-text">{{ siteNameError }}</small>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Alamat Site
          <RequiredAsterisk />
        </FormLabel>
      </label>
      <div class="sm:col-span-9">
        <div class="grid grid-cols-1 gap-1 sm:grid-cols-2">
          <FormTextarea
            v-model="form.address_line"
            class="sm:col-span-2"
            rows="2"
            placeholder="cth: Jl. Pegangsaan Timur No. 17"
          />
          <Combobox
            :model-value="form.province_id"
            :options="region.provinceOptions.value"
            placeholder="Cari Provinsi"
            :disabled="readonly"
            :loading="region.loadingProvinces.value"
            @update:model-value="(val) => (form.province_id = String(val ?? ''))"
          />
          <Combobox
            :model-value="form.regency_id"
            :options="region.regencyOptions.value"
            :placeholder="form.province_id ? 'Cari Kabupaten/Kota' : '-- Pilih Provinsi dulu --'"
            :disabled="readonly || !form.province_id"
            :loading="region.loadingRegencies.value"
            @update:model-value="(val) => (form.regency_id = String(val ?? ''))"
          />
          <Combobox
            :model-value="form.district_id"
            :options="region.districtOptions.value"
            :placeholder="form.regency_id ? 'Cari Kecamatan' : '-- Pilih Kabupaten/Kota dulu --'"
            :disabled="readonly || !form.regency_id"
            :loading="region.loadingDistricts.value"
            @update:model-value="(val) => (form.district_id = String(val ?? ''))"
          />
          <Combobox
            :model-value="form.village_id"
            :options="region.villageOptions.value"
            :placeholder="form.district_id ? 'Cari Kelurahan/Desa' : '-- Pilih Kecamatan dulu --'"
            :disabled="readonly || !form.district_id"
            :loading="region.loadingVillages.value"
            @update:model-value="(val) => (form.village_id = String(val ?? ''))"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Link Google Maps
          <RequiredAsterisk />
        </FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormInput
          v-model="form.google_maps_link"
          placeholder="https://maps.google.com/..."
          :disabled="resolvingMapsLink"
          @blur="emit('maps-link-blur')"
        />
        <small v-if="resolvingMapsLink" class="mt-1 block text-caption text-ink-tertiary">
          Mencari koordinat dari link...
        </small>
        <div v-if="mapPreviewUrl" class="mt-3 h-64 overflow-hidden rounded-lg border border-line">
          <iframe :src="mapPreviewUrl" class="h-full w-full" loading="lazy" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Wilayah OA
          <RequiredAsterisk />
        </FormLabel>
      </label>
      <div class="sm:col-span-9">
        <Combobox
          :model-value="form.id_wil_oa"
          :options="wilayahOaOptions"
          placeholder="Pilih Wilayah"
          :disabled="readonly"
          @update:model-value="(val) => (form.id_wil_oa = String(val ?? ''))"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Tanggal Survey
          <RequiredAsterisk />
        </FormLabel>
      </label>
      <div class="sm:col-span-9">
        <DateField v-model="form.survey_date" />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Nama Surveyor
          <RequiredAsterisk />
        </FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormInput v-model="form.surveyor_names" placeholder="cth. Budi Santoso" />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>
          Penanggung Jawab (PIC)
          <RequiredAsterisk />
        </FormLabel>
      </label>
      <div class="grid grid-cols-1 gap-4 sm:col-span-9 sm:grid-cols-2">
        <FormInput v-model="form.contact.full_name" placeholder="cth. Ahmad Fauzi (Nama)" />
        <FormInput v-model="form.contact.position" placeholder="cth. Kepala Gudang (Posisi)" />
        <FormInput v-model="form.contact.mobile" placeholder="cth. 0812-3456-7890 (No. HP)" />
        <FormInput v-model="form.contact.email" type="email" placeholder="cth. nama@perusahaan.com (Email)" />
        <small v-if="!readonly" class="text-caption text-ink-tertiary sm:col-span-2">Nama PIC wajib diisi.</small>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import type { useRegionCascade } from "@/composables/useRegionCascade";

import type { LcrFormState } from "../../composables/useLcrWizard";

defineProps<{
  form: LcrFormState;
  readonly: boolean;
  siteNameError: string;
  region: ReturnType<typeof useRegionCascade>;
  wilayahOaOptions: SelectOption[];
  mapPreviewUrl: string;
  resolvingMapsLink: boolean;
}>();

const emit = defineEmits<{ (e: "touch-site-name"): void; (e: "maps-link-blur"): void }>();
</script>
