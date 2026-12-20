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
          <Button
            variant="outline-secondary"
            class="flex max-md:min-h-11 w-full items-center justify-center gap-2 lg:!hidden"
            @click="mobilePreviewOpen = true"
          >
            <Lucide icon="Eye" class="h-4 w-4" />
            Lihat pratinjau
          </Button>

          <OnboardingLinkCard
            v-if="showOnboardingLink && !readonly"
            :id-customer="idCustomer"
            :customer="customer"
            :readonly="readonly"
          />

          <CorporateDetailSection
            :draft="corporateDraft"
            :customer="customer"
            :id-customer="idCustomer"
            :readonly="!isEditing"
            :open="sectionOpen('corporate')"
            :dirty="isDirty('corporate')"
            :errors="sectionErrors"
            :error-count="errorCountOf('corporate')"
            @update:open="openSections.corporate = $event"
            @reset="draft?.reset('corporate')"
            @focus-section="focusedSection = 'corporate'"
            @blur-section="focusedSection = null"
          />

          <AddressSection
            :draft="addressDraft"
            :customer="customer"
            :readonly="!isEditing"
            :open="sectionOpen('address')"
            :dirty="isDirty('address')"
            :errors="sectionErrors"
            :error-count="errorCountOf('address')"
            :revision="draft?.revision.value ?? 0"
            @update:open="openSections.address = $event"
            @reset="draft?.reset('address')"
            @focus-section="focusedSection = 'addresses'"
            @blur-section="focusedSection = null"
          />

          <PaymentSection
            :draft="paymentDraft"
            :customer="customer"
            :readonly="!isEditing"
            :open="sectionOpen('payment')"
            :dirty="isDirty('payment')"
            :errors="sectionErrors"
            :error-count="errorCountOf('payment')"
            @update:open="openSections.payment = $event"
            @reset="draft?.reset('payment')"
            @focus-section="focusedSection = 'payment'"
            @blur-section="focusedSection = null"
          />

          <CustomerContactsSection
            :contacts="contacts.customerContacts.value"
            :loading="contacts.contactsLoading.value"
            :readonly="readonly"
            @create="contacts.openCreateContact"
            @edit="contacts.openEditContact"
          />

          <CustomerDocumentsSection
            :readonly="readonly"
            :document-types-loading="documents.documentTypesLoading.value"
            :documents-loading="documents.documentsLoading.value"
            :document-rows="documents.documentRows.value"
            :free-form-document-rows="documents.freeFormDocumentRows.value"
            :new-free-form-rows="documents.newFreeFormRows.value"
            :required-document-summary="documents.requiredDocumentSummary.value"
            :broken-document-count="documents.brokenDocumentCount.value"
            :bulk-uploading="documents.bulkUploading.value"
            :delete-dialog-open="documents.deleteDocumentDialogOpen.value"
            :delete-target="documents.deleteDocumentTarget.value"
            :delete-loading="documents.deleteDocumentLoading.value"
            :is-required-document-type="documents.isRequiredDocumentType"
            :row-state="documents.rowState"
            :fixed-row-status="documents.fixedRowStatus"
            :free-form-status="documents.freeFormStatus"
            :new-free-form-status="documents.newFreeFormStatus"
            :replacement-of="documents.replacementOf"
            :document-meta="documents.documentMeta"
            :begin-pick-document-type="documents.beginPickDocumentType"
            :begin-replace-document="documents.beginReplaceDocument"
            :begin-pick-free-form-file="documents.beginPickFreeFormFile"
            @stage-document-file="documents.stageDocumentFile"
            @clear-active-document-type="documents.clearActiveDocumentType"
            @clear-staged="documents.clearStagedDocument"
            @stage-free-form-file="documents.stageFreeFormFile"
            @clear-active-free-form-picker="documents.clearActiveFreeFormPicker"
            @clear-replacement="documents.clearReplacement"
            @confirm-delete="documents.confirmDeleteDocument"
            @add-free-form="documents.addFreeFormRow"
            @clear-free-form="documents.clearNewFreeFormFile"
            @remove-free-form="documents.removeNewFreeFormRow"
            @close-delete="documents.deleteDocumentDialogOpen.value = false"
            @perform-delete="documents.performDeleteDocument"
          />

          <CustomerDataSaveBar
            v-if="isEditing && hasPendingChanges"
            :dirty-section-count="draft?.dirtySectionCount.value ?? 0"
            :pending-document-count="documents.pendingDocumentCount.value"
            :saving="isSavingAll"
            :save-phase="savePhase"
            @cancel="handleCancel"
            @save="handleSave"
          />
        </div>
      </aside>
    </div>

    <Slideover size="xl" :open="mobilePreviewOpen" @close="mobilePreviewOpen = false">
      <Slideover.Panel>
        <Slideover.Title class="items-center justify-between gap-3 p-5">
          <h2 class="text-section-title">Pratinjau Dokumen</h2>
          <button
            type="button"
            aria-label="Tutup"
            class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-ink-tertiary hover:bg-muted hover:text-ink-secondary md:h-9 md:w-9"
            @click="mobilePreviewOpen = false"
          >
            <Lucide icon="X" class="h-5 w-5" />
          </button>
        </Slideover.Title>

        <Slideover.Description class="p-5">
          <DocumentPaper v-if="mobilePreviewOpen" :status="previewStatus" :loading="!customer">
            <CustomerDataDocument :model="documentModel" :highlight="focusedSection" />
          </DocumentPaper>
        </Slideover.Description>
      </Slideover.Panel>
    </Slideover>

    <ConfirmDialog
      :open="cancelDialogOpen"
      variant="warning"
      icon="AlertTriangle"
      icon-class="bg-warning-subtle text-warning-text"
      title="Batalkan semua perubahan?"
      description="Seluruh perubahan pada Detail Perusahaan, Alamat, Pembayaran & Bank, serta dokumen tertunda yang belum disimpan akan dikembalikan."
      confirm-text="Batalkan perubahan"
      cancel-text="Kembali"
      @close="cancelDialogOpen = false"
      @confirm="confirmCancel"
    />

    <CustomerContactModal
      :open="contacts.contactFormOpen.value"
      :mode="contacts.contactFormMode.value"
      :saving="contacts.contactFormSaving.value"
      :error="contacts.contactFormError.value"
      :readonly="readonly"
      :form="contacts.contactForm"
      :editing-contact="contacts.editingContactRecord.value"
      :delete-dialog-open="contacts.deleteContactDialogOpen.value"
      :delete-target="contacts.deleteContactTarget.value"
      :delete-loading="contacts.deleteContactLoading.value"
      @close="contacts.closeContactForm"
      @submit="contacts.submitContactForm"
      @phone-input="contacts.onContactPhoneInput"
      @mobile-input="contacts.onContactMobileInput"
      @confirm-delete="contacts.confirmDeleteContact"
      @close-delete="contacts.deleteContactDialogOpen.value = false"
      @perform-delete="contacts.performDeleteContact"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, toRef, watch } from "vue";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { Slideover } from "@/components/Base/Headless";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import type { useCustomerDataDraft } from "@/composables/useCustomerDataDraft";
