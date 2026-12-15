<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader title="Verifikasi Customer" description="Tinjau data customer dan putuskan approve atau reject."
        variant="plain">
        <template #action>
          <div class="flex flex-wrap justify-end items-center gap-2">
            <Button v-if="canDownloadDocument" variant="outline-primary" @click="downloadModalOpen = true">
              <Lucide icon="Download" class="mr-2 w-4 h-4" />
              Download
            </Button>
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
          </div>
        </template>
      </PageHeader>

      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data verifikasi...</span>
      </div>

      <div v-else-if="bootstrapError"
        class="bg-danger-subtle px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text whitespace-pre-line">
        {{ bootstrapError }}
      </div>

      <Tab.Group v-else-if="detail !== null" :default-index="2">
        <CustomerIdentityCard :title="detail.customer.company_name || '-'" :subtitle="detail.customer.parent_company">
          <template #meta>
            <div class="border-line border-t px-7 py-4">
              <Stepper :steps="verificationSteps" direction="horizontal" />
            </div>
          </template>

          <template #notice>
            <div v-if="detail.status === 'rejected'" class="bg-danger-subtle px-5 py-3 border-danger-border border-t">
              <div class="text-form-label !text-danger-text">Alasan Penolakan</div>
              <div class="text-body !text-danger-text whitespace-pre-line">{{ detail.reject_note || '-' }}</div>
            </div>
          </template>

          <template #tabs>
            <Tab.List variant="link-tabs" class="flex-nowrap gap-1 px-5 min-w-max">
              <Tab v-for="t in TAB_ITEMS" :key="t.label" :full-width="false" v-slot="{ selected }">
                <Tab.Button class="flex items-center gap-2 px-4 py-3 text-body whitespace-nowrap" :class="selected
                  ? 'text-primary border-b-primary font-medium'
                  : 'text-ink-secondary border-b-transparent hover:text-ink hover:border-b-line-strong'">
                  <span>{{ t.label }}</span>
                </Tab.Button>
              </Tab>
            </Tab.List>
          </template>
        </CustomerIdentityCard>

        <Tab.Panels class="mt-4">
          <Tab.Panel>
            <CustomerDataTab :id-customer="detail.customer.id_customer" :customer="detail.customer"
              :show-onboarding-link="false" readonly />
          </Tab.Panel>

          <Tab.Panel>
            <SalesReviewDataTab :id-customer="detail.customer.id_customer" :is-under-review="false" readonly />
          </Tab.Panel>

          <Tab.Panel>
            <SidebarLayout width="narrow" :show-sidebar="isInReview">
              <template #default>
                <CreditDataTab :id-customer="detail.customer.id_customer" :is-under-review="false" readonly
                  :latest-approved-verification="approvedResult" :snapshot="creditRequestSnapshot">
                  <template v-if="isInReview && decisionMode === 'approve'" #approval-limit>
                    <NumberField format="currency" v-model="approvedLimit" :disabled="submitting" />
                  </template>
                  <template v-if="isInReview && decisionMode === 'approve'" #approval-top>
                    <NumberField v-model="approvedTop" suffix="hari" :decimals="0" :disabled="submitting" />
                  </template>
                  <template v-if="isInReview" #financial-review>
                    <RichTextField v-model="financialReview" :disabled="submitting || savingDraft" />
                    <div class="flex justify-end mt-3">
                      <Button variant="outline-secondary" class="inline-flex items-center gap-2"
                        :disabled="submitting || savingDraft" @click="saveFinancialReviewDraft">
                        <Lucide v-if="savingDraft" icon="Loader2" class="w-4 h-4 animate-spin" />
                        Simpan Draft
                      </Button>
                    </div>
                    <div v-if="decisionMode === 'approve'" class="mt-3">
                      <FileUploadField v-model="attachments" multiple accept=".pdf,.jpg,.jpeg,.png" :max-size-mb="2"
                        label="Lampiran" hint="Opsional, mendukung multiple file (2MB per file)."
                        :disabled="submitting" />
                    </div>
                  </template>
                </CreditDataTab>
              </template>

              <template #sidebar>
              <CardSection title="Keputusan">
                <div class="space-y-3">
                  <div class="flex gap-2">
                    <Button type="button" class="flex-1 justify-center items-center gap-2"
                      :variant="decisionMode === 'approve' ? 'primary' : 'outline-secondary'"
                      @click="decisionMode = 'approve'">
                      Approve
                    </Button>
                    <Button type="button" class="flex-1 justify-center items-center gap-2"
                      :variant="decisionMode === 'reject' ? 'danger' : 'outline-secondary'"
                      @click="decisionMode = 'reject'">
                      Reject
                    </Button>
                  </div>

                  <Alert v-if="decisionMode === 'approve' && !lcrAllApproved" variant="soft-warning"
                    class="flex items-start gap-3">
                    <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
                    <span>LCR belum diverifikasi Logistik — silakan koordinasikan dengan tim Logistik. Verifikasi ini
                      tetap
                      bisa dilanjutkan.</span>
                  </Alert>

                  <template v-if="decisionMode === 'reject'">
                    <FormLabel>Alasan Penolakan</FormLabel>
                    <FormTextarea v-model="rejectNote" rows="3" :disabled="submitting" />
                  </template>

                  <Button class="inline-flex justify-center items-center gap-2 w-full"
                    :variant="decisionMode === 'approve' ? 'primary' : 'danger'" :disabled="decisionSubmitDisabled"
                    @click="confirmOpen = true">
                    <Lucide icon="Send" class="w-4 h-4" />
                    Ajukan Keputusan
                  </Button>
                </div>
              </CardSection>
              </template>
            </SidebarLayout>
          </Tab.Panel>

          <Tab.Panel>
            <LcrDataTab :id-customer="detail.customer.id_customer" readonly />
          </Tab.Panel>

          <Tab.Panel>
            <CardSection title="Penawaran">
              <div v-if="quotationsLoading" class="flex justify-center items-center gap-3 min-h-[100px] text-ink-secondary">
                <Lucide icon="Loader2" class="w-5 h-5 animate-spin" />
                <span class="text-body">Memuat Penawaran...</span>
              </div>

              <div v-else-if="quotationsError"
                class="bg-danger-subtle px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text">
                {{ quotationsError }}
              </div>

              <div v-else-if="quotations.length === 0"
                class="flex flex-col items-center gap-2 bg-subtle px-6 py-10 border border-line-strong border-dashed rounded-lg text-center">
                <Lucide icon="Inbox" class="w-6 h-6 text-ink-tertiary" />
                <div class="text-body">Belum ada Penawaran tercatat.</div>
              </div>

              <div v-else class="relative overflow-x-auto">
                <Table bordered sm class="text-body">
                  <Table.Thead class="bg-subtle">
                    <Table.Th class="text-form-label">Nomor Penawaran</Table.Th>
                    <Table.Th class="text-form-label">Masa Berlaku</Table.Th>
                    <Table.Th class="text-form-label text-right">Volume</Table.Th>
                    <Table.Th class="text-form-label text-right">DPP</Table.Th>
                    <Table.Th class="text-form-label text-right">Total Transport</Table.Th>
                  </Table.Thead>
                  <Table.Tbody class="bg-surface">
                    <Table.Tr v-for="p in quotations" :key="p.id">
                      <Table.Td class="text-body-strong font-mono">{{ p.nomor_penawaran || '-' }}</Table.Td>
                      <Table.Td>{{ formatDate(p.masa_berlaku) }} &ndash; {{ formatDate(p.sampai_dengan) }}</Table.Td>
                      <Table.Td class="num-sm text-right">{{ formatNumber(p.total_volume) }}</Table.Td>
                      <Table.Td class="num-sm text-right">{{ formatCurrency(p.dpp) }}</Table.Td>
                      <Table.Td class="num-sm text-right">{{ formatCurrency(p.transport_total) }}</Table.Td>
                    </Table.Tr>
                  </Table.Tbody>
                </Table>
              </div>
            </CardSection>
          </Tab.Panel>

          <Tab.Panel>
            <VerificationHistoryTab :id-verification="idVerification" />
          </Tab.Panel>
        </Tab.Panels>
      </Tab.Group>
    </div>
  </div>

  <ConfirmDialog :open="confirmOpen"
    :title="decisionMode === 'approve' ? 'Setujui verifikasi customer ini?' : 'Tolak verifikasi customer ini?'"
    :description="decisionMode === 'approve'
      ? 'Credit limit dan TOP yang disetujui akan berlaku efektif setelah ini.'
      : 'Marketing akan melihat alasan penolakan dan bisa mengajukan ulang verifikasi.'"
    :confirm-text="decisionMode === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak'"
    :icon="decisionMode === 'approve' ? 'Check' : 'X'"
    :icon-class="decisionMode === 'approve' ? 'bg-primary/10 text-primary' : 'bg-danger/10 text-danger'"
    :variant="decisionMode === 'approve' ? 'primary' : 'danger'" :loading="submitting" @close="confirmOpen = false"
    @confirm="submitDecision" />

  <DocumentDownloadModal :open="downloadModalOpen" :loading="downloadingDocument" :customer-name="detail?.customer?.company_name" @close="downloadModalOpen = false"
    @select="handleDocumentSelect" />
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import Table from '@/components/Base/Table'
import { Tab } from '@/components/Base/Headless'
import { FormLabel, FormTextarea } from '@/components/Base/Form'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import SidebarLayout from '@/components/SystemDesign/Page/SidebarLayout.vue'
import NumberField from '@/components/SystemDesign/Form/NumberField.vue'
import RichTextField from '@/components/SystemDesign/Form/RichTextField.vue'
import FileUploadField from '@/components/SystemDesign/Form/FileUploadField.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import DocumentDownloadModal, { type DownloadableDocument, type DocumentAction } from '@/components/SystemDesign/Dialog/DocumentDownloadModal.vue'
import Stepper, { type StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { formatCurrency, formatDate, formatDateTime, formatNumber } from '@/utils/format'
import { openPdfLoadingTab, downloadPdfBlob } from '@/utils/pdfPreviewTab'

import CustomerIdentityCard from '@/pages/Customer/components/CustomerIdentityCard.vue'
import CustomerDataTab from '@/pages/Customer/components/CustomerDataTab.vue'
import SalesReviewDataTab from '@/pages/Customer/components/SalesReviewDataTab.vue'
import CreditDataTab from '@/pages/Customer/components/CreditDataTab.vue'
import LcrDataTab from '@/pages/Customer/components/LcrDataTab.vue'
import VerificationHistoryTab from './components/VerificationHistoryTab.vue'
import type { FinanceAttachment } from '@/pages/Customer/types'

const route = useRoute()
const router = useRouter()
const { success, error: notifyError } = useNotification()

const TAB_ITEMS = [
  { label: 'Data Customer' },
  { label: 'Sales Review' },
  { label: 'Credit Application / TOP' },
  { label: 'LCR' },
  { label: 'Penawaran' },
  { label: 'Riwayat Verifikasi' },
]

const loading = ref(true)
const bootstrapError = ref<string | null>(null)
const detail = ref<any>(null)

const decisionMode = ref<'approve' | 'reject'>('approve')
const approvedLimit = ref<number | null>(null)
const approvedTop = ref<number | null>(null)
const financialReview = ref<string>('')
const attachments = ref<File[]>([])
const rejectNote = ref<string>('')
const submitting = ref(false)
const savingDraft = ref(false)
const confirmOpen = ref(false)

const downloadModalOpen = ref(false)
const downloadingDocument = ref(false)

const quotations = ref<any[]>([])
const quotationsLoading = ref(true)
const quotationsError = ref<string | null>(null)

const idVerification = computed<number>(() => Number(route.params.id))

const isInReview = computed<boolean>(() => detail.value?.status === 'in_review')
const lcrAllApproved = computed<boolean>(() => detail.value?.lcr?.all_approved === true)
const approvedResult = computed(() =>
  detail.value?.status === 'approved'
    ? {
      approved_limit: detail.value.approved_limit,
      approved_top: detail.value.approved_top,
      financial_review: detail.value.financial_review,
      finance_attachments: (detail.value.finance_attachments ?? []) as FinanceAttachment[],
      reviewed_at: detail.value.reviewed_at,
    }
    : null,
)
const creditRequestSnapshot = computed(() =>
  detail.value
    ? {
      requested_limit: detail.value.requested_limit_snapshot,
      requested_top: detail.value.requested_top_snapshot,
      requested_qty: detail.value.requested_qty_snapshot,
      product_category: detail.value.product_category_snapshot,
    }
    : null,
)
const canDownloadDocument = computed<boolean>(() => detail.value?.status === 'in_review' || detail.value?.status === 'approved')
const verificationSteps = computed<StepItem[]>(() => {
  const d = detail.value
  if (!d) return []

  const decisionStatus: StepItem['status'] = d.status === 'approved' ? 'completed' : d.status === 'rejected' ? 'rejected' : 'active'

  return [
    {
      title: 'Diajukan',
      status: 'completed',
      description: d.submitted_by?.name || undefined,
      timestamp: d.submitted_at ? formatDateTime(d.submitted_at) : undefined,
    },
    {
      title: 'Verifikasi',
      status: decisionStatus,
      description: d.reviewed_by?.name || undefined,
      timestamp: d.reviewed_at ? formatDateTime(d.reviewed_at) : undefined,
    },
  ]
})
const financialReviewEmpty = computed<boolean>(
  () => financialReview.value.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() === '',
)
const decisionSubmitDisabled = computed<boolean>(() =>
  submitting.value
  || (decisionMode.value === 'reject' && !rejectNote.value.trim())
  || (decisionMode.value === 'approve' && financialReviewEmpty.value),
)

watch(() => route.params.id, async (newId, oldId) => {
  if (!newId || newId === oldId) return
  resetCycleState()
  await fetchDetail()
  if (detail.value) {
    fetchQuotations()
  }
})

onMounted(async () => {
  await fetchDetail()
  if (detail.value) {
    fetchQuotations()
  }
})

function resetCycleState(): void {
  decisionMode.value = 'approve'
  approvedLimit.value = null
  approvedTop.value = null
  financialReview.value = ''
  attachments.value = []
  rejectNote.value = ''
  confirmOpen.value = false
  downloadModalOpen.value = false
  submitting.value = false
  savingDraft.value = false
  detail.value = null
  bootstrapError.value = null
  quotations.value = []
  quotationsLoading.value = true
  quotationsError.value = null
}

async function fetchDetail(): Promise<void> {
  const requestedId = idVerification.value
  loading.value = true
  bootstrapError.value = null
  try {
    const { data } = await axios.get(`/api/customer-verifications/${requestedId}`)
    if (requestedId !== idVerification.value) return
    detail.value = data
    if (data.status === 'in_review') financialReview.value = data.financial_review ?? ''
  } catch (e: any) {
    if (requestedId !== idVerification.value) return
    bootstrapError.value = e.response?.data?.message ?? 'Gagal memuat data verifikasi.'
  } finally {
    if (requestedId === idVerification.value) loading.value = false
  }
}

async function fetchQuotations(): Promise<void> {
  const requestedId = idVerification.value
  quotationsLoading.value = true
  quotationsError.value = null
  try {
    const { data } = await axios.get(`/api/customers/${detail.value.customer.id_customer}/quotations`)
    if (requestedId !== idVerification.value) return
    quotations.value = Array.isArray(data?.data) ? data.data : []
  } catch (e: any) {
    if (requestedId !== idVerification.value) return
    quotationsError.value = e.response?.data?.message ?? 'Gagal memuat Penawaran.'
  } finally {
    if (requestedId === idVerification.value) quotationsLoading.value = false
  }
}

async function openDocument(category: DownloadableDocument, action: DocumentAction): Promise<void> {
  const tab = action === 'preview' ? openPdfLoadingTab() : null
  try {
    const response = await axios.get(`/api/customer-verifications/${idVerification.value}/document/${category}`, {
      responseType: 'blob',
    })
    if (action === 'download') {
      downloadPdfBlob(response.data, response.headers['content-disposition'], `${category}.pdf`)
      return
    }

    const url = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
    if (tab) {
      tab.location.href = url
    } else {
      window.open(url, '_blank')
    }
    setTimeout(() => URL.revokeObjectURL(url), 60000)
  } catch {
    // responseType: 'blob' bikin error response ikut jadi Blob juga, .message gak kebaca -- pesan generic aja
    tab?.close()
    notifyError('Gagal', action === 'download' ? 'Gagal mengunduh dokumen KYC.' : 'Gagal membuka dokumen KYC.')
  }
}

async function handleDocumentSelect(category: DownloadableDocument, action: DocumentAction): Promise<void> {
  downloadingDocument.value = true
  try {
    await openDocument(category, action)
  } finally {
    downloadingDocument.value = false
  }
}

async function saveFinancialReviewDraft(): Promise<void> {
  const requestedId = idVerification.value
  savingDraft.value = true
  try {
    const { data } = await axios.patch(`/api/customer-verifications/${requestedId}/financial-review`, {
      financial_review: financialReview.value,
    })
    if (requestedId !== idVerification.value) return
    detail.value.financial_review = data.financial_review
    financialReview.value = data.financial_review ?? ''
    success('Berhasil', 'Draft Financial Review tersimpan.')
  } catch (e: any) {
    if (requestedId !== idVerification.value) return
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal menyimpan draft Financial Review.')
  } finally {
    if (requestedId === idVerification.value) savingDraft.value = false
  }
}

async function submitDecision(): Promise<void> {
  submitting.value = true
  try {
    const formData = new FormData()
    formData.append('_method', 'PATCH')
    formData.append('action', decisionMode.value)
    if (decisionMode.value === 'approve') {
      formData.append('approved_limit', String(approvedLimit.value ?? ''))
      formData.append('approved_top', String(approvedTop.value ?? ''))
      formData.append('financial_review', financialReview.value)
      attachments.value.forEach((file) => formData.append('attachments[]', file))
    } else {
      formData.append('reject_note', rejectNote.value)
      formData.append('financial_review', financialReview.value)
    }

    await axios.post(`/api/customer-verifications/${idVerification.value}/decision`, formData)

    success('Berhasil', decisionMode.value === 'approve' ? 'Verifikasi customer berhasil disetujui.' : 'Verifikasi customer berhasil ditolak.')
    router.push({ name: 'verification.customers.index' })
  } catch (e: any) {
    const status = e.response?.status
    if (status === 409) {
      notifyError('Gagal', 'Siklus ini sudah selesai.')
      router.push({ name: 'verification.customers.index' })
    } else if (status === 422) {
      const errors = e.response?.data?.errors
      if (errors) {
        notifyError('Gagal', (Object.values(errors)[0] as string[] | undefined)?.[0] ?? 'Periksa kembali input Anda.')
      } else {
        notifyError('Gagal', e.response?.data?.message ?? 'Periksa kembali input Anda.')
      }
    } else {
      notifyError('Gagal', e.response?.data?.message ?? 'Gagal memproses keputusan verifikasi.')
    }
  } finally {
    submitting.value = false
    confirmOpen.value = false
  }
}

function goBack(): void {
  router.back()
}
</script>
