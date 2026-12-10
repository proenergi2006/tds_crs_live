<template>
  <FormModal
    :open="open"
    :title="row ? `Catat POD Delivery Order ${row.number}` : 'Catat POD'"
    :description="row?.product?.name ?? undefined"
    size="lg"
    :loading="modalLoading"
    :error="formError"
    :submit-disabled="locked"
    submit-text="Simpan draft"
    @close="requestClose"
    @submit="saveDraft"
  >
    <div class="space-y-4">
      <div class="flex justify-between items-center gap-3 bg-slate-50 px-4 py-3 border border-slate-200 rounded-lg">
        <div>
          <div class="text-overline">Volume muat</div>
          <div class="num-lg">{{ formatVolume(loadedVolume) }}</div>
        </div>

        <div class="text-caption text-right">
          <div v-if="row" class="font-mono">{{ row.number }}</div>
          <div v-if="row?.stock_allocation?.supplier">dari {{ row.stock_allocation?.supplier?.name }}</div>
        </div>
      </div>

      <Alert v-if="isVerified" variant="soft-primary" class="flex items-start gap-2">
        <Lucide icon="Info" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>POD sudah diverifikasi dan tidak bisa diubah.</span>
      </Alert>

      <Alert v-if="stepError" variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>{{ stepError }}</span>
      </Alert>

      <div>
        <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
          <RadioCard
            :model-value="form.result"
            value="accepted"
            title="Diterima"
            description="Muatan diterima customer"
            :disabled="locked"
            @update:model-value="setResult"
          />

          <RadioCard
            :model-value="form.result"
            value="rejected"
            title="Ditolak seluruhnya"
            description="Muatan ditolak dan diblokir"
            :disabled="locked"
            @update:model-value="setResult"
          />
        </div>
        <small v-if="fieldError('result')" class="text-caption !text-rose-600">{{ fieldError('result') }}</small>
      </div>

      <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
        <DateField
          v-model="form.receivedDate"
          label="Tanggal terima"
          required
          :disabled="locked"
          :error="fieldError('receivedAt')"
          @update:model-value="clearServerError('receivedAt')"
        />

        <div>
          <FormLabel for="proof-received-time">Jam</FormLabel>
          <TimeField
            id="proof-received-time"
            v-model="form.receivedTime"
            :disabled="locked"
            @update:model-value="clearServerError('receivedAt')"
          />
        </div>
      </div>

      <template v-if="form.result === 'accepted'">
        <NumberField
          v-model="form.receivedVolume"
          label="Volume terima"
          required
          suffix="m³"
          :decimals="2"
          :min="0"
          :max="loadedVolume"
          :disabled="locked"
          :error="fieldError('receivedVolume')"
          @update:model-value="clearServerError('receivedVolume')"
        />

        <div
          v-if="shrinkage"
          class="flex justify-between items-center gap-3 px-4 py-3 rounded-lg text-body"
          :class="overTolerance ? 'bg-warning/10' : 'bg-slate-50 border border-slate-200'"
        >
          <span>
            <span class="text-body-strong">
              Susut {{ formatVolume(shrinkage.volume) }} ({{ shrinkage.percent }}%)
            </span>
            dihitung otomatis dari muat {{ formatVolume(loadedVolume) }}
          </span>

          <span v-if="overTolerance" class="text-body-strong shrink-0">
            Di atas toleransi {{ row?.pod.shrinkage_tolerance_percent }}%
          </span>
        </div>
      </template>

      <div v-else>
        <FormLabel for="proof-rejection-reason">Alasan penolakan</FormLabel>
        <FormTextarea
          id="proof-rejection-reason"
          v-model="form.rejectionReason"
          rows="3"
          :maxlength="REASON_MAX_LENGTH"
          :disabled="locked"
          :class="fieldError('rejectionReason') ? 'border-rose-500' : ''"
          @update:model-value="clearServerError('rejectionReason')"
        />
        <div class="flex justify-between items-start gap-3">
          <small v-if="fieldError('rejectionReason')" class="text-caption !text-rose-600">
            {{ fieldError('rejectionReason') }}
          </small>
          <span v-else></span>
          <span class="text-caption">{{ form.rejectionReason.length }}/{{ REASON_MAX_LENGTH }}</span>
        </div>
      </div>

      <div>
        <FormLabel for="proof-notes">Catatan</FormLabel>
        <FormTextarea
          id="proof-notes"
          v-model="form.notes"
          rows="2"
          placeholder="Opsional"
          :disabled="locked"
          :class="fieldError('notes') ? 'border-rose-500' : ''"
          @update:model-value="clearServerError('notes')"
        />
        <small v-if="fieldError('notes')" class="text-caption !text-rose-600">{{ fieldError('notes') }}</small>
      </div>

      <div
        v-if="hasDocument && file === null"
        class="flex justify-between items-center gap-3 bg-slate-50 px-4 py-3 border border-slate-200 rounded-lg"
      >
        <div class="min-w-0">
          <div class="text-body-strong">Surat Jalan bertanda tangan</div>
          <div v-if="!isVerified" class="text-caption">Unggah berkas baru untuk menggantinya.</div>
        </div>

        <Button
          type="button"
          variant="outline-secondary"
          size="sm"
          class="inline-flex items-center gap-2 shrink-0"
          title="Lihat Surat Jalan bertanda tangan"
          @click="openExistingDocument"
        >
          <Lucide icon="FileCheck" class="w-4 h-4" />
          Lihat
        </Button>
      </div>

      <FileUploadField
        v-if="!isVerified"
        :model-value="file"
        :label="hasDocument ? '' : 'Surat Jalan bertanda tangan'"
        hint="Wajib diunggah sebelum POD diverifikasi."
        choose-text="Pilih berkas"
        :accept="FILE_ACCEPT"
        :max-size-mb="FILE_MAX_MB"
        :error="fileError"
        :disabled="busy"
        @update:model-value="setFile"
      />

      <div class="flex justify-between items-center gap-2 pt-1">
        <div>
          <Button
            v-if="draftExists && !isVerified"
            type="button"
            variant="soft-danger"
            class="inline-flex items-center gap-2"
            title="Hapus draft POD"
            :disabled="busy"
            @click="deleteDialog.isOpen.value = true"
          >
            <Lucide icon="Trash2" class="w-4 h-4" />
            Hapus draft
          </Button>
        </div>

        <Button
          type="button"
          variant="soft-success"
          class="inline-flex items-center gap-2"
          :title="canSaveAndVerify || busy ? 'Simpan POD lalu verifikasi' : 'Unggah Surat Jalan bertanda tangan lebih dulu'"
          :disabled="!canSaveAndVerify"
          @click="saveAndVerify"
        >
          <Lucide v-if="saving === 'verify'" icon="Loader2" class="w-4 h-4 animate-spin" />
          <Lucide v-else icon="BadgeCheck" class="w-4 h-4" />
          Simpan &amp; Verifikasi
        </Button>
      </div>

      <div class="text-caption">Setelah diverifikasi, POD tidak bisa diubah.</div>
    </div>
  </FormModal>

  <DeleteRecordDialog
    :open="deleteDialog.isOpen.value"
    title="Hapus draft POD?"
    description="Draft POD dan Surat Jalan bertanda tangan yang sudah diunggah akan dihapus."
    confirm-text="Hapus draft"
    :loading="saving === 'discard'"
    @close="closeDeleteDialog"
    @confirm="discardDraft"
  />

  <ConfirmDialog
    :open="discardChangesDialog.isOpen.value"
    variant="warning"
    icon="AlertTriangle"
    icon-class="bg-warning/10 text-warning"
    title="Buang perubahan?"
    description="Perubahan yang belum disimpan akan hilang."
    confirm-text="Buang"
    @close="discardChangesDialog.isOpen.value = false"
    @confirm="confirmDiscardChanges"
  />
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useVuelidate } from '@vuelidate/core'
import { helpers } from '@vuelidate/validators'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import { FormLabel, FormTextarea } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import DateField from '@/components/SystemDesign/Form/DateField.vue'
import FileUploadField from '@/components/SystemDesign/Form/FileUploadField.vue'
import FormModal from '@/components/SystemDesign/Form/FormModal.vue'
import NumberField from '@/components/SystemDesign/Form/NumberField.vue'
import RadioCard from '@/components/SystemDesign/Form/RadioCard.vue'
import TimeField from '@/components/SystemDesign/Form/TimeField.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { formatVolume } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import { openPrivateFile } from '@/utils/privateFile'
import type { DeliveryProofResult, DeliveryScheduleResponse, DeliveryScheduleRow, ProofFormValues } from '@/types'

