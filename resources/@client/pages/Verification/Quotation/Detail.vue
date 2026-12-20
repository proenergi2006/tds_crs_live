<template>
  <div class="page-content-wrapper print-desktop">
    <div class="flex flex-col gap-4 intro-x">
      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary">
        <Lucide icon="Loader" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data penawaran...</span>
      </div>

      <div v-else-if="loadFailed" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Gagal memuat data penawaran</h3>
        <p class="text-body">Muat ulang halaman atau kembali ke halaman sebelumnya.</p>
      </div>

      <template v-else-if="isLoaded">
        <QuotationDetailHeader :quotation="quotation">
          <template #actions>
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <Button variant="white" @click="previewLangDialogOpen = true">
              <Lucide icon="Printer" class="mr-2 w-4 h-4" />
              Preview PDF
            </Button>
          </template>

          <template #phone-actions>
            <ActionMenu button-variant="white" title="Aksi" :actions="phoneMenuActions" />
          </template>
        </QuotationDetailHeader>

        <SidebarLayout
          width="narrow"
          sidebar-first-on-mobile
          sidebar-label="Status dan keputusan"
          :sticky="stickySidebar"
          class="print:grid-cols-[minmax(0,1fr)_360px]"
        >
          <template #default>
            <QuotationInfoCard :quotation="quotation" />
            <QuotationProductPriceCard :quotation="quotation" />
            <div v-if="hasRefund" class="grid items-stretch gap-4 lg:grid-cols-2 print:grid-cols-2">
              <div class="flex flex-col gap-4">
                <QuotationDeliveryCard :quotation="quotation" />
                <QuotationTermsCard :quotation="quotation" />
              </div>
              <QuotationRefundCard :quotation="quotation" class="h-full" />
            </div>
            <template v-else>
              <QuotationDeliveryCard :quotation="quotation" />
              <QuotationTermsCard :quotation="quotation" />
            </template>
            <QuotationNotesCard :catatan="quotation.catatan" :syarat-ketentuan="quotation.syarat_ketentuan" />
          </template>

          <template #sidebar>
            <ActionCard
              class="print-hide"
              :variant="actionCard.variant"
              :icon="actionCard.icon"
              :overline="actionCard.overline"
              :title="actionCard.title"
              :description="actionCard.description"
            >
              <template v-if="quotation.can_verify || decisionNote" #default>
                <template v-if="quotation.can_verify">
                  <Alert v-if="isExpired" variant="soft-warning" class="flex items-start gap-2 !px-4 !py-3 text-caption">
                    <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
                    <span>
                      Masa berlaku penawaran sudah lewat. Penawaran tidak bisa disetujui. Tolak agar Marketing membuat
                      penawaran baru.
                    </span>
                  </Alert>

                  <div ref="noteFieldRef">
                    <FormLabel for="verification-note">Catatan (wajib untuk Tolak)</FormLabel>
                    <FormTextarea
                      id="verification-note"
                      v-model="note"
                      placeholder="Masukkan catatan..."
                      :rows="3"
                      :aria-invalid="!!noteError"
                      :class="noteError ? '!border-danger' : ''"
                    />
                    <p v-if="noteError" class="mt-1 text-caption !text-danger">{{ noteError }}</p>
                  </div>

                  <div class="flex gap-2">
                    <Button
                      variant="primary"
                      class="inline-flex justify-center items-center gap-2 flex-1"
                      :disabled="isExpired"
                      @click="approveDialogOpen = true"
                    >
                      <Lucide icon="Check" class="w-4 h-4" />
                      Setujui
                    </Button>
                    <Button
                      variant="danger"
                      class="inline-flex justify-center items-center gap-2 flex-1"
                      @click="openRejectDialog"
                    >
                      <Lucide icon="X" class="w-4 h-4" />
                      Tolak
                    </Button>
                  </div>
                </template>

                <p v-else class="bg-surface/70 px-3 py-2 rounded-lg break-words whitespace-pre-line text-body">
                  {{ decisionNote }}
                </p>
              </template>

              <template v-if="stepProgress" #secondary>
                <span class="text-caption">Langkah {{ stepProgress.current }} dari {{ stepProgress.total }}</span>
                <Button
                  v-if="isBelowDesktop && historySteps.length > 0"
                  variant="outline-secondary"
                  class="inline-flex items-center gap-1.5 min-h-11"
                  aria-haspopup="dialog"
                  @click="historyOpen = true"
                >
                  Riwayat
                  <Lucide icon="ChevronUp" class="w-4 h-4" />
                </Button>
              </template>
            </ActionCard>

            <CardSection
              v-if="historySteps.length > 0"
              title="Riwayat persetujuan"
              :class="isBelowDesktop && 'hidden print:block'"
            >
              <Stepper :steps="historySteps" direction="vertical" size="md" />
            </CardSection>

            <QuotationDetailSummary :quotation="quotation" />
          </template>
        </SidebarLayout>
      </template>
    </div>
  </div>

  <QuotationHistorySheet :open="historyOpen" :steps="historySteps" @close="historyOpen = false" />

  <ConfirmDialog
    :open="approveDialogOpen"
    title="Setujui Penawaran?"
    description="Pastikan seluruh data penawaran sudah benar sebelum menyetujui."
    confirm-text="Ya, Disetujui"
    icon="Check"
    icon-class="bg-primary/10 text-primary"
    variant="primary"
    :loading="approveLoading"
    @close="approveDialogOpen = false"
    @confirm="submitApproval"
  />

  <ConfirmDialog
    :open="rejectDialogOpen"
    title="Tolak Penawaran?"
    description="Penawaran akan ditolak."
    confirm-text="Ya, Tolak"
    icon="X"
    icon-class="bg-danger/10 text-danger"
    variant="danger"
    :loading="rejectLoading"
    @close="rejectDialogOpen = false"
    @confirm="submitRejection"
  />

  <QuotationPdfDialog
    :open="previewLangDialogOpen"
    :loading="previewLoading"
    @close="previewLangDialogOpen = false"
    @submit="preview"
  />
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import { FormLabel, FormTextarea } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from '@/components/SystemDesign/Data/ActionMenu.vue'
import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import ActionCard from '@/components/SystemDesign/Page/ActionCard.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import type { CardVariant } from '@/components/SystemDesign/Page/cardVariants'
import SidebarLayout from '@/components/SystemDesign/Page/SidebarLayout.vue'
import Stepper from '@/components/SystemDesign/Stepper/Stepper.vue'
import { useViewport } from '@/composables/useViewport'
import { formatCurrency, formatDateTime, toDateKey, todayDateKey } from '@/utils/format'
import { openPdfLoadingTab } from '@/utils/pdfPreviewTab'
import { actionErrorMessage, redirectToErrorPage } from '@/utils/http-error-route'
import type { ApiResponse, QuotationApprovalStep, QuotationDetail } from '@/types'
import QuotationDeliveryCard from '@/pages/Quotation/components/QuotationDeliveryCard.vue'
import QuotationDetailSummary from '@/pages/Quotation/components/QuotationDetailSummary.vue'
import QuotationDetailHeader from '@/pages/Quotation/components/QuotationDetailHeader.vue'
import QuotationHistorySheet from '@/pages/Quotation/components/QuotationHistorySheet.vue'
import QuotationInfoCard from '@/pages/Quotation/components/QuotationInfoCard.vue'
import QuotationNotesCard from '@/pages/Quotation/components/QuotationNotesCard.vue'
import QuotationPdfDialog from '@/pages/Quotation/components/QuotationPdfDialog.vue'
import QuotationProductPriceCard from '@/pages/Quotation/components/QuotationProductPriceCard.vue'
import QuotationRefundCard from '@/pages/Quotation/components/QuotationRefundCard.vue'
import QuotationTermsCard from '@/pages/Quotation/components/QuotationTermsCard.vue'
import { buildQuotationHistorySteps, quotationStepProgress } from '@/pages/Quotation/approvalHistory'
import {
  QUOTATION_STATUS,
  isQuotationSidebarSticky,
  marginPercentText,
  quotationStatusLabel,
} from '@/pages/Quotation/status'
import { QUOTATION_VERIFICATION_DETAIL } from './config'

