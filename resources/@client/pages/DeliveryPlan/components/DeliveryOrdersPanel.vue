<template>
  <div class="space-y-4">
    <div v-if="loading" class="space-y-4 animate-pulse" aria-busy="true">
      <div class="h-32 rounded-xl bg-muted"></div>
      <div class="h-72 rounded-xl bg-muted"></div>
    </div>

    <div v-else-if="loadError" class="space-y-3">
      <Alert variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ loadError }}</span>
      </Alert>

      <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2" @click="load()">
        <Lucide icon="RefreshCw" class="h-4 w-4" />
        Coba lagi
      </Button>
    </div>

    <template v-else-if="schedule">
      <DeliveryScheduleTable :schedule="schedule" :stage="stage" :delivery-plan-id="deliveryPlanId"
        :draft="canSplit ? draft : null" :row-errors="rowErrors" :disabled="saving"
        :po-customer-linkable="poCustomerLinkable" :po-transporter-linkable="auth.can('po-transporter.view')"
        :empty-text="emptyText" @update:volume="updateVolume" @remove="removeRow"
        @auto-split="openAutoSplit" @view-lcr="lcrModal.isOpen.value = true">
        <template v-if="nextActionBanner" #after-header>
          <DeliveryPlanNextAction :action="nextActionBanner" @run="runNextAction" />
        </template>

        <template v-if="showTableFooter" #footer>
          <div v-if="canSplit" class="space-y-3">
            <Alert v-if="formError || itemErrorLines.length" variant="soft-danger" class="flex items-start gap-2">
              <Lucide icon="AlertTriangle" class="mt-0.5 h-4 w-4 shrink-0" />
              <span class="whitespace-pre-line">{{ [...itemErrorLines, formError].filter(Boolean).join('\n') }}</span>
            </Alert>

            <div v-if="!isCompactViewport" class="flex flex-wrap items-center justify-end gap-3">
              <div class="flex items-center gap-2">
                <Button type="button" variant="outline-secondary" :disabled="saving || !isDirty" @click="cancelEdit">
                  Batal
                </Button>
                <span :title="saveDisabledTitle">
                  <Button type="button" variant="primary" class="inline-flex items-center gap-2" :loading="saving"
                    :disabled="!canSave" @click="save">
                    <Lucide icon="Save" class="h-4 w-4" />
                    Simpan pembagian
                  </Button>
                </span>
                <span v-if="canSubmitAllocation && hasSavedDeliveryOrders" :title="submitDisabledTitle">
                  <Button type="button" variant="primary" class="inline-flex items-center gap-2"
                    :disabled="saving || submitDisabledTitle !== undefined" @click="submitDialog.isOpen.value = true">
                    <Lucide icon="Send" class="h-4 w-4" />
                    Ajukan Alokasi Stok
                  </Button>
                </span>
              </div>
            </div>

            <div v-else-if="canSubmitAllocation && hasSavedDeliveryOrders">
              <Button type="button" variant="primary" class="inline-flex w-full min-h-11 items-center justify-center gap-2"
                :disabled="saving || submitDisabledTitle !== undefined" :title="submitDisabledTitle"
                @click="submitDialog.isOpen.value = true">
                <Lucide icon="Send" class="h-4 w-4" />
                Ajukan Alokasi Stok
              </Button>
            </div>
          </div>

          <div v-else-if="showCreatePoButton" class="flex justify-end">
            <Button type="button" variant="primary" class="inline-flex items-center justify-center gap-2 max-lg:w-full max-lg:min-h-11"
              @click="openCreatePo">
              <Lucide icon="FilePlus2" class="h-4 w-4" />
              Buat PO Transporter
            </Button>
          </div>
        </template>
      </DeliveryScheduleTable>

      <LogisticsStickyActionBar v-if="isCompactViewport && canSplit && isDirty" aria-label="Simpan pembagian trip">
        <template v-if="stickyErrorText" #top>
          <Alert variant="soft-danger" class="flex items-start gap-2 !px-3 !py-2 text-caption">
            <Lucide icon="AlertTriangle" class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="whitespace-pre-line">{{ stickyErrorText }}</span>
          </Alert>
        </template>

        <div class="flex flex-col gap-2">
          <div class="flex items-center gap-2">
            <Button type="button" variant="outline-secondary" class="min-h-11 px-4 shrink-0" :disabled="saving || !isDirty"
              @click="cancelEdit">
              Batal
            </Button>
            <Button type="button" variant="primary" class="inline-flex flex-1 min-h-11 items-center justify-center gap-2"
              :loading="saving" :disabled="!canSave" :title="saveDisabledTitle" @click="save">
              <Lucide icon="Save" class="h-4 w-4" />
              Simpan pembagian
            </Button>
          </div>

          <Button v-if="canSubmitAllocation && hasSavedDeliveryOrders" type="button" variant="outline-secondary"
            class="inline-flex w-full min-h-11 items-center justify-center gap-2"
            :disabled="saving || submitDisabledTitle !== undefined" :title="submitDisabledTitle"
            @click="submitDialog.isOpen.value = true">
            <Lucide icon="Send" class="h-4 w-4" />
            Ajukan Alokasi Stok
          </Button>
        </div>
      </LogisticsStickyActionBar>
    </template>

    <AutoSplitTripsDialog :open="autoSplitDialog.isOpen.value"
      :product-label="autoSplitItem ? itemLabel(autoSplitItem) : ''" :remaining-cents="autoSplitRemainingCents"
      :capacity-max="schedule?.header.lcr?.truck_capacity.max ?? null"
      :existing-trips="autoSplitItem ? draftRowsOf(autoSplitItem.delivery_plan_item_id).length : 0"
      :max-trips="MAX_DELIVERY_ORDERS_PER_ITEM" @close="autoSplitDialog.isOpen.value = false"
      @confirm="applyAutoSplit" />

    <LcrInfoModal :open="lcrModal.isOpen.value" :lcr-id="schedule?.header.lcr?.id ?? null"
      @close="lcrModal.isOpen.value = false" />

    <SubmitAllocationDialog :open="submitDialog.isOpen.value" :schedule="schedule"
      @close="submitDialog.isOpen.value = false" @submitted="refreshAfterAllocationRequest"
      @stale="refreshAfterAllocationRequest" />

    <ConfirmDialog :open="withdrawDialog.isOpen.value" icon="Undo2" title="Tarik kembali pengajuan?"
      description="Delivery Plan kembali ke draf dan pembagian Delivery Order dapat diubah."
      confirm-text="Tarik kembali" :loading="withdrawDialog.isLoading.value"
      :confirm-disabled="withdrawDialog.isLoading.value" @close="closeWithdrawDialog" @confirm="submitWithdraw" />

    <ConfirmDialog :open="discardDialog.isOpen.value" variant="warning" icon="AlertTriangle"
      icon-class="bg-warning/10 text-warning" title="Buang perubahan?"
      description="Perubahan yang belum disimpan akan hilang." confirm-text="Buang"
      @close="settleDiscard(false)" @confirm="settleDiscard(true)" />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import LogisticsStickyActionBar from '@/components/Logistics/LogisticsStickyActionBar.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useViewport } from '@/composables/useViewport'
