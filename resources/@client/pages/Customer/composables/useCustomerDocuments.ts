import { computed, reactive, ref, type Ref } from "vue";

import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";
import type { CustomerDocumentRowStatus } from "@/types";

import type { CustomerDocumentRecord, CustomerDocumentType, DocumentRowState, NewFreeFormRow } from "../types";

interface DocumentUploadResult {
  outcome: "success" | "partial" | "failed";
  message?: string;
}

export interface DocumentSubmitSummary {
  totalStored: number;
  totalFailed: number;
  hasPartial: boolean;
}

const REQUIRED_DOCUMENT_CODES = ["nib", "npwp"];

export function useCustomerDocuments(idCustomer: number, readonly: Ref<boolean>) {
  const { success, error: notifyError } = useNotification();
  const documentTypesApi = createResourceApi("/customer-document-types");
  const customerDocumentsApi = createResourceApi(`/customers/${idCustomer}/documents`);

  const documentTypesLoading = ref(true);
  const documentsLoading = ref(true);
  const documentTypes = ref<CustomerDocumentType[]>([]);
  const customerDocuments = ref<CustomerDocumentRecord[]>([]);
  const documentRowState = reactive<Record<number, DocumentRowState>>({});
  const deleteDocumentDialogOpen = ref(false);
  const deleteDocumentTarget = ref<CustomerDocumentRecord | null>(null);
  const deleteDocumentLoading = ref(false);
  const activeDocumentTypeId = ref<number | null>(null);
  const freeFormReplacements = reactive<Record<number, DocumentRowState | undefined>>({});
  const activeReplaceDocumentId = ref<number | null>(null);
  const newFreeFormRows = ref<NewFreeFormRow[]>([]);
  const activeNewFreeFormIndex = ref<number | null>(null);
  const bulkUploading = ref(false);

  const activeDocumentTypes = computed(() =>
    documentTypes.value.filter((t) => t.is_active && t.category === "onboarding"),
  );

  const documentRows = computed(() =>
    activeDocumentTypes.value.map((type) => ({
      type,
      document: customerDocuments.value.find((d) => d.id_document_type === type.id) ?? null,
    })),
  );

  const freeFormDocumentRows = computed(() => customerDocuments.value.filter((d) => d.id_document_type === null));

  const requiredDocumentSummary = computed(() => {
    const required = documentRows.value.filter((row) => isRequiredDocumentType(row.type.code));
    const done = required.filter(
      (row) => !!row.document && row.document.file_exists !== false && !!row.document.document_number?.trim(),
    );
    return { done: done.length, total: required.length };
  });

  const brokenDocumentCount = computed(() => customerDocuments.value.filter((d) => d.file_exists === false).length);

  const pendingDocumentCount = computed(
    () =>
      documentRows.value.filter((row) => !!documentRowState[row.type.id]?.file).length +
      newFreeFormRows.value.filter((row) => row.label.trim() || row.file).length +
      customerDocuments.value.filter((doc) => !!freeFormReplacements[doc.id]?.file).length,
  );

  function isRequiredDocumentType(code: string): boolean {
    return REQUIRED_DOCUMENT_CODES.includes(code);
  }

  function rowState(typeId: number): DocumentRowState {
    if (!documentRowState[typeId]) {
      const existingNumber = documentRows.value.find((r) => r.type.id === typeId)?.document?.document_number ?? "";
      documentRowState[typeId] = { file: null, documentNumber: existingNumber, uploading: false, error: "" };
    }
    return documentRowState[typeId];
  }

  function fixedRowStatus(row: {
    type: CustomerDocumentType;
    document: CustomerDocumentRecord | null;
  }): CustomerDocumentRowStatus {
    const state = rowState(row.type.id);
    if (state.uploading) return "uploading";
    if (state.file) return "staged";
    if (!row.document) return "empty";
    return row.document.file_exists === false ? "broken" : "stored";
  }

  function freeFormStatus(doc: CustomerDocumentRecord): CustomerDocumentRowStatus {
    const replacement = freeFormReplacements[doc.id];
    if (replacement?.uploading) return "uploading";
    if (replacement?.file) return "staged";
    return doc.file_exists === false ? "broken" : "stored";
  }

  function newFreeFormStatus(row: NewFreeFormRow): CustomerDocumentRowStatus {
    if (!row.file) return "empty";
    return bulkUploading.value ? "uploading" : "staged";
  }

  function replacementOf(docId: number): DocumentRowState | undefined {
    return freeFormReplacements[docId];
  }

  function documentMeta(doc: CustomerDocumentRecord): string {
    const parts: string[] = [];
    if (doc.uploaded_at) {
      const date = new Date(doc.uploaded_at);
      if (!Number.isNaN(date.getTime())) {
        parts.push(date.toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }));
      }
    }
    if (doc.uploaded_by?.name) parts.push(doc.uploaded_by.name);
    return parts.join(", ");
  }

  async function fetchDocumentTypes(): Promise<void> {
    documentTypesLoading.value = true;
    try {
      const { data } = await documentTypesApi.getAll({ as_list: true });
      documentTypes.value = Array.isArray(data) ? data : [];
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat jenis dokumen customer.");
    } finally {
      documentTypesLoading.value = false;
    }
  }

  async function fetchCustomerDocuments(): Promise<void> {
    documentsLoading.value = true;
    try {
      const { data } = await customerDocumentsApi.getAll();
      customerDocuments.value = Array.isArray(data) ? data : [];
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat dokumen customer.");
    } finally {
      documentsLoading.value = false;
    }
  }

  function stageDocumentFile(file: File): void {
    const typeId = activeDocumentTypeId.value;
    if (!readonly.value && !bulkUploading.value && typeId) {
      const state = rowState(typeId);
      state.file = file;
      state.error = "";
    }
    activeDocumentTypeId.value = null;
  }

  function beginPickDocumentType(typeId: number): boolean {
    if (readonly.value || bulkUploading.value) return false;
    activeDocumentTypeId.value = typeId;
    return true;
  }

  function clearActiveDocumentType(): void {
    activeDocumentTypeId.value = null;
  }

  function clearStagedDocument(typeId: number): void {
    if (readonly.value || bulkUploading.value) return;
    const state = rowState(typeId);
    state.file = null;
    state.error = "";
    state.documentNumber = documentRows.value.find((r) => r.type.id === typeId)?.document?.document_number ?? "";
  }

  function clearNewFreeFormFile(idx: number): void {
    if (readonly.value || bulkUploading.value) return;
    newFreeFormRows.value[idx].file = null;
    newFreeFormRows.value[idx].error = "";
  }

  function beginReplaceDocument(docId: number): boolean {
    if (readonly.value || bulkUploading.value) return false;
    activeReplaceDocumentId.value = docId;
    activeNewFreeFormIndex.value = null;
    return true;
  }

  function clearReplacement(docId: number): void {
    if (readonly.value || bulkUploading.value) return;
    freeFormReplacements[docId] = undefined;
  }

  function addFreeFormRow(): void {
    if (readonly.value || bulkUploading.value) return;
    newFreeFormRows.value.push({ label: "", file: null, error: "" });
  }

  function removeNewFreeFormRow(idx: number): void {
    if (readonly.value || bulkUploading.value) return;
    newFreeFormRows.value.splice(idx, 1);
  }

  function beginPickFreeFormFile(idx: number): boolean {
    if (readonly.value || bulkUploading.value) return false;
    activeReplaceDocumentId.value = null;
    activeNewFreeFormIndex.value = idx;
    return true;
  }

  function stageFreeFormFile(file: File): void {
    const idx = activeNewFreeFormIndex.value;
    const replaceId = activeReplaceDocumentId.value;

    if (!readonly.value && !bulkUploading.value && idx !== null) {
      newFreeFormRows.value[idx].file = file;
      newFreeFormRows.value[idx].error = "";
    } else if (!readonly.value && !bulkUploading.value && replaceId !== null) {
      freeFormReplacements[replaceId] = { file, documentNumber: "", uploading: false, error: "" };
    }

    activeNewFreeFormIndex.value = null;
    activeReplaceDocumentId.value = null;
  }

  function clearActiveFreeFormPicker(): void {
    activeNewFreeFormIndex.value = null;
    activeReplaceDocumentId.value = null;
  }

  function clearAllPendingDocuments(): void {
    for (const row of documentRows.value) {
      clearStagedDocument(row.type.id);
    }
    for (const doc of customerDocuments.value) {
      freeFormReplacements[doc.id] = undefined;
    }
    newFreeFormRows.value = [];
  }

  async function uploadDocumentType(row: {
    type: CustomerDocumentType;
    document: CustomerDocumentRecord | null;
  }): Promise<DocumentUploadResult> {
    const state = rowState(row.type.id);
    if (!state.file) return { outcome: "success" };

    if (isRequiredDocumentType(row.type.code) && !state.documentNumber.trim()) {
      state.error = "Nomor dokumen wajib diisi untuk jenis dokumen ini.";
      return { outcome: "failed" };
    }

    state.uploading = true;
    state.error = "";
    try {
      const formData = new FormData();
      formData.append("id_document_type", String(row.type.id));
      formData.append("file", state.file);
      if (state.documentNumber.trim()) formData.append("document_number", state.documentNumber.trim());

      await customerDocumentsApi.store(formData);
    } catch (e: any) {
      if (e.response?.status === 422) {
        const errors: Record<string, string[]> = e.response?.data?.errors || {};
        state.error = Object.values(errors)[0]?.[0] || "Periksa kembali input Anda.";
      } else {
        state.error = e.response?.data?.message ?? "Gagal mengunggah dokumen.";
      }
      state.uploading = false;
      return { outcome: "failed" };
    }

    try {
      if (row.document) await customerDocumentsApi.destroy(row.document.id);
      return { outcome: "success" };
    } catch (e: any) {
      return { outcome: "partial", message: e.response?.data?.message ?? "Gagal menghapus berkas lama." };
    } finally {
      state.uploading = false;
    }
  }

  async function uploadFreeFormRow(row: NewFreeFormRow): Promise<boolean> {
    if (!row.label.trim() && !row.file) return true;

    if (!row.file) {
      row.error = "Pilih berkas terlebih dahulu";
      return false;
    }

    if (!row.label.trim()) {
      row.error = "Isi nama dokumen terlebih dahulu";
      return false;
    }

    row.error = "";
    try {
      const formData = new FormData();
      formData.append("document_name", row.label.trim());
      formData.append("file", row.file);

      await customerDocumentsApi.store(formData);
      return true;
    } catch (e: any) {
      if (e.response?.status === 422) {
        const errors: Record<string, string[]> = e.response?.data?.errors || {};
        row.error = Object.values(errors)[0]?.[0] || "Periksa kembali input.";
      } else {
        row.error = e.response?.data?.message ?? "Gagal mengunggah dokumen.";
      }
      return false;
    }
  }

  async function replaceFreeFormDocument(doc: CustomerDocumentRecord): Promise<DocumentUploadResult> {
    const state = freeFormReplacements[doc.id];
    if (!state?.file) return { outcome: "success" };

    state.uploading = true;
    state.error = "";
    try {
      const formData = new FormData();
      formData.append("document_name", doc.document_name ?? "");
      formData.append("file", state.file);

      await customerDocumentsApi.store(formData);
    } catch (e: any) {
      if (e.response?.status === 422) {
        const errors: Record<string, string[]> = e.response?.data?.errors || {};
        state.error = Object.values(errors)[0]?.[0] || "Periksa kembali input.";
      } else {
        state.error = e.response?.data?.message ?? "Gagal mengunggah dokumen.";
      }
      state.uploading = false;
      return { outcome: "failed" };
    }

    try {
      await customerDocumentsApi.destroy(doc.id);
      return { outcome: "success" };
    } catch (e: any) {
      return { outcome: "partial", message: e.response?.data?.message ?? "Gagal menghapus berkas lama." };
    } finally {
      state.uploading = false;
    }
  }

  async function submitAllDocuments(): Promise<DocumentSubmitSummary> {
    if (readonly.value) return { totalStored: 0, totalFailed: 0, hasPartial: false };

    const dirtyFixedRows = documentRows.value.filter((row) => !!rowState(row.type.id).file);
    const dirtyFreeFormRows = newFreeFormRows.value.filter((row) => row.label.trim() || row.file);
    const dirtyReplaceDocs = customerDocuments.value.filter((doc) => !!freeFormReplacements[doc.id]?.file);
    if (
      (dirtyFixedRows.length === 0 && dirtyFreeFormRows.length === 0 && dirtyReplaceDocs.length === 0) ||
      bulkUploading.value
    ) {
      return { totalStored: 0, totalFailed: 0, hasPartial: false };
    }

    const fixedFiles = dirtyFixedRows.map((row) => rowState(row.type.id).file);
    const freeFormFiles = new Map(dirtyFreeFormRows.map((row) => [row, row.file]));
    const replaceFiles = dirtyReplaceDocs.map((doc) => freeFormReplacements[doc.id]?.file);

    bulkUploading.value = true;
    try {
      const [fixedResults, freeFormResults, replaceResults] = await Promise.all([
        Promise.allSettled(dirtyFixedRows.map((row) => uploadDocumentType(row))),
        Promise.allSettled(dirtyFreeFormRows.map((row) => uploadFreeFormRow(row))),
        Promise.allSettled(dirtyReplaceDocs.map((doc) => replaceFreeFormDocument(doc))),
      ]);

      const outcomeOf = (result: PromiseSettledResult<DocumentUploadResult>) =>
        result.status === "fulfilled" ? result.value : null;
      const fixedOutcomes = fixedResults.map(outcomeOf);
      const replaceOutcomes = replaceResults.map(outcomeOf);
      const freeFormSucceeded = dirtyFreeFormRows.filter((_, i) => {
        const result = freeFormResults[i];
        return result.status === "fulfilled" && result.value;
      });

      const fixedStored = dirtyFixedRows.filter((_, i) => !!fixedOutcomes[i] && fixedOutcomes[i]?.outcome !== "failed");
      const replaceStored = dirtyReplaceDocs.filter(
        (_, i) => !!replaceOutcomes[i] && replaceOutcomes[i]?.outcome !== "failed",
      );
      const partialMessages = [...fixedOutcomes, ...replaceOutcomes]
        .filter((result) => result?.outcome === "partial")
        .map((result) => result?.message ?? "Gagal menghapus berkas lama.");
      const fullSucceeded =
        [...fixedOutcomes, ...replaceOutcomes].filter((result) => result?.outcome === "success").length +
        freeFormSucceeded.length;
      const totalStored = fixedStored.length + replaceStored.length + freeFormSucceeded.length;
      const totalFailed = dirtyFixedRows.length + dirtyFreeFormRows.length + dirtyReplaceDocs.length - totalStored;

      await fetchCustomerDocuments();

      dirtyReplaceDocs.forEach((doc, i) => {
        if (
          replaceOutcomes[i]?.outcome !== "failed" &&
          replaceOutcomes[i] &&
          freeFormReplacements[doc.id]?.file === replaceFiles[i]
        ) {
          freeFormReplacements[doc.id] = undefined;
        }
      });

      dirtyFixedRows.forEach((row, i) => {
        const state = rowState(row.type.id);
        if (fixedOutcomes[i] && fixedOutcomes[i]?.outcome !== "failed" && state.file === fixedFiles[i]) {
          state.file = null;
          state.documentNumber =
            documentRows.value.find((r) => r.type.id === row.type.id)?.document?.document_number ??
            state.documentNumber;
        }
      });

      newFreeFormRows.value = newFreeFormRows.value.filter(
        (row) => !(freeFormSucceeded.includes(row) && row.file === freeFormFiles.get(row)),
      );

      if (partialMessages.length > 0) {
        notifyError(
          "Sebagian Gagal",
          `Berkas baru tersimpan, berkas lama gagal dihapus: ${partialMessages.join("; ")}`,
        );
      }

      if (totalFailed === 0 && partialMessages.length === 0) {
        success("Berhasil", `${fullSucceeded} dokumen berhasil disimpan.`);
      } else if (totalFailed > 0 && totalStored === 0) {
        notifyError("Gagal", `${totalFailed} dokumen gagal disimpan. Periksa pesan error di tiap baris.`);
      } else if (totalFailed > 0) {
        notifyError(
          "Sebagian Gagal",
          `${totalStored} dokumen tersimpan, ${totalFailed} gagal. Periksa pesan error di baris yang gagal.`,
        );
      }

      return { totalStored, totalFailed, hasPartial: partialMessages.length > 0 };
    } finally {
      bulkUploading.value = false;
    }
  }

  function confirmDeleteDocument(document: CustomerDocumentRecord): void {
    if (readonly.value || bulkUploading.value) return;
    deleteDocumentTarget.value = document;
    deleteDocumentDialogOpen.value = true;
  }

  async function performDeleteDocument(): Promise<void> {
    const target = deleteDocumentTarget.value;
    if (readonly.value || !target) return;

    deleteDocumentLoading.value = true;
    try {
      await customerDocumentsApi.destroy(target.id);
      customerDocuments.value = customerDocuments.value.filter((d) => d.id !== target.id);
      success("Berhasil", "Dokumen berhasil dihapus.");
      deleteDocumentDialogOpen.value = false;
      deleteDocumentTarget.value = null;
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal menghapus dokumen.");
    } finally {
      deleteDocumentLoading.value = false;
    }
  }

  return {
    documentTypesLoading,
    documentsLoading,
    documentRows,
    freeFormDocumentRows,
    newFreeFormRows,
    requiredDocumentSummary,
    brokenDocumentCount,
    pendingDocumentCount,
    bulkUploading,
    deleteDocumentDialogOpen,
    deleteDocumentTarget,
    deleteDocumentLoading,
    isRequiredDocumentType,
    rowState,
    fixedRowStatus,
    freeFormStatus,
    newFreeFormStatus,
    replacementOf,
    documentMeta,
    fetchDocumentTypes,
    fetchCustomerDocuments,
    beginPickDocumentType,
    stageDocumentFile,
    clearActiveDocumentType,
    clearStagedDocument,
    clearNewFreeFormFile,
    beginReplaceDocument,
    clearReplacement,
    addFreeFormRow,
    removeNewFreeFormRow,
    beginPickFreeFormFile,
    stageFreeFormFile,
    clearActiveFreeFormPicker,
    clearAllPendingDocuments,
    submitAllDocuments,
    confirmDeleteDocument,
    performDeleteDocument,
  };
}