const route = useRoute()
const router = useRouter()
const { success, error: notifyError } = useNotification()
const { isPhone, isTabletPortrait } = useViewport()

const quotation = ref<any>({})
const loading = ref(false)
const loadFailed = ref(false)
const note = ref('')
const noteError = ref('')
const noteFieldRef = ref<HTMLDivElement | null>(null)
const approveDialogOpen = ref(false)
const approveLoading = ref(false)
const rejectDialogOpen = ref(false)
const rejectLoading = ref(false)
const previewLangDialogOpen = ref(false)
const previewLoading = ref(false)
const historyOpen = ref(false)

const id = computed(() => Number(route.params.id))

const isLoaded = computed<boolean>(() => !loading.value && !loadFailed.value && !!quotation.value.id)

const isExpired = computed<boolean>(() => {
  const to = toDateKey(quotation.value.sampai_dengan)
  return !!to && to < todayDateKey()
})

const stickySidebar = computed<boolean>(() => isQuotationSidebarSticky(quotation.value.approval_attempts))

const hasRefund = computed<boolean>(() =>
  (quotation.value.items ?? []).some((item: { refund_per_unit: number }) => item.refund_per_unit > 0),
)

const isBelowDesktop = computed<boolean>(() => isPhone.value || isTabletPortrait.value)

