<template>
  <div>
    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,640px)_minmax(440px,1fr)]">
      <div class="hidden min-w-0 self-start lg:sticky lg:top-4 lg:block lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto">
        <DocumentPaper :status="previewStatus" :loading="!customer">
          <CustomerDataDocument :model="documentModel" :highlight="focusedSection" />
        </DocumentPaper>
      </div>

      <aside class="min-w-0" aria-label="Form data customer">
          <div class="flex flex-col gap-4">
            <Button variant="outline-secondary" class="lg:!hidden flex w-full items-center justify-center gap-2"
              @click="mobilePreviewOpen = true">
              <Lucide icon="Eye" class="h-4 w-4" />
              Lihat preview
            </Button>

            <div v-if="showOnboardingLink && !readonly"
              class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 shadow-sm">
              <div class="min-w-0">
                <div class="text-body-strong">Onboarding Form</div>
                <div class="truncate text-caption text-slate-500">Link publik untuk customer</div>
              </div>
              <div v-if="canGenerateLink" class="flex shrink-0 items-center gap-1.5">
                <template v-if="hasActiveToken">
                  <Button size="sm" variant="outline-primary" class="inline-flex items-center gap-1" @click="visitLink">
                    <Lucide icon="ExternalLink" class="h-4 w-4" />
                    Visit
                  </Button>
                  <Button size="sm" variant="outline-secondary" title="Salin Link" class="!h-8 !w-8 !p-0"
                    @click="copyActiveLink">
                    <Lucide icon="Copy" class="h-4 w-4" />
                  </Button>
                </template>
                <Button v-else size="sm" variant="outline-primary" class="inline-flex items-center gap-1"
                  :disabled="generatingLink" @click="generateLink">
                  <Lucide v-if="generatingLink" icon="Loader2" class="h-4 w-4 animate-spin" />
                  <Lucide v-else icon="Link" class="h-4 w-4" />
                  Generate Link
                </Button>
              </div>
            </div>

            <CorporateDetailSection :draft="corporateDraft" :customer="customer" :id-customer="idCustomer"
              :readonly="!isEditing" :open="sectionOpen('corporate')" :dirty="isDirty('corporate')"
              :errors="sectionErrors" :error-count="errorCountOf('corporate')"
              @update:open="openSections.corporate = $event" @reset="draft?.reset('corporate')"
              @focus-section="focusedSection = 'corporate'" @blur-section="focusedSection = null" />

            <AddressSection :draft="addressDraft" :customer="customer"
              :readonly="!isEditing" :open="sectionOpen('address')" :dirty="isDirty('address')"
              :errors="sectionErrors" :error-count="errorCountOf('address')" :revision="draft?.revision.value ?? 0"
              @update:open="openSections.address = $event" @reset="draft?.reset('address')"
              @focus-section="focusedSection = 'addresses'" @blur-section="focusedSection = null" />

            <PaymentSection :draft="paymentDraft" :customer="customer"
              :readonly="!isEditing" :open="sectionOpen('payment')" :dirty="isDirty('payment')"
              :errors="sectionErrors" :error-count="errorCountOf('payment')"
              @update:open="openSections.payment = $event" @reset="draft?.reset('payment')"
              @focus-section="focusedSection = 'payment'" @blur-section="focusedSection = null" />

            <CardSection title="Person In Charge" collapsible>
              <template #meta>
                <span class="text-caption">{{ customerContacts.length }} kontak</span>
              </template>

              <template v-if="!readonly" #action>
                <Button size="sm" variant="outline-primary" class="inline-flex items-center gap-1"
                  @click.stop="openCreateContact">
                  <Lucide icon="Plus" class="h-4 w-4" />
                  Tambah
                </Button>
              </template>

              <div v-if="contactsLoading" class="flex min-h-[80px] items-center justify-center gap-3 text-slate-500">
                <Lucide icon="Loader2" class="h-5 w-5 animate-spin" />
                <span class="text-body">Memuat kontak...</span>
              </div>

              <div v-else-if="customerContacts.length === 0"
                class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-[18px] text-center">
                <Lucide icon="Inbox" class="h-6 w-6 text-slate-400" />
                <div class="text-body">Belum ada kontak yang ditambahkan.</div>
              </div>

              <div v-else class="divide-y divide-slate-200 rounded-lg border border-slate-200">
                <div v-for="c in customerContacts" :key="c.id" class="flex items-start justify-between gap-2 px-3 py-2">
                  <div class="min-w-0">
                    <div class="text-body-strong">
                      {{ c.full_name }}
                      <span v-if="c.position" class="text-caption text-slate-500">({{ c.position }})</span>
                    </div>
                    <div v-if="c.phone" class="text-caption">Telp {{ formatOfficePhone(c.phone) }}</div>
                    <div v-if="c.mobile" class="text-caption">Mobile {{ groupMobileDigits(c.mobile) }}</div>
                    <div v-if="c.email" class="break-all text-caption">{{ c.email }}</div>
                  </div>
                  <Button v-if="!readonly" size="sm" variant="soft-warning" title="Edit"
                    class="!h-8 !w-8 shrink-0 !p-0 !shadow-none" @click="openEditContact(c)">
                    <Lucide icon="Edit" class="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </CardSection>

            <CardSection title="Dokumen Lampiran" collapsible :default-open="readonly">
              <template v-if="!documentsLoading && !documentTypesLoading && requiredDocumentSummary.total > 0" #meta>
                <span class="flex items-center gap-2">
                  <Badge :variant="requiredDocumentSummary.done === requiredDocumentSummary.total ? 'soft-success' : 'soft-danger'"
                    class="!px-2 !py-0.5">
                    Wajib {{ requiredDocumentSummary.done }}/{{ requiredDocumentSummary.total }}
                  </Badge>
                  <span v-if="brokenDocumentCount > 0" class="text-caption text-rose-600">
                    · {{ brokenDocumentCount }} file rusak
                  </span>
                </span>
              </template>

              <div v-if="documentTypesLoading || documentsLoading"
                class="flex min-h-[80px] items-center justify-center gap-3 text-slate-500">
                <Lucide icon="Loader2" class="h-5 w-5 animate-spin" />
                <span class="text-body">Memuat dokumen...</span>
              </div>

              <div v-else-if="readonly && documentRows.length === 0 && freeFormDocumentRows.length === 0"
                class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center">
                <Lucide icon="Inbox" class="h-8 w-8 text-slate-400" />
                <div class="text-body">Belum ada dokumen.</div>
              </div>

              <div v-else class="[container-type:inline-size]">
                <div v-if="readonly"
                  class="mb-1 hidden grid-cols-[minmax(0,1fr)_11rem_minmax(0,1.1fr)_5.5rem] gap-x-3 px-3 text-overline [@container(min-width:560px)]:grid">
                  <span>Dokumen</span>
                  <span>Nomor</span>
                  <span>Berkas</span>
                  <span></span>
                </div>

                <div v-if="documentRows.length > 0" class="mb-4">
                  <div v-if="!readonly" class="mb-2 text-overline">Legalitas</div>
                  <div class="divide-y divide-slate-200 rounded-lg border border-slate-200">
                    <CustomerDocumentRow v-for="row in documentRows" :key="row.type.id"
                      v-model:number="rowState(row.type.id).documentNumber" :name="row.type.name"
                      :required="isRequiredDocumentType(row.type.code)" :status="fixedRowStatus(row)"
                      :file-name="rowState(row.type.id).file?.name ?? row.document?.file_name ?? ''"
                      :file-url="row.document?.url ?? null" :meta="row.document ? documentMeta(row.document) : ''"
                      :number-editable="!row.document || !!rowState(row.type.id).file"
                      :number-error="rowState(row.type.id).error" :number-placeholder="`Nomor ${row.type.name}`"
                      :readonly="readonly" :busy="bulkUploading"
                      @pick="openDocumentPicker(row.type.id)" @clear-staged="clearStagedDocument(row.type.id)" />
                  </div>
                </div>

                <div v-if="!readonly || freeFormDocumentRows.length > 0">
                  <div class="mb-2 flex items-baseline gap-2 text-overline">
                    Dokumen lain
                    <span class="text-caption normal-case tracking-normal">opsional</span>
                  </div>

                  <div v-if="freeFormDocumentRows.length > 0 || newFreeFormRows.length > 0"
                    class="divide-y divide-slate-200 rounded-lg border border-slate-200">
                    <CustomerDocumentRow v-for="doc in freeFormDocumentRows" :key="doc.id"
                      :name="doc.document_name ?? doc.document_type?.name ?? ''" :status="freeFormStatus(doc)"
                      :file-name="replacementOf(doc.id)?.file?.name ?? doc.file_name" :file-url="doc.url"
                      :meta="documentMeta(doc)" :show-number="false" :readonly="readonly" :busy="bulkUploading"
                      :removable="!readonly" :pickable="doc.file_exists === false || !!replacementOf(doc.id)?.file"
                      :error="replacementOf(doc.id)?.error ?? ''" @pick="openReplacePicker(doc.id)"
                      @clear-staged="clearReplacement(doc.id)" @remove="confirmDeleteDocument(doc)" />

                    <template v-if="!readonly">
                      <CustomerDocumentRow v-for="(row, idx) in newFreeFormRows" :key="`new-${idx}`"
                        v-model:name="row.label" :status="newFreeFormStatus(row)" :file-name="row.file?.name ?? ''"
                        :show-number="false" name-editable name-placeholder="Nama dokumen, mis. Akta Pendirian"
                        removable :busy="bulkUploading" :error="row.error" @pick="openFreeFormFilePicker(idx)"
                        @clear-staged="clearNewFreeFormFile(idx)" @remove="removeNewFreeFormRow(idx)" />
                    </template>
                  </div>

                  <button v-if="!readonly" type="button" :disabled="bulkUploading"
                    class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 py-2 text-body !text-primary hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="addFreeFormRow">
                    <Lucide icon="Plus" class="h-4 w-4" />
                    Tambah dokumen lain
                  </button>
                </div>

                <div v-if="!readonly"
                  class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3">
                  <span class="max-w-[330px] text-caption" :class="pendingDocumentCount > 0 ? '!text-amber-700' : 'text-slate-500'">
                    Dokumen disimpan terpisah dari tombol Simpan di dasar layar.
                  </span>
                  <Button size="sm" variant="primary" class="inline-flex items-center gap-1"
                    :disabled="pendingDocumentCount === 0 || bulkUploading" @click="submitAllDocuments">
                    <Lucide v-if="bulkUploading" icon="Loader2" class="h-4 w-4 animate-spin" />
                    <Lucide v-else icon="Upload" class="h-4 w-4" />
                    {{ bulkUploading ? 'Mengunggah dokumen' : pendingDocumentCount > 0 ? `Unggah ${pendingDocumentCount} dokumen` : 'Unggah dokumen' }}
                  </Button>
                </div>
              </div>
            </CardSection>

            <div v-if="isEditing"
              class="sticky bottom-0 z-10 flex items-center justify-between gap-2 rounded-lg border border-t border-slate-200 bg-white px-3 py-2.5 shadow-[0_-4px_8px_-4px_rgba(15,23,42,0.12)]">
              <span class="text-caption" :class="draft?.anyDirty.value ? '!text-amber-700' : 'text-slate-500'">
                {{ draft?.dirtySectionCount.value
                  ? `${draft.dirtySectionCount.value} section belum disimpan`
                  : 'Tidak ada perubahan' }}
              </span>
              <div class="flex shrink-0 items-center gap-2">
                <Button size="sm" variant="outline-secondary" :disabled="!draft?.anyDirty.value || draft?.saving.value"
                  @click="handleCancel">
                  Batal
                </Button>
                <Button size="sm" variant="primary" class="inline-flex items-center gap-1"
                  :disabled="!draft?.anyDirty.value || draft?.saving.value" @click="handleSave">
                  <Lucide v-if="draft?.saving.value" icon="Loader2" class="h-4 w-4 animate-spin" />
                  <Lucide v-else icon="Save" class="h-4 w-4" />
                  Simpan
                </Button>
              </div>
            </div>
          </div>
      </aside>
    </div>

    <Slideover size="xl" :open="mobilePreviewOpen" @close="mobilePreviewOpen = false">
      <Slideover.Panel>
        <a href="#" class="absolute top-0 right-auto left-0 -ml-12 mt-4" @click.prevent="mobilePreviewOpen = false">
          <Lucide icon="X" class="h-8 w-8 text-slate-400" />
        </a>

        <Slideover.Title class="p-5">
          <h2 class="text-section-title">Preview Dokumen</h2>
        </Slideover.Title>

        <Slideover.Description class="p-5">
          <DocumentPaper v-if="mobilePreviewOpen" :status="previewStatus" :loading="!customer">
            <CustomerDataDocument :model="documentModel" :highlight="focusedSection" />
          </DocumentPaper>
        </Slideover.Description>
      </Slideover.Panel>
    </Slideover>

    <input ref="documentFileInputRef" type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf,.zip,.rar"
      @change="handleDocumentFileSelected" />
    <input ref="freeFormFileInputRef" type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf,.zip,.rar"
      @change="handleFreeFormFileSelected" />

    <ConfirmDialog :open="cancelDialogOpen" variant="warning" icon="AlertTriangle"
      icon-class="bg-warning/10 text-warning" title="Batalkan semua perubahan?"
      description="Seluruh perubahan di Corporate Details, Addresses, dan Payment Term & Banking Detail yang belum disimpan akan dikembalikan."
      confirm-text="Batalkan perubahan" cancel-text="Kembali" @close="cancelDialogOpen = false"
      @confirm="confirmCancel" />

    <DeleteRecordDialog :open="deleteDocumentDialogOpen" title="Hapus Dokumen"
      :description="`Dokumen ${deleteDocumentTarget?.document_type?.name ?? deleteDocumentTarget?.document_name ?? ''} milik customer ini akan dihapus permanen.`"
      :loading="deleteDocumentLoading" @close="deleteDocumentDialogOpen = false" @confirm="performDeleteDocument" />

    <FormModal :open="contactFormOpen" :title="contactFormMode === 'create' ? 'Tambah Kontak' : 'Edit Kontak'"
      description="Data kontak/PIC customer." :loading="contactFormSaving" :error="contactFormError"
      :submit-text="contactFormMode === 'create' ? 'Tambah' : 'Simpan'"
      :submit-icon="contactFormMode === 'create' ? 'PlusCircle' : 'Save'" @close="closeContactForm"
      @submit="submitContactForm">
      <div class="space-y-3">
        <div v-if="contactFormMode === 'edit' && !readonly" class="flex justify-end">
          <Button size="sm" variant="soft-danger" class="inline-flex items-center gap-2"
            @click="editingContactRecord && confirmDeleteContact(editingContactRecord)">
            <Lucide icon="Trash2" class="w-4 h-4" />
            Hapus Kontak
          </Button>
        </div>
        <div>
          <FormLabel>Nama Lengkap *</FormLabel>
          <FormInput v-model="contactForm.full_name" placeholder="Nama lengkap" />
        </div>
        <div>
          <FormLabel>Posisi/Jabatan</FormLabel>
          <FormInput v-model="contactForm.position" placeholder="Contoh: Finance Manager" />
        </div>
        <div class="gap-3 grid grid-cols-2">
          <div>
            <FormLabel>Telepon</FormLabel>
            <FormInput :value="contactForm.phone" inputmode="tel" placeholder="cth. (021) 5551234"
              @input="onContactPhoneInput" />
          </div>
          <div>
            <FormLabel>Mobile</FormLabel>
            <FormInput :value="contactForm.mobile" inputmode="numeric" placeholder="cth. 0812 3456 7890"
              @input="onContactMobileInput" />
          </div>
        </div>
        <div>
          <FormLabel>Email</FormLabel>
          <FormInput v-model="contactForm.email" type="email" placeholder="nama@email.com" />
        </div>
      </div>

      <DeleteRecordDialog :open="deleteContactDialogOpen" title="Hapus Kontak"
        :description="`Kontak ${deleteContactTarget?.full_name ?? ''} akan dihapus permanen.`"
        :loading="deleteContactLoading" @close="deleteContactDialogOpen = false" @confirm="performDeleteContact" />
    </FormModal>

    <ConfirmDialog :open="linkResultOpen" :title="linkResultTitle" :description="linkResultDescription"
      confirm-text="Salin Link" cancel-text="Tutup" icon="Link" icon-class="bg-primary/10 text-primary"
      variant="primary" @close="closeLinkResult" @confirm="copyLinkResult">
      <div class="mb-1 text-caption">Token</div>
      <div class="bg-slate-50 p-3 rounded-lg font-mono text-slate-700 text-sm break-all">
        {{ linkResult.token }}
      </div>
      <div class="mt-3 mb-1 text-caption">Link Onboarding</div>
      <div class="bg-slate-50 p-3 rounded-lg font-mono text-slate-700 text-sm break-all">
        {{ linkResult.link }}
      </div>
      <div class="mt-2 text-caption text-slate-500">Berlaku sampai {{ formatExpiresAt(linkResult.expiresAt) }}</div>
    </ConfirmDialog>
  </div>