import { useApprovalBadgeStore } from '@/stores/approvalBadge'
import { useAuthStore } from '@/stores/auth'
import { formatVolume, toCents } from '@/utils/format'
import { actionErrorMessage, redirectToErrorPage } from '@/utils/http-error-route'
import type {
  ApiResponse,
  DeliverySchedule,
  DeliveryScheduleDraftRow,
  DeliveryScheduleItem,
  DeliveryScheduleStage,
} from '@/types'

import { nextAction, type NextActionButton } from '../nextAction'
import AutoSplitTripsDialog from './AutoSplitTripsDialog.vue'
import DeliveryPlanNextAction from './DeliveryPlanNextAction.vue'
import DeliveryScheduleTable from './DeliveryScheduleTable.vue'
import LcrInfoModal from './LcrInfoModal.vue'
import SubmitAllocationDialog from './SubmitAllocationDialog.vue'

interface DeliveryOrderSyncItemPayload {
  delivery_plan_item_id: number
  trips: { id?: number; planned_volume: string }[]
}

interface SentItem {
  itemId: number
  rowKeys: string[]
}

const props = withDefaults(defineProps<{ deliveryPlanId: number; poCustomerLinkable?: boolean }>(), {
  poCustomerLinkable: false,
})

const emit = defineEmits<{ (e: 'dirty-change', dirty: boolean): void; (e: 'changed'): void }>()

