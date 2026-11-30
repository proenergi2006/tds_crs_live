<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="plain" :title="PAGE_TITLE" description="Rincian PO Transporter beserta Delivery Order dan biaya.">
        <template #action>
          <div class="flex items-center gap-2">
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu v-if="po && hasActions" variant="labeled" button-variant="white" :actions="actionItems" title="Aksi" />
          </div>
        </template>
      </PageHeader>

      <div v-if="loading" class="space-y-4 animate-pulse" aria-busy="true">
        <div class="bg-slate-100 rounded-xl h-32"></div>
        <div class="bg-slate-100 rounded-xl h-48"></div>
        <div class="bg-slate-100 rounded-xl h-72"></div>
      </div>

      <div v-else-if="!po" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-rose-50 rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-rose-500" />
        </div>
        <h3 class="text-section-title">PO Transporter tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke daftar PO Transporter.</p>
      </div>

      <template v-else>
        <CardSection flush>
          <InfoGrid :items="heroItems" :columns="heroColumns" flush>
            <template #cell-status>
              <PoTransporterStatusBadge :status="po.status" :label="po.status_label" />
            </template>

            <template #cell-customer>
              <span class="block text-body-strong break-words">{{ po.delivery_plan.customer?.company_name || '-' }}</span>
              <RouterLink v-if="canOpenPoCustomer"
                :to="{ name: 'po-customers.show', params: { id: po.delivery_plan.po_customer.id } }"
                class="block text-caption !text-primary hover:underline">
                {{ po.delivery_plan.po_customer.customer_po_number }}
              </RouterLink>
              <span v-else class="block text-caption">{{ po.delivery_plan.po_customer.customer_po_number }}</span>
            </template>

            <template #cell-delivery-plan>
              <RouterLink v-if="canOpenDeliveryPlan"
                :to="{ name: 'delivery-plans.show', params: { id: po.delivery_plan.id } }"
                class="block text-body-strong !text-primary hover:underline">
                {{ po.delivery_plan.number }}
              </RouterLink>
              <span v-else class="block text-body-strong">{{ po.delivery_plan.number }}</span>
            </template>
          </InfoGrid>
        </CardSection>

        <Alert v-if="po.status === 'cancelled'" variant="soft-secondary" class="flex items-start gap-2">
          <Lucide icon="XCircle" class="mt-0.5 w-4 h-4 shrink-0" />
          <div class="flex flex-col gap-0.5">
            <span class="text-body-strong">PO dibatalkan</span>
            <span v-if="po.cancel_reason" class="whitespace-pre-line">{{ po.cancel_reason }}</span>
            <span class="text-caption">
              <template v-if="po.canceller">Oleh {{ po.canceller.name }}</template>
              <template v-if="po.cancelled_at"> · {{ formatDate(po.cancelled_at) }}</template>
            </span>
          </div>
        </Alert>

        <Alert v-if="po.warnings.length > 0" variant="soft-warning" class="flex items-start gap-2">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <ul class="flex flex-col gap-0.5">
            <li v-for="(warning, index) in po.warnings" :key="index">{{ warning }}</li>
          </ul>
        </Alert>

        <SidebarLayout width="narrow" sidebar-first-on-mobile sidebar-label="Tindakan" :show-sidebar="actionCard !== null">
          <template #default>
            <CardSection title="Rute">
              <PoTransporterRouteCard :groups="routeGroups" :destination="routeDestination" />
            </CardSection>

            <PoTransporterDeliveryOrderStatusTable :lines="po.lines" :editable="po.abilities.manage_transport_details"
              @edit-delivery-order="openDeliveryOrderDialog" />

            <PoTransporterCostSummary :total-volume="totalVolume" :subtotal="po.subtotal"
              :ppn-percent="ppnRateToPercent(po.ppn_rate)" :ppn-amount="po.ppn_amount" :total="po.total"
              :rate-note="rateNote" />

            <CardSection v-if="po.notes" title="Catatan">
              <p class="text-body whitespace-pre-line">{{ po.notes }}</p>
            </CardSection>
          </template>

          <template #sidebar>
            <ActionCard v-if="actionCard" :variant="actionCard.variant" :icon="actionCard.icon"
              :overline="actionCard.overline" :title="actionCard.title" :description="actionCard.description">
              <ul class="flex flex-col gap-1">
                <li v-for="item in actionCard.checklist" :key="item.key" class="flex items-center gap-1.5 text-caption">
                  <Lucide :icon="CHECKLIST_ICON[item.state]" class="w-3.5 h-3.5 shrink-0"
                    :class="item.state === 'done' ? 'text-success' : 'text-slate-300'" />
                  {{ item.label }}
                </li>
              </ul>

              <div v-if="actionCard.canIssue || actionCard.scheduleTab || pdfItems.length > 0"
                class="flex flex-wrap items-center gap-2 pt-1">
                <Button v-if="actionCard.canIssue" variant="primary" :disabled="acting !== null || !actionCard.issueReady" @click="openIssueDialog">
                  <Lucide icon="Send" class="mr-2 w-4 h-4" />
                  Terbitkan
                </Button>

                <Button v-if="actionCard.scheduleTab" variant="primary" :as="RouterLink"
                  :to="{ name: 'delivery-schedules.index', query: { tab: actionCard.scheduleTab, search: po.number ?? undefined } }">
                  <Lucide icon="ExternalLink" class="mr-2 w-4 h-4" />
                  Buka Delivery Schedule
                </Button>

                <Menu v-if="pdfItems.length > 0">
                  <Menu.Button :as="Button" variant="outline-primary" title="Unduh PDF">
                    <Lucide icon="FileText" class="mr-2 w-4 h-4" />
                    {{ po.number === null ? 'PDF Draft' : 'Unduh PDF' }}
                    <Lucide icon="ChevronDown" class="ml-2 w-4 h-4" />
                  </Menu.Button>
                  <Menu.Items class="w-64" placement="bottom-end">
                    <Menu.Item v-for="item in pdfItems" :key="item.key" as="a" @click="openPdf(item.withPpn)">
                      <Lucide icon="FileText" class="mr-2 w-4 h-4" />
                      {{ item.label }}
                    </Menu.Item>
                  </Menu.Items>
                </Menu>
              </div>
            </ActionCard>
          </template>
        </SidebarLayout>
      </template>
    </div>

    <DeliveryOrderTransportDialog v-if="po" :open="deliveryOrderDialog.isOpen.value" :delivery-order="deliveryOrderDialog.deliveryOrder.value"
      :transport-type="deliveryOrderDialog.line.value?.transport_type ?? 'truck'" :transporter-id="po.transporter.id"
      @close="deliveryOrderDialog.isOpen.value = false" @saved="load" />

    <ConfirmDialog :open="issueDialog.isOpen.value" icon="Send" title="Terbitkan PO Transporter?"
      description="Nomor PO dibuat dan dokumen siap diunduh. PO yang sudah terbit tidak bisa diubah, hanya dibatalkan."
      confirm-text="Terbitkan" :loading="acting === 'issue'"
      @close="issueDialog.isOpen.value = false" @confirm="issuePo">
      <template v-if="issueDialog.error.value" #default>
        <small class="block mt-1.5 text-caption !text-rose-600 whitespace-pre-line">
          {{ issueDialog.error.value }}
        </small>
      </template>
    </ConfirmDialog>

    <ConfirmDialog :open="cancelDialog.isOpen.value" icon="XCircle" variant="danger"
      icon-class="bg-danger/10 text-danger" title="Batalkan PO Transporter?"
      description="PO yang dibatalkan tidak dapat diaktifkan kembali." confirm-text="Batalkan PO"
      :loading="acting === 'cancel'" :confirm-disabled="cancelDialog.reason.value.trim() === '' || cancelReasonTooLong"
      @close="cancelDialog.isOpen.value = false" @confirm="cancelPo">
      <div class="flex flex-col gap-1.5">
        <FormLabel for="tpo-cancel-reason">Alasan pembatalan</FormLabel>
        <FormTextarea id="tpo-cancel-reason" v-model="cancelDialog.reason.value" rows="3" :maxlength="REASON_MAX_LENGTH"
          :class="cancelDialog.error.value ? 'border-rose-500' : ''" />
        <small v-if="cancelDialog.error.value" class="text-caption !text-rose-600 whitespace-pre-line">
          {{ cancelDialog.error.value }}
        </small>
      </div>
    </ConfirmDialog>

    <DeleteRecordDialog :open="deleteDialog.isOpen.value" title="Hapus draft PO Transporter"
      description="Draft PO Transporter akan dihapus." :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false" @confirm="deletePo" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import { FormLabel, FormTextarea } from '@/components/Base/Form'