const historySteps = computed(() => (quotation.value.id ? buildQuotationHistorySteps(quotation.value) : []))

const stepProgress = computed(() => quotationStepProgress(historySteps.value))

const phoneMenuActions = computed<RowAction[]>(() => [
  { key: 'back', label: 'Kembali', icon: 'ArrowLeft', onClick: goBack },
  { key: 'preview-pdf', label: 'Preview PDF', icon: 'Printer', onClick: () => (previewLangDialogOpen.value = true) },
])

const isDecided = computed<boolean>(
  () => quotation.value.status === QUOTATION_STATUS.Approved || quotation.value.status === QUOTATION_STATUS.Rejected,
)

const latestDecision = computed<QuotationApprovalStep | null>(() => {
  const { status, approval_attempts }: Partial<QuotationDetail> = quotation.value
  const steps = (approval_attempts ?? []).flatMap((attempt) => attempt.steps ?? [])

  return [...steps].reverse().find((step) => step.approval_status === status) ?? null
})

const decisionNote = computed<string>(() => (isDecided.value ? (latestDecision.value?.note?.trim() ?? '') : ''))

const decisionSummary = computed<string>(() => {
  const q: Partial<QuotationDetail> = quotation.value

  return [
    q.margin_net_total != null ? `Margin bersih ${formatCurrency(q.margin_net_total)}` : '',
    q.margin_net_percent != null ? `${marginPercentText(q.margin_net_percent)} terhadap DPP` : '',
  ]
    .filter(Boolean)
    .join(' · ')
})

const actionCard = computed<{
  variant: CardVariant
  icon: string
  overline: string
  title: string
  description: string
}>(() => {
  const q: Partial<QuotationDetail> = quotation.value

  if (q.can_verify) {
    return {
      variant: 'soft-secondary',
      icon: 'ClipboardCheck',
      overline: 'Perlu tindakan Anda',
      title: 'Keputusanmu',
      description: decisionSummary.value,
    }
  }

  if (isDecided.value) {
    const isApproved = q.status === QUOTATION_STATUS.Approved
    const decision = latestDecision.value

    return {
      variant: isApproved ? 'soft-success' : 'soft-danger',
      icon: isApproved ? 'CheckCircle2' : 'XCircle',
      overline: 'Keputusan',
      title: isApproved ? 'Penawaran disetujui' : 'Penawaran ditolak',
      description: [decision?.description, formatDateTime(decision?.timestamp)].filter(Boolean).join(' · '),
    }
  }

  if (q.status === QUOTATION_STATUS.WaitingVerification) {
    return {
      variant: 'soft-secondary',
      icon: 'Clock',
      overline: 'Menunggu',
      title: 'Bukan giliranmu',
      description: [
        'Penawaran ini',
        `menunggu ${q.verifier_role ?? 'verifikator lain'}`,
      ]
        .filter(Boolean)
        .join(' '),
    }
  }

  return {
    variant: 'soft-secondary',
    icon: 'Info',
    overline: 'Status',
    title: quotationStatusLabel(q.display_status),
    description: '',
  }
})

