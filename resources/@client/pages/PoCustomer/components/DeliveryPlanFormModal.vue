<template>
  <FormModal :open="open" :title="title" :description="description" size="lg" :loading="saving"
    :error="error || lockedMessage" :submit-text="submitText" :submit-disabled="submitDisabled"
    @close="emit('close')" @submit="emit('submit')">
    <div data-dp-form class="space-y-5">
      <div class="grid grid-cols-1 gap-3 md:grid-cols-[170px_minmax(0,1fr)]">
        <div data-field="planned_date" :data-error="!!errors.planned_date">
          <div class="mb-1 text-form-label">Tanggal kirim</div>
          <DateField :model-value="form.plannedDate" placeholder="Pilih tanggal"
            :options="minDate ? { minDate } : {}" :error="errors.planned_date" :disabled="saving || locked"
            @update:model-value="emit('update:field', { field: 'plannedDate', value: $event })" />
        </div>

        <div data-field="customer_lcr_id" :data-error="!!errors.customer_lcr_id">
          <div class="mb-1 text-form-label">Lokasi pengiriman</div>
          <fieldset :disabled="saving || locked" class="min-w-0"
            :class="saving || locked ? 'pointer-events-none opacity-60' : ''">
            <TomSelect :key="lcrOptions.length" :model-value="String(form.lcrId ?? '')" class="w-full"
              :options="lcrSelectOptions" @update:model-value="emit('update:lcr', Number($event) || null)">
              <option v-for="lcr in lcrOptions" :key="lcr.id" :value="String(lcr.id)" v-bind="lcrOptionAttrs(lcr)">
                {{ lcr.site_name }}
              </option>
            </TomSelect>
          </fieldset>
          <div v-if="selectedLcr" class="mt-1 flex items-center gap-1.5 text-caption">
            <span class="min-w-0 truncate">{{ selectedLcr.address || '-' }}</span>
            <span v-if="selectedLcr.supports_vessel_delivery" class="shrink-0" title="Bisa dilayani kapal">
              <Lucide icon="Ship" class="h-4 w-4" />
              <span class="sr-only">Bisa dilayani kapal</span>
            </span>
          </div>
          <small v-if="lcrLoadFailed" class="block input-error-text">Lokasi gagal dimuat.</small>
          <small v-else-if="lcrOptions.length === 0" class="block text-caption">
            Customer belum punya lokasi pengiriman (LCR) yang disetujui.
          </small>
          <small v-if="errors.customer_lcr_id" class="block input-error-text">{{ errors.customer_lcr_id }}</small>
        </div>

        <div class="md:col-span-2">
          <div class="mb-1 text-form-label">Catatan</div>
          <FormTextarea :model-value="form.notes" maxlength="2000" :rows="2" :disabled="saving || locked"
            placeholder="Catatan untuk Logistik"
            @update:model-value="emit('update:field', { field: 'notes', value: $event })" />
          <small v-if="errors.notes" class="block input-error-text">{{ errors.notes }}</small>
        </div>
      </div>

      <div class="space-y-2" :data-error="!!errors.items">
        <h3 class="text-overline">Volume per produk</h3>

        <small v-if="errors.items" class="block input-error-text">{{ errors.items }}</small>

        <SimpleTable min-width="420px">
          <template #head>
            <tr>
              <th class="text-left">Produk / ukuran</th>
              <th class="text-right">Sisa PO</th>
              <th class="text-right">Volume</th>
            </tr>
          </template>

          <tr v-for="row in rows" :key="row.poCustomerItemId" class="align-top" :data-error="!!row.error">
            <td>
              <div class="text-body-strong">{{ row.name }}</div>
              <div v-if="row.caption" class="text-caption">{{ row.caption }}</div>
              <small v-if="row.error" class="block input-error-text">{{ row.error }}</small>
            </td>
            <td class="text-right whitespace-nowrap">
              <Badge :variant="row.available > 0 ? 'soft-success' : 'soft-secondary'">
                {{ formatVolume(Math.max(0, row.available)) }}
              </Badge>
            </td>
            <td class="text-right whitespace-nowrap">
              <NumberField :model-value="row.volume" class="ml-auto w-44 max-w-full" :decimals="2"
                :min="0" :suffix="VOLUME_UNIT" :disabled="saving || locked"
                @update:model-value="emit('update:volume', { poCustomerItemId: row.poCustomerItemId, value: $event })" />
            </td>
          </tr>

          <tr v-if="rows.length === 0">
            <td colspan="3" class="text-center text-body">Belum ada produk.</td>
          </tr>
        </SimpleTable>
      </div>

      <div class="flex items-center gap-3 border-t border-slate-200 pt-3">
        <div class="text-caption">Total</div>
        <div class="num-sm">{{ formatVolume(totalVolume) }}</div>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import { FormTextarea } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import TomSelect from '@/components/Base/TomSelect'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import SimpleTable from '@/components/SystemDesign/Data/SimpleTable.vue'
import DateField from '@/components/SystemDesign/Form/DateField.vue'
import FormModal from '@/components/SystemDesign/Form/FormModal.vue'
import NumberField from '@/components/SystemDesign/Form/NumberField.vue'
import { formatVolume, VOLUME_UNIT } from '@/utils/format'
import type {
  DeliveryLcrOption,
  DeliveryPlanForm,
  DeliveryPlanFormErrors,
  DeliveryPlanFormRow,
  PoCustomerDeliveryPlan,
} from '@/types'

const props = defineProps<{
  open: boolean
  plan: PoCustomerDeliveryPlan | null
  form: DeliveryPlanForm
  rows: DeliveryPlanFormRow[]
  lcrOptions: DeliveryLcrOption[]
  lcrLoadFailed: boolean
  editable: boolean
  lockedMessage: string | null
  error: string
  errors: DeliveryPlanFormErrors
  minDate: string | null
  totalVolume: number
  dirty: boolean
  saving: boolean
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'submit'): void
  (e: 'update:field', payload: { field: 'plannedDate' | 'notes'; value: string }): void
  (e: 'update:lcr', value: number | null): void
  (e: 'update:volume', payload: { poCustomerItemId: number; value: number }): void
}>()

const lcrSelectOptions = {
  dropdownParent: 'body' as const,
  placeholder: 'Pilih lokasi...',
  searchField: ['text', 'line2'],
  render: {
    option: (data: any, escape: (value: string) => string) => {
      const line2 = data.line2 ? `<div class="text-caption text-slate-500 truncate">${escape(data.line2)}</div>` : ''
      return `<div class="py-1"><div class="text-body-strong">${escape(data.text)}</div>${line2}</div>`
    },
    item: (data: any, escape: (value: string) => string) => `<div>${escape(data.text)}</div>`,
  },
}

const title = computed(() => (props.plan ? 'Ubah Delivery Plan' : 'Delivery Plan baru'))
const description = computed(() => (props.plan ? `No. SO ${props.plan.number}` : undefined))
const submitText = computed(() => (props.plan ? 'Simpan perubahan' : 'Simpan Delivery Plan'))
const locked = computed(() => !props.editable)
const submitDisabled = computed(() => !props.editable || (props.plan !== null && !props.dirty))
const selectedLcr = computed(() => props.lcrOptions.find(lcr => lcr.id === props.form.lcrId) ?? null)

function lcrOptionAttrs(lcr: DeliveryLcrOption): Record<string, string> {
  return { 'data-line2': lcr.address ?? '' }
}
</script>