import { Menu } from '@/components/Base/Headless'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from '@/components/SystemDesign/Data/ActionMenu.vue'
import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import ActionCard from '@/components/SystemDesign/Page/ActionCard.vue'
import type { CardVariant } from '@/components/SystemDesign/Page/cardVariants'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import InfoGrid from '@/components/SystemDesign/Page/InfoGrid.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import SidebarLayout from '@/components/SystemDesign/Page/SidebarLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { canViewDeliverySchedule } from '@/utils/delivery-schedule-access'
import { formatCurrency, formatDate, formatDateTime, formatVolume, VOLUME_UNIT } from '@/utils/format'
import { actionErrorMessage, redirectToErrorPage } from '@/utils/http-error-route'
import { openPrivateFile } from '@/utils/privateFile'
import { poCustomerViewPermissions } from '@/utils/quotation-brand'
import type { ApiResponse, DeliveryScheduleTab, PoTransporterDetail, PoTransporterLine, PoTransporterTrip } from '@/types'

import DeliveryOrderTransportDialog from './components/DeliveryOrderTransportDialog.vue'
import PoTransporterCostSummary from './components/PoTransporterCostSummary.vue'
import PoTransporterDeliveryOrderStatusTable from './components/PoTransporterDeliveryOrderStatusTable.vue'
import PoTransporterRouteCard from './components/PoTransporterRouteCard.vue'
import PoTransporterStatusBadge from './components/PoTransporterStatusBadge.vue'
import { ppnRateToPercent } from './payload'
import { transportTypeLabel } from './transportType'

