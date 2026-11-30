<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-x">

      <Tab.Group :selected-index="activeIndex" @change="handleTabChange">
        <CustomerDetailHeader :customer="customerSummary" :loading="loading" :submitting="submitting"
          :can-submit="canSubmitVerification" :dirty="customerDraft.anyDirty.value"
          @submit="submitVerification" @back="goBack"
          @remove="deleteDialog.isOpen.value = true">
          <template #tabs>
            <Tab.List variant="link-tabs" class="flex-nowrap gap-1 px-5 min-w-max">
              <Tab v-for="t in tabItems" :key="t.key" :full-width="false" v-slot="{ selected }">
                <Tab.Button class="flex items-center gap-2 px-4 py-3 text-body whitespace-nowrap" :class="selected
                  ? 'text-primary border-b-primary font-medium'
                  : 'text-slate-500 border-b-transparent hover:text-slate-700 hover:border-b-slate-300'">
                  <CustomerTabStateIcon v-if="t.status" :state="t.status" />
                  <span>{{ t.label }}</span>
                  <span v-if="t.dirty" class="bg-amber-500 rounded-full w-2 h-2 shrink-0"
                    role="img" title="Ada perubahan belum disimpan" aria-label="Ada perubahan belum disimpan" />
                </Tab.Button>
              </Tab>
            </Tab.List>
          </template>
        </CustomerDetailHeader>

        <div class="flex flex-col gap-4 mt-4">
        <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-slate-500">
          <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
          <span class="text-body">Memuat data...</span>
        </div>

        <template v-else>
          <Tab.Panels>
            <Tab.Panel>
              <CustomerOverviewTab :customer="customerSummary" :dirty="customerDraft.anyDirty.value"
                :locked="isEditLocked" :can-download="canDownloadDocument" :downloading="downloadingDocument"
                :can-reverify="canReverify" :submitting="submitting"
                @select-tab="selectTab" @document="handleDocumentSelect" @reverify="submitVerification" />
            </Tab.Panel>
            <Tab.Panel>
              <CustomerDataTab :id-customer="idCustomer" :customer="customerSummary" :readonly="isEditLocked"
                :draft="customerDraft" @saved="handleSaved" @conflict="handleConflict" />
            </Tab.Panel>
            <Tab.Panel>
              <SalesReviewDataTab :id-customer="idCustomer" :is-under-review="isUnderReview" :readonly="isEditLocked"
                @saved="refreshCompleteness" />
            </Tab.Panel>
            <Tab.Panel>
              <CreditDataTab :id-customer="idCustomer" :is-under-review="isUnderReview" :readonly="isEditLocked"
                :latest-approved-verification="customerSummary?.latest_approved_verification ?? null"
                @saved="refreshCompleteness" />
            </Tab.Panel>
            <Tab.Panel>
              <LcrDataTab :id-customer="idCustomer" :customer-logistik="customerSummary?.logistik"
                :readonly="isEditLocked" @saved="refreshCompleteness" />
            </Tab.Panel>
          </Tab.Panels>
        </template>
        </div>
      </Tab.Group>
    </div>

    <DeleteRecordDialog :open="deleteDialog.isOpen.value" title="Hapus Customer" :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false" @confirm="submitDelete" />

    <ConfirmDialog :open="discardDialog.isOpen.value" variant="warning" icon="AlertTriangle"
      icon-class="bg-warning/10 text-warning" title="Buang perubahan?"
      description="Perubahan yang belum disimpan akan hilang." confirm-text="Buang perubahan"
      cancel-text="Tetap di halaman" @close="settleDiscard(false)" @confirm="settleDiscard(true)" />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter, onBeforeRouteLeave } from 'vue-router'
import axios from 'axios'

import Lucide from '@/components/Base/Lucide'
import { Tab } from '@/components/Base/Headless'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import type { DownloadableDocument, DocumentAction } from '@/components/SystemDesign/Dialog/DocumentDownloadModal.vue'
import { useCustomerDataDraft } from '@/composables/useCustomerDataDraft'
import { useAuthStore } from '@/stores/auth'
import { openPdfLoadingTab, downloadPdfBlob } from '@/utils/pdfPreviewTab'
import type { ApiResponse, CustomerDetailTabKey, CustomerTabState } from "@/types";

