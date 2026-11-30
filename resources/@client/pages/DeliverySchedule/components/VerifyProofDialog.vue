<template>
  <ConfirmDialog
    :open="open"
    variant="success"
    icon="BadgeCheck"
    icon-class="bg-success/10 text-success"
    title="Verifikasi POD?"
    description="Setelah diverifikasi, POD tidak bisa diubah."
    confirm-text="Verifikasi"
    :loading="loading"
    static-backdrop
    @close="closeDialog"
    @confirm="submit"
  >
    <div class="flex flex-col gap-4">
      <div v-if="summaryLines.length > 0" class="flex flex-col gap-1.5 bg-slate-50 p-3 border border-slate-200 rounded-lg">
        <span class="text-overline">Dampak stok</span>
        <span v-for="line in summaryLines" :key="line" class="text-body">{{ line }}</span>
      </div>

      <Alert v-if="overTolerance" variant="soft-warning" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>Terlampaui toleransi susut.</span>
      </Alert>

      <Alert v-if="error" variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span class="whitespace-pre-line">{{ error }}</span>
      </Alert>
    </div>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Lucide from '@/components/Base/Lucide'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { actionErrorMessage } from '@/utils/http-error-route'
import { formatVolume } from '@/utils/format'
import type { DeliveryScheduleResponse, DeliveryScheduleRow } from '@/types'

import { isOverTolerance } from '../delivery'

const props = defineProps<{
  open: boolean
  row: DeliveryScheduleRow | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'done'): void
  (e: 'stale'): void
}>()

const { success, error: notifyError } = useNotification()

const loading = ref(false)
const error = ref('')
const conflicted = ref(false)

const summaryLines = computed<string[]>(() => {
  const row = props.row

  if (!row) return []

  if (row.pod.result === 'rejected') {
    const loaded = row.loading.loaded_volume ?? row.planned_volume

    return [`Muatan ${formatVolume(loaded)} ditolak dan diblokir`]
  }

  if (row.pod.received_volume === null) return []

  return [
    `Terkirim ${formatVolume(row.pod.received_volume)}, susut ${formatVolume(row.pod.shrinkage_volume ?? 0)}`,
    'Stok keluar dari Dalam Pengiriman',
  ]
})

const overTolerance = computed(() => {
  const row = props.row

  if (!row || row.pod.result !== 'accepted') return false

  return isOverTolerance(
    row.loading.loaded_volume ?? row.planned_volume,
    row.pod.shrinkage_volume ?? 0,
    row.pod.shrinkage_tolerance_percent,
  )
})

watch(
  () => props.open,
  isOpen => {
    if (!isOpen) return

    error.value = ''
    conflicted.value = false
  },
)

function closeDialog(): void {
  if (loading.value) return

  if (conflicted.value) emit('stale')

  emit('close')
}

async function submit(): Promise<void> {
  if (loading.value || !props.row) return

  loading.value = true
  error.value = ''
  conflicted.value = false

  try {
    const { data } = await axios.post<DeliveryScheduleResponse>(
      `/api/delivery-orders/${props.row.id}/proof-of-delivery/verify`,
    )

    success('Berhasil', data.message)
    emit('done')
    emit('close')
  } catch (e: unknown) {
    const status = axios.isAxiosError(e) ? e.response?.status : undefined
    const message = actionErrorMessage(e, 'Gagal memverifikasi POD.')

    if (status === 409) {
      error.value = message
      conflicted.value = true
    } else if (status === 403 || status === 404) {
      notifyError('Gagal', message)
      emit('stale')
      emit('close')
    } else {
      error.value = message
      notifyError('Gagal', message)
    }
  } finally {
    loading.value = false
  }
}
</script>
