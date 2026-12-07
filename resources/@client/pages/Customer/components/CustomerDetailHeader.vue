<template>
  <div class="flex flex-col gap-4">
    <PageHeader variant="plain" title="Detail Customer" description="Profil, verifikasi, dan kredit customer.">
      <template #action>
        <div class="flex items-center gap-2">
          <Button variant="white" @click="emit('back')">
            <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
            Kembali
          </Button>
          <ActionMenu v-if="!loading && customer.id_customer" variant="labeled" button-variant="white" title="Aksi"
            :actions="buildCustomerRowActions(customer, { remove: () => emit('remove') })" />
        </div>
      </template>
    </PageHeader>

    <CustomerIdentityCard :title="customer.company_name || '-'" :subtitle="customer.parent_company">
      <template #meta>
        <dl v-if="!loading" class="grid border-slate-100 border-t [grid-template-columns:repeat(auto-fit,minmax(150px,1fr))]">
          <div v-for="cell in metaCells" :key="cell.key" class="px-5 py-3 border-slate-100 sm:border-l first:sm:border-l-0 min-w-0">
            <dt class="text-overline">{{ cell.label }}</dt>
            <dd class="mt-0.5 min-w-0 text-body-strong" :class="{ 'font-mono': cell.mono }">{{ cell.value }}</dd>
          </div>

          <div class="px-5 py-3 border-slate-100 sm:border-l min-w-0 [grid-column:span_2]">
            <dt class="text-overline">Status verifikasi</dt>
            <dd class="mt-0.5 min-w-0">
              <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                <CustomerVerificationBadge :status="verification?.status"
                  :needs-reverification="!!customer.needs_reverification" />
                <span v-if="statusNote" class="text-caption !text-slate-500">{{ statusNote }}</span>
              </div>
              <div v-if="canSubmit" class="mt-2">
                <Button variant="primary" size="sm" :disabled="submitDisabled" @click="emit('submit')">
                  <Lucide v-if="submitting" icon="Loader2" class="mr-2 w-4 h-4 animate-spin" />
                  <Lucide v-else icon="ShieldCheck" class="mr-2 w-4 h-4" />
                  {{ submitLabel }}
                </Button>
                <span v-if="submitBlockedReason" class="ml-2 text-caption !text-slate-500">{{ submitBlockedReason }}</span>
              </div>
            </dd>
          </div>
        </dl>
      </template>

      <template #notice>
        <div v-if="!loading && isRejected" class="bg-rose-50 px-5 py-3 border-rose-200 border-t">
          <div class="flex items-center gap-2 text-body-strong !text-rose-700">
            <Lucide icon="XCircle" class="w-4 h-4 shrink-0" />
            Verifikasi ditolak
          </div>
          <p v-if="verification?.reject_note" class="mt-1 text-body !text-rose-700 whitespace-pre-line">
            {{ verification.reject_note }}
          </p>
          <p v-if="reviewedInfo" class="mt-1 text-caption text-rose-600">{{ reviewedInfo }}</p>
        </div>

        <div v-else-if="!loading && isInReview"
          class="flex items-center gap-2 bg-blue-50 px-5 py-2.5 border-blue-200 border-t text-body !text-blue-800">
          <Lucide icon="Lock" class="w-4 h-4 shrink-0" />
          <span>{{ inReviewText }}</span>
        </div>
      </template>

      <template #tabs>
        <slot name="tabs" />
      </template>
    </CustomerIdentityCard>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from '@/components/SystemDesign/Data/ActionMenu.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { formatDateTime } from '@/utils/format'
import type { CustomerLatestVerification } from '@/types'

import { buildCustomerRowActions } from '../rowActions'
import CustomerIdentityCard from './CustomerIdentityCard.vue'
import CustomerVerificationBadge from './CustomerVerificationBadge.vue'

const REQUIREMENT_KEYS = ['data_customer', 'review', 'credit'] as const

const props = defineProps<{
  customer: any
  loading: boolean
  submitting: boolean
  canSubmit: boolean
  dirty: boolean
}>()

const emit = defineEmits<{
  (e: 'submit'): void
  (e: 'back'): void
  (e: 'remove'): void
}>()

const verification = computed<CustomerLatestVerification | null>(() => props.customer?.latest_verification ?? null)
const isRejected = computed(() => verification.value?.status === 'rejected')
const isInReview = computed(() => verification.value?.status === 'in_review')
const submitLabel = computed(() =>
  isRejected.value || props.customer?.needs_reverification ? 'Ajukan Ulang Verifikasi' : 'Proses Verifikasi',
)

const isRequirementMet = (key: (typeof REQUIREMENT_KEYS)[number]): boolean => {
  const status = props.customer?.tab_status?.[key]
  return key === 'credit' ? !!status && status !== 'empty' : status === 'complete'
}

const completeCount = computed(() => REQUIREMENT_KEYS.filter(isRequirementMet).length)
const requirementsComplete = computed(() => completeCount.value === REQUIREMENT_KEYS.length)
const submitDisabled = computed(() => props.submitting || props.dirty || !requirementsComplete.value)

const submitBlockedReason = computed(() => {
  if (props.dirty) return 'Simpan perubahan terlebih dahulu'
  if (!requirementsComplete.value) return `${completeCount.value} dari ${REQUIREMENT_KEYS.length} syarat lengkap`
  return ''
})

const statusNote = computed(() => {
  const v = verification.value
  if (!v) return ''
  const at = formatDateTime(v.status === 'in_review' ? v.submitted_at : v.reviewed_at)
  if (v.status === 'in_review') return at ? `sejak ${at}` : ''
  return at ?? ''
})

const metaCells = computed(() =>
  [
    { key: 'owner', label: 'Marketing', value: props.customer?.user?.name },
    { key: 'branch', label: 'Cabang', value: props.customer?.cabang?.nama_cabang },
    { key: 'code', label: 'Kode', value: props.customer?.customer_code, mono: true },
  ].filter((cell) => !!cell.value),
)

const reviewedInfo = computed(() => {
  const reviewer = verification.value?.reviewed_by?.name
  const at = formatDateTime(verification.value?.reviewed_at)
  return [reviewer && `Oleh ${reviewer}`, at].filter(Boolean).join(' · ')
})

const inReviewText = computed(() => {
  const submitter = verification.value?.submitted_by?.name
  const at = formatDateTime(verification.value?.submitted_at)
  const since = at ? ` sejak ${at}` : ''
  const by = submitter ? ` (diajukan oleh ${submitter})` : ''
  return `Dalam review oleh Admin Finance${since}${by}. Data tidak dapat diubah selama review.`
})
</script>
