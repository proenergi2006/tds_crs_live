<template>
  <div class="space-y-5">
    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Metode Pemeriksaan Kualitas</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <div class="rounded-lg border border-line p-4">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <FormCheck v-for="opt in LCR_QUALITY_CHECKING_OPTIONS" :key="opt.value">
              <FormCheck.Input
                :id="'quality-checking-' + opt.value"
                v-model="form.quality_checking_method"
                type="checkbox"
                :value="opt.value"
              />
              <FormCheck.Label :htmlFor="'quality-checking-' + opt.value">{{ opt.label }}</FormCheck.Label>
            </FormCheck>
            <FormCheck>
              <FormCheck.Input
                id="quality-checking-other"
                v-model="form.quality_checking_method"
                type="checkbox"
                value="other"
              />
              <FormCheck.Label htmlFor="quality-checking-other">Lainnya</FormCheck.Label>
            </FormCheck>
          </div>
          <FormInput
            v-if="form.quality_checking_method.includes('other')"
            v-model="form.quality_checking_method_other"
            placeholder="cth. Uji Kadar Air"
            class="mt-3"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Catatan Pemeriksaan Kualitas</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.quality_checking_notes"
          rows="2"
          placeholder="cth. Sampling dilakukan setiap pengiriman"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Metode Pemeriksaan Kuantitas</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <div class="rounded-lg border border-line p-4">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <FormCheck v-for="opt in LCR_QUANTITY_CHECKING_OPTIONS" :key="opt.value">
              <FormCheck.Input
                :id="'quantity-checking-' + opt.value"
                v-model="form.quantity_checking_method"
                type="checkbox"
                :value="opt.value"
              />
              <FormCheck.Label :htmlFor="'quantity-checking-' + opt.value">{{ opt.label }}</FormCheck.Label>
            </FormCheck>
            <FormCheck>
              <FormCheck.Input
                id="quantity-checking-other"
                v-model="form.quantity_checking_method"
                type="checkbox"
                value="other"
              />
              <FormCheck.Label htmlFor="quantity-checking-other">Lainnya</FormCheck.Label>
            </FormCheck>
          </div>
          <FormInput
            v-if="form.quantity_checking_method.includes('other')"
            v-model="form.quantity_checking_method_other"
            placeholder="cth. Manual Tally"
            class="mt-3"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Catatan Pemeriksaan Kuantitas</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.quantity_checking_notes"
          rows="2"
          placeholder="cth. Penimbangan dilakukan 2x (masuk & keluar)"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { FormCheck, FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";

import {
  LCR_QUALITY_CHECKING_OPTIONS,
  LCR_QUANTITY_CHECKING_OPTIONS,
  type LcrFormState,
} from "../../composables/useLcrWizard";

defineProps<{ form: LcrFormState }>();
</script>
