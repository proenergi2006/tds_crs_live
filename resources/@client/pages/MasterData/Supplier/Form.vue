<template>
  <FormModal :open="open" size="xl" :title="modalTitle" :description="modalDescription"
    :loading="loading || submitting" :error="formError" :submit-text="submitText" submit-icon="Save"
    @close="requestClose" @submit="submitForm">
    <div class="flex flex-col gap-4">
      <CardSection title="Identitas">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <FormLabel htmlFor="supplier-name">Nama
              <RequiredAsterisk />
            </FormLabel>
            <FormInput id="supplier-name" v-model="form.name" placeholder="Nama supplier"
              :class="fieldError('name') ? 'border-danger-border' : ''" />
            <small v-if="fieldError('name')" class="text-caption !text-danger-text">{{ fieldError('name') }}</small>
          </div>

          <div>
            <FormLabel htmlFor="supplier-code">Kode
              <RequiredAsterisk />
            </FormLabel>
            <FormInput id="supplier-code" v-model="form.code" placeholder="Kode" maxlength="10"
              :class="fieldError('code') ? 'border-danger-border' : ''" />
            <small v-if="fieldError('code')" class="text-caption !text-danger-text">{{ fieldError('code') }}</small>
          </div>

          <div class="md:col-span-2">
            <FormLabel htmlFor="supplier-address">Alamat</FormLabel>
            <FormTextarea id="supplier-address" v-model="form.address" rows="3" placeholder="Alamat lengkap supplier" />
            <small v-if="fieldError('address')" class="text-caption !text-danger-text">{{ fieldError('address') }}</small>
          </div>

          <div class="md:col-span-2">
            <FormLabel htmlFor="supplier-notes">Catatan</FormLabel>
            <FormTextarea id="supplier-notes" v-model="form.notes" rows="3" placeholder="Catatan (opsional)" />
            <small v-if="fieldError('notes')" class="text-caption !text-danger-text">{{ fieldError('notes') }}</small>
          </div>
        </div>
      </CardSection>

      <CardSection title="Legalitas & Dokumen">
        <div class="space-y-4">
          <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <DocumentField v-for="item in LEGAL_DOCUMENTS" :key="item.type" v-model:number="form[item.numberField]"
              v-model:file="documentFiles[item.type]" :label="item.label" :number-label="item.numberLabel"
              :number-placeholder="item.numberPlaceholder" accept=".pdf,.jpg,.jpeg,.png" :max-size-mb="4"
              :existing-file="existingFilesFor(item.type)[0] ?? null" :open-file="file => openPrivateFile(file.url!)"
              :number-error="fieldError(item.numberField)" :file-error="serverErrors[`${item.type}_file`]"
              @remove-existing="removeExisting(item.type)" />
          </div>

          <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <FileUploadField v-for="item in ATTACHMENT_DOCUMENTS" :key="item.type" v-model="documentFiles[item.type]"
              :label="item.label" accept=".pdf,.jpg,.jpeg,.png" :max-size-mb="4"
              :existing-files="existingFilesFor(item.type)" :open-file="file => openPrivateFile(file.url!)"
              :error="serverErrors[item.field]" @remove-existing="removeExisting(item.type)" />
          </div>
        </div>
      </CardSection>
    </div>
  </FormModal>

  <ConfirmDialog :open="discardDialogOpen" title="Buang perubahan?"
    description="Perubahan yang belum disimpan akan hilang." confirm-text="Buang" variant="danger"
    @close="discardDialogOpen = false" @confirm="confirmDiscard" />
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useVuelidate } from '@vuelidate/core'
import { helpers, maxLength, required } from '@vuelidate/validators'
import axios from 'axios'

import { FormInput, FormLabel, FormTextarea } from '@/components/Base/Form'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import FormModal from '@/components/SystemDesign/Form/FormModal.vue'
import DocumentField from '@/components/SystemDesign/Form/DocumentField.vue'
import FileUploadField from '@/components/SystemDesign/Form/FileUploadField.vue'
import RequiredAsterisk from '@/components/SystemDesign/Form/RequiredAsterisk.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { actionErrorMessage } from '@/utils/http-error-route'
import { openPrivateFile } from '@/utils/privateFile'
import { createResourceApi } from '@/utils/resourceApi'
import type { ApiResponse, Supplier, SupplierDocument, SupplierDocumentType } from '@/types'