</template>


<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import { FormInput, FormLabel } from '@/components/Base/Form'
import { Slideover } from '@/components/Base/Headless'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import FormModal from '@/components/SystemDesign/Form/FormModal.vue'
import DeleteRecordDialog from '@/components/SystemDesign/Dialog/DeleteRecordDialog.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import type { useCustomerDataDraft } from '@/composables/useCustomerDataDraft'
import { useAuthStore } from '@/stores/auth'
import { copyToClipboard } from '@/utils/clipboard'
import { buildCustomerDocumentModel, buildDraftFromCustomer } from '@/utils/customer-document'
import { createResourceApi } from '@/utils/resourceApi'
import type { ApiResponse, CustomerDataSection, CustomerDocumentHighlightTarget, CustomerDocumentRowStatus, CustomerOnboardingLink } from '@/types'

import AddressSection from './AddressSection.vue'
import CorporateDetailSection from './CorporateDetailSection.vue'
import CustomerDataDocument from './CustomerDataDocument.vue'
import CustomerDocumentRow from './CustomerDocumentRow.vue'
import DocumentPaper from './DocumentPaper.vue'
import PaymentSection from './PaymentSection.vue'
import type { CustomerDocumentType, CustomerDocumentRecord, DocumentRowState, NewFreeFormRow, CustomerContactRecord } from '../types'