type ActingName = 'issue' | 'cancel' | 'delete'

interface PdfItem {
  key: string
  label: string
  withPpn: boolean
}

interface ChecklistItem {
  key: string
  label: string
  state: 'done' | 'todo'
}

interface ActionCardState {
  variant: CardVariant
  icon: string
  overline: string
  title: string
  description: string
  checklist: ChecklistItem[]
  canIssue: boolean
  issueReady?: boolean
  scheduleTab: DeliveryScheduleTab | null
}

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const { success, error: notifyError } = useNotification()

const PAGE_TITLE = 'Detail PO Transporter'
const REASON_MAX_LENGTH = 1000

const CHECKLIST_ICON = {
  done: 'CheckCircle2',
  todo: 'Circle',
} as const

const poId = computed(() => Number(route.params.id))

const po = ref<PoTransporterDetail | null>(null)
const loading = ref(true)
const acting = ref<ActingName | null>(null)

const issueDialog = {
  isOpen: ref(false),
  error: ref(''),
}

const cancelDialog = {
  isOpen: ref(false),
  reason: ref(''),
  error: ref(''),
}

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
}

const deliveryOrderDialog = {
  isOpen: ref(false),
  line: ref<PoTransporterLine | null>(null),
  deliveryOrder: ref<PoTransporterTrip | null>(null),
}

const canOpenDeliveryPlan = computed(() => auth.can('logistik.delivery-plan.view'))

const canOpenDeliverySchedule = computed(() => canViewDeliverySchedule(auth.can))

const canOpenPoCustomer = computed(() => poCustomerViewPermissions().some(permission => auth.can(permission)))

const cancelReasonTooLong = computed(() => cancelDialog.reason.value.trim().length > REASON_MAX_LENGTH)

const actionItems = computed<RowAction[]>(() => {
  const current = po.value
  if (!current) return []

  const busy = acting.value !== null

  return [
    {
      key: 'update',
      label: 'Ubah',
      icon: 'Edit',
      visible: current.abilities.update && auth.can("po-transporter.manage"),
      disabled: busy,
      onClick: goToEdit,
    },
    {
      key: 'cancel',
      label: 'Batalkan',
      icon: 'XCircle',
      visible: current.abilities.cancel,
      danger: true,
      disabled: busy,
      onClick: openCancelDialog,
    },
    {
      key: 'delete',
      label: 'Hapus',
      icon: 'Trash2',
      visible: current.abilities.delete,
      danger: true,
      disabled: busy,
      onClick: () => {
        deleteDialog.isOpen.value = true
      },
    },
  ]
})

