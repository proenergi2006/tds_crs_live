<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-x">
      <PageHeader variant="plain" title="Detail Quotation"
        description="Rincian harga, pengiriman, dan status persetujuan penawaran.">
        <template #action>
          <div class="flex items-center gap-2">
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu v-if="quotation.id" variant="labeled" button-variant="white" title="Aksi" hide-when-empty
              :actions="menuActions" />
          </div>
        </template>
      </PageHeader>

      <div v-if="loading && !quotation.id" class="flex justify-center items-center gap-3 min-h-[320px] text-slate-500">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat Quotation…</span>
      </div>

      <div v-else-if="!quotation.id" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-rose-50 rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-rose-500" />
        </div>
        <h3 class="text-section-title">Quotation tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
        <Button variant="outline-secondary" @click="goBack">
          <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
          Kembali ke daftar
        </Button>
      </div>

      <template v-else>
        <QuotationHero :quotation="quotation" />

        <Alert v-if="pageAlert" :variant="pageAlert.variant" class="flex items-start gap-2 whitespace-pre-line">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>{{ pageAlert.text }}</span>
        </Alert>

        <SidebarLayout width="narrow" sidebar-first-on-mobile sidebar-label="Status dan aksi" :sticky="stickySidebar">
          <template #default>
            <QuotationItemsCard :quotation="quotation" />
            <QuotationTermsCard :quotation="quotation" />
            <QuotationNotesCard :catatan="quotation.catatan" :syarat-ketentuan="quotation.syarat_ketentuan" />
          </template>

          <template #sidebar>
            <QuotationPriceSummary :summary="priceSummary" :refund="refundSummary" />

            <ActionCard :variant="actionCard.variant" :icon="actionCard.icon" :overline="actionCard.overline"
              :title="actionCard.title" :description="actionCard.description">
              <Button v-if="canSubmit" variant="primary" class="inline-flex justify-center items-center gap-2 w-full"
                @click="ajukanDialogOpen = true">
                <Lucide icon="Send" class="w-4 h-4" />
                Ajukan Verifikasi
              </Button>
              <Button v-if="canCreatePoCustomer" variant="primary"
                class="inline-flex justify-center items-center gap-2 w-full" @click="openCreatePoCustomer">
                <Lucide icon="ShoppingCart" class="w-4 h-4" />
                Buat PO Customer
              </Button>
              <Button v-if="canClone" :variant="canSubmit ? 'outline-primary' : 'primary'"
                class="inline-flex justify-center items-center gap-2 w-full" @click="openClone">
                <Lucide icon="Copy" class="w-4 h-4" />
                {{ isDraft ? 'Buat Quotation baru dari ini' : 'Buat dari penawaran ini' }}
              </Button>

              <template #secondary>
                <button type="button" class="inline-flex items-center gap-1.5 !text-slate-600 hover:!text-slate-900 text-body-strong"
                  @click="previewLangDialogOpen = true">
                  <Lucide icon="Printer" class="w-3.5 h-3.5" />
                  Preview PDF
                </button>
                <button v-if="canReopen" type="button"
                  class="inline-flex items-center gap-1.5 !text-rose-600 hover:!text-rose-700 text-body-strong"
                  @click="reopenDialog.isOpen.value = true">
                  <Lucide icon="Undo2" class="w-3.5 h-3.5" />
                  Kembalikan ke Draft
                </button>
              </template>
            </ActionCard>
          </template>
        </SidebarLayout>
      </template>
    </div>
  </div>

  <ConfirmDialog :open="ajukanDialogOpen" title="Ajukan Penawaran?"
    description="Setelah diajukan, penawaran dikirim untuk diverifikasi. Pastikan seluruh data sudah benar."
    confirm-text="Ya, Ajukan" icon="Send" icon-class="bg-primary/10 text-primary" variant="primary"
    :loading="ajukanLoading" @close="ajukanDialogOpen = false" @confirm="submitQuotation" />

  <ConfirmDialog :open="reopenDialog.isOpen.value" title="Kembalikan ke Draft?"
    description="Penawaran kembali ke Draft dengan nomor yang sama. Riwayat verifikasi ditutup dan penawaran perlu diajukan ulang."
    confirm-text="Ya, kembalikan" icon="Undo2" icon-class="bg-warning/10 text-warning" variant="warning"
    :loading="reopenDialog.isLoading.value" :confirm-disabled="!reopenDialog.catatan.value.trim()"
    @close="closeReopenDialog" @confirm="submitReopen">
    <FormLabel>Alasan
      <RequiredAsterisk />
    </FormLabel>
    <FormTextarea v-model="reopenDialog.catatan.value" placeholder="Masukkan alasan pengembalian..." :rows="3"
      :maxlength="1000" />
  </ConfirmDialog>

  <DeleteRecordDialog :open="deleteDialog.isOpen.value" :title="`Hapus Penawaran ${quotation.nomor_penawaran ?? ''}`"
    :loading="deleteDialog.isLoading.value" @close="deleteDialog.isOpen.value = false" @confirm="submitDelete" />

  <QuotationDetailsEditModal :open="detailsEditOpen" :quotation="quotation" @close="detailsEditOpen = false"
    @saved="onDetailsSaved" />

  <QuotationPdfDialog :open="previewLangDialogOpen" :loading="previewLoading" @close="previewLangDialogOpen = false"
    @submit="preview" />
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import { FormLabel, FormTextarea } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from '@/components/SystemDesign/Data/ActionMenu.vue'
import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import RequiredAsterisk from '@/components/SystemDesign/Form/RequiredAsterisk.vue'
import ActionCard from '@/components/SystemDesign/Page/ActionCard.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import SidebarLayout from '@/components/SystemDesign/Page/SidebarLayout.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { createResourceApi } from '@/utils/resourceApi'
import { openPdfLoadingTab } from '@/utils/pdfPreviewTab'
import { FORBIDDEN_ACTION_MESSAGE, actionErrorMessage, redirectToErrorPage } from '@/utils/http-error-route'
import { canManageQuotationBrand } from '@/utils/quotation-brand'
import type { ApiResponse, QuotationApprovalStep, QuotationPriceSummaryData, QuotationRefundSummary } from '@/types'
import QuotationDetailsEditModal from './components/QuotationDetailsEditModal.vue'
import QuotationHero from './components/QuotationHero.vue'
import QuotationItemsCard from './components/QuotationItemsCard.vue'
import QuotationNotesCard from './components/QuotationNotesCard.vue'
import QuotationPdfDialog from './components/QuotationPdfDialog.vue'
import QuotationPriceSummary from './components/QuotationPriceSummary.vue'
import QuotationTermsCard from './components/QuotationTermsCard.vue'
import { buildQuotationRowActions } from './rowActions'