const props = withDefaults(defineProps<{
  idCustomer: number
  customer: any
  showOnboardingLink?: boolean
  readonly?: boolean
  draft?: ReturnType<typeof useCustomerDataDraft> | null
}>(), {
  showOnboardingLink: true,
  readonly: false,
  draft: null,
})

const emit = defineEmits<{
  (e: 'saved', customer: any): void
  (e: 'conflict'): void
}>()

const { success, error: notifyError } = useNotification()
const auth = useAuthStore()
const desktopQuery = window.matchMedia('(min-width: 1024px)')
const documentTypesApi = createResourceApi('/customer-document-types')
const customerDocumentsApi = createResourceApi(`/customers/${props.idCustomer}/documents`)

const REQUIRED_DOCUMENT_CODES = ['nib', 'npwp']

interface DocumentUploadResult {
  outcome: 'success' | 'partial' | 'failed'
  message?: string
}

const generatingLink = ref(false)
const linkResultOpen = ref(false)
const linkResult = reactive({ token: '', link: '', expiresAt: '', alreadyExists: false })
const activeToken = ref(props.customer?.onboarding_token ?? '')
const activeTokenExpiresAt = ref(props.customer?.token_expired_at ?? '')

const openSections = reactive<Record<CustomerDataSection, boolean>>({ corporate: true, address: false, payment: false })
const focusedSection = ref<CustomerDocumentHighlightTarget | null>(null)
const mobilePreviewOpen = ref(false)
const cancelDialogOpen = ref(false)