const hasActions = computed(() => actionItems.value.some(action => action.visible !== false))

const pdfItems = computed<PdfItem[]>(() => {
  const current = po.value
  if (!current) return []

  return [
    { key: 'ppn', label: 'Dengan PPN', withPpn: true },
    { key: 'no-ppn', label: 'Tanpa PPN', withPpn: false },
  ]
})

const heroItems = computed(() => {
  const current = po.value
  if (!current) return []

  const items: { key: string; label: string; value?: string | null; caption?: string | null }[] = []

  if (current.number) {
    items.push({
      key: 'po-number',
      label: 'Nomor PO',
      value: current.number,
      caption:
        current.issuer && current.issued_at
          ? `Diterbitkan oleh ${current.issuer.name} · ${formatDateTime(current.issued_at)}`
          : null,
    })
  }

  items.push(
    { key: 'status', label: 'Status' },
    { key: 'transporter', label: 'Transportir', value: current.transporter.name ?? '-' },
    { key: 'transport-type', label: 'Moda', value: transportTypeLabel(current.transport_type) },
    { key: 'customer', label: 'Customer' },
    { key: 'delivery-plan', label: 'Delivery Plan' },
    {
      key: 'planned-date',
      label: 'Tanggal kirim',
      value: current.delivery_plan.planned_date ? formatDate(current.delivery_plan.planned_date) : 'Belum dijadwalkan',
    },
  )

  return items
})

const heroColumns = computed(() =>
  heroItems.value.length > 6 ? 'repeat(4, minmax(0, 1fr))' : 'repeat(3, minmax(0, 1fr))',
)

const deliveryOrders = computed(() => (po.value?.lines ?? []).flatMap(line => line.trips))

const scheduledCount = computed(
  () => deliveryOrders.value.filter(deliveryOrder => deliveryOrder.estimated_loading_at && deliveryOrder.estimated_arrival_at).length,
)

const allocatedCount = computed(
  () => deliveryOrders.value.filter(deliveryOrder => deliveryOrder.status !== 'planned' && deliveryOrder.status !== 'rejected').length,
)

const readyCount = computed(() => deliveryOrders.value.filter(deliveryOrder => deliveryOrder.status === 'ready').length)

const departedCount = computed(
  () => deliveryOrders.value.filter(deliveryOrder => deliveryOrder.status === 'in_transit' || deliveryOrder.status === 'delivered').length,
)

const actionCard = computed<ActionCardState | null>(() => {
  const current = po.value
  if (!current || current.status === 'cancelled') return null

  const total = deliveryOrders.value.length
  const scheduleItem: ChecklistItem = {
    key: 'schedule',
    label: `Jadwal muat & tiba ${scheduledCount.value} dari ${total}`,
    state: total > 0 && scheduledCount.value === total ? 'done' : 'todo',
  }

  if (current.status === 'draft') {
    const checklist: ChecklistItem[] = [
      { key: 'delivery-orders', label: `Delivery Order (${total})`, state: total > 0 ? 'done' : 'todo' },
      {
        key: 'allocation',
        label: `Alokasi stok ${allocatedCount.value} dari ${total}`,
        state: total > 0 && allocatedCount.value === total ? 'done' : 'todo',
      },
      scheduleItem,
    ]

    if (current.abilities.issue) {
      return {
        variant: 'soft-primary',
        icon: 'Send',
        overline: 'Perlu tindakan Anda',
        title: 'Terbitkan PO Transporter',
        description: 'Nomor PO dibuat dan PDF bisa diunduh. Setelah terbit, PO tidak bisa diubah lagi.',
        checklist,
        canIssue: true,
        issueReady: checklist.every(item => item.state === 'done'),
        scheduleTab: null,
      }
    }

    return {
      variant: 'soft-secondary',
      icon: 'Clock',
      overline: 'Menunggu pihak lain',
      title: allocatedCount.value < total ? 'Menunggu Procurement mengalokasikan stok' : 'Menunggu PO Transporter diterbitkan',
      description: '',
      checklist,
      canIssue: false,
      scheduleTab: null,
    }
  }

  const checklist: ChecklistItem[] = [
    {
      key: 'issued',
      label: current.issued_at ? `Terbit ${formatDate(current.issued_at)}` : 'Terbit',
      state: 'done',
    },
    scheduleItem,
    { key: 'departed', label: `Berangkat ${departedCount.value} dari ${total}`, state: total > 0 && departedCount.value === total ? 'done' : 'todo' },
  ]

  if (current.status === 'issued' && readyCount.value > 0) {
    return {
      variant: 'soft-primary',
      icon: 'Truck',
      overline: 'Perlu tindakan Anda',
      title: `${readyCount.value} Delivery Order siap diberangkatkan`,
      description: 'Kirim PDF ke transportir, lalu catat keberangkatan di Delivery Schedule saat muat selesai.',
      checklist,
      canIssue: false,
      scheduleTab: canOpenDeliverySchedule.value ? 'ready' : null,
    }
  }

  return {
    variant: 'soft-secondary',
    icon: 'Truck',
    overline: 'Status',
    title: total > 0 && departedCount.value === total ? 'Semua Delivery Order sudah berangkat' : 'Menunggu Delivery Order siap diberangkatkan',
    description: '',
    checklist,
    canIssue: false,
    scheduleTab: canOpenDeliverySchedule.value ? 'all' : null,
  }
})