import { buildCustomerDocumentModel, buildDraftFromCustomer } from "@/utils/customer-document";
import type { ApiResponse, CustomerDataSection, CustomerDocumentHighlightTarget } from "@/types";

import { useCustomerContacts } from "../composables/useCustomerContacts";
import { useCustomerDocuments } from "../composables/useCustomerDocuments";
import AddressSection from "./AddressSection.vue";
import CorporateDetailSection from "./CorporateDetailSection.vue";
import CustomerDataDocument from "./CustomerDataDocument.vue";
import DocumentPaper from "./DocumentPaper.vue";
import PaymentSection from "./PaymentSection.vue";
import CustomerContactModal from "./customer-data/CustomerContactModal.vue";
import CustomerContactsSection from "./customer-data/CustomerContactsSection.vue";
import CustomerDataSaveBar, { type CustomerDataSavePhase } from "./customer-data/CustomerDataSaveBar.vue";
import CustomerDocumentsSection from "./customer-data/CustomerDocumentsSection.vue";
import OnboardingLinkCard from "./customer-data/OnboardingLinkCard.vue";

const props = withDefaults(
  defineProps<{
    idCustomer: number;
    customer: any;
    showOnboardingLink?: boolean;
    readonly?: boolean;
    draft?: ReturnType<typeof useCustomerDataDraft> | null;
  }>(),
  { showOnboardingLink: true, readonly: false, draft: null },
);

const emit = defineEmits<{ (e: "saved", customer: any): void; (e: "conflict"): void }>();