const documentTypesLoading = ref(true)
const documentsLoading = ref(true)
const documentTypes = ref<CustomerDocumentType[]>([])
const customerDocuments = ref<CustomerDocumentRecord[]>([])
const documentRowState = reactive<Record<number, DocumentRowState>>({})
const deleteDocumentDialogOpen = ref(false)
const deleteDocumentTarget = ref<CustomerDocumentRecord | null>(null)
const deleteDocumentLoading = ref(false)
const documentFileInputRef = ref<HTMLInputElement | null>(null)
const activeDocumentTypeId = ref<number | null>(null)
const freeFormReplacements = reactive<Record<number, DocumentRowState | undefined>>({})
const activeReplaceDocumentId = ref<number | null>(null)
const newFreeFormRows = ref<NewFreeFormRow[]>([])
const freeFormFileInputRef = ref<HTMLInputElement | null>(null)
const activeNewFreeFormIndex = ref<number | null>(null)
const bulkUploading = ref(false)

const isEditing = computed(() => !!props.draft && !props.readonly)
const sectionErrors = computed(() => props.draft?.errors.value ?? {})
const corporateDraft = computed(() => (isEditing.value ? props.draft?.draft.corporate ?? null : null))
const addressDraft = computed(() => (isEditing.value ? props.draft?.draft.address ?? null : null))
const paymentDraft = computed(() => (isEditing.value ? props.draft?.draft.payment ?? null : null))
const previewStatus = computed<'saved' | 'draft'>(() =>
  isEditing.value && props.draft?.anyDirty.value ? 'draft' : 'saved',
)
const documentModel = computed(() =>
  buildCustomerDocumentModel({
    draft: isEditing.value && props.draft ? props.draft.draft : buildDraftFromCustomer(props.customer),
    calculateMethod: props.customer?.payment?.calculate_method ?? null,
    otherAddresses: props.customer?.addresses ?? [],
    contacts: customerContacts.value,
    marketingName: props.customer?.user?.name ?? null,
    hasPayment: isEditing.value || !!props.customer?.payment,
  }),
)

const canGenerateLink = computed(() =>
  auth.can('customer.manage') &&
  (auth.can('customer.viewAny') || Number(props.customer?.id_user) === Number(auth.user?.id))
)
const hasActiveToken = computed(() => {
  if (!activeToken.value) return false
  if (!activeTokenExpiresAt.value) return true
  return new Date(activeTokenExpiresAt.value) > new Date()
})
const activeLink = computed(() =>
  activeToken.value ? `${window.location.origin}/customer-onboarding/${activeToken.value}` : ''
)
const linkResultTitle = computed(() => (linkResult.alreadyExists ? 'Token Sudah Ada' : 'Token Dibuat'))
const linkResultDescription = computed(() =>
  linkResult.alreadyExists
    ? 'Link onboarding untuk customer ini masih aktif dan belum kedaluwarsa.'
    : 'Link onboarding baru berhasil dibuat untuk customer ini.'
)
const activeDocumentTypes = computed(() =>
  documentTypes.value.filter(t => t.is_active && t.category === 'onboarding'),
)
const documentRows = computed(() =>
  activeDocumentTypes.value.map(type => ({
    type,
    document: customerDocuments.value.find(d => d.id_document_type === type.id) ?? null,
  })),
)
const freeFormDocumentRows = computed(() =>
  customerDocuments.value.filter(d => d.id_document_type === null),
)
const requiredDocumentSummary = computed(() => {
  const required = documentRows.value.filter(row => isRequiredDocumentType(row.type.code))
  const done = required.filter(row =>
    !!row.document && row.document.file_exists !== false && !!row.document.document_number?.trim(),
  )
  return { done: done.length, total: required.length }
})
const brokenDocumentCount = computed(() =>
  customerDocuments.value.filter(d => d.file_exists === false).length,
)
const pendingDocumentCount = computed(() =>
  documentRows.value.filter(row => !!documentRowState[row.type.id]?.file).length
  + newFreeFormRows.value.filter(row => row.label.trim() || row.file).length
  + customerDocuments.value.filter(doc => !!freeFormReplacements[doc.id]?.file).length,
)

