<template>
  <div @focusin="emit('focus-section')" @focusout="emit('blur-section')">
    <CardSection title="Payment Term & Banking Detail" description="Metode, term, dan rekening bank customer."
      :collapsible="!isReadMode" :open="open" @update:open="emit('update:open', $event)">
      <template v-if="!isReadMode" #action>
        <div class="flex items-center gap-1.5">
          <span v-if="dirty" class="whitespace-nowrap rounded-full bg-amber-100 px-2 py-0.5 text-caption !text-amber-700">Diubah</span>
          <span v-if="errorCount > 0" class="whitespace-nowrap rounded-full bg-rose-100 px-2 py-0.5 text-caption !text-rose-700">
            {{ errorCount }} error
          </span>
          <Button v-if="dirty" type="button" variant="outline-secondary" class="!h-7 !w-7 !p-0 !shadow-none"
            title="Urungkan perubahan" @click="emit('reset')">
            <Lucide icon="Undo2" class="h-4 w-4" />
          </Button>
        </div>
      </template>

      <div v-if="draft && !isReadMode" class="flex flex-col gap-5 [container-type:inline-size]">
        <div class="gap-x-6 gap-y-5 grid grid-cols-1 [@container(min-width:640px)]:grid-cols-2">
          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-slate-500">Metode</span>
              <span class="flex-1 bg-slate-200 h-px"></span>
            </div>

            <CustomerFormField label="Payment Schedule" for-id="payment-schedule"
              :errors="[fieldError('payment_schedule'), fieldError('payment_schedule_other')]">
              <div class="flex items-start gap-2">
                <FormSelect id="payment-schedule" v-model="draft.payment_schedule"
                  :class="draft.payment_schedule === 'Other' ? 'w-1/3 shrink-0' : 'w-full'">
                  <option value="">- Pilihan -</option>
                  <option v-for="opt in paymentScheduleOptions" :key="opt" :value="opt">{{ opt }}</option>
                  <option value="Other">Other</option>
                </FormSelect>
                <FormInput v-if="draft.payment_schedule === 'Other'" v-model="draft.payment_schedule_other"
                  class="min-w-0 flex-1" placeholder="Specify" />
              </div>
            </CustomerFormField>

            <CustomerFormField label="Payment Method" for-id="payment-method"
              :errors="[fieldError('payment_method'), fieldError('payment_method_other')]">
              <div class="flex items-start gap-2">
                <FormSelect id="payment-method" v-model="draft.payment_method"
                  :class="draft.payment_method === 'Other' ? 'w-1/3 shrink-0' : 'w-full'">
                  <option value="">- Pilihan -</option>
                  <option v-for="opt in paymentMethodOptions" :key="opt" :value="opt">{{ opt }}</option>
                  <option value="Other">Other</option>
                </FormSelect>
                <FormInput v-if="draft.payment_method === 'Other'" v-model="draft.payment_method_other"
                  class="min-w-0 flex-1" placeholder="Specify" />
              </div>
            </CustomerFormField>
          </div>

          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-slate-500">Term</span>
              <span class="flex-1 bg-slate-200 h-px"></span>
            </div>

            <CustomerFormField label="Term of Payment" for-id="payment-term" :errors="[fieldError('payment_term')]">
              <FormSelect id="payment-term" :model-value="draft.payment_term" @update:model-value="onTermChange($event)">
                <option value="">- Pilihan -</option>
                <option v-for="opt in paymentTermOptions" :key="opt.code" :value="opt.code">{{ opt.label }}</option>
              </FormSelect>
            </CustomerFormField>

            <CustomerFormField v-if="draft.payment_term === 'CREDIT'" label="Term Days & Basis" for-id="payment-term-days"
              :errors="[fieldError('payment_term_days'), fieldError('payment_term_basis')]">
              <div class="flex gap-2">
                <FormInput id="payment-term-days" :model-value="draft.payment_term_days ?? ''" class="w-1/3" type="number" min="0"
                  placeholder="cth. 30" @update:model-value="onTermDaysChange($event)"
                  :class="fieldError('payment_term_days') ? 'input-error' : ''" />
                <FormSelect v-model="draft.payment_term_basis" class="w-2/3">
                  <option value="">- Pilihan -</option>
                  <option v-for="opt in paymentTermBasisOptions" :key="opt.code" :value="opt.code">{{ opt.label }}</option>
                </FormSelect>
              </div>
            </CustomerFormField>
          </div>
        </div>

        <div class="gap-x-6 gap-y-5 grid grid-cols-1 [@container(min-width:640px)]:grid-cols-2">
          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-slate-500">Rekening Bank</span>
              <span class="flex-1 bg-slate-200 h-px"></span>
            </div>

            <CustomerFormField label="Bank Name" for-id="payment-bank-name" :errors="[fieldError('bank_name')]">
              <FormInput id="payment-bank-name" v-model="draft.bank_name" placeholder="cth. Bank Central Asia"
                :class="fieldError('bank_name') ? 'input-error' : ''" />
            </CustomerFormField>

            <CustomerFormField label="No. Rekening" for-id="payment-account-number" :errors="[fieldError('account_number')]">
              <FormInput id="payment-account-number" v-model="draft.account_number" placeholder="cth. 1234567890"
                :class="fieldError('account_number') ? 'input-error' : ''" />
            </CustomerFormField>

            <CustomerFormField label="Bank Address" for-id="payment-bank-address" :errors="[fieldError('bank_address')]">
              <FormTextarea id="payment-bank-address" v-model="draft.bank_address" rows="2" placeholder="Alamat cabang bank"
                :class="fieldError('bank_address') ? 'input-error' : ''" />
            </CustomerFormField>
          </div>

          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-slate-500">Lainnya</span>
              <span class="flex-1 bg-slate-200 h-px"></span>
            </div>

            <div class="flex flex-col gap-2 min-w-0">
              <FormCheck>
                <FormCheck.Input id="payment-credit-facility" type="checkbox" v-model="draft.credit_facility" />
                <FormCheck.Label htmlFor="payment-credit-facility">
                  Punya Credit Facility
                  <span class="ml-1.5 text-caption">opsional</span>
                </FormCheck.Label>
              </FormCheck>
              <CustomerFormField v-if="draft.credit_facility" label="Creditor" optional for-id="payment-creditor"
                :errors="[fieldError('creditor')]">
                <FormInput id="payment-creditor" v-model="draft.creditor" placeholder="Nama Creditor"
                  :class="fieldError('creditor') ? 'input-error' : ''" />
              </CustomerFormField>
            </div>

            <div class="min-w-0">
              <FormCheck>
                <FormCheck.Input id="payment-invoice" type="checkbox" v-model="draft.invoice" />
                <FormCheck.Label htmlFor="payment-invoice">
                  Tax Invoice (Faktur Pajak)
                  <span class="ml-1.5 text-caption">opsional</span>
                </FormCheck.Label>
              </FormCheck>
            </div>

            <CustomerFormField label="Catatan" optional for-id="payment-extra-notes" :errors="[fieldError('extra_notes')]">
              <FormTextarea id="payment-extra-notes" v-model="draft.extra_notes" rows="2" placeholder="Catatan tambahan"
                :class="fieldError('extra_notes') ? 'input-error' : ''" />
            </CustomerFormField>
          </div>
        </div>
      </div>

      <DetailList v-else :items="paymentRows" :columns="1" label-width="160px" collapse-empty />
    </CardSection>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import { FormCheck, FormInput, FormSelect, FormTextarea } from '@/components/Base/Form'