const router = useRouter()
const auth = useAuthStore()
const approvalBadge = useApprovalBadgeStore()
const { success, error: notifyError } = useNotification()
const { isPhone, isTabletPortrait } = useViewport()

const MAX_DELIVERY_ORDERS_PER_ITEM = 1000

const schedule = ref<DeliverySchedule | null>(null)
const loading = ref(true)
const loadError = ref('')
const saving = ref(false)
const draft = ref<DeliveryScheduleDraftRow[]>([])
const baseline = ref('')
const rowErrors = ref<Record<string, string>>({})
const itemErrors = ref<Record<number, string>>({})
const formError = ref('')

let rowSequence = 0
let requestToken = 0

const discardDialog = {
  isOpen: ref(false),
  resolve: ref<((accepted: boolean) => void) | null>(null),
}

const lcrModal = {
  isOpen: ref(false),
}

const submitDialog = {
  isOpen: ref(false),
}

const withdrawDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
}

const autoSplitDialog = {
  isOpen: ref(false),
  itemId: ref<number | null>(null),
}

const autoSplitItem = computed(
  () => items.value.find(item => item.delivery_plan_item_id === autoSplitDialog.itemId.value) ?? null,
)

const autoSplitRemainingCents = computed(() => {
  const item = autoSplitItem.value
  if (!item) return 0

  const usedCents = draftRowsOf(item.delivery_plan_item_id).reduce((sum, row) => sum + toCents(row.volume ?? 0), 0)

  return Math.max(toCents(item.volume) - usedCents, 0)
})

const items = computed<DeliveryScheduleItem[]>(() => schedule.value?.header.items ?? [])

const canManage = computed(() => schedule.value?.abilities.manage_trips === true)

const isTransportStage = computed(
  () =>
    schedule.value?.abilities.manage_transport === true &&
    schedule.value.rows.some(row => row.status !== 'planned'),
)

const canSplit = computed(() => canManage.value && !isTransportStage.value)

const stage = computed<DeliveryScheduleStage>(() =>
  isTransportStage.value ? 'transport' : canManage.value ? 'split' : 'header',
)

const emptyText = computed(() =>
  schedule.value?.header.status === 'returned'
    ? 'Tidak ada Delivery Order. Seluruh volume sudah dikembalikan ke PO Customer.'
    : 'Belum dibagi menjadi Delivery Order. Delivery Order dibuat Logistik setelah Delivery Plan disimpan.',
)

const showCreatePoButton = computed(
  () =>
    isTransportStage.value &&
    auth.can('po-transporter.manage') &&
    (schedule.value?.rows ?? []).some(
      row =>
        row.status === 'allocated' &&
        (!row.transport.po_transporter || row.transport.po_transporter.status === 'cancelled'),
    ),
)

const nextActionBanner = computed(() =>
  schedule.value ? nextAction(schedule.value, permission => auth.can(permission)) : null,
)

const isDirty = computed(() => canSplit.value && serializeDraft() !== baseline.value)

const splitExceeded = computed(() =>
  items.value.some(
    item =>
      draftRowsOf(item.delivery_plan_item_id).reduce((sum, row) => sum + toCents(row.volume ?? 0), 0) >
      toCents(item.volume),
  ),
)

const canSave = computed(() => isDirty.value && !splitExceeded.value && !saving.value)

const saveDisabledTitle = computed(() =>
  splitExceeded.value ? 'Total volume tiap produk tidak boleh melebihi volume Delivery Plan' : undefined,
)

const canSubmitAllocation = computed(() => schedule.value?.abilities.submit_allocation === true)

const hasSavedDeliveryOrders = computed(() => (schedule.value?.rows.length ?? 0) > 0)

const submitDisabledTitle = computed(() => {
  if (isDirty.value) return 'Simpan pembagian lebih dulu'

  return splitExceeded.value ? 'Total volume Delivery Order melebihi volume Delivery Plan' : undefined
})

const itemErrorLines = computed(() =>
  items.value
    .filter(item => itemErrors.value[item.delivery_plan_item_id])
    .map(item => `${itemLabel(item)}: ${itemErrors.value[item.delivery_plan_item_id]}`),
)

const isCompactViewport = computed(() => isPhone.value || isTabletPortrait.value)

