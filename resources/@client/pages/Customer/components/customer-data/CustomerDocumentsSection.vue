<template>
  <CardSection title="Dokumen Lampiran" collapsible :default-open="readonly">
    <template v-if="!documentsLoading && !documentTypesLoading && requiredDocumentSummary.total > 0" #meta>
      <span class="flex items-center gap-2">
        <Badge
          :variant="requiredDocumentSummary.done === requiredDocumentSummary.total ? 'soft-success' : 'soft-danger'"
          class="!px-2 !py-0.5"
        >
          Wajib {{ requiredDocumentSummary.done }}/{{ requiredDocumentSummary.total }}
        </Badge>
        <span v-if="brokenDocumentCount > 0" class="text-caption !text-danger-text">
          · {{ brokenDocumentCount }} file rusak
        </span>
      </span>
    </template>

    <div
      v-if="documentTypesLoading || documentsLoading"
      class="flex min-h-[80px] items-center justify-center gap-3 text-ink-secondary"
    >
      <Lucide icon="Loader2" class="h-5 w-5 animate-spin" />
      <span class="text-body">Memuat dokumen...</span>
    </div>

    <div
      v-else-if="readonly && documentRows.length === 0 && freeFormDocumentRows.length === 0"
      class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-line-strong bg-subtle px-4 py-6 text-center"
    >
      <Lucide icon="Inbox" class="h-8 w-8 text-ink-tertiary" />
      <div class="text-body">Belum ada dokumen.</div>
    </div>

    <div v-else class="[container-type:inline-size]">
      <div
        v-if="readonly"
        class="mb-1 hidden grid-cols-[minmax(0,1fr)_11rem_minmax(0,1.1fr)_5.5rem] gap-x-3 px-3 text-overline [@container(min-width:560px)]:grid"
      >
        <span>Dokumen</span>
        <span>Nomor</span>
        <span>Berkas</span>
        <span></span>
      </div>

      <div v-if="documentRows.length > 0" class="mb-4">
        <div v-if="!readonly" class="mb-2 text-overline">Legalitas</div>
        <div class="divide-y divide-line rounded-lg border border-line">
          <CustomerDocumentRow
            v-for="row in documentRows"
            :key="row.type.id"
            v-model:number="rowState(row.type.id).documentNumber"
            :name="row.type.name"
            :required="isRequiredDocumentType(row.type.code)"
            :status="fixedRowStatus(row)"
            :file-name="rowState(row.type.id).file?.name ?? row.document?.file_name ?? ''"
            :file-url="row.document?.url ?? null"
            :meta="row.document ? documentMeta(row.document) : ''"
            :number-editable="!row.document || !!rowState(row.type.id).file"
            :number-error="rowState(row.type.id).error"
            :number-placeholder="`Nomor ${row.type.name}`"
            :readonly="readonly"
            :busy="bulkUploading"
            @pick="openDocumentPicker(row.type.id)"
            @clear-staged="emit('clear-staged', row.type.id)"
          />
        </div>
      </div>

      <div v-if="!readonly || freeFormDocumentRows.length > 0">
        <div class="mb-2 flex items-baseline gap-2 text-overline">
          Dokumen lain
          <span class="text-caption normal-case tracking-normal">opsional</span>
        </div>

        <div
          v-if="freeFormDocumentRows.length > 0 || newFreeFormRows.length > 0"
          class="divide-y divide-line rounded-lg border border-line"
        >
          <CustomerDocumentRow
            v-for="doc in freeFormDocumentRows"
            :key="doc.id"
            :name="doc.document_name ?? doc.document_type?.name ?? ''"
            :status="freeFormStatus(doc)"
            :file-name="replacementOf(doc.id)?.file?.name ?? doc.file_name"
            :file-url="doc.url"
            :meta="documentMeta(doc)"
            :show-number="false"
            :readonly="readonly"
            :busy="bulkUploading"
            :removable="!readonly"
            :pickable="doc.file_exists === false || !!replacementOf(doc.id)?.file"
            :error="replacementOf(doc.id)?.error ?? ''"
            @pick="openReplacePicker(doc.id)"
            @clear-staged="emit('clear-replacement', doc.id)"
            @remove="emit('confirm-delete', doc)"
          />

          <template v-if="!readonly">
            <CustomerDocumentRow
              v-for="(row, idx) in newFreeFormRows"
              :key="`new-${idx}`"
              v-model:name="row.label"
              :status="newFreeFormStatus(row)"
              :file-name="row.file?.name ?? ''"
              :show-number="false"
              name-editable
              name-placeholder="Nama dokumen, mis. Akta Pendirian"
              removable
              :busy="bulkUploading"
              :error="row.error"
              @pick="openFreeFormFilePicker(idx)"
              @clear-staged="emit('clear-free-form', idx)"
              @remove="emit('remove-free-form', idx)"
            />
          </template>
        </div>

        <button
          v-if="!readonly"
          type="button"
          :disabled="bulkUploading"
          class="mt-2 flex max-md:min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-line-strong px-3 py-2 text-body !text-primary-text hover:bg-subtle disabled:cursor-not-allowed disabled:opacity-50"
          @click="emit('add-free-form')"
        >
          <Lucide icon="Plus" class="h-4 w-4" />
          Tambah dokumen lain
        </button>
      </div>
    </div>

    <input
      ref="documentFileInputRef"
      type="file"
      class="hidden"
      accept=".jpg,.jpeg,.png,.pdf,.zip,.rar"
      @change="handleDocumentFileSelected"
    />
    <input
      ref="freeFormFileInputRef"
      type="file"
      class="hidden"
      accept=".jpg,.jpeg,.png,.pdf,.zip,.rar"
      @change="handleFreeFormFileSelected"
    />

    <DeleteRecordDialog
      :open="deleteDialogOpen"
      title="Hapus Dokumen"
      :description="`Dokumen ${deleteTarget?.document_type?.name ?? deleteTarget?.document_name ?? ''} milik customer ini akan dihapus permanen.`"
      :loading="deleteLoading"
      @close="emit('close-delete')"
      @confirm="emit('perform-delete')"
    />
  </CardSection>