const router = useRouter()
const route = useRoute()
const { success, error } = useNotification()
const auth = useAuthStore()
const quotationApi = createResourceApi('/quotations')

const QUOTATION_API_BASE = '/api/quotations'

const quotation = ref<any>({})
const loading = ref(true)
const ajukanLoading = ref(false)
const ajukanDialogOpen = ref(false)
const detailsEditOpen = ref(false)
const previewLangDialogOpen = ref(false)
const previewLoading = ref(false)
const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
}
const reopenDialog = {
  isOpen: ref(false),
  catatan: ref(''),
  isLoading: ref(false),
}

const id = computed(() => Number(route.params.id))

const canManage = computed<boolean>(() => quotation.value.can_manage === true)

const canEditDetails = computed<boolean>(() => quotation.value.can_edit_details === true)

const canReopen = computed<boolean>(() => quotation.value.can_reopen === true)

const isDraft = computed<boolean>(() => quotation.value.display_status === 'draft')

const isPeriodExpiredDraft = computed<boolean>(() => isDraft.value && quotation.value.is_period_expired === true)

const canClone = computed<boolean>(() =>
  quotation.value.brand
    ? canManageQuotationBrand(auth.can, quotation.value.brand) &&
    (['rejected', 'expired'].includes(quotation.value.display_status) || isPeriodExpiredDraft.value)
    : false,
)

const canCreatePoCustomer = computed<boolean>(
  () =>
    quotation.value.display_status === 'approved' &&
    quotation.value.is_period_expired !== true &&
    canManageQuotationBrand(auth.can, quotation.value.brand),
)

const canSubmit = computed<boolean>(() => isDraft.value && canManage.value)