const stickyErrorText = computed(() =>
  [
    ...itemErrorLines.value,
    formError.value,
    splitExceeded.value ? 'Total volume tiap produk tidak boleh melebihi volume Delivery Plan.' : '',
  ]
    .filter(Boolean)
    .join('\n'),
)

const showTableFooter = computed(() => {
  if (!isCompactViewport.value) return canSplit.value || showCreatePoButton.value
  if (showCreatePoButton.value) return true
  if (!canSplit.value || isDirty.value) return false

  return Boolean(formError.value) || itemErrorLines.value.length > 0 || (canSubmitAllocation.value && hasSavedDeliveryOrders.value)
})

watch(isDirty, dirty => emit('dirty-change', dirty))

onMounted(() => {
  window.addEventListener('beforeunload', handleBeforeUnload)
  void load()
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', handleBeforeUnload)
})

async function load(force = false): Promise<void> {
  const token = ++requestToken
  const firstLoad = schedule.value === null
  loading.value = schedule.value === null
  loadError.value = ''

  try {
    const { data } = await axios.get<ApiResponse<DeliverySchedule>>(`/api/delivery-plans/${props.deliveryPlanId}/schedule`)
    if (token !== requestToken) return
    schedule.value = data.data
    if (force || firstLoad || !isDirty.value) resetDraft()
  } catch (e: any) {
    if (token !== requestToken) return
    if (redirectToErrorPage(router, e.response?.status)) return
    loadError.value = actionErrorMessage(e, 'Gagal memuat jadwal kirim.')
    return
  } finally {
    if (token === requestToken) loading.value = false
  }
}

function resetDraft(): void {
  const current = schedule.value

  draft.value = current
    ? current.header.items.flatMap(item =>
        current.rows
          .filter(row => row.delivery_plan_item_id === item.delivery_plan_item_id)
          .sort((a, b) => a.trip_no - b.trip_no)
          .map(row => ({
            key: `trip:${row.id}`,
            id: row.id,
            itemId: item.delivery_plan_item_id,
            volume: row.planned_volume,
          })),
      )
    : []
  clearErrors()
  baseline.value = serializeDraft()
}

function clearErrors(): void {
  rowErrors.value = {}
  itemErrors.value = {}
  formError.value = ''
}

function serializeDraft(): string {
  return JSON.stringify({
    rows: draft.value.map(row => [row.id, row.itemId, row.volume === null ? null : toCents(row.volume)]),
  })
}

function draftRowsOf(itemId: number): DeliveryScheduleDraftRow[] {
  return draft.value.filter(row => row.itemId === itemId)
}

function newRowKey(): string {
  rowSequence += 1

  return `new:${rowSequence}`
}

function clearItemError(itemId: number): void {
  delete itemErrors.value[itemId]
}

function updateVolume(payload: { key: string; value: number }): void {
  const row = draft.value.find(candidate => candidate.key === payload.key)
  if (!row) return

  row.volume = payload.value
  clearItemError(row.itemId)
  delete rowErrors.value[row.key]
}

function removeRow(key: string): void {
  const row = draft.value.find(candidate => candidate.key === key)
  if (!row || (row.id !== null && schedule.value?.rows.find(saved => saved.id === row.id)?.is_locked)) return

  draft.value = draft.value.filter(candidate => candidate.key !== key)
  clearItemError(row.itemId)
  delete rowErrors.value[key]
}

function insertDraftRows(itemId: number, volumes: number[]): void {
  const created: DeliveryScheduleDraftRow[] = volumes.map(volume => ({
    key: newRowKey(),
    id: null,
    itemId,
    volume,
  }))

  const lastIndex = draft.value.reduce((last, row, index) => (row.itemId === itemId ? index : last), -1)

  if (lastIndex === -1) {
    const itemOrder = items.value.map(candidate => candidate.delivery_plan_item_id)
    const insertAt = draft.value.findIndex(row => itemOrder.indexOf(row.itemId) > itemOrder.indexOf(itemId))
    draft.value.splice(insertAt === -1 ? draft.value.length : insertAt, 0, ...created)
  } else {
    draft.value.splice(lastIndex + 1, 0, ...created)
  }

  clearItemError(itemId)
}