const props = withDefaults(
  defineProps<{
    open: boolean
    mode: 'create' | 'edit'
    item?: Supplier | null
  }>(),
  {
    item: null,
  },
)

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'success'): void
}>()

const { success, error: notifyError } = useNotification()
const supplierApi = createResourceApi('/suppliers')

const DOCUMENT_FIELDS: { type: SupplierDocumentType; label: string; field: string }[] = [
  { type: 'npwp', label: 'NPWP', field: 'npwp_file' },
  { type: 'nib', label: 'NIB', field: 'nib_file' },
  { type: 'sppkp', label: 'SPPKP', field: 'sppkp_file' },
  { type: 'bank_account_letter', label: 'Surat Rekening Bank', field: 'bank_account_letter_file' },
  { type: 'company_profile', label: 'Company Profile', field: 'company_profile_file' },
]

const LEGAL_DOCUMENTS: {
  type: SupplierDocumentType;
  label: string;
  numberField: 'npwp_number' | 'nib_number' | 'sppkp_number';
  numberLabel: string;
  numberPlaceholder: string;
}[] = [
  { type: 'npwp', label: 'NPWP', numberField: 'npwp_number', numberLabel: 'Nomor NPWP', numberPlaceholder: 'Nomor NPWP' },
  { type: 'nib', label: 'NIB', numberField: 'nib_number', numberLabel: 'Nomor NIB', numberPlaceholder: 'Nomor NIB' },
  { type: 'sppkp', label: 'SPPKP', numberField: 'sppkp_number', numberLabel: 'Nomor SPPKP', numberPlaceholder: 'Nomor SPPKP' },
]

const ATTACHMENT_DOCUMENTS = DOCUMENT_FIELDS.filter(item => item.type === 'bank_account_letter' || item.type === 'company_profile')

const form = reactive({
  name: '',
  code: '',
  address: '',
  notes: '',
  npwp_number: '',
  nib_number: '',
  sppkp_number: '',
})

const documentFiles = reactive<Record<SupplierDocumentType, File | null>>({
  npwp: null,
  nib: null,
  sppkp: null,
  bank_account_letter: null,
  company_profile: null,
})

const existingDocuments = ref<Record<SupplierDocumentType, SupplierDocument | null>>({
  npwp: null,
  nib: null,
  sppkp: null,
  bank_account_letter: null,
  company_profile: null,
})

const removedDocuments = reactive<Record<SupplierDocumentType, boolean>>({
  npwp: false,
  nib: false,
  sppkp: false,
  bank_account_letter: false,
  company_profile: false,
})

const serverErrors = ref<Record<string, string>>({})
const formError = ref<string | null>(null)
const loading = ref(false)
const submitting = ref(false)
const discardDialogOpen = ref(false)
const initialSnapshot = ref('')

const isEditMode = computed(() => props.mode === 'edit')
const modalTitle = computed(() => (isEditMode.value ? 'Edit Supplier' : 'Tambah Supplier'))
const modalDescription = computed(() =>
  isEditMode.value
    ? 'Perbarui identitas, legalitas, dan dokumen supplier.'
    : 'Tambahkan supplier baru beserta legalitas dan dokumen pendukungnya.',
)
const submitText = computed(() => (isEditMode.value ? 'Simpan Perubahan' : 'Simpan Supplier'))
const isDirty = computed(() => initialSnapshot.value !== buildSnapshot())

const rules = {
  name: { required: helpers.withMessage('Nama wajib diisi', required) },
  code: {
    required: helpers.withMessage('Kode wajib diisi', required),
    maxLength: helpers.withMessage('Kode maksimal 10 karakter', maxLength(10)),
  },
}

const v$ = useVuelidate(rules, form)

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) initializeForm()
  },
  { immediate: true },
)

async function initializeForm(): Promise<void> {
  resetState()

  if (isEditMode.value && props.item) {
    await loadSupplier(props.item.id)
  }

  initialSnapshot.value = buildSnapshot()
}