watch(
  () => route.fullPath,
  () => {
    if (route.params.id === undefined) return
    resetDecisionForm()
    if (Number.isInteger(id.value) && id.value > 0) fetchQuotation()
    else redirectToErrorPage(router, 404)
  },
  { immediate: true },
)

watch(isBelowDesktop, (below) => {
  if (!below) historyOpen.value = false
})

watch(note, () => (noteError.value = ''))

async function fetchQuotation() {
  loading.value = true
  loadFailed.value = false

  try {
    const { data } = await axios.get<ApiResponse<any>>(`/api${QUOTATION_VERIFICATION_DETAIL.fetchEndpoint}/${id.value}`)
    quotation.value = data.data
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return
    loadFailed.value = true
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal memuat data penawaran.')
  } finally {
    loading.value = false
  }
}

async function openRejectDialog() {
  if (note.value.trim()) {
    rejectDialogOpen.value = true
    return
  }

  noteError.value = 'Catatan wajib diisi untuk menolak penawaran.'
  notifyError('Gagal', 'Harap periksa isian Anda.')
  await nextTick()
  noteFieldRef.value?.querySelector('textarea')?.focus()
}

async function submitApproval() {
  approveLoading.value = true
  try {
    const { data } = await axios.patch<ApiResponse<null>>(
      `/api${QUOTATION_VERIFICATION_DETAIL.verifyEndpoint(id.value)}`,
      { catatan: note.value.trim() || 'Tanpa catatan' },
    )
    resetDecisionForm()
    success('Berhasil', data.message || 'Penawaran disetujui.')
    fetchQuotation()
  } catch (e: any) {
    handleDecisionError(e, 'Gagal memverifikasi penawaran.')
  } finally {
    approveLoading.value = false
  }
}

async function submitRejection() {
  rejectLoading.value = true
  try {
    const { data } = await axios.patch<ApiResponse<null>>(
      `/api${QUOTATION_VERIFICATION_DETAIL.rejectEndpoint(id.value)}`,
      { catatan: note.value.trim() },
    )
    resetDecisionForm()
    success('Ditolak', data.message || 'Penawaran ditolak.')
    fetchQuotation()
  } catch (e: any) {
    handleDecisionError(e, 'Gagal menolak penawaran.')
  } finally {
    rejectLoading.value = false
  }
}

function handleDecisionError(e: any, fallback: string) {
  approveDialogOpen.value = false
  rejectDialogOpen.value = false
  noteError.value = e.response?.data?.errors?.catatan?.[0] ?? ''
  notifyError('Gagal', actionErrorMessage(e, fallback))
  if ([403, 409].includes(e.response?.status)) fetchQuotation()
}

function resetDecisionForm() {
  note.value = ''
  noteError.value = ''
  approveDialogOpen.value = false
  rejectDialogOpen.value = false
}

async function preview(payload: { lang: 'id' | 'en' }) {
  previewLoading.value = true
  const previewTab = openPdfLoadingTab()
  try {
    const response = await axios.get(`/api${QUOTATION_VERIFICATION_DETAIL.fetchEndpoint}/${id.value}/preview`, {
      params: { lang: payload.lang },
      responseType: 'blob',
    })
    const url = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
    if (previewTab) {
      previewTab.location.href = url
    } else {
      window.open(url, '_blank')
    }
    setTimeout(() => URL.revokeObjectURL(url), 60000)
    previewLangDialogOpen.value = false
  } catch {
    previewTab?.close()
    notifyError('Gagal', 'Gagal membuka preview PDF')
  } finally {
    previewLoading.value = false
  }
}

function goBack() {
  router.back()
}
</script>