import { combineDateTime } from '../../PoTransporter/payload'
import { buildInitialProofForm, buildProofPayload, computeShrinkage, isOverTolerance, nowDateTimeParts, proofState } from '../delivery'

type ProofFieldKey = 'result' | 'receivedAt' | 'receivedVolume' | 'rejectionReason' | 'notes'

type SaveStep = 'save' | 'upload' | 'verify'

const props = defineProps<{
  open: boolean
  row: DeliveryScheduleRow | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'done'): void
  (e: 'stale'): void
}>()

const { success, warning, error: notifyError } = useNotification()

const REASON_MAX_LENGTH = 1000
const NOTES_MAX_LENGTH = 1000
const FILE_MAX_MB = 5
const FILE_ACCEPT = '.pdf,.jpg,.jpeg,.png'
const FILE_EXTENSIONS = ['.pdf', '.jpg', '.jpeg', '.png']

const now = nowDateTimeParts()

const form = reactive<ProofFormValues>({
  result: 'accepted',
  receivedDate: now.date,
  receivedTime: now.time,
  receivedVolume: 0,
  rejectionReason: '',
  notes: '',
})
const file = ref<File | null>(null)
const saving = ref<'idle' | 'save' | 'upload' | 'verify' | 'discard'>('idle')
const formError = ref<string | null>(null)
const stepError = ref('')
const fileError = ref('')
const serverErrors = ref<Partial<Record<ProofFieldKey, string>>>({})
const initialSnapshot = ref('')
const draftSaved = ref(false)
const documentUploaded = ref(false)
const discardChangesDialog = { isOpen: ref(false) }
const deleteDialog = { isOpen: ref(false) }

