<template>
  <div class="space-y-6">
    <h2 class="text-section-title text-xl">Informasi Logistik</h2>
    <p class="text-caption">
      Informasi ini membantu tim logistik kami mempersiapkan armada dan proses pengiriman yang sesuai dengan lokasi dan
      kondisi site Anda.
    </p>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-1 border-b border-line pb-2">LINGKUNGAN SITE</div>
        <p class="text-caption mb-3">Kondisi lingkungan sekitar lokasi penerimaan barang.</p>
        <div class="space-y-2">
          <FormCheck v-for="opt in siteEnvironmentOptions" :key="opt.value">
            <FormCheck.Input
              :id="'site-env-' + opt.value"
              v-model="form.logistics.site_environment"
              type="radio"
              :value="opt.value"
            />
            <FormCheck.Label :htmlFor="'site-env-' + opt.value">{{ opt.label }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input id="site-env-other" v-model="form.logistics.site_environment" type="radio" value="other" />
            <FormCheck.Label htmlFor="site-env-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.logistics.site_environment === 'other'"
            v-model="form.logistics.site_environment_other"
            type="text"
            placeholder="Sebutkan"
          />
          <small v-if="errors['logistics.site_environment']" class="block input-error-text">
            {{ errors["logistics.site_environment"] }}
          </small>
        </div>

        <div class="mt-4">
          <FormLabel class="text-form-label !mb-1 block">Catatan Lingkungan Site</FormLabel>
          <FormTextarea
            v-model="form.logistics.site_environment_notes"
            rows="3"
            placeholder="Catatan tambahan mengenai lokasi (opsional)"
          />
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-1 border-b border-line pb-2">TIPE PENYIMPANAN</div>
        <p class="text-caption mb-3">Cara barang disimpan sebelum digunakan.</p>
        <div class="space-y-2">
          <FormCheck v-for="opt in storageTypeOptions" :key="opt.value">
            <FormCheck.Input
              :id="'storage-type-' + opt.value"
              v-model="form.logistics.storage_type"
              type="radio"
              :value="opt.value"
            />
            <FormCheck.Label :htmlFor="'storage-type-' + opt.value">{{ opt.label }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input id="storage-type-other" v-model="form.logistics.storage_type" type="radio" value="other" />
            <FormCheck.Label htmlFor="storage-type-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.logistics.storage_type === 'other'"
            v-model="form.logistics.storage_type_other"
            type="text"
            placeholder="Sebutkan"
          />
          <small v-if="errors['logistics.storage_type']" class="block input-error-text">
            {{ errors["logistics.storage_type"] }}
          </small>
        </div>

        <div class="mt-4">
          <FormLabel class="text-form-label !mb-1 block">Catatan Penyimpanan</FormLabel>
          <FormTextarea
            v-model="form.logistics.storage_notes"
            rows="3"
            placeholder="Catatan tambahan mengenai penyimpanan (opsional)"
          />
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-1 border-b border-line pb-2">JAM OPERASIONAL</div>
        <p class="text-caption mb-3">Jam operasional site untuk penerimaan pengiriman barang.</p>
        <div class="space-y-2">
          <FormCheck v-for="opt in operatingHoursOptions" :key="opt.value">
            <FormCheck.Input
              :id="'operating-hours-' + opt.value"
              v-model="form.logistics.operating_hours"
              type="radio"
              :value="opt.value"
            />
            <FormCheck.Label :htmlFor="'operating-hours-' + opt.value">{{ opt.label }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input
              id="operating-hours-other"
              v-model="form.logistics.operating_hours"
              type="radio"
              value="other"
            />
            <FormCheck.Label htmlFor="operating-hours-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.logistics.operating_hours === 'other'"
            v-model="form.logistics.operating_hours_other"
            type="text"
            placeholder="Sebutkan"
          />
          <small v-if="errors['logistics.operating_hours']" class="block input-error-text">
            {{ errors["logistics.operating_hours"] }}
          </small>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-1 border-b border-line pb-2">PENGECEKAN KUALITAS</div>
        <p class="text-caption mb-3">Metode pengecekan kualitas barang yang berlaku di site Anda.</p>
        <div class="space-y-2">
          <FormCheck v-for="opt in qualityCheckingOptions" :key="opt.value">
            <FormCheck.Input
              :id="'quality-checking-' + opt.value"
              v-model="form.logistics.quality_checking_method"
              type="radio"
              :value="opt.value"
            />
            <FormCheck.Label :htmlFor="'quality-checking-' + opt.value">{{ opt.label }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input
              id="quality-checking-other"
              v-model="form.logistics.quality_checking_method"
              type="radio"
              value="other"
            />
            <FormCheck.Label htmlFor="quality-checking-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.logistics.quality_checking_method === 'other'"
            v-model="form.logistics.quality_checking_notes"
            type="text"
            placeholder="Sebutkan"
          />
          <small v-if="errors['logistics.quality_checking_method']" class="block input-error-text">
            {{ errors["logistics.quality_checking_method"] }}
          </small>
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-1 border-b border-line pb-2">PENGECEKAN KUANTITAS</div>
        <p class="text-caption mb-3">Metode pengecekan kuantitas/jumlah barang yang berlaku di site Anda.</p>
        <div class="space-y-2">
          <FormCheck v-for="opt in quantityCheckingOptions" :key="opt.value">
            <FormCheck.Input
              :id="'quantity-checking-' + opt.value"
              v-model="form.logistics.quantity_checking_method"
              type="radio"
              :value="opt.value"
            />
            <FormCheck.Label :htmlFor="'quantity-checking-' + opt.value">{{ opt.label }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input
              id="quantity-checking-other"
              v-model="form.logistics.quantity_checking_method"
              type="radio"
              value="other"
            />
            <FormCheck.Label htmlFor="quantity-checking-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.logistics.quantity_checking_method === 'other'"
            v-model="form.logistics.quantity_checking_notes"
            type="text"
            placeholder="Sebutkan"
          />
          <small v-if="errors['logistics.quantity_checking_method']" class="block input-error-text">
            {{ errors["logistics.quantity_checking_method"] }}
          </small>
        </div>
      </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-1 border-b border-line pb-2">KAPASITAS TRUK (m³)</div>
        <p class="text-caption mb-3">
          Kapasitas volume truk yang bisa diakomodasi site Anda untuk keperluan bongkar muat.
        </p>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <FormLabel class="text-form-label !mb-1 block">Minimum</FormLabel>
            <FormInput v-model="form.logistics.max_truck_capacity_min" type="number" min="0" placeholder="mis. 8" />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Maksimum</FormLabel>
            <FormInput v-model="form.logistics.max_truck_capacity_max" type="number" min="0" placeholder="mis. 20" />
          </div>
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div id="vessel-delivery-label" class="text-overline mb-1 border-b border-line pb-2">
          MENDUKUNG PENGIRIMAN KAPAL?
        </div>
        <p class="text-caption mb-3">
          Apakah site Anda bisa menerima pengiriman lewat kapal/vessel selain jalur darat.
        </p>
        <div role="radiogroup" aria-labelledby="vessel-delivery-label" class="grid max-w-xs grid-cols-2 gap-3">
          <button
            type="button"
            role="radio"
            :aria-checked="form.logistics.supports_vessel_delivery === true"
            :tabindex="form.logistics.supports_vessel_delivery === true ? 0 : -1"
            class="min-h-11 rounded-lg px-4 py-2 text-center text-body transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20"
            :class="
              form.logistics.supports_vessel_delivery === true
                ? 'border-2 border-primary-border bg-primary-subtle font-semibold text-primary-text'
                : 'border border-line-input bg-surface text-ink-secondary hover:border-primary-border'
            "
            @click="form.logistics.supports_vessel_delivery = true"
            @keydown.left.prevent="form.logistics.supports_vessel_delivery = false"
            @keydown.right.prevent="form.logistics.supports_vessel_delivery = false"
            @keydown.up.prevent="form.logistics.supports_vessel_delivery = false"
            @keydown.down.prevent="form.logistics.supports_vessel_delivery = false"
          >
            Ya
          </button>
          <button
            type="button"
            role="radio"
            :aria-checked="form.logistics.supports_vessel_delivery === false"
            :tabindex="form.logistics.supports_vessel_delivery === false ? 0 : -1"
            class="min-h-11 rounded-lg px-4 py-2 text-center text-body transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20"
            :class="
              form.logistics.supports_vessel_delivery === false
                ? 'border-2 border-primary-border bg-primary-subtle font-semibold text-primary-text'
                : 'border border-line-input bg-surface text-ink-secondary hover:border-primary-border'
            "
            @click="form.logistics.supports_vessel_delivery = false"
            @keydown.left.prevent="form.logistics.supports_vessel_delivery = true"
            @keydown.right.prevent="form.logistics.supports_vessel_delivery = true"
            @keydown.up.prevent="form.logistics.supports_vessel_delivery = true"
            @keydown.down.prevent="form.logistics.supports_vessel_delivery = true"
          >
            Tidak
          </button>
        </div>
      </div>
    </div>

    <div class="rounded-lg bg-surface p-6 shadow-sm">
      <div class="grid gap-4 md:grid-cols-2">
        <div class="md:col-span-2">
          <FormLabel class="text-form-label !mb-1 block">Catatan Produk</FormLabel>
          <FormTextarea
            v-model="form.logistics.product_notes"
            rows="3"
            placeholder="Catatan tambahan terkait produk (opsional)"
          />
        </div>
        <div>
          <FormLabel class="text-form-label !mb-1 block">Estimasi Volume Bulanan (m³)</FormLabel>
          <FormInput v-model="form.logistics.estimated_monthly_volume" type="number" min="0" placeholder="mis. 500" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { FormCheck, FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";

import type { OnboardingForm } from "../types";
import {
  operatingHoursOptions,
  qualityCheckingOptions,
  quantityCheckingOptions,
  siteEnvironmentOptions,
  storageTypeOptions,
} from "../optionSets";

defineProps<{ form: OnboardingForm; errors: Record<string, string> }>();
</script>