function openAutoSplit(itemId: number): void {
  const item = items.value.find(candidate => candidate.delivery_plan_item_id === itemId)
  if (!item) return

  const usedCents = draftRowsOf(itemId).reduce((sum, row) => sum + toCents(row.volume ?? 0), 0)
  if (toCents(item.volume) - usedCents <= 0) return

  autoSplitDialog.itemId.value = itemId
  autoSplitDialog.isOpen.value = true
}

function applyAutoSplit(volumes: number[]): void {
  const itemId = autoSplitDialog.itemId.value
  autoSplitDialog.isOpen.value = false
  if (itemId === null || volumes.length === 0) return

  insertDraftRows(itemId, volumes)
}

function changedItems(): DeliveryScheduleItem[] {
  return items.value.filter(item => {
    const itemId = item.delivery_plan_item_id
    const original = (schedule.value?.rows ?? [])
      .filter(row => row.delivery_plan_item_id === itemId)
      .sort((a, b) => a.trip_no - b.trip_no)
      .map(row => `${row.id}:${toCents(row.planned_volume)}`)
    const current = draftRowsOf(itemId).map(row => `${row.id}:${row.volume === null ? '' : toCents(row.volume)}`)

    return original.join('|') !== current.join('|')
  })
}

function validateDraft(changed: DeliveryScheduleItem[]): boolean {
  const rowIssues: Record<string, string> = {}
  const itemIssues: Record<number, string> = {}

  for (const item of changed) {
    const itemId = item.delivery_plan_item_id
    const rows = draftRowsOf(itemId)
    let totalCents = 0

    for (const row of rows) {
      const cents = row.volume === null ? 0 : toCents(row.volume)
      totalCents += cents

      if (cents <= 0) rowIssues[row.key] = 'Volume Delivery Order harus lebih dari 0.'
    }

    if (rows.length > MAX_DELIVERY_ORDERS_PER_ITEM) {
      itemIssues[itemId] = 'Maksimal 1.000 Delivery Order per item.'
    } else if (totalCents > toCents(item.volume)) {
      itemIssues[itemId] = `Total volume Delivery Order melebihi volume Delivery Plan (${formatVolume(item.volume)}).`
    }
  }

  rowErrors.value = rowIssues
  itemErrors.value = itemIssues

  return Object.keys(rowIssues).length === 0 && Object.keys(itemIssues).length === 0
}

function buildPayload(changed: DeliveryScheduleItem[]): { payload: DeliveryOrderSyncItemPayload[]; sent: SentItem[] } {
  const sent: SentItem[] = []

  const payload = changed.map<DeliveryOrderSyncItemPayload>(item => {
    const itemId = item.delivery_plan_item_id
    const rows = draftRowsOf(itemId)
    sent.push({ itemId, rowKeys: rows.map(row => row.key) })

    return {
      delivery_plan_item_id: itemId,
      trips: rows.map(row => ({
        ...(row.id !== null ? { id: row.id } : {}),
        planned_volume: (toCents(row.volume ?? 0) / 100).toFixed(2),
      })),
    }
  })

  return { payload, sent }
}

function applyErrors(errors: Record<string, string[]>, sent: SentItem[]): void {
  const rowIssues: Record<string, string> = {}
  const itemIssues: Record<number, string> = {}
  const formIssues: string[] = []

  const addItemIssue = (itemId: number, message: string): void => {
    itemIssues[itemId] = itemIssues[itemId] ? `${itemIssues[itemId]} ${message}` : message
  }

  for (const [field, messages] of Object.entries(errors)) {
    const message = messages[0] ?? ''
    if (!message) continue

    const rowMatch = field.match(/^items\.(\d+)\.trips\.(\d+)\.(planned_volume|id)$/)
    const itemMatch = field.match(/^items\.(\d+)\.(trips|delivery_plan_item_id)$/)

    if (rowMatch) {
      const target = sent[Number(rowMatch[1])]
      const key = target?.rowKeys[Number(rowMatch[2])]

      if (key && rowMatch[3] === 'planned_volume') rowIssues[key] = message
      else if (target) addItemIssue(target.itemId, message)
      else formIssues.push(message)
    } else if (itemMatch && sent[Number(itemMatch[1])]) {
      addItemIssue(sent[Number(itemMatch[1])].itemId, message)
    } else {
      formIssues.push(message)
    }
  }

  rowErrors.value = rowIssues
  itemErrors.value = itemIssues
  formError.value = formIssues.join('\n')
}

