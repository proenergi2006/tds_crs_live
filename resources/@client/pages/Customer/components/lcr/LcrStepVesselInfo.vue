<template>
  <div class="space-y-5">
    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Mendukung Pengiriman via Kapal?</FormLabel>
      </label>
      <div class="flex items-center gap-3 sm:col-span-9">
        <FormSwitch>
          <FormSwitch.Input v-model="form.supports_vessel_delivery" type="checkbox" />
        </FormSwitch>
        <span class="text-body">
          {{ form.supports_vessel_delivery ? "Ya, tampilkan field Vessel/Jetty" : "Tidak" }}
        </span>
      </div>
    </div>

    <div v-if="form.supports_vessel_delivery" class="space-y-5">
      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Jenis Kapal</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <div class="rounded-lg border border-line p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <FormCheck v-for="opt in LCR_VESSEL_TYPE_OPTIONS" :key="opt.value">
                <FormCheck.Input
                  :id="'vessel-type-' + opt.value"
                  v-model="form.vessel_type"
                  type="radio"
                  :value="opt.value"
                />
                <FormCheck.Label :htmlFor="'vessel-type-' + opt.value">{{ opt.label }}</FormCheck.Label>
              </FormCheck>
            </div>
            <FormInput
              v-if="form.vessel_type === 'other'"
              v-model="form.vessel_type_other"
              placeholder="cth. Tongkang Kayu"
              class="mt-3"
            />
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Kapasitas Kargo Kapal</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormInput v-model="form.vessel_cargo_capacity" placeholder="cth. 5000 Ton" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Metode Bongkar Kapal</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <div class="rounded-lg border border-line p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <FormCheck v-for="opt in LCR_VESSEL_UNLOADING_METHOD_OPTIONS" :key="opt.value">
                <FormCheck.Input
                  :id="'vessel-unloading-method-' + opt.value"
                  v-model="form.vessel_unloading_method"
                  type="radio"
                  :value="opt.value"
                />
                <FormCheck.Label :htmlFor="'vessel-unloading-method-' + opt.value">{{ opt.label }}</FormCheck.Label>
              </FormCheck>
            </div>
            <FormInput
              v-if="form.vessel_unloading_method === 'other'"
              v-model="form.vessel_unloading_method_other"
              placeholder="cth. Excavator di atas Tongkang"
              class="mt-3"
            />
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Metode Pemeriksaan Kuantitas Kapal</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <div class="rounded-lg border border-line p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <FormCheck v-for="o in LCR_VESSEL_QUANTITY_CHECKING_METHOD_OPTIONS" :key="o.value">
                <FormCheck.Input
                  :id="'vessel-quantity-checking-' + o.value"
                  v-model="form.vessel_quantity_checking_method"
                  type="checkbox"
                  :value="o.value"
                />
                <FormCheck.Label :htmlFor="'vessel-quantity-checking-' + o.value">{{ o.label }}</FormCheck.Label>
              </FormCheck>
            </div>
            <FormInput
              v-if="form.vessel_quantity_checking_method.includes('other')"
              v-model="form.vessel_quantity_checking_method_other"
              placeholder="cth. Draft Survey Manual"
              class="mt-3"
            />
          </div>
          <FormTextarea
            v-model="form.vessel_quantity_checking_notes"
            rows="3"
            placeholder="cth. Draft survey dilakukan sebelum & sesudah bongkar"
            class="mt-3"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Metode Pemeriksaan Kualitas Kapal</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <div class="rounded-lg border border-line p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <FormCheck v-for="o in LCR_VESSEL_QUALITY_CHECKING_OPTIONS" :key="o.value">
                <FormCheck.Input
                  :id="'vessel-quality-checking-' + o.value"
                  v-model="form.vessel_quality_checking_method"
                  type="checkbox"
                  :value="o.value"
                />
                <FormCheck.Label :htmlFor="'vessel-quality-checking-' + o.value">{{ o.label }}</FormCheck.Label>
              </FormCheck>
              <FormCheck>
                <FormCheck.Input
                  id="vessel-quality-checking-other"
                  v-model="form.vessel_quality_checking_method"
                  type="checkbox"
                  value="other"
                />
                <FormCheck.Label htmlFor="vessel-quality-checking-other">Lainnya</FormCheck.Label>
              </FormCheck>
            </div>
            <FormInput
              v-if="form.vessel_quality_checking_method.includes('other')"
              v-model="form.vessel_quality_checking_method_other"
              placeholder="cth. Uji Lab Independen"
              class="mt-3"
            />
          </div>
          <FormTextarea
            v-model="form.vessel_quality_checking_notes"
            rows="3"
            placeholder="cth. Sampel diambil dari 3 titik berbeda"
            class="mt-3"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Tipe Jetty</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormInput v-model="form.jetty_type" placeholder="cth. Jetty Beton, Jetty Kayu" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Max LOA</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <NumberField v-model="form.max_loa" :decimals="2" placeholder="cth. 120" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Min PBL</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <NumberField v-model="form.min_pbl" :decimals="2" placeholder="cth. 15" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Draft (LWS)</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <NumberField v-model="form.draft_lws" :decimals="2" placeholder="cth. 6" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Kapasitas Jetty (DWT)</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <NumberField v-model="form.jetty_capacity_dwt" :decimals="2" placeholder="cth. 8000" />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Info Izin Jetty</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormTextarea
            v-model="form.jetty_permit_info"
            rows="2"
            placeholder="cth. Izin berlaku hingga 2027, terbit dari Kesyahbandaran"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
        <label class="text-form-label sm:col-span-3 sm:pt-2">
          <FormLabel>Persyaratan Dokumen</FormLabel>
        </label>
        <div class="sm:col-span-9">
          <FormTextarea v-model="form.document_requirements" rows="2" placeholder="cth. SIB, Manifest, Surat Jalan" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { FormCheck, FormInput, FormLabel, FormSwitch, FormTextarea } from "@/components/Base/Form";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";

import {
  LCR_VESSEL_QUALITY_CHECKING_OPTIONS,
  LCR_VESSEL_QUANTITY_CHECKING_METHOD_OPTIONS,
  LCR_VESSEL_TYPE_OPTIONS,
  LCR_VESSEL_UNLOADING_METHOD_OPTIONS,
  type LcrFormState,
} from "../../composables/useLcrWizard";

defineProps<{ form: LcrFormState }>();
</script>