const totalVolume = computed<number>(() => (po.value?.lines ?? []).reduce((sum, line) => sum + line.volume, 0))

const rateNote = computed<string | null>(() => {
  const lines = po.value?.lines ?? []
  if (lines.length === 0 || lines.some(line => line.transport_tariff === null)) return null

  const tariffKeys = new Set(
    lines.map(line => `${line.rate}|${line.transport_tariff?.transport_area ?? ''}|${line.transport_tariff?.volume_class ?? ''}`),
  )

  if (tariffKeys.size > 1) return `${tariffKeys.size} tarif berbeda`

  const [first] = lines
  const tariff = first.transport_tariff
  const parts = [`${formatVolume(totalVolume.value)} × ${formatCurrency(first.rate)}/${VOLUME_UNIT}`]

  if (tariff?.transport_area) parts.push(tariff.transport_area)
  if (tariff && tariff.volume_class !== null) parts.push(`Kelas ${formatVolume(tariff.volume_class)}`)

  return parts.join(' · ')
})

const routeGroups = computed(() => {
  const groups = new Map<string | number, { key: string | number; supplier: string; address?: string | null; orderCount: number; volume: number }>()

  for (const deliveryOrder of deliveryOrders.value) {
    const key = deliveryOrder.supplier?.id ?? 'unallocated'
    let group = groups.get(key)

    if (!group) {
      group = { key, supplier: deliveryOrder.supplier?.name ?? 'Belum dialokasikan', orderCount: 0, volume: 0 }
      if (deliveryOrder.supplier) group.address = deliveryOrder.supplier.address
      groups.set(key, group)
    }

    group.orderCount += 1
    group.volume += Number(deliveryOrder.planned_volume)
  }

  return [...groups.values()].sort((a, b) => {
    if (a.key === 'unallocated') return 1
    if (b.key === 'unallocated') return -1
    return a.supplier.localeCompare(b.supplier, 'id')
  })
})

const routeDestination = computed(() => ({
  siteName: po.value?.delivery_plan.lcr?.site_name ?? null,
  address: po.value?.delivery_plan.lcr?.address ?? null,
  customer: po.value?.delivery_plan.customer?.company_name ?? null,
}))

onMounted(load)

