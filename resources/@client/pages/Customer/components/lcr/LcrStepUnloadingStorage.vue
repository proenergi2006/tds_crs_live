<template>
  <div class="space-y-6">
    <div class="space-y-5">
      <div class="text-overline">Layout &amp; Unloading Truk</div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Metode Unloading</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormInput v-model="form.unloading_method" placeholder="cth. Manual, Forklift, Excavator" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Maks Truk per Hari</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <NumberField v-model="form.max_trucks_per_day" :decimals="0" placeholder="cth. 20" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Catatan Unloading</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormTextarea
            v-model="form.unloading_notes"
            rows="2"
            placeholder="cth. Proses unloading memakan waktu 2-3 jam per truk"
          />
        </div>
      </div>
    </div>

    <div class="space-y-5">
      <div class="text-overline">Penyimpanan</div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Tipe Penyimpanan</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <div class="rounded-lg border border-line p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
              <FormCheck v-for="opt in LCR_STORAGE_TYPE_OPTIONS" :key="opt.value">
                <FormCheck.Input
                  :id="'storage-type-' + opt.value"
                  v-model="form.storage_type"
                  type="radio"
                  :value="opt.value"
                />
                <FormCheck.Label :htmlFor="'storage-type-' + opt.value">{{ opt.label }}</FormCheck.Label>
              </FormCheck>
              <FormCheck>
                <FormCheck.Input id="storage-type-other" v-model="form.storage_type" type="radio" value="other" />
                <FormCheck.Label htmlFor="storage-type-other">Lainnya</FormCheck.Label>
              </FormCheck>
            </div>
            <FormInput
              v-if="form.storage_type === 'other'"
              v-model="form.storage_type_other"
              placeholder="Sebutkan"
              class="mt-3"
            />
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Kapasitas Penyimpanan</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormInput v-model="form.storage_capacity" placeholder="cth. 50 Ton" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Catatan Penyimpanan</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormTextarea
            v-model="form.storage_notes"
            rows="2"
            placeholder="cth. Gudang tertutup, terlindung dari hujan"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { FormCheck, FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";

import { LCR_STORAGE_TYPE_OPTIONS, type LcrFormState } from "../../composables/useLcrWizard";

defineProps<{ form: LcrFormState }>();
</script>
