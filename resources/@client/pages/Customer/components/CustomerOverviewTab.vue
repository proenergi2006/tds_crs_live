<template>
  <div class="flex flex-col gap-4">
    <div v-if="dirty"
      class="flex items-center gap-2 bg-amber-50 px-4 py-2.5 border border-amber-200 rounded-lg !text-amber-800 text-body">
      <Lucide icon="AlertTriangle" class="w-4 h-4 shrink-0" />
      <span>Ada perubahan yang belum disimpan. Ringkasan di bawah mengikuti data yang sudah tersimpan.</span>
    </div>

    <div class="items-start gap-4 grid grid-cols-1 lg:grid-cols-2">
      <div class="flex flex-col gap-4">
        <CustomerLockedActionCard v-if="showVerifiedLockInfo" :can-reverify="!!canReverify" :submitting="submitting"
          @reverify="emit('reverify')" />

        <CardSection title="Syarat verifikasi">
          <template #meta>
            <span class="text-caption">{{ completeCount }} dari {{ requirementRows.length }} lengkap</span>
          </template>

          <ul class="divide-y divide-slate-100">
            <li v-for="row in requirementRows" :key="row.key"
              class="flex items-start gap-3 py-2.5 first:pt-0 last:pb-0">
              <CustomerTabStateIcon :state="row.state" size-class="mt-0.5 h-4 w-4" />
              <div class="flex-1 min-w-0">
                <div class="flex flex-wrap justify-between items-center gap-2">
                  <span class="text-body-strong">{{ row.label }}</span>
                  <div class="flex items-center gap-1">
                    <button v-if="row.state !== 'complete' && !locked" type="button"
                      class="px-2 !text-primary text-caption hover:underline" @click="emit('select-tab', row.tab)">
                      Lengkapi
                    </button>
                    <button type="button" :class="PREVIEW_BUTTON_CLASS" :disabled="!canDownload || downloading"
                      :title="`Preview ${row.label}`" :aria-label="`Preview ${row.label}`"
                      @click="emitDocument(row.doc, 'preview')">
                      <Lucide v-if="isBusy(row.doc, 'preview')" icon="Loader2" class="w-4 h-4 animate-spin" />
                      <Lucide v-else icon="Eye" class="w-4 h-4" />
                      Preview
                    </button>
                  </div>
                </div>
                <div v-if="row.missing.length" class="flex flex-wrap gap-1.5 mt-1.5">
                  <span v-for="item in row.missing" :key="item"
                    class="inline-flex items-center bg-rose-50 px-2 py-0.5 rounded-full !text-rose-700 text-caption">
                    {{ MISSING_LABELS[item] ?? item }}
                  </span>
                </div>
              </div>
            </li>
          </ul>

          <div class="mt-2.5 pt-2.5 border-slate-200 border-t">
            <div class="flex items-start gap-3">
              <CustomerTabStateIcon :state="lcrState" size-class="mt-0.5 h-4 w-4" />
              <div class="flex-1 min-w-0">
                <div class="flex flex-wrap justify-between items-center gap-2">
                  <div class="flex items-center gap-2">
                    <span class="text-body-strong">LCR</span>
                  </div>
                  <button type="button" :class="PREVIEW_BUTTON_CLASS" :disabled="!canDownload || downloading"
                    title="Preview LCR" aria-label="Preview LCR" @click="emitDocument('lcr', 'preview')">
                    <Lucide v-if="isBusy('lcr', 'preview')" icon="Loader2" class="w-4 h-4 animate-spin" />
                    <Lucide v-else icon="Eye" class="w-4 h-4" />
                    Preview
                  </button>
                </div>
                <p class="mt-1 !text-slate-500 text-caption">{{ lcrSummaryText }}</p>
              </div>
            </div>
          </div>
        </CardSection>
      </div>

      <div class="flex flex-col gap-4">
        <CardSection title="Status verifikasi">
          <div class="flex flex-col gap-3">
            <Stepper :steps="verificationSteps" direction="vertical" />
          </div>
        </CardSection>

        <CardSection title="Kredit">
          <div class="flex flex-col gap-3">
            <CustomerCreditMeter v-if="creditPosition" :position="creditPosition" />

            <div class="pt-3 border-slate-100 border-t">
              <p class="mb-2 !text-slate-500 text-caption">Dipakai di</p>
              <UsageSummary variant="tiles" :quotations="customer.quotation_count ?? 0"
                :po-customers="customer.po_customer_count ?? 0" />
            </div>
          </div>
        </CardSection>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'