</template>

<script setup lang="ts">
import { ref } from "vue";

import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import type { CustomerDocumentRowStatus } from "@/types";

import CustomerDocumentRow from "../CustomerDocumentRow.vue";
import type { CustomerDocumentRecord, CustomerDocumentType, DocumentRowState, NewFreeFormRow } from "../../types";

const props = defineProps<{
  readonly: boolean;
  documentTypesLoading: boolean;
  documentsLoading: boolean;
  documentRows: { type: CustomerDocumentType; document: CustomerDocumentRecord | null }[];
  freeFormDocumentRows: CustomerDocumentRecord[];
  newFreeFormRows: NewFreeFormRow[];
  requiredDocumentSummary: { done: number; total: number };
  brokenDocumentCount: number;
  bulkUploading: boolean;
  deleteDialogOpen: boolean;
  deleteTarget: CustomerDocumentRecord | null;
  deleteLoading: boolean;
  isRequiredDocumentType: (code: string) => boolean;
  rowState: (typeId: number) => DocumentRowState;
  fixedRowStatus: (row: {
    type: CustomerDocumentType;
    document: CustomerDocumentRecord | null;
  }) => CustomerDocumentRowStatus;
  freeFormStatus: (doc: CustomerDocumentRecord) => CustomerDocumentRowStatus;
  newFreeFormStatus: (row: NewFreeFormRow) => CustomerDocumentRowStatus;
  replacementOf: (docId: number) => DocumentRowState | undefined;
  documentMeta: (doc: CustomerDocumentRecord) => string;
  beginPickDocumentType: (typeId: number) => boolean;
  beginReplaceDocument: (docId: number) => boolean;
  beginPickFreeFormFile: (idx: number) => boolean;
}>();

const emit = defineEmits<{
  (e: "stage-document-file", file: File): void;
  (e: "clear-active-document-type"): void;
  (e: "clear-staged", typeId: number): void;
  (e: "stage-free-form-file", file: File): void;
  (e: "clear-active-free-form-picker"): void;
  (e: "clear-replacement", docId: number): void;
  (e: "confirm-delete", doc: CustomerDocumentRecord): void;
  (e: "add-free-form"): void;
  (e: "clear-free-form", idx: number): void;
  (e: "remove-free-form", idx: number): void;
  (e: "close-delete"): void;
  (e: "perform-delete"): void;
}>();

const documentFileInputRef = ref<HTMLInputElement | null>(null);
const freeFormFileInputRef = ref<HTMLInputElement | null>(null);

function openDocumentPicker(typeId: number): void {
  if (!props.beginPickDocumentType(typeId)) return;
  documentFileInputRef.value?.click();
}

function handleDocumentFileSelected(event: Event): void {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (file) emit("stage-document-file", file);
  else emit("clear-active-document-type");
  input.value = "";
}

function openReplacePicker(docId: number): void {
  if (!props.beginReplaceDocument(docId)) return;
  freeFormFileInputRef.value?.click();
}

function openFreeFormFilePicker(idx: number): void {
  if (!props.beginPickFreeFormFile(idx)) return;
  freeFormFileInputRef.value?.click();
}

function handleFreeFormFileSelected(event: Event): void {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (file) emit("stage-free-form-file", file);
  else emit("clear-active-free-form-picker");
  input.value = "";
}
</script>