async function save(): Promise<void> {
  if (!canSave.value) return

  clearErrors()

  const changed = changedItems()
  if (changed.length === 0 || !validateDraft(changed)) {
    notifyError('Gagal', 'Harap periksa isian Anda.')
    return
  }

  const { payload, sent } = buildPayload(changed)
  saving.value = true

  try {
    const { data } = await axios.put<ApiResponse<DeliverySchedule>>(
      `/api/delivery-plans/${props.deliveryPlanId}/delivery-orders`,
      { items: payload },
    )
    success('Berhasil', data.message)
    await load(true)
    emit('changed')
  } catch (e: any) {
    const status = e.response?.status

    if (status === 422 && e.response?.data?.errors) {
      applyErrors(e.response.data.errors, sent)
      notifyError('Gagal', 'Harap periksa isian Anda.')
    } else if (status === 422) {
      formError.value = actionErrorMessage(e, 'Pembagian Delivery Order tidak dapat disimpan.')
    } else if (status === 409 || status === 403) {
      notifyError('Gagal', actionErrorMessage(e, 'Pembagian Delivery Order tidak dapat disimpan.'))
      await load(true)
      emit('changed')
    } else if (!redirectToErrorPage(router, status === 404 ? 404 : undefined)) {
      notifyError('Gagal', actionErrorMessage(e, 'Gagal menyimpan pembagian Delivery Order.'))
    }
  } finally {
    saving.value = false
  }
}

async function refreshAfterAllocationRequest(): Promise<void> {
  await load(true)
  emit('changed')
  await approvalBadge.fetch()
}

async function submitWithdraw(): Promise<void> {
  if (withdrawDialog.isLoading.value) return

  withdrawDialog.isLoading.value = true

  try {
    const { data } = await axios.post<ApiResponse<DeliverySchedule>>(
      `/api/delivery-plans/${props.deliveryPlanId}/allocation-submission/withdraw`,
    )
    success('Berhasil', data.message)
  } catch (e: any) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal menarik kembali pengajuan alokasi stok.'))
  } finally {
    withdrawDialog.isOpen.value = false
    withdrawDialog.isLoading.value = false
  }

  await refreshAfterAllocationRequest()
}

function closeWithdrawDialog(): void {
  if (withdrawDialog.isLoading.value) return

  withdrawDialog.isOpen.value = false
}

function openCreatePo(): void {
  void router.push({ name: 'po-transporters.create', params: { id: props.deliveryPlanId } })
}

function runNextAction(button: NextActionButton): void {
  if (button.key === 'create-po-transporter') {
    openCreatePo()
    return
  }

  if (button.key === 'withdraw-allocation') {
    withdrawDialog.isOpen.value = true
    return
  }

  void router.push({
    name: 'delivery-schedules.index',
    query: { tab: button.tab, search: schedule.value?.header.number },
  })
}

function cancelEdit(): void {
  resetDraft()
}

function confirmDiscard(): Promise<boolean> {
  if (!isDirty.value) return Promise.resolve(true)

  discardDialog.resolve.value?.(false)

  return new Promise<boolean>(resolve => {
    discardDialog.resolve.value = resolve
    discardDialog.isOpen.value = true
  })
}

function openFullReturn(): void {
  if (!canSubmitAllocation.value) return

  if (isDirty.value) {
    notifyError('Gagal', 'Simpan pembagian lebih dulu.')
    return
  }

  if (hasSavedDeliveryOrders.value) {
    notifyError('Gagal', 'Hapus pembagian Delivery Order lebih dulu.')
    return
  }

  submitDialog.isOpen.value = true
}

function settleDiscard(accepted: boolean): void {
  const resolve = discardDialog.resolve.value
  discardDialog.isOpen.value = false
  discardDialog.resolve.value = null

  if (accepted) cancelEdit()
  resolve?.(accepted)
}

function itemLabel(item: DeliveryScheduleItem): string {
  return [item.product?.name, item.product?.size].filter(Boolean).join(' ') || '-'
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
  if (!isDirty.value) return

  event.preventDefault()
  event.returnValue = ''
}

defineExpose({ confirmDiscard, load, openFullReturn })
</script>
