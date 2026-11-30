<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="plain" :title="PAGE_TITLE" description="Pesanan customer dan status Sales Confirmation.">
        <template #action>
          <div class="flex items-center gap-2">
            <Button variant="white" @click="goBackToIndex">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu v-if="!loading && poCustomer" variant="labeled" button-variant="white" title="Aksi"
              :actions="buildPoCustomerRowActions(poCustomer, { remove: openDeleteDialog, submitClosure: openClosureModal })" />
          </div>
        </template>
      </PageHeader>

      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-slate-500">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data PO Customer...</span>
      </div>

      <div v-else-if="!poCustomer" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-rose-50 rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-rose-500" />
        </div>
        <h3 class="text-section-title">PO Customer tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke halaman sebelumnya.</p>
      </div>

      <template v-else>
        <PoCustomerHero :po-customer="poCustomer" />

        <Alert v-if="returnedNote" variant="soft-warning">
          Dikembalikan oleh Admin Finance: {{ returnedNote }}
        </Alert>

        <SidebarLayout width="default" sidebar-first-on-mobile sidebar-label="Konteks dan aksi" :sticky="false">
          <template #default>
            <PoCustomerReferenceCard :po-customer="poCustomer" :pdf-loading="previewLoading"
              @open-quotation-pdf="openQuotationPdf">
              <PoCustomerItemsTable :items="poCustomer.items" :totals="poCustomer.totals"
                :progress-items="poCustomer.progress.items" :show-delivery-progress="isSalesConfirmed" />
            </PoCustomerReferenceCard>

            <ClosureHistoryList v-if="decidedClosures.length" :closures="decidedClosures" />
          </template>

          <template #sidebar>
            <PoCustomerNextActionCard v-if="visibleNextAction" :action="visibleNextAction" :processing="processing"
              :variant="visibleNextAction.tone === 'warning' ? 'soft-warning' : 'soft-primary'" @run="runNextAction" />

            <PoCustomerScStatusCard v-if="!isSalesConfirmed" :po-customer="poCustomer" />

            <ClosurePendingPanel v-if="poCustomer.closure" :closure="poCustomer.closure" @decided="load" />

            <DeliveryPlanSection v-if="isSalesConfirmed" ref="deliveryPlanSection" :po-customer-id="poCustomerId"
              :po-customer-status-key="poCustomer.status_key" @changed="load" @loaded="onPlansLoaded" />
          </template>
        </SidebarLayout>

        <ClosureSubmitModal :open="closureModal.isOpen.value" :po-customer-id="poCustomerId" :items="poCustomer.items"
          @close="closureModal.isOpen.value = false" @saved="load" />
      </template>
    </div>

    <DeleteRecordDialog :open="deleteDialog.isOpen.value"
      :title="`Hapus PO Customer ${poCustomer?.customer_po_number ?? ''}`"
      description="PO Customer beserta item dan lampirannya akan dihapus." :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false" @confirm="submitDelete" />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from '@/components/SystemDesign/Data/ActionMenu.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import SidebarLayout from '@/components/SystemDesign/Page/SidebarLayout.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { createResourceApi } from '@/utils/resourceApi'
import { actionErrorMessage, redirectToErrorPage } from '@/utils/http-error-route'
import { openPdfLoadingTab } from '@/utils/pdfPreviewTab'
import type {
  ApiResponse,
  PoCustomerClosure,
  PoCustomerDetail,
  PoCustomerNextAction,
  PoCustomerNextActionKey,
} from '@/types'
import ClosureHistoryList from './components/ClosureHistoryList.vue'
import ClosurePendingPanel from './components/ClosurePendingPanel.vue'
import ClosureSubmitModal from './components/ClosureSubmitModal.vue'
import DeliveryPlanSection from './components/DeliveryPlanSection.vue'
import PoCustomerHero from './components/PoCustomerHero.vue'
import PoCustomerItemsTable from './components/PoCustomerItemsTable.vue'
import PoCustomerNextActionCard from './components/PoCustomerNextActionCard.vue'
import PoCustomerReferenceCard from './components/PoCustomerReferenceCard.vue'
import PoCustomerScStatusCard from './components/PoCustomerScStatusCard.vue'
import { buildPoCustomerRowActions } from './rowActions'

const route = useRoute()
const router = useRouter()
const { success, error: notifyError } = useNotification()
const poCustomerApi = createResourceApi('/po-customers')

const poCustomerId = Number(route.params.id)

const PAGE_TITLE = 'Detail PO Customer'

const poCustomer = ref<PoCustomerDetail | null>(null)
const loading = ref(true)
const processing = ref(false)
const previewLoading = ref(false)
const deliveryPlanSection = ref<InstanceType<typeof DeliveryPlanSection> | null>(null)
const legacyAnchorPending = ref(false)

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
}

const closureModal = {
  isOpen: ref(false),
}