async function loadSupplier(id: number): Promise<void> {
  loading.value = true

  try {
    const { data: body } = await supplierApi.getById(id) as { data: ApiResponse<Supplier> }
    const supplier = body.data

    Object.assign(form, {
      name: supplier.name,
      code: supplier.code,
      address: supplier.address ?? '',
      notes: supplier.notes ?? '',
      npwp_number: supplier.npwp_number ?? '',
      nib_number: supplier.nib_number ?? '',
      sppkp_number: supplier.sppkp_number ?? '',
    })
    existingDocuments.value = supplier.documents
  } catch (e: unknown) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat data supplier.'))
    emit('close')
  } finally {
    loading.value = false
  }
}

function resetState(): void {
  Object.assign(form, { name: '', code: '', address: '', notes: '', npwp_number: '', nib_number: '', sppkp_number: '' })

  DOCUMENT_FIELDS.forEach(({ type }) => {
    documentFiles[type] = null
    removedDocuments[type] = false
    existingDocuments.value[type] = null
  })

  serverErrors.value = {}
  formError.value = null
  discardDialogOpen.value = false
  v$.value.$reset()
}

function buildSnapshot(): string {
  const files = DOCUMENT_FIELDS.map(({ type }) => {
    const file = documentFiles[type]
    return file ? `${file.name}:${file.size}:${file.lastModified}` : null
  })

  return JSON.stringify([{ ...form }, files, { ...removedDocuments }])
}

function removeExisting(type: SupplierDocumentType): void {
  removedDocuments[type] = true
}

function buildPayload(): FormData {
  const fd = new FormData()

  fd.append('name', form.name)
  fd.append('code', form.code)
  fd.append('address', form.address)
  fd.append('notes', form.notes)
  fd.append('npwp_number', form.npwp_number)
  fd.append('nib_number', form.nib_number)
  fd.append('sppkp_number', form.sppkp_number)

  DOCUMENT_FIELDS.forEach(({ type, field }) => {
    const file = documentFiles[type]

    if (file) {
      fd.append(field, file)
    } else if (removedDocuments[type]) {
      fd.append(`remove_${field}`, '1')
    }
  })

  return fd
}

function applyServerErrors(errors: Record<string, string[]>): void {
  const knownKeys = ['name', 'code', 'address', 'notes', 'npwp_number', 'nib_number', 'sppkp_number', ...DOCUMENT_FIELDS.map(item => item.field)]

  serverErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0] ?? '']))
  formError.value = Object.entries(errors)
    .filter(([key]) => !knownKeys.includes(key))
    .flatMap(([, messages]) => messages)
    .join('\n') || null
}

async function submitForm(): Promise<void> {
  serverErrors.value = {}
  formError.value = null

  if (!(await v$.value.$validate())) {
    notifyError('Gagal', 'Harap periksa isian Anda.')
    return
  }

  submitting.value = true

  try {
    const payload = buildPayload()
    const { data: body } = isEditMode.value && props.item
      ? await supplierApi.updateMultipart(props.item.id, payload)
      : await supplierApi.store(payload)

    success('Berhasil', body.message)
    emit('success')
  } catch (e: unknown) {
    const errors = axios.isAxiosError(e) && e.response?.status === 422 ? e.response.data?.errors : null

    if (errors) {
      applyServerErrors(errors)
    } else {
      formError.value = actionErrorMessage(e, 'Gagal menyimpan supplier.')
    }
  } finally {
    submitting.value = false
  }
}

function requestClose(): void {
  if (isDirty.value) {
    discardDialogOpen.value = true
    return
  }

  emit('close')
}

function confirmDiscard(): void {
  discardDialogOpen.value = false
  emit('close')
}

function fieldError(field: 'name' | 'code' | 'address' | 'notes' | 'npwp_number' | 'nib_number' | 'sppkp_number'): string {
  const local = field === 'name' || field === 'code' ? v$.value[field].$errors[0]?.$message?.toString() : ''
  return serverErrors.value[field] || local || ''
}

function existingFilesFor(type: SupplierDocumentType): { name: string; url: string }[] {
  const document = existingDocuments.value[type]
  if (removedDocuments[type] || !document) return []

  return [{ name: document.name, url: document.url }]
}
</script>