watch(
  () => props.draft?.sectionsWithErrors.value,
  (sections) => {
    sections?.forEach((section) => {
      openSections[section] = true
    })
  },
)

onMounted(() => desktopQuery.addEventListener('change', closePreviewOnDesktop))
onMounted(fetchDocumentTypes)
onMounted(fetchCustomerDocuments)
onMounted(fetchCustomerContacts)
onUnmounted(() => desktopQuery.removeEventListener('change', closePreviewOnDesktop))

function sectionOpen(section: CustomerDataSection): boolean {
  return !isEditing.value || openSections[section]
}

function isDirty(section: CustomerDataSection): boolean {
  return isEditing.value && !!props.draft?.dirty[section].value
}

function errorCountOf(section: CustomerDataSection): number {
  return props.draft?.sectionErrorCount(section) ?? 0
}

async function handleSave() {
  if (!props.draft) return

  const result = await props.draft.save()
  if (result.ok) emit('saved', result.customer)
  else if (result.status === 409) emit('conflict')
}

function handleCancel() {
  if (props.draft?.anyDirty.value) cancelDialogOpen.value = true
}

function confirmCancel() {
  props.draft?.reset()
  cancelDialogOpen.value = false
}

function formatExpiresAt(value: string) {
  if (!value) return '-'
  try {
    return new Date(value).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
  } catch {
    return value
  }
}

async function generateLink() {
  if (props.readonly || generatingLink.value) return

  generatingLink.value = true
  try {
    const { data } = await axios.post<ApiResponse<CustomerOnboardingLink>>(`/api/customers/${props.idCustomer}/onboarding-link`)
    const result = data.data
    linkResult.token = result?.token ?? '-'
    linkResult.link = result?.link ?? ''
    linkResult.expiresAt = result?.expires_at ?? ''
    linkResult.alreadyExists = !!result?.already_exists
    linkResultOpen.value = true
    activeToken.value = result?.token ?? ''
    activeTokenExpiresAt.value = result?.expires_at ?? ''
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal membuat link onboarding.')
  } finally {
    generatingLink.value = false
  }
}

function visitLink() {
  if (!activeLink.value) return
  window.open(activeLink.value, '_blank')
}

async function copyActiveLink() {
  const copied = await copyToClipboard(activeLink.value)
  if (copied) {
    success('Link disalin', 'Link onboarding berhasil disalin ke clipboard.')
  } else {
    notifyError('Gagal menyalin', 'Link tidak berhasil disalin otomatis. Silakan salin manual.')
  }
}

async function copyLinkResult() {
  const copied = await copyToClipboard(linkResult.link)
  if (copied) {
    linkResultOpen.value = false
    success('Link disalin', 'Link onboarding berhasil disalin ke clipboard.')
  } else {
    notifyError('Gagal menyalin', 'Link tidak berhasil disalin otomatis. Silakan salin manual dari kotak di atas.')
  }
}

function closeLinkResult() {
  linkResultOpen.value = false
}

function isRequiredDocumentType(code: string): boolean {
  return REQUIRED_DOCUMENT_CODES.includes(code)
}

function fixedRowStatus(row: { type: CustomerDocumentType; document: CustomerDocumentRecord | null }): CustomerDocumentRowStatus {
  const state = rowState(row.type.id)
  if (state.uploading) return 'uploading'
  if (state.file) return 'staged'
  if (!row.document) return 'empty'
  return row.document.file_exists === false ? 'broken' : 'stored'
}

function freeFormStatus(doc: CustomerDocumentRecord): CustomerDocumentRowStatus {
  const replacement = freeFormReplacements[doc.id]
  if (replacement?.uploading) return 'uploading'
  if (replacement?.file) return 'staged'
  return doc.file_exists === false ? 'broken' : 'stored'
}

function newFreeFormStatus(row: NewFreeFormRow): CustomerDocumentRowStatus {
  if (!row.file) return 'empty'
  return bulkUploading.value ? 'uploading' : 'staged'
}

function replacementOf(docId: number): DocumentRowState | undefined {
  return freeFormReplacements[docId]
}

function documentMeta(doc: CustomerDocumentRecord): string {
  const parts: string[] = []
  if (doc.uploaded_at) {
    const date = new Date(doc.uploaded_at)
    if (!Number.isNaN(date.getTime())) {
      parts.push(date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }))
    }
  }
  if (doc.uploaded_by?.name) parts.push(doc.uploaded_by.name)
  return parts.join(', ')
}

async function fetchDocumentTypes() {
  documentTypesLoading.value = true
  try {
    const { data } = await documentTypesApi.getAll({ as_list: true })
    documentTypes.value = Array.isArray(data) ? data : []
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal memuat jenis dokumen customer.')
  } finally {
    documentTypesLoading.value = false
  }
}

async function fetchCustomerDocuments() {
  documentsLoading.value = true
  try {
    const { data } = await customerDocumentsApi.getAll()
    customerDocuments.value = Array.isArray(data) ? data : []
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal memuat dokumen customer.')
  } finally {
    documentsLoading.value = false
  }
}