const actionCard = computed<{
  variant: 'soft-primary' | 'soft-secondary'
  icon: string
  overline: string
  title: string
  description: string
}>(() => {
  const needsAction = canSubmit.value || canCreatePoCustomer.value || canClone.value
  const status = quotation.value.display_status

  if (canCreatePoCustomer.value) {
    return {
      variant: 'soft-primary',
      icon: 'ArrowRight',
      overline: 'Perlu tindakan Anda',
      title: 'Penawaran disetujui',
      description: 'Buat PO Customer selama periode harga masih berlaku.',
    }
  }

  if (status === 'rejected') {
    return {
      variant: needsAction ? 'soft-primary' : 'soft-secondary',
      icon: 'XCircle',
      overline: needsAction ? 'Perlu tindakan Anda' : 'Status',
      title: 'Penawaran ditolak',
      description: needsAction ? 'Buat penawaran baru dari penawaran ini bila masih diperlukan.' : '',
    }
  }

  if (status === 'expired' || isPeriodExpiredDraft.value) {
    return {
      variant: needsAction ? 'soft-primary' : 'soft-secondary',
      icon: 'CalendarX',
      overline: needsAction ? 'Perlu tindakan Anda' : 'Status',
      title: status === 'expired' ? 'Penawaran kedaluwarsa' : 'Periode harga tidak aktif',
      description: needsAction ? 'Buat penawaran baru dari penawaran ini.' : '',
    }
  }

  if (isDraft.value) {
    return {
      variant: needsAction ? 'soft-primary' : 'soft-secondary',
      icon: 'Send',
      overline: needsAction ? 'Perlu tindakan Anda' : 'Status',
      title: 'Draft',
      description: needsAction ? 'Pastikan produk, harga, dan pengiriman sudah benar sebelum diajukan.' : '',
    }
  }

  if (status === 'waiting_verification') {
    return {
      variant: 'soft-secondary',
      icon: 'Clock',
      overline: 'Menunggu',
      title: 'Sedang diverifikasi',
      description: 'Belum ada tindakan yang perlu dilakukan.',
    }
  }

  return { variant: 'soft-secondary', icon: 'CheckCircle2', overline: 'Status', title: 'Penawaran disetujui', description: '' }
})

const menuActions = computed<RowAction[]>(() => {
  if (!quotation.value.id) return []

  const managementActions = buildQuotationRowActions(quotation.value, {
    remove: () => (deleteDialog.isOpen.value = true),
  }).filter((action) => action.key !== 'create-po-customer')

  return [
    ...managementActions,
    {
      key: 'edit-info',
      label: 'Edit Info',
      icon: 'Edit3',
      onClick: () => (detailsEditOpen.value = true),
      visible: canEditDetails.value,
    },
  ]
})

const priceSummary = computed<QuotationPriceSummaryData>(() => {
  const q = quotation.value
  const items: any[] = q.items ?? []

  return {
    itemCount: items.length,
    totalVolume: items.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0),
    material: Number(q.subtotal_material),
    transport: Number(q.transport_total),
    dpp: Number(q.dpp),
    ppnRate: Number(q.ppn_rate),
    ppn: Number(q.ppn),
    total: Number(q.total),
  }
})

const refundSummary = computed<QuotationRefundSummary | null>(() => {
  const q = quotation.value
  if (!(Number(q.refund_per_unit) > 0)) return null

  return {
    refundPerUnit: Number(q.refund),
    otherCostPerUnit: Number(q.other_cost),
    totalPerUnit: Number(q.refund_per_unit),
    totalRefund: Number(q.refund_total),
  }
})

const rejectionReason = computed<string | null>(() => {
  const attempts: { steps?: QuotationApprovalStep[] }[] = quotation.value.approval_attempts ?? []
  const steps = attempts[attempts.length - 1]?.steps ?? []
  const rejected = steps.find((step) => step.status === 'rejected')

  return rejected?.note?.trim() || rejected?.description?.trim() || null
})