const loadedVolume = computed(() => props.row?.loading.loaded_volume ?? props.row?.planned_volume ?? 0)

const loadedAt = computed(() => props.row?.loading.loaded_at ?? null)

const draftExists = computed(() => draftSaved.value || (props.row !== null && proofState(props.row) !== 'none'))

const hasDocument = computed(() => documentUploaded.value || (props.row?.pod.has_document ?? false))

const busy = computed(() => saving.value !== 'idle')

const modalLoading = computed(() => busy.value && saving.value !== 'discard')

const isVerified = computed(() => props.row !== null && proofState(props.row) === 'verified')

const locked = computed(() => busy.value || isVerified.value)

const shrinkage = computed(() => {
  if (form.result !== 'accepted') return null
  if (form.receivedVolume <= 0 || form.receivedVolume > loadedVolume.value) return null

  return computeShrinkage(loadedVolume.value, form.receivedVolume)
})

const overTolerance = computed(
  () =>
    shrinkage.value !== null &&
    isOverTolerance(loadedVolume.value, shrinkage.value.volume, props.row?.pod.shrinkage_tolerance_percent ?? null),
)

const canSaveAndVerify = computed(() => (hasDocument.value || file.value !== null) && !locked.value)

const isDirty = computed(() => JSON.stringify(form) !== initialSnapshot.value || file.value !== null)