function rowState(typeId: number): DocumentRowState {
  if (!documentRowState[typeId]) {
    const existingNumber = documentRows.value.find(r => r.type.id === typeId)?.document?.document_number ?? ''
    documentRowState[typeId] = { file: null, documentNumber: existingNumber, uploading: false, error: '' }
  }
  return documentRowState[typeId]
}

function openDocumentPicker(typeId: number) {
  if (props.readonly || bulkUploading.value) return
  activeDocumentTypeId.value = typeId
  documentFileInputRef.value?.click()
}

function handleDocumentFileSelected(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  const typeId = activeDocumentTypeId.value

  if (!props.readonly && !bulkUploading.value && file && typeId) {
    const state = rowState(typeId)
    state.file = file
    state.error = ''
  }

  input.value = ''
  activeDocumentTypeId.value = null
}

function clearStagedDocument(typeId: number) {
  if (props.readonly || bulkUploading.value) return
  const state = rowState(typeId)
  state.file = null
  state.error = ''
  state.documentNumber = documentRows.value.find(r => r.type.id === typeId)?.document?.document_number ?? ''
}

function clearNewFreeFormFile(idx: number) {
  if (props.readonly || bulkUploading.value) return
  newFreeFormRows.value[idx].file = null
  newFreeFormRows.value[idx].error = ''
}

function openReplacePicker(docId: number) {
  if (props.readonly || bulkUploading.value) return
  activeReplaceDocumentId.value = docId
  activeNewFreeFormIndex.value = null
  freeFormFileInputRef.value?.click()
}

function clearReplacement(docId: number) {
  if (props.readonly || bulkUploading.value) return
  freeFormReplacements[docId] = undefined
}

function addFreeFormRow() {
  if (props.readonly || bulkUploading.value) return
  newFreeFormRows.value.push({ label: '', file: null, error: '' })
}

function removeNewFreeFormRow(idx: number) {
  if (props.readonly || bulkUploading.value) return
  newFreeFormRows.value.splice(idx, 1)
}

function openFreeFormFilePicker(idx: number) {
  if (props.readonly || bulkUploading.value) return
  activeReplaceDocumentId.value = null
  activeNewFreeFormIndex.value = idx
  freeFormFileInputRef.value?.click()
}

function handleFreeFormFileSelected(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  const idx = activeNewFreeFormIndex.value
  const replaceId = activeReplaceDocumentId.value

  if (!props.readonly && !bulkUploading.value && file && idx !== null) {
    newFreeFormRows.value[idx].file = file
    newFreeFormRows.value[idx].error = ''
  } else if (!props.readonly && !bulkUploading.value && file && replaceId !== null) {
    freeFormReplacements[replaceId] = { file, documentNumber: '', uploading: false, error: '' }
  }

  input.value = ''
  activeNewFreeFormIndex.value = null
  activeReplaceDocumentId.value = null
}

async function uploadDocumentType(row: { type: CustomerDocumentType; document: CustomerDocumentRecord | null }): Promise<DocumentUploadResult> {
  const state = rowState(row.type.id)
  if (!state.file) return { outcome: 'success' }

  if (isRequiredDocumentType(row.type.code) && !state.documentNumber.trim()) {
    state.error = 'Nomor dokumen wajib diisi untuk jenis dokumen ini.'
    return { outcome: 'failed' }
  }

  state.uploading = true
  state.error = ''
  try {
    const formData = new FormData()
    formData.append('id_document_type', String(row.type.id))
    formData.append('file', state.file)
    if (state.documentNumber.trim()) formData.append('document_number', state.documentNumber.trim())

    await customerDocumentsApi.store(formData)
  } catch (e: any) {
    if (e.response?.status === 422) {
      const errors = e.response?.data?.errors || {}
      state.error = Object.values(errors)[0]?.[0] as string || 'Periksa kembali input Anda.'
    } else {
      state.error = e.response?.data?.message ?? 'Gagal mengunggah dokumen.'
    }
    state.uploading = false
    return { outcome: 'failed' }
  }

  try {
    if (row.document) await customerDocumentsApi.destroy(row.document.id)
    return { outcome: 'success' }
  } catch (e: any) {
    return { outcome: 'partial', message: e.response?.data?.message ?? 'Gagal menghapus berkas lama.' }
  } finally {
    state.uploading = false
  }
}

async function uploadFreeFormRow(row: NewFreeFormRow): Promise<boolean> {
  if (!row.label.trim() && !row.file) return true

  if (!row.file) {
    row.error = 'Pilih berkas terlebih dahulu'
    return false
  }

  if (!row.label.trim()) {
    row.error = 'Isi nama dokumen terlebih dahulu'
    return false
  }

  row.error = ''
  try {
    const formData = new FormData()
    formData.append('document_name', row.label.trim())
    formData.append('file', row.file)

    await customerDocumentsApi.store(formData)
    return true
  } catch (e: any) {
    if (e.response?.status === 422) {
      const errors = e.response?.data?.errors || {}
      row.error = Object.values(errors)[0]?.[0] as string || 'Periksa kembali input.'
    } else {
      row.error = e.response?.data?.message ?? 'Gagal mengunggah dokumen.'
    }
    return false
  }
}

async function replaceFreeFormDocument(doc: CustomerDocumentRecord): Promise<DocumentUploadResult> {
  const state = freeFormReplacements[doc.id]
  if (!state?.file) return { outcome: 'success' }

  state.uploading = true
  state.error = ''
  try {
    const formData = new FormData()
    formData.append('document_name', doc.document_name ?? '')
    formData.append('file', state.file)

    await customerDocumentsApi.store(formData)
  } catch (e: any) {
    if (e.response?.status === 422) {
      const errors: Record<string, string[]> = e.response?.data?.errors || {}
      state.error = Object.values(errors)[0]?.[0] || 'Periksa kembali input.'
    } else {
      state.error = e.response?.data?.message ?? 'Gagal mengunggah dokumen.'
    }
    state.uploading = false
    return { outcome: 'failed' }
  }

  try {
    await customerDocumentsApi.destroy(doc.id)
    return { outcome: 'success' }
  } catch (e: any) {
    return { outcome: 'partial', message: e.response?.data?.message ?? 'Gagal menghapus berkas lama.' }
  } finally {
    state.uploading = false
  }
}

