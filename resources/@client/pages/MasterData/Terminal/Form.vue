<template>
  <FormModal :open="open" :title="modalTitle" :description="modalDescription" :loading="submitting" :error="formError"
    :submit-text="submitText" :submit-icon="submitIcon" @close="$emit('close')" @submit="submitForm">
    <div class="space-y-3">
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
          <FormLabel htmlFor="terminal-nama">
            Nama Terminal
            <RequiredAsterisk />
          </FormLabel>
          <FormInput id="terminal-nama" v-model="form.nama_terminal" placeholder="Nama Terminal"
            :class="fieldError('nama_terminal') ? 'border-danger-border' : ''" />
          <small v-if="fieldError('nama_terminal')" class="text-caption !text-danger-text">{{ fieldError('nama_terminal') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-cabang">
            Cabang
            <RequiredAsterisk />
          </FormLabel>
          <FormSelect id="terminal-cabang" v-model="form.id_cabang"
            :class="fieldError('id_cabang') ? 'border-danger-border' : ''">
            <option value="">-- Pilih Cabang --</option>
            <option v-for="cabang in cabangs" :key="cabang.id_cabang" :value="cabang.id_cabang">
              {{ cabang.nama_cabang }}
            </option>
          </FormSelect>
          <small v-if="fieldError('id_cabang')" class="text-caption !text-danger-text">{{ fieldError('id_cabang') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-kategori">
            Kategori
            <RequiredAsterisk />
          </FormLabel>
          <FormSelect id="terminal-kategori" v-model="form.kategori_terminal"
            :class="fieldError('kategori_terminal') ? 'border-danger-border' : ''">
            <option value="">-- Pilih Kategori --</option>
            <option v-for="category in CATEGORY_OPTIONS" :key="category" :value="category">{{ category }}</option>
          </FormSelect>
          <small v-if="fieldError('kategori_terminal')" class="text-caption !text-danger-text">{{ fieldError('kategori_terminal') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-inisial">Inisial</FormLabel>
          <FormInput id="terminal-inisial" v-model="form.inisial" placeholder="Inisial (opsional)"
            :class="fieldError('inisial') ? 'border-danger-border' : ''" />
          <small v-if="fieldError('inisial')" class="text-caption !text-danger-text">{{ fieldError('inisial') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-lokasi">Lokasi</FormLabel>
          <FormInput id="terminal-lokasi" v-model="form.lokasi" placeholder="Lokasi (opsional)"
            :class="fieldError('lokasi') ? 'border-danger-border' : ''" />
          <small v-if="fieldError('lokasi')" class="text-caption !text-danger-text">{{ fieldError('lokasi') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-telp">Telepon</FormLabel>
          <FormInput id="terminal-telp" v-model="form.telp_terminal" placeholder="Telepon (opsional)"
            :class="fieldError('telp_terminal') ? 'border-danger-border' : ''" />
          <small v-if="fieldError('telp_terminal')" class="text-caption !text-danger-text">{{ fieldError('telp_terminal') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-fax">Fax</FormLabel>
          <FormInput id="terminal-fax" v-model="form.fax" placeholder="Fax (opsional)"
            :class="fieldError('fax') ? 'border-danger-border' : ''" />
          <small v-if="fieldError('fax')" class="text-caption !text-danger-text">{{ fieldError('fax') }}</small>
        </div>

        <div>
          <FormLabel htmlFor="terminal-pic">PIC</FormLabel>
          <FormInput id="terminal-pic" v-model="form.pic" placeholder="Person In Charge (opsional)"
            :class="fieldError('pic') ? 'border-danger-border' : ''" />
          <small v-if="fieldError('pic')" class="text-caption !text-danger-text">{{ fieldError('pic') }}</small>
        </div>
      </div>

      <div>
        <FormLabel htmlFor="terminal-alamat">Alamat</FormLabel>
        <FormTextarea id="terminal-alamat" v-model="form.alamat" rows="3" placeholder="Alamat (opsional)"
          :class="fieldError('alamat') ? 'border-danger-border' : ''" />
        <small v-if="fieldError('alamat')" class="text-caption !text-danger-text">{{ fieldError('alamat') }}</small>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useVuelidate } from '@vuelidate/core'
import { helpers, required } from '@vuelidate/validators'

import { FormInput, FormLabel, FormSelect, FormTextarea } from '@/components/Base/Form'
import FormModal from '@/components/SystemDesign/Form/FormModal.vue'
import RequiredAsterisk from '@/components/SystemDesign/Form/RequiredAsterisk.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { createResourceApi } from '@/utils/resourceApi'
import { actionErrorMessage } from '@/utils/http-error-route'
import type { ApiResponse, BranchListOption, Terminal, TerminalPayload } from '@/types'

type FormField = keyof TerminalPayload

const props = withDefaults(
  defineProps<{
    open: boolean
    mode: 'create' | 'edit'
    item?: Terminal | null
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
const terminalApi = createResourceApi('/terminals')
const cabangApi = createResourceApi('/cabangs')

const CATEGORY_OPTIONS = ['Jetty', 'StockPile'] as const

const cabangs = ref<BranchListOption[]>([])
const submitting = ref(false)
const formError = ref<string | null>(null)

const form = reactive({
  nama_terminal: '',
  id_cabang: '' as number | '',
  kategori_terminal: '',
  inisial: '',
  lokasi: '',
  telp_terminal: '',
  alamat: '',
  fax: '',
  pic: '',
})

const serverErrors = reactive<Record<FormField, string>>({
  nama_terminal: '',
  id_cabang: '',
  kategori_terminal: '',
  inisial: '',
  lokasi: '',
  telp_terminal: '',
  alamat: '',
  fax: '',
  pic: '',
})

const isEditMode = computed<boolean>(() => props.mode === 'edit')
const modalTitle = computed<string>(() => (isEditMode.value ? 'Edit Terminal' : 'Tambah Terminal'))
const modalDescription = computed<string>(() =>
  isEditMode.value ? 'Perbarui informasi terminal.' : 'Tambahkan terminal baru ke sistem.',
)
const submitText = computed<string>(() => (isEditMode.value ? 'Simpan' : 'Tambah'))
const submitIcon = computed<'Save' | 'PlusCircle'>(() => (isEditMode.value ? 'Save' : 'PlusCircle'))

const rules = {
  nama_terminal: { required: helpers.withMessage('Nama Terminal wajib diisi', required) },
  id_cabang: { required: helpers.withMessage('Cabang wajib dipilih', required) },
  kategori_terminal: { required: helpers.withMessage('Kategori wajib dipilih', required) },
}

const v$ = useVuelidate(rules, form)

watch(
  () => [props.open, props.mode, props.item],
  () => {
    if (props.open) resetForm()
  },
  { immediate: true },
)

onMounted(fetchCabangs)

async function fetchCabangs(): Promise<void> {
  try {
    const { data }: { data: ApiResponse<BranchListOption[]> } = await cabangApi.getAll({ as_list: 1 })
    cabangs.value = Array.isArray(data?.data) ? data.data : []
  } catch (e: unknown) {
    notifyError('Gagal', actionErrorMessage(e, 'Gagal memuat data cabang.'))
  }
}

function resetForm(): void {
  resetErrors()

  const item = isEditMode.value ? props.item : null

  Object.assign(form, {
    nama_terminal: item?.nama_terminal ?? '',
    id_cabang: item?.id_cabang ?? '',
    kategori_terminal: item?.kategori_terminal ?? '',
    inisial: item?.inisial ?? '',
    lokasi: item?.lokasi ?? '',
    telp_terminal: item?.telp_terminal ?? '',
    alamat: item?.alamat ?? '',
    fax: item?.fax ?? '',
    pic: item?.pic ?? '',
  })
}

function resetErrors(): void {
  formError.value = null
  ;(Object.keys(serverErrors) as FormField[]).forEach((key) => {
    serverErrors[key] = ''
  })
  v$.value.$reset()
}

function fieldError(field: FormField): string {
  const vuelidateField = (v$.value as Record<string, any>)[field]
  return serverErrors[field] || vuelidateField?.$errors?.[0]?.$message?.toString() || ''
}

function nullable(value: string): string | null {
  const trimmed = value.trim()
  return trimmed === '' ? null : trimmed
}

function buildPayload(): TerminalPayload {
  return {
    nama_terminal: form.nama_terminal.trim(),
    id_cabang: form.id_cabang === '' ? null : Number(form.id_cabang),
    kategori_terminal: form.kategori_terminal,
    inisial: nullable(form.inisial),
    lokasi: nullable(form.lokasi),
    telp_terminal: nullable(form.telp_terminal),
    alamat: nullable(form.alamat),
    fax: nullable(form.fax),
    pic: nullable(form.pic),
  }
}

async function submitForm(): Promise<void> {
  const isValid = await v$.value.$validate()
  if (!isValid) {
    notifyError('Gagal', 'Periksa kembali data yang wajib diisi.')
    return
  }

  submitting.value = true
  formError.value = null
  try {
    const payload = buildPayload()
    const { data }: { data: ApiResponse<Terminal> } = isEditMode.value && props.item
      ? await terminalApi.update(props.item.id_terminal, payload)
      : await terminalApi.store(payload)

    success('Berhasil', data.message || (isEditMode.value ? 'Terminal berhasil diperbarui.' : 'Terminal berhasil dibuat.'))
    emit('success')
  } catch (e: any) {
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors
    if (e.response?.status === 422 && errors) {
      Object.entries(errors).forEach(([key, messages]) => {
        if (key in serverErrors) serverErrors[key as FormField] = messages?.[0] ?? ''
      })
      formError.value = e.response.data.message ?? null
      return
    }

    const message = actionErrorMessage(e, 'Gagal menyimpan terminal.')
    formError.value = message
    notifyError('Gagal', message)
  } finally {
    submitting.value = false
  }
}
</script>