import Lucide from '@/components/Base/Lucide'
import type { DocumentAction, DownloadableDocument } from '@/components/SystemDesign/Dialog/DocumentDownloadModal.vue'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import Stepper, { type StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'
import { formatDateTime } from '@/utils/format'
import type {
  CustomerCreditPosition,
  CustomerDetailTabKey,
  CustomerLatestVerification,
  CustomerLcrSummary,
  CustomerTabMissing,
  CustomerTabMissingKey,
  CustomerTabState,
} from '@/types'

import CustomerCreditMeter from './CustomerCreditMeter.vue'
import CustomerLockedActionCard from './CustomerLockedActionCard.vue'
import CustomerTabStateIcon from './CustomerTabStateIcon.vue'
import UsageSummary from './UsageSummary.vue'

const props = defineProps<{
  customer: any
  dirty: boolean
  locked?: boolean
  canDownload?: boolean
  downloading?: boolean
  canReverify?: boolean
  submitting?: boolean
}>()

const emit = defineEmits<{
  (e: 'reverify'): void
  (e: 'select-tab', tab: CustomerDetailTabKey): void
  (e: 'document', category: DownloadableDocument, action: DocumentAction): void
}>()

const lastClicked = ref<{ category: DownloadableDocument; action: DocumentAction } | null>(null)

const MISSING_LABELS: Record<CustomerTabMissingKey, string> = {
  corporate: 'Data perusahaan',
  address: 'Alamat (Head Office/NPWP)',
  payment: 'Pembayaran & bank',
  contact: 'Person In Charge',
  documents: 'Dokumen NIB/NPWP',
  review_answers: 'Jawaban review',
  credit_request: 'Pengajuan kredit',
  lcr_sites: 'Belum ada site',
  lcr_approval: 'Menunggu approval LCR',
}

const REQUIREMENTS: {
  key: 'data_customer' | 'review' | 'credit'
  tab: CustomerDetailTabKey
  label: string
  doc: DownloadableDocument
}[] = [
    { key: 'data_customer', tab: 'data', label: 'Data Customer', doc: 'data-customer' },
    { key: 'review', tab: 'review', label: 'Sales Review', doc: 'sales-review' },
    { key: 'credit', tab: 'credit', label: 'Credit Application / TOP', doc: 'credit-application' },
  ]

const PREVIEW_BUTTON_CLASS =
  'inline-flex items-center gap-1 hover:bg-slate-100 disabled:opacity-50 px-2 py-1 rounded-lg text-caption !text-slate-600 disabled:cursor-not-allowed'

const verification = computed<CustomerLatestVerification | null>(() => props.customer?.latest_verification ?? null)
const tabMissing = computed<CustomerTabMissing | undefined>(() => props.customer?.tab_missing)
const creditPosition = computed<CustomerCreditPosition | null>(() => {
  const position = props.customer?.credit_position ?? null
  return position && position.limit !== null ? position : null
})
const approved = computed(() => props.customer?.latest_approved_verification ?? null)
const showVerifiedLockInfo = computed(() => !!props.locked && verification.value?.status !== 'in_review')

const verificationSteps = computed<StepItem[]>(() => {
  const v = verification.value
  const submitted = !!v?.submitted_at
  const decisionStatus: StepItem['status'] = !submitted
    ? 'pending'
    : v?.status === 'approved'
      ? 'completed'
      : v?.status === 'rejected'
        ? 'rejected'
        : 'active'

  let decisionDescription = 'Menunggu verifikasi'
  if (!submitted) decisionDescription = 'Belum diverifikasi'
  else if (v?.status === 'approved' || v?.status === 'rejected') {
    decisionDescription = actorLine(v.reviewed_by?.name, v.reviewed_at)
  }

  return [
    { title: 'Dibuat', status: 'completed', description: formatDateTime(props.customer?.created_at) || '-' },
    {
      title: 'Diajukan',
      status: submitted ? 'completed' : 'pending',
      description: submitted ? actorLine(v?.submitted_by?.name, v?.submitted_at) : 'Belum diajukan',
    },
    {
      title: 'Diverifikasi',
      status: decisionStatus,
      description: decisionDescription,
      note: decisionStatus === 'rejected' && v?.reject_note ? v.reject_note : undefined,
    },
  ]
})

const requirementRows = computed(() =>
  REQUIREMENTS.map((item) => ({
    ...item,
    state: (props.customer?.tab_status?.[item.key] ?? 'empty') as CustomerTabState,
    missing: tabMissing.value?.[item.key] ?? [],
  })),
)

const completeCount = computed(() => requirementRows.value.filter((row) => row.state === 'complete').length)

const lcrState = computed<CustomerTabState>(() => props.customer?.tab_status?.lcr ?? 'empty')
const lcrSummaryText = computed(() => {
  const summary = props.customer?.lcr_summary as CustomerLcrSummary | undefined
  if (!summary || summary.total === 0) return 'Belum ada data LCR'

  return [
    `${summary.total} data LCR`,
    summary.approved > 0 && `${summary.approved} disetujui`,
    summary.in_progress > 0 && `${summary.in_progress} menunggu verifikasi`,
    summary.rejected > 0 && `${summary.rejected} ditolak`,
    summary.not_started > 0 && `${summary.not_started} belum diajukan`,
  ]
    .filter(Boolean)
    .join('; ')
})

function emitDocument(category: DownloadableDocument, action: DocumentAction): void {
  lastClicked.value = { category, action }
  emit('document', category, action)
}

function isBusy(category: DownloadableDocument, action: DocumentAction): boolean {
  return !!props.downloading && lastClicked.value?.category === category && lastClicked.value?.action === action
}

function actorLine(name?: string | null, at?: string | null): string {
  return [name, formatDateTime(at)].filter(Boolean).join(' · ') || '-'
}</script>