import CustomerDetailHeader from './components/CustomerDetailHeader.vue'
import CustomerOverviewTab from './components/CustomerOverviewTab.vue'
import CustomerTabStateIcon from './components/CustomerTabStateIcon.vue'
import CustomerDataTab from './components/CustomerDataTab.vue'
import SalesReviewDataTab from './components/SalesReviewDataTab.vue'
import LcrDataTab from './components/LcrDataTab.vue'
import CreditDataTab from './components/CreditDataTab.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const { success, error: notifyError } = useNotification()

const idCustomer = Number(route.params.id)

const VERIFICATION_GROUP_LABELS: Record<string, string> = {
  data_customer: 'Data Customer',
  review: 'Sales Review',
  credit: 'Credit Application / TOP',
}

const TAB_DEFINITIONS: { key: CustomerDetailTabKey; label: string; statusKey: 'data_customer' | 'review' | 'credit' | 'lcr' | null }[] = [
  { key: 'overview', label: 'Overview', statusKey: null },
  { key: 'data', label: 'Data Customer', statusKey: 'data_customer' },
  { key: 'review', label: 'Sales Review', statusKey: 'review' },
  { key: 'credit', label: 'Credit Application / TOP', statusKey: 'credit' },
  { key: 'lcr', label: 'LCR', statusKey: 'lcr' },
]

const loading = ref(true)
const submitting = ref(false)
const customerSummary = ref<any>({})
const downloadingDocument = ref(false)
const activeTab = ref<CustomerDetailTabKey>(parseTabQuery(route.query.tab) ?? 'overview')
const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
}
const discardDialog = {
  isOpen: ref(false),
  resolve: ref<((accepted: boolean) => void) | null>(null),
}
const leaveGuardBypassed = ref(false)
const customerDraft = useCustomerDataDraft(idCustomer)

const activeIndex = computed(() => TAB_DEFINITIONS.findIndex((t) => t.key === activeTab.value))

const tabItems = computed(() =>
  TAB_DEFINITIONS.map((t) => ({
    key: t.key,
    label: t.label,
    status: t.statusKey ? ((customerSummary.value?.tab_status?.[t.statusKey] ?? 'empty') as CustomerTabState) : null,
    dirty: t.key === 'data' && customerDraft.anyDirty.value,
  })),
)

const isUnderReview = computed<boolean>(() => customerSummary.value?.latest_verification?.status === 'in_review')
const isVerified = computed<boolean>(() => !!customerSummary.value?.is_verified)
const needsReverification = computed<boolean>(() => !!customerSummary.value?.needs_reverification)
const canSubmitVerification = computed<boolean>(() => !isUnderReview.value && (!isVerified.value || needsReverification.value))
const canReverify = computed<boolean>(() =>
  needsReverification.value && canSubmitVerification.value && !customerDraft.anyDirty.value,
)
const canDownloadDocument =computed<boolean>(() => ['in_review', 'approved'].includes(customerSummary.value?.latest_verification?.status))
const isEditLocked = computed<boolean>(() => !!customerSummary.value?.is_edit_locked)
const isOwnerEditor = computed<boolean>(() =>
  auth.can('customer.manage') && Number(customerSummary.value?.id_user) === Number(auth.user?.id),
)

watch(() => route.query.tab, (value) => {
  const key = parseTabQuery(value)
  if (key && key !== activeTab.value) activeTab.value = key
})

onMounted(() => {
  window.addEventListener('beforeunload', handleBeforeUnload)
  void loadCustomer()
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', handleBeforeUnload)
})

onBeforeRouteLeave(async () => (leaveGuardBypassed.value || !customerDraft.anyDirty.value ? true : await confirmDiscard()))

function parseTabQuery(value: unknown): CustomerDetailTabKey | null {
  const raw = Array.isArray(value) ? value[0] : value
  return TAB_DEFINITIONS.find((t) => t.key === raw)?.key ?? null
}