const rules = {
  receivedDate: {
    required: helpers.withMessage('Tanggal terima wajib diisi.', (value: string) => value !== ''),
    notBeforeLoaded: helpers.withMessage('Waktu terima tidak boleh sebelum waktu berangkat.', () => {
      const at = combineDateTime(form.receivedDate, form.receivedTime)

      return at === null || loadedAt.value === null || at >= loadedAt.value
    }),
    notFuture: helpers.withMessage('Waktu terima tidak boleh di masa depan.', () => {
      const at = combineDateTime(form.receivedDate, form.receivedTime)

      return at === null || new Date(at.replace(' ', 'T')).getTime() <= Date.now()
    }),
  },
  receivedTime: {
    required: helpers.withMessage('Jam terima wajib diisi.', (value: string) => value !== ''),
  },
  receivedVolume: {
    positive: helpers.withMessage(
      'Volume terima harus lebih dari 0. Bila muatan ditolak seluruhnya, pilih Ditolak.',
      (value: number) => form.result !== 'accepted' || value > 0,
    ),
    notOverLoaded: helpers.withMessage(
      'Volume terima tidak boleh melebihi volume muat.',
      (value: number) => form.result !== 'accepted' || value <= loadedVolume.value,
    ),
    maxDecimals: helpers.withMessage(
      'Volume terima maksimal 2 desimal.',
      (value: number) => form.result !== 'accepted' || Math.abs(value * 100 - Math.round(value * 100)) < 1e-6,
    ),
  },
  rejectionReason: {
    required: helpers.withMessage(
      'Alasan penolakan wajib diisi.',
      (value: string) => form.result !== 'rejected' || value.trim() !== '',
    ),
    maxLength: helpers.withMessage(
      `Alasan penolakan maksimal ${REASON_MAX_LENGTH.toLocaleString('id-ID')} karakter.`,
      (value: string) => value.trim().length <= REASON_MAX_LENGTH,
    ),
  },
  notes: {
    maxLength: helpers.withMessage(
      `Catatan maksimal ${NOTES_MAX_LENGTH.toLocaleString('id-ID')} karakter.`,
      (value: string) => value.length <= NOTES_MAX_LENGTH,
    ),
  },
}

const v$ = useVuelidate(rules, form)

watch(
  () => props.open,
  isOpen => {
    if (isOpen) {
      resetForm()

      return
    }

    discardChangesDialog.isOpen.value = false
    deleteDialog.isOpen.value = false
  },
)

function documentUrl(deliveryOrderId: number): string {
  return `/api/delivery-orders/${deliveryOrderId}/proof-of-delivery/document`
}

function statusOf(e: unknown): number | undefined {
  return axios.isAxiosError(e) ? e.response?.status : undefined
}

function errorsOf(e: unknown): Record<string, string[]> | undefined {
  return axios.isAxiosError(e) ? e.response?.data?.errors : undefined
}

function fieldError(field: ProofFieldKey): string {
  if (serverErrors.value[field]) return serverErrors.value[field] as string

  if (field === 'receivedAt') {
    return (v$.value.receivedDate.$errors[0] ?? v$.value.receivedTime.$errors[0])?.$message?.toString() ?? ''
  }

  const rule = {
    result: null,
    receivedVolume: v$.value.receivedVolume,
    rejectionReason: v$.value.rejectionReason,
    notes: v$.value.notes,
  }[field]

  return rule?.$errors[0]?.$message?.toString() ?? ''
}

function clearServerError(field: ProofFieldKey): void {
  serverErrors.value[field] = undefined
}

function resetForm(): void {
  if (props.row) Object.assign(form, buildInitialProofForm(props.row))

  file.value = null
  draftSaved.value = false
  documentUploaded.value = false
  formError.value = null
  stepError.value = ''
  fileError.value = ''
  serverErrors.value = {}
  initialSnapshot.value = JSON.stringify(form)
  v$.value.$reset()
}

function setResult(value: string): void {
  form.result = value as DeliveryProofResult
  clearServerError('result')
}

function setFile(value: File | File[] | null): void {
  const picked = Array.isArray(value) ? (value[0] ?? null) : value

  fileError.value = ''

  if (picked && !FILE_EXTENSIONS.some(extension => picked.name.toLowerCase().endsWith(extension))) {
    fileError.value = 'Dokumen harus berformat PDF, JPG, atau PNG.'

    return
  }

  file.value = picked
}

function openExistingDocument(): void {
  if (!props.row) return

  void openPrivateFile(documentUrl(props.row.id), 'Menyiapkan dokumen...')
}

function applyServerErrors(errors: Record<string, string[]>): void {
  const first = (key: string): string | undefined => errors[key]?.[0]

  serverErrors.value = {
    result: first('result'),
    receivedAt: first('received_at'),
    receivedVolume: first('received_volume'),
    rejectionReason: first('rejection_reason'),
    notes: first('notes'),
  }

  const known = ['result', 'received_at', 'received_volume', 'rejection_reason', 'notes']
  const unmapped = Object.entries(errors)
    .filter(([key]) => !known.includes(key))
    .map(([, messages]) => messages[0])
    .filter(Boolean)

  formError.value = unmapped.length > 0 ? unmapped.join(' ') : null
}