const desktopQuery = window.matchMedia("(min-width: 1024px)");
const readonlyRef = toRef(props, "readonly");
const documents = useCustomerDocuments(props.idCustomer, readonlyRef);
const contacts = useCustomerContacts(props.idCustomer, readonlyRef);

const openSections = reactive<Record<CustomerDataSection, boolean>>({
  corporate: true,
  address: false,
  payment: false,
});
const focusedSection = ref<CustomerDocumentHighlightTarget | null>(null);
const mobilePreviewOpen = ref(false);
const cancelDialogOpen = ref(false);
const savePhase = ref<CustomerDataSavePhase>("idle");

const isEditing = computed(() => !!props.draft && !props.readonly);
const sectionErrors = computed(() => props.draft?.errors.value ?? {});
const corporateDraft = computed(() => (isEditing.value ? (props.draft?.draft.corporate ?? null) : null));
const addressDraft = computed(() => (isEditing.value ? (props.draft?.draft.address ?? null) : null));
const paymentDraft = computed(() => (isEditing.value ? (props.draft?.draft.payment ?? null) : null));
const previewStatus = computed<"saved" | "draft">(() =>
  isEditing.value && props.draft?.anyDirty.value ? "draft" : "saved",
);
const hasPendingChanges = computed(() => !!props.draft?.anyDirty.value || documents.pendingDocumentCount.value > 0);
const isSavingAll = computed(
  () => savePhase.value !== "idle" || !!props.draft?.saving.value || documents.bulkUploading.value,
);

const documentModel = computed(() =>
  buildCustomerDocumentModel({
    draft: isEditing.value && props.draft ? props.draft.draft : buildDraftFromCustomer(props.customer),
    calculateMethod: props.customer?.payment?.calculate_method ?? null,
    otherAddresses: props.customer?.addresses ?? [],
    contacts: contacts.customerContacts.value,
    marketingName: props.customer?.user?.name ?? null,
    hasPayment: isEditing.value || !!props.customer?.payment,
  }),
);

watch(
  () => props.draft?.sectionsWithErrors.value,
  (sections) => {
    sections?.forEach((section) => {
      openSections[section] = true;
    });
  },
);

onMounted(() => desktopQuery.addEventListener("change", closePreviewOnDesktop));
onMounted(documents.fetchDocumentTypes);
onMounted(documents.fetchCustomerDocuments);
onMounted(contacts.fetchCustomerContacts);
onUnmounted(() => desktopQuery.removeEventListener("change", closePreviewOnDesktop));

function sectionOpen(section: CustomerDataSection): boolean {
  return !isEditing.value || openSections[section];
}

function isDirty(section: CustomerDataSection): boolean {
  return isEditing.value && !!props.draft?.dirty[section].value;
}

function errorCountOf(section: CustomerDataSection): number {
  return props.draft?.sectionErrorCount(section) ?? 0;
}

async function handleSave(): Promise<void> {
  if (!props.draft || isSavingAll.value) return;

  const hasDirtyData = props.draft.anyDirty.value;
  const hasPendingDocs = documents.pendingDocumentCount.value > 0;
  if (!hasDirtyData && !hasPendingDocs) return;

  try {
    let dataSavedCustomer: any = null;

    if (hasDirtyData) {
      savePhase.value = "saving-data";
      const result = await props.draft.save();
      if (!result.ok) {
        if (result.status === 409) emit("conflict");
        return;
      }
      dataSavedCustomer = result.customer;
      emit("saved", result.customer);
    }

    if (hasPendingDocs) {
      savePhase.value = "uploading-documents";
      const summary = await documents.submitAllDocuments();
      if (summary.totalStored > 0) {
        try {
          const { data } = await axios.get<ApiResponse<any>>(`/api/customers/${props.idCustomer}`);
          if (data?.data) emit("saved", data.data);
        } catch {
          if (dataSavedCustomer) emit("saved", dataSavedCustomer);
        }
      }
    }
  } finally {
    savePhase.value = "idle";
  }
}

function handleCancel(): void {
  if (hasPendingChanges.value) cancelDialogOpen.value = true;
}

function confirmCancel(): void {
  props.draft?.reset();
  documents.clearAllPendingDocuments();
  cancelDialogOpen.value = false;
}

function closePreviewOnDesktop(event: MediaQueryListEvent): void {
  if (event.matches) mobilePreviewOpen.value = false;
}
</script>