const isSalesConfirmed = computed<boolean>(() => ['approved', 'closed'].includes(poCustomer.value?.status_key ?? ''))

const returnedNote = computed<string | null>(() =>
  poCustomer.value?.status_key === 'draft' ? poCustomer.value.returned_note : null,
)

const visibleNextAction = computed<PoCustomerNextAction | null>(() => {
  const action = poCustomer.value?.next_action
  return action && action.key !== 'plan_delivery' ? action : null
})

const decidedClosures = computed<PoCustomerClosure[]>(() =>
  poCustomer.value?.closures.filter(closure => closure.status !== 'pending') ?? [],
)

onMounted(load)

async function load(): Promise<void> {
  if (!Number.isInteger(poCustomerId) || poCustomerId <= 0) {
    poCustomer.value = null
    loading.value = false
    redirectToErrorPage(router, 404)
    return
  }

  const isFirstLoad = !poCustomer.value
  if (isFirstLoad) loading.value = true
  try {
    const { data }: { data: ApiResponse<PoCustomerDetail> } = await poCustomerApi.getById(poCustomerId)
    poCustomer.value = data.data
    if (isFirstLoad) {
      legacyAnchorPending.value = isSalesConfirmed.value
        && (route.hash === '#delivery-plan' || route.query.tab === 'delivery-plan')
      if (!isSalesConfirmed.value) clearLegacyTabQuery()
    }
  } catch (e: any) {
    if (isFirstLoad) poCustomer.value = null
    if (redirectToErrorPage(router, e.response?.status)) return
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat PO Customer.'))
  } finally {
    loading.value = false
  }
}

async function processSalesConfirmation(): Promise<void> {
  processing.value = true
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(`/api/po-customers/${poCustomerId}/sales-confirmation/process`)
    success('Berhasil', data.message || 'Pengajuan SC selesai.')
    await load()
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError('Gagal', actionErrorMessage(e, 'Status PO Customer sudah berubah.'))
      await load()
    } else {
      notifyError('Gagal', actionErrorMessage(e, 'Gagal mengajukan SC.'))
    }
  } finally {
    processing.value = false
  }
}

function runNextAction(key: PoCustomerNextActionKey): void {
  switch (key) {
    case 'process_sc':
    case 'reprocess_sc':
      void processSalesConfirmation()
      break
    case 'edit_po':
      router.push({ name: 'po-customers.edit', params: { id: poCustomerId } })
      break
    case 'open_sc':
      router.push({ name: 'sales-confirmations-detail', params: { id: poCustomerId } })
      break
  }
}

async function openQuotationPdf(): Promise<void> {
  const quotationId = poCustomer.value?.quotation?.id
  if (!quotationId) return

  previewLoading.value = true
  const previewTab = openPdfLoadingTab()
  try {
    const response = await axios.get(`/api/quotations/${quotationId}/preview`, {
      params: { lang: 'id' },
      responseType: 'blob',
    })
    const url = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
    if (previewTab) {
      previewTab.location.href = url
    } else {
      window.open(url, '_blank')
    }
    setTimeout(() => URL.revokeObjectURL(url), 60000)
  } catch (e: any) {
    previewTab?.close()
    notifyError('Gagal', actionErrorMessage(e, 'Gagal membuka preview PDF.'))
  } finally {
    previewLoading.value = false
  }
}

function goBackToIndex(): void {
  router.push({ name: 'po-customers.index' })
}

function openDeleteDialog(): void {
  deleteDialog.isOpen.value = true
}

function openClosureModal(): void {
  closureModal.isOpen.value = true
}

async function submitDelete(): Promise<void> {
  deleteDialog.isLoading.value = true
  try {
    const { data } = await axios.delete<ApiResponse<null>>(`/api/po-customers/${poCustomerId}`)
    deleteDialog.isOpen.value = false
    success('Berhasil', data.message || 'PO Customer berhasil dihapus.')
    router.push({ name: 'po-customers.index' })
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError('Gagal', actionErrorMessage(e, 'PO Customer sudah terkunci.'))
      deleteDialog.isOpen.value = false
      await load()
    } else {
      notifyError('Gagal', actionErrorMessage(e, 'Gagal menghapus PO Customer.'))
    }
  } finally {
    deleteDialog.isLoading.value = false
  }
}

async function onPlansLoaded(): Promise<void> {
  if (!legacyAnchorPending.value) return

  legacyAnchorPending.value = false
  await nextTick()
  if (!deliveryPlanSection.value?.focusedPlanId) await deliveryPlanSection.value?.scrollToSection()
  clearLegacyTabQuery()
}

function clearLegacyTabQuery(): void {
  const { tab, ...query } = route.query
  if (tab === undefined) return

  const keepAnchor = tab === 'delivery-plan' && isSalesConfirmed.value
  router.replace({ query, hash: keepAnchor ? '#delivery-plan' : route.hash })
}
</script>