import DetailList from '@/components/SystemDesign/Data/DetailList.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { paymentMethodOptions, paymentTermBasisOptions, paymentTermOptions } from '@/pages/CustomerOnboarding/optionSets'
import type { CustomerPaymentDraft } from '@/types'

import CustomerFormField from './CustomerFormField.vue'

const props = defineProps<{
  draft: CustomerPaymentDraft | null
  customer: any
  readonly: boolean
  open: boolean
  dirty: boolean
  errors: Record<string, string>
  errorCount: number
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'reset'): void
  (e: 'focus-section'): void
  (e: 'blur-section'): void
}>()

const paymentScheduleOptions = ['Every Day']

const isReadMode = computed(() => props.readonly || !props.draft)

const paymentRows = computed(() => {
  const pay = props.customer?.payment || {}
  return [
    {
      label: 'Payment Schedule',
      value: dash(pay.payment_schedule === 'Other' ? pay.payment_schedule_other : pay.payment_schedule),
    },
    {
      label: 'Payment Method',
      value: dash(pay.payment_method === 'Other' ? pay.payment_method_other : pay.payment_method),
    },
    { label: 'Term of Payment', value: dash(pay.payment_term) },
    ...(pay.payment_term === 'CREDIT'
      ? [{ label: 'Term Days & Basis', value: [pay.payment_term_days, humanize(pay.payment_term_basis)].filter(part => part !== null && part !== undefined && part !== '' && part !== '-').join(' ') || null }]
      : []),
    { label: 'Bank Name', value: dash(pay.bank_name) },
    { label: 'Bank Account Number', value: dash(pay.account_number) },
    { label: 'Bank Address', value: dash(pay.bank_address) },
    {
      label: 'Credit Facility',
      value: pay.credit_facility ? `Ya${pay.creditor ? ` (${pay.creditor})` : ''}` : 'Tidak',
    },
    { label: 'Tax Invoice', value: pay.invoice ? 'Ya' : 'Tidak' },
    { label: 'Catatan', value: dash(pay.extra_notes) },
  ]
})

function fieldError(key: string): string | undefined {
  return props.errors[`payment.${key}`]
}

function onTermChange(value: string): void {
  if (!props.draft) return

  props.draft.payment_term = value
  if (value !== 'CREDIT') {
    props.draft.payment_term_days = null
    props.draft.payment_term_basis = ''
  }
}

function onTermDaysChange(value: unknown): void {
  if (!props.draft) return

  const text = String(value ?? '').trim()
  const parsed = text === '' ? null : Number(text)
  props.draft.payment_term_days = parsed === null || Number.isNaN(parsed) ? null : parsed
}

function dash(v: unknown): string {
  return v === null || v === undefined || v === '' ? '-' : String(v)
}

function humanize(value: unknown): string | null {
  if (value === null || value === undefined || value === '') return null
  return String(value)
    .split('_')
    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ')
}
</script>