function closeDeleteDialog(): void {
  if (saving.value === 'discard') return

  deleteDialog.isOpen.value = false
}

function requestClose(): void {
  if (busy.value) return

  if (isDirty.value) {
    discardChangesDialog.isOpen.value = true

    return
  }

  emit('close')
}

function confirmDiscardChanges(): void {
  discardChangesDialog.isOpen.value = false
  emit('close')
}

async function saveDraft(): Promise<void> {
  await runSave(false)
}

async function saveAndVerify(): Promise<void> {
  await runSave(true)
}

async function runSave(verify: boolean): Promise<void> {
  if (locked.value || !props.row) return

  serverErrors.value = {}
  formError.value = null
  stepError.value = ''
  fileError.value = ''
  saving.value = 'save'

  if (!(await v$.value.$validate())) {
    saving.value = 'idle'
    notifyError('Gagal', 'Harap periksa isian Anda.')

    return
  }

  const baseUrl = `/api/delivery-orders/${props.row.id}/proof-of-delivery`
  let step: SaveStep = 'save'

  try {
    const saved = await axios.put<DeliveryScheduleResponse>(baseUrl, buildProofPayload(form))

    draftSaved.value = true
    initialSnapshot.value = JSON.stringify(form)

    for (const message of saved.data.meta?.warnings ?? []) warning('Peringatan', message)

    if (file.value) {
      step = 'upload'
      saving.value = 'upload'

      const body = new FormData()
      body.append('file', file.value)

      await axios.post<DeliveryScheduleResponse>(`${baseUrl}/document`, body)

      documentUploaded.value = true
      file.value = null
    }

    if (verify) {
      step = 'verify'
      saving.value = 'verify'

      await axios.post<DeliveryScheduleResponse>(`${baseUrl}/verify`)
    }

    success('Berhasil', verify ? 'POD diverifikasi.' : 'POD disimpan sebagai draft.')
    emit('done')
    emit('close')
  } catch (e: unknown) {
    handleSaveError(e, step)
  } finally {
    saving.value = 'idle'
  }
}

function handleSaveError(e: unknown, step: SaveStep): void {
  const status = statusOf(e)
  const errors = errorsOf(e)

  if (status === 403 || status === 404 || status === 409) {
    notifyError('Gagal', actionErrorMessage(e, 'POD tidak bisa disimpan.'))

    emit('stale')
    emit('close')

    return
  }

  if (step === 'save') {
    if (status === 422 && errors) {
      applyServerErrors(errors)
      notifyError('Gagal', 'Harap periksa isian Anda.')

      return
    }

    if (status === 422) formError.value = actionErrorMessage(e, 'Gagal menyimpan POD.')

    notifyError('Gagal', actionErrorMessage(e, 'Gagal menyimpan POD.'))

    return
  }

  if (step === 'upload') {
    const fileMessage = errors?.file?.[0]

    if (fileMessage) fileError.value = fileMessage

    stepError.value = `Draft POD tersimpan, tetapi unggah Surat Jalan gagal: ${fileMessage ?? actionErrorMessage(e, 'Gagal mengunggah dokumen.')}`
  } else {
    stepError.value = `Draft tersimpan, tetapi verifikasi gagal: ${actionErrorMessage(e, 'Gagal memverifikasi POD.')}`
  }

  notifyError('Gagal', stepError.value)
  emit('done')
}

async function discardDraft(): Promise<void> {
  if (busy.value || !props.row) return

  saving.value = 'discard'

  try {
    const { data } = await axios.delete<{ message: string }>(`/api/delivery-orders/${props.row.id}/proof-of-delivery`)

    success('Berhasil', data.message)
    deleteDialog.isOpen.value = false
    emit('stale')
    emit('close')
  } catch (e: unknown) {
    const status = statusOf(e)

    notifyError('Gagal', actionErrorMessage(e, 'Gagal menghapus draft POD.'))

    if (status === 409 || status === 403 || status === 404) {
      deleteDialog.isOpen.value = false
      emit('stale')
      emit('close')
    }
  } finally {
    saving.value = 'idle'
  }
}
</script>
