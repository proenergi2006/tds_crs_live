<template>
  <ConfirmDialog
    :open="open"
    variant="warning"
    icon="Undo2"
    icon-class="bg-warning/10 text-warning"
    title="Batalkan keberangkatan?"
    description="Stok dikembalikan ke alokasi dan POD draft dihapus. Nomor Delivery Order tetap dipertahankan."
    confirm-text="Batalkan keberangkatan"
    :loading="loading"
    :confirm-disabled="!canConfirm"
    static-backdrop
    @close="closeDialog"
    @confirm="submit"
  >
    <div class="flex flex-col gap-4">
      <div
        v-if="row"
        class="flex justify-between items-center gap-3 bg-subtle px-4 py-3 border border-line rounded-lg"
      >
        <div>
          <div class="text-overline">Delivery Order</div>
          <div class="text-body-strong font-mono">{{ row.number }}</div>
        </div>

        <div v-if="loadedVolumeText" class="num-md">{{ loadedVolumeText }}</div>
      </div>

      <div class="flex flex-col gap-1.5">
        <FormLabel for="cancel-dispatch-reason">Alasan</FormLabel>
        <FormTextarea
          id="cancel-dispatch-reason"
          v-model="reason"
          rows="3"
          :maxlength="REASON_MAX_LENGTH"
          :class="inlineReasonError ? 'border-danger-border' : ''"
          @blur="touched = true"
          @update:model-value="reasonError = ''"
        />
        <div class="flex justify-between items-start gap-3">
          <small v-if="inlineReasonError" class="text-caption !text-danger-text whitespace-pre-line">
            {{ inlineReasonError }}
          </small>
          <span v-else></span>
          <span class="text-caption">{{ reason.length }}/{{ REASON_MAX_LENGTH }}</span>
        </div>
      </div>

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
import { FormLabel, FormTextarea } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { actionErrorMessage } from '@/utils/http-error-route'
import { formatVolume } from '@/utils/format'
import type { DeliveryScheduleResponse, DeliveryScheduleRow } from '@/types'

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

const REASON_MAX_LENGTH = 1000

const reason = ref('')
const loading = ref(false)
const error = ref('')
const reasonError = ref('')
const conflicted = ref(false)
const touched = ref(false)

const trimmedReason = computed(() => reason.value.trim())

const canConfirm = computed(() => trimmedReason.value !== '')

const inlineReasonError = computed(() => {
  if (reasonError.value) return reasonError.value

  return touched.value && !canConfirm.value ? 'Alasan pembatalan wajib diisi.' : ''
})

const loadedVolumeText = computed(() => {
  const volume = props.row?.loading.loaded_volume ?? props.row?.planned_volume ?? null

  return volume === null ? null : formatVolume(volume)
})

watch(
  () => props.open,
  isOpen => {
    if (!isOpen) return

    reason.value = ''
    error.value = ''
    reasonError.value = ''
    conflicted.value = false
    touched.value = false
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
  reasonError.value = ''
  conflicted.value = false

  try {
    const { data } = await axios.post<DeliveryScheduleResponse>(
      `/api/delivery-orders/${props.row.id}/cancel-dispatch`,
      { reason: trimmedReason.value },
    )

    success('Berhasil', data.message)
    emit('done')
    emit('close')
  } catch (e: unknown) {
    const status = axios.isAxiosError(e) ? e.response?.status : undefined
    const reasonMessage = axios.isAxiosError(e) ? e.response?.data?.errors?.reason?.[0] : undefined
    const message = actionErrorMessage(e, 'Gagal membatalkan keberangkatan.')

    if (status === 422 && reasonMessage) {
      reasonError.value = reasonMessage
      notifyError('Gagal', message)
    } else if (status === 422) {
      error.value = message
      notifyError('Gagal', message)
    } else if (status === 409) {
      error.value = message
      conflicted.value = true
    } else if (status === 403 || status === 404) {
      notifyError('Gagal', message)
      emit('stale')
      emit('close')
    } else {
      notifyError('Gagal', message)
    }
  } finally {
    loading.value = false
  }
}
</script>