function resolveDefaultTab(): CustomerDetailTabKey {
  const summary = customerSummary.value
  const needsData = !summary?.latest_verification || !summary?.tab_completeness?.data_customer

  return isOwnerEditor.value && !isEditLocked.value && needsData ? 'data' : 'overview'
}

function selectTab(key: CustomerDetailTabKey): void {
  activeTab.value = key
  if (route.query.tab !== key) void router.replace({ query: { ...route.query, tab: key } })
}

function handleTabChange(index: number): void {
  const key = TAB_DEFINITIONS[index]?.key
  if (key) selectTab(key)
}

async function loadCustomer() {
  loading.value = true
  await fetchCustomer()
  if (!parseTabQuery(route.query.tab)) activeTab.value = resolveDefaultTab()
  loading.value = false
}

async function fetchCustomer(force = false) {
  try {
    const { data } = await axios.get<ApiResponse<any>>(`/api/customers/${idCustomer}`)
    customerSummary.value = data.data || {}
    if (!customerDraft.anyDirty.value || force) customerDraft.seed(customerSummary.value)
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal memuat data customer.')
  }
}

function handleSaved(customer: any): void {
  customerSummary.value = customer
}

async function handleConflict(): Promise<void> {
  await fetchCustomer(true)
}

async function refreshCompleteness() {
  try {
    const { data: body } = await axios.get<ApiResponse<any>>(`/api/customers/${idCustomer}/tab-completeness`)
    if (!customerSummary.value) return;
    const { tab_status, tab_missing, ...tabCompleteness } = body.data;
    customerSummary.value.tab_completeness = tabCompleteness;
    customerSummary.value.tab_status = tab_status;
    customerSummary.value.tab_missing = tab_missing;
  } catch { }
}

async function submitVerification(): Promise<void> {
  submitting.value = true
  try {
    await axios.post(`/api/customers/${idCustomer}/verification`, {})
    success('Berhasil', 'Verifikasi customer berhasil diajukan.')
    await fetchCustomer()
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError('Gagal', e.response?.data?.message ?? 'Verifikasi customer ini sedang dalam review.')
    } else if (e.response?.status === 422) {
      const incompleteGroups = e.response?.data?.incomplete_groups ?? []
      const labels = incompleteGroups.map((group: string) => VERIFICATION_GROUP_LABELS[group] ?? group).join(', ')
      notifyError('Gagal', `Data belum lengkap: ${labels}`)
    } else {
      notifyError('Gagal', e.response?.data?.message ?? 'Gagal memproses verifikasi.')
    }
  } finally {
    submitting.value = false
  }
}

async function openDocument(category: DownloadableDocument, action: DocumentAction): Promise<void> {
  const tab = action === 'preview' ? openPdfLoadingTab() : null
  try {
    const response = await axios.get(
      `/api/customer-verifications/${customerSummary.value.latest_verification.id_verification}/document/${category}`,
      { responseType: 'blob' },
    )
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

async function submitDelete(): Promise<void> {
  deleteDialog.isLoading.value = true
  try {
    await axios.delete(`/api/customers/${idCustomer}`)
    deleteDialog.isOpen.value = false
    success('Berhasil', 'Customer berhasil dihapus.')
    leaveGuardBypassed.value = true
    router.push({ name: 'customers-list' })
  } catch (e: any) {
    deleteDialog.isOpen.value = false
    notifyError('Gagal menghapus', e.response?.data?.message ?? 'Terjadi kesalahan saat menghapus data.')
  } finally {
    deleteDialog.isLoading.value = false
  }
}

function confirmDiscard(): Promise<boolean> {
  discardDialog.resolve.value?.(false)

  return new Promise<boolean>((resolve) => {
    discardDialog.resolve.value = resolve
    discardDialog.isOpen.value = true
  })
}

function settleDiscard(accepted: boolean): void {
  const resolve = discardDialog.resolve.value

  discardDialog.isOpen.value = false
  discardDialog.resolve.value = null
  resolve?.(accepted)
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
  if (!customerDraft.anyDirty.value) return

  event.preventDefault()
  event.returnValue = ''
}

function goBack() {
  router.push({ name: 'customers-list' })
}
</script>