async function submitAllDocuments() {
  if (props.readonly) return

  const dirtyFixedRows = documentRows.value.filter(row => !!rowState(row.type.id).file)
  const dirtyFreeFormRows = newFreeFormRows.value.filter(row => row.label.trim() || row.file)
  const dirtyReplaceDocs = customerDocuments.value.filter(doc => !!freeFormReplacements[doc.id]?.file)
  if ((dirtyFixedRows.length === 0 && dirtyFreeFormRows.length === 0 && dirtyReplaceDocs.length === 0) || bulkUploading.value) return

  const fixedFiles = dirtyFixedRows.map(row => rowState(row.type.id).file)
  const freeFormFiles = new Map(dirtyFreeFormRows.map(row => [row, row.file]))
  const replaceFiles = dirtyReplaceDocs.map(doc => freeFormReplacements[doc.id]?.file)

  bulkUploading.value = true
  try {
    const [fixedResults, freeFormResults, replaceResults] = await Promise.all([
      Promise.allSettled(dirtyFixedRows.map(row => uploadDocumentType(row))),
      Promise.allSettled(dirtyFreeFormRows.map(row => uploadFreeFormRow(row))),
      Promise.allSettled(dirtyReplaceDocs.map(doc => replaceFreeFormDocument(doc))),
    ])

    const outcomeOf = (result: PromiseSettledResult<DocumentUploadResult>) =>
      result.status === 'fulfilled' ? result.value : null
    const fixedOutcomes = fixedResults.map(outcomeOf)
    const replaceOutcomes = replaceResults.map(outcomeOf)
    const freeFormSucceeded = dirtyFreeFormRows.filter((_, i) => {
      const result = freeFormResults[i]
      return result.status === 'fulfilled' && result.value
    })

    const fixedStored = dirtyFixedRows.filter((_, i) => !!fixedOutcomes[i] && fixedOutcomes[i]?.outcome !== 'failed')
    const replaceStored = dirtyReplaceDocs.filter((_, i) => !!replaceOutcomes[i] && replaceOutcomes[i]?.outcome !== 'failed')
    const partialMessages = [...fixedOutcomes, ...replaceOutcomes]
      .filter(result => result?.outcome === 'partial')
      .map(result => result?.message ?? 'Gagal menghapus berkas lama.')
    const fullSucceeded = [...fixedOutcomes, ...replaceOutcomes].filter(result => result?.outcome === 'success').length + freeFormSucceeded.length
    const totalStored = fixedStored.length + replaceStored.length + freeFormSucceeded.length
    const totalFailed = (dirtyFixedRows.length + dirtyFreeFormRows.length + dirtyReplaceDocs.length) - totalStored

    await fetchCustomerDocuments()

    dirtyReplaceDocs.forEach((doc, i) => {
      if (replaceOutcomes[i]?.outcome !== 'failed' && replaceOutcomes[i] && freeFormReplacements[doc.id]?.file === replaceFiles[i]) {
        freeFormReplacements[doc.id] = undefined
      }
    })

    dirtyFixedRows.forEach((row, i) => {
      const state = rowState(row.type.id)
      if (fixedOutcomes[i] && fixedOutcomes[i]?.outcome !== 'failed' && state.file === fixedFiles[i]) {
        state.file = null
        state.documentNumber = documentRows.value.find(r => r.type.id === row.type.id)?.document?.document_number ?? state.documentNumber
      }
    })

    newFreeFormRows.value = newFreeFormRows.value.filter(row =>
      !(freeFormSucceeded.includes(row) && row.file === freeFormFiles.get(row)),
    )

    if (partialMessages.length > 0) {
      notifyError('Sebagian Gagal', `Berkas baru tersimpan, berkas lama gagal dihapus: ${partialMessages.join('; ')}`)
    }

    if (totalFailed === 0 && partialMessages.length === 0) {
      success('Berhasil', `${fullSucceeded} dokumen berhasil disimpan.`)
    } else if (totalFailed > 0 && totalStored === 0) {
      notifyError('Gagal', `${totalFailed} dokumen gagal disimpan. Periksa pesan error di tiap baris.`)
    } else if (totalFailed > 0) {
      notifyError('Sebagian Gagal', `${totalStored} dokumen tersimpan, ${totalFailed} gagal. Periksa pesan error di baris yang gagal.`)
    }
  } finally {
    bulkUploading.value = false
  }
}

function confirmDeleteDocument(document: CustomerDocumentRecord) {
  if (props.readonly || bulkUploading.value) return
  deleteDocumentTarget.value = document
  deleteDocumentDialogOpen.value = true
}

async function performDeleteDocument() {
  const target = deleteDocumentTarget.value
  if (props.readonly || !target) return

  deleteDocumentLoading.value = true
  try {
    await customerDocumentsApi.destroy(target.id)
    customerDocuments.value = customerDocuments.value.filter(d => d.id !== target.id)
    success('Berhasil', 'Dokumen berhasil dihapus.')
    deleteDocumentDialogOpen.value = false
    deleteDocumentTarget.value = null
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal menghapus dokumen.')
  } finally {
    deleteDocumentLoading.value = false
  }
}

const customerContactsApi = createResourceApi(`/customers/${props.idCustomer}/contacts`)

const contactsLoading = ref(true)
const customerContacts = ref<CustomerContactRecord[]>([])