async function load(): Promise<void> {
  if (!Number.isInteger(poId.value) || poId.value <= 0) {
    loading.value = false
    redirectToErrorPage(router, 404)
    return
  }

  loading.value = po.value === null

  try {
    const { data } = await axios.get<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${poId.value}`)
    po.value = data.data
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat PO Transporter.'))
  } finally {
    loading.value = false
  }
}

function closeAllDialogs(): void {
  issueDialog.isOpen.value = false
  cancelDialog.isOpen.value = false
  deleteDialog.isOpen.value = false
}

function applyActionFailure(e: any, fallback: string): Promise<void> | void {
  const status = e.response?.status

  if (status === 409 || status === 403) {
    closeAllDialogs()
    notifyError('Gagal', actionErrorMessage(e, fallback))
    return load()
  }

  if (!redirectToErrorPage(router, status === 404 ? 404 : undefined)) {
    notifyError('Gagal', actionErrorMessage(e, fallback))
  }
}

function validationMessage(e: any): string {
  const errors = e.response?.data?.errors as Record<string, string[]> | undefined
  if (!errors) return ''

  return errors.reason?.[0] ?? Object.values(errors).flat().join('\n')
}

function openIssueDialog(): void {
  issueDialog.error.value = ''
  issueDialog.isOpen.value = true
}

function openCancelDialog(): void {
  cancelDialog.reason.value = ''
  cancelDialog.error.value = ''
  cancelDialog.isOpen.value = true
}

async function issuePo(): Promise<void> {
  if (!po.value || acting.value) return

  issueDialog.error.value = ''
  acting.value = 'issue'

  try {
    const { data } = await axios.post<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${po.value.id}/issue`)
    po.value = data.data
    issueDialog.isOpen.value = false
    success('Berhasil', data.message || 'PO Transporter diterbitkan.')
  } catch (e: any) {
    if (e.response?.status === 422) {
      issueDialog.error.value = validationMessage(e) || actionErrorMessage(e, 'PO Transporter belum dapat diterbitkan.')
      notifyError('Gagal', actionErrorMessage(e, 'PO Transporter belum dapat diterbitkan.'))
    } else {
      await applyActionFailure(e, 'Gagal menerbitkan PO Transporter.')
    }
  } finally {
    acting.value = null
  }
}

async function cancelPo(): Promise<void> {
  if (!po.value || acting.value) return

  const reason = cancelDialog.reason.value.trim()
  cancelDialog.error.value = ''

  if (reason === '' || cancelReasonTooLong.value) {
    cancelDialog.error.value = reason === '' ? 'Alasan pembatalan wajib diisi.' : `Alasan maksimal ${REASON_MAX_LENGTH} karakter.`
    notifyError('Gagal', 'Harap periksa isian Anda.')
    return
  }

  acting.value = 'cancel'

  try {
    const { data } = await axios.post<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${po.value.id}/cancel`, {
      reason,
    })
    po.value = data.data
    cancelDialog.isOpen.value = false
    success('Berhasil', data.message || 'PO Transporter dibatalkan.')
  } catch (e: any) {
    if (e.response?.status === 422) {
      cancelDialog.error.value = validationMessage(e) || actionErrorMessage(e, 'PO Transporter belum dapat dibatalkan.')
      notifyError('Gagal', actionErrorMessage(e, 'PO Transporter belum dapat dibatalkan.'))
    } else {
      await applyActionFailure(e, 'Gagal membatalkan PO Transporter.')
    }
  } finally {
    acting.value = null
  }
}

async function deletePo(): Promise<void> {
  if (!po.value || acting.value) return

  acting.value = 'delete'
  deleteDialog.isLoading.value = true

  try {
    const { data } = await axios.delete<ApiResponse<null>>(`/api/po-transporters/${po.value.id}`)
    deleteDialog.isOpen.value = false
    success('Berhasil', data.message || 'PO Transporter berhasil dihapus.')
    router.push({ name: 'po-transporters.index' })
  } catch (e: any) {
    await applyActionFailure(e, 'Gagal menghapus PO Transporter.')
  } finally {
    deleteDialog.isLoading.value = false
    acting.value = null
  }
}

function openPdf(withPpn: boolean): void {
  if (!po.value) return

  void openPrivateFile(`/api/po-transporters/${po.value.id}/pdf?with_ppn=${withPpn ? '1' : '0'}`, 'Menyiapkan dokumen PDF...')
}

function openDeliveryOrderDialog(payload: { line: PoTransporterLine; deliveryOrder: PoTransporterTrip }): void {
  deliveryOrderDialog.line.value = payload.line
  deliveryOrderDialog.deliveryOrder.value = payload.deliveryOrder
  deliveryOrderDialog.isOpen.value = true
}

function goToEdit(): void {
  if (!auth.can("po-transporter.manage") || !po.value) return;

  void router.push({ name: 'po-transporters.edit', params: { id: po.value.id } })
}

function goBack(): void {
  router.push({ name: 'po-transporters.index' })
}
</script>