const pageAlert = computed<{ variant: 'soft-danger' | 'soft-warning'; text: string } | null>(() => {
  const status = quotation.value.display_status

  if (status === 'rejected') {
    return {
      variant: 'soft-danger',
      text: rejectionReason.value ? `Quotation ditolak.\n${rejectionReason.value}` : 'Quotation ditolak.',
    }
  }

  if (status === 'expired') {
    return {
      variant: 'soft-warning',
      text: 'Quotation sudah kedaluwarsa. Buat Quotation baru dari ini.',
    }
  }

  if (isPeriodExpiredDraft.value) {
    return {
      variant: 'soft-warning',
      text: 'Periode harga sudah tidak aktif. Buat Quotation baru dari ini.',
    }
  }

  return null
})

const stickySidebar = computed<boolean>(() => (quotation.value.approval_attempts?.length ?? 0) <= 1)

watch(
  () => route.fullPath,
  () => {
    if (route.params.id === undefined) return
    if (Number.isInteger(id.value) && id.value > 0) fetchQuotation()
    else redirectToErrorPage(router, 404)
  },
  { immediate: true },
)

async function fetchQuotation() {
  loading.value = true
  try {
    const { data }: { data: ApiResponse<any> } = await quotationApi.getById(id.value)
    quotation.value = data.data
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return
    error('Gagal', e.response?.data?.message || 'Gagal memuat detail penawaran')
  } finally {
    loading.value = false
  }
}

async function submitQuotation() {
  ajukanLoading.value = true
  try {
    const { data } = await axios.patch<ApiResponse<null>>(`${QUOTATION_API_BASE}/${id.value}/submit`)
    ajukanDialogOpen.value = false
    success('Berhasil Diajukan', data.message || 'Penawaran berhasil diajukan untuk verifikasi.')
    await fetchQuotation()
  } catch (e: any) {
    error('Gagal', actionErrorMessage(e, 'Gagal mengajukan penawaran'))
  } finally {
    ajukanLoading.value = false
  }
}

async function submitReopen() {
  const catatan = reopenDialog.catatan.value.trim()
  if (!catatan) {
    error('Gagal', 'Alasan wajib diisi.')
    return
  }

  reopenDialog.isLoading.value = true
  try {
    const { data } = await axios.patch<ApiResponse<unknown>>(`${QUOTATION_API_BASE}/${id.value}/reopen`, { catatan })
    closeReopenDialog()
    success('Berhasil', data.message || 'Penawaran dikembalikan ke Draft.')
    await fetchQuotation()
  } catch (e: any) {
    closeReopenDialog()
    error(
      'Gagal',
      e.response?.data?.errors?.catatan?.[0] ?? actionErrorMessage(e, 'Gagal mengembalikan penawaran ke Draft.'),
    )
    if ([403, 409].includes(e.response?.status)) await fetchQuotation()
  } finally {
    reopenDialog.isLoading.value = false
  }
}

async function submitDelete() {
  deleteDialog.isLoading.value = true
  try {
    const { data } = await axios.delete<ApiResponse<null>>(`${QUOTATION_API_BASE}/${id.value}`)
    deleteDialog.isOpen.value = false
    success('Berhasil', data.message || 'Penawaran berhasil dihapus.')
    router.push({ name: 'quotations.index' })
  } catch (e: any) {
    deleteDialog.isOpen.value = false
    error('Gagal', actionErrorMessage(e, 'Gagal menghapus penawaran.'))
  } finally {
    deleteDialog.isLoading.value = false
  }
}

function closeReopenDialog() {
  reopenDialog.isOpen.value = false
  reopenDialog.catatan.value = ''
}

async function preview(payload: { lang: 'id' | 'en' }) {
  previewLoading.value = true
  const previewTab = openPdfLoadingTab()
  try {
    const response = await axios.get(`${QUOTATION_API_BASE}/${id.value}/preview`, {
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
  } catch (e: any) {
    previewTab?.close()
    error('Gagal', e.response?.status === 403 ? FORBIDDEN_ACTION_MESSAGE : 'Gagal membuka preview PDF')
  } finally {
    previewLoading.value = false
  }
}

async function onDetailsSaved() {
  detailsEditOpen.value = false
  await fetchQuotation()
}

function goBack() {
  router.push({ name: 'quotations.index' })
}

function openClone() {
  router.push({ name: 'quotations.create', query: { clone_from: String(id.value) } })
}

function openCreatePoCustomer() {
  router.push({ name: 'po-customers.create', query: { quotation_id: String(id.value) } })
}
</script>