const contactFormOpen = ref(false)
const contactFormMode = ref<'create' | 'edit'>('create')
const contactFormSaving = ref(false)
const contactFormError = ref<string | null>(null)
const contactFormErrors = ref<Record<string, string[]>>({})
const editingContactRecord = ref<CustomerContactRecord | null>(null)
const contactForm = reactive({
  id: null as number | null,
  full_name: '',
  position: '',
  phone: '',
  mobile: '',
  email: '',
})

const deleteContactDialogOpen = ref(false)
const deleteContactTarget = ref<CustomerContactRecord | null>(null)
const deleteContactLoading = ref(false)

async function fetchCustomerContacts() {
  contactsLoading.value = true
  try {
    const { data } = await customerContactsApi.getAll()
    customerContacts.value = Array.isArray(data) ? data : []
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal memuat kontak customer.')
  } finally {
    contactsLoading.value = false
  }
}

function formatOfficePhone(raw: string | null | undefined): string {
  const digits = (raw ?? '').replace(/\D/g, '').slice(0, 12)
  return digits.length <= 3 ? digits : `(${digits.slice(0, 3)}) ${digits.slice(3)}`
}

function groupMobileDigits(raw: string | null | undefined): string {
  return (raw ?? '').replace(/\D/g, '').slice(0, 14).replace(/(\d{4})(?=\d)/g, '$1 ')
}

function stripPhoneDigits(raw: string | null | undefined): string {
  return (raw ?? '').replace(/\D/g, '')
}

function applyFormattedInput(event: Event, formatFn: (raw: string) => string, assign: (value: string) => void) {
  const target = event.target as HTMLInputElement
  const caret = target.selectionStart ?? target.value.length
  const digitsBeforeCaret = target.value.slice(0, caret).replace(/\D/g, '').length

  const formatted = formatFn(target.value)
  assign(formatted)
  target.value = formatted

  let pos = 0
  let seen = 0
  while (pos < formatted.length && seen < digitsBeforeCaret) {
    if (/\d/.test(formatted[pos])) seen++
    pos++
  }
  target.setSelectionRange(pos, pos)
}

function onContactPhoneInput(event: Event) {
  applyFormattedInput(event, formatOfficePhone, (value) => { contactForm.phone = value })
}

function onContactMobileInput(event: Event) {
  applyFormattedInput(event, groupMobileDigits, (value) => { contactForm.mobile = value })
}

function resetContactForm() {
  contactFormError.value = null
  contactFormErrors.value = {}
  Object.assign(contactForm, {
    id: null,
    full_name: '',
    position: '',
    phone: '',
    mobile: '',
    email: '',
  })
}

function openCreateContact() {
  if (props.readonly) return
  contactFormMode.value = 'create'
  editingContactRecord.value = null
  resetContactForm()
  contactFormOpen.value = true
}

function openEditContact(contact: CustomerContactRecord) {
  if (props.readonly) return
  contactFormMode.value = 'edit'
  editingContactRecord.value = contact
  resetContactForm()
  Object.assign(contactForm, {
    id: contact.id,
    full_name: contact.full_name,
    position: contact.position ?? '',
    phone: formatOfficePhone(contact.phone),
    mobile: groupMobileDigits(contact.mobile),
    email: contact.email ?? '',
  })
  contactFormOpen.value = true
}

function closeContactForm() {
  contactFormOpen.value = false
}

async function submitContactForm() {
  if (props.readonly) return

  contactFormError.value = null
  contactFormErrors.value = {}

  if (!contactForm.full_name.trim()) {
    contactFormError.value = 'Nama wajib diisi.'
    return
  }

  if (!contactForm.phone.trim() && !contactForm.mobile.trim() && !contactForm.email.trim()) {
    contactFormError.value = 'Minimal salah satu dari Telepon, Mobile, atau Email wajib diisi.'
    return
  }

  const payload = {
    full_name: contactForm.full_name.trim(),
    position: contactForm.position.trim() || null,
    phone: stripPhoneDigits(contactForm.phone) || null,
    mobile: stripPhoneDigits(contactForm.mobile) || null,
    email: contactForm.email.trim() || null,
  }

  contactFormSaving.value = true
  try {
    if (contactFormMode.value === 'edit' && contactForm.id) {
      const { data } = await customerContactsApi.update(contactForm.id, payload)
      const index = customerContacts.value.findIndex(c => c.id === data.id)
      if (index !== -1) customerContacts.value[index] = data
      success('Berhasil', 'Kontak berhasil diperbarui.')
    } else {
      const { data } = await customerContactsApi.store(payload)
      customerContacts.value.push(data)
      success('Berhasil', 'Kontak berhasil ditambahkan.')
    }
    contactFormOpen.value = false
  } catch (e: any) {
    if (e.response?.status === 422) {
      contactFormErrors.value = e.response?.data?.errors || {}
      contactFormError.value = Object.values(contactFormErrors.value)[0]?.[0] as string || 'Periksa kembali input Anda.'
    } else {
      contactFormError.value = e.response?.data?.message ?? 'Gagal menyimpan kontak.'
    }
  } finally {
    contactFormSaving.value = false
  }
}

function confirmDeleteContact(contact: CustomerContactRecord) {
  if (props.readonly) return
  deleteContactTarget.value = contact
  deleteContactDialogOpen.value = true
}

async function performDeleteContact() {
  const target = deleteContactTarget.value
  if (props.readonly || !target) return

  deleteContactLoading.value = true
  try {
    await customerContactsApi.destroy(target.id)
    customerContacts.value = customerContacts.value.filter(c => c.id !== target.id)
    success('Berhasil', 'Kontak berhasil dihapus.')
    deleteContactDialogOpen.value = false
    deleteContactTarget.value = null
    contactFormOpen.value = false
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal menghapus kontak.')
  } finally {
    deleteContactLoading.value = false
  }
}

function closePreviewOnDesktop(event: MediaQueryListEvent) {
  if (event.matches) mobilePreviewOpen.value = false
}
</script>
