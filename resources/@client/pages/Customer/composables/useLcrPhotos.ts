import { onBeforeUnmount, reactive, type ComputedRef, type Ref } from "vue";

import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";

export const LCR_PHOTO_CATEGORIES = [
  {
    field: "road_condition_photos",
    code: "lcr_road_condition",
    label: "Foto Kondisi Jalan Menuju Lokasi",
    fieldLabel: "Foto Kondisi Jalan Menuju Lokasi",
    vesselOnly: false,
  },
  {
    field: "site_layout_photos",
    code: "lcr_site_layout",
    label: "Foto Layout Site/Pabrik",
    fieldLabel: "Foto Layout Site",
    vesselOnly: false,
  },
  {
    field: "unloading_layout_photos",
    code: "lcr_unloading_layout",
    label: "Foto Layout Area Unloading",
    fieldLabel: "Foto Layout Area Unloading",
    vesselOnly: false,
  },
  {
    field: "storage_facility_photos",
    code: "lcr_storage_facility",
    label: "Foto Fasilitas Penyimpanan",
    fieldLabel: "Foto Fasilitas Penyimpanan",
    vesselOnly: false,
  },
  {
    field: "measurement_evidence_photos",
    code: "lcr_measurement_evidence",
    label: "Foto Alat Ukur",
    fieldLabel: "Foto Alat Ukur",
    vesselOnly: false,
  },
  {
    field: "vessel_layout_photos",
    code: "lcr_vessel_layout",
    label: "Foto Layout Vessel/Jetty",
    fieldLabel: "Foto Layout Vessel/Jetty",
    vesselOnly: true,
  },
  {
    field: "company_office_photos",
    code: "lcr_company_office",
    label: "Foto Kantor & Gerbang Perusahaan",
    fieldLabel: "Foto Kantor & Gerbang Perusahaan",
    vesselOnly: false,
  },
  {
    field: "additional_photos",
    code: "lcr_additional",
    label: "Foto Tambahan",
    fieldLabel: "Foto Tambahan",
    vesselOnly: false,
  },
] as const;

export type PhotoField = (typeof LCR_PHOTO_CATEGORIES)[number]["field"];

export interface LcrDocumentRecord {
  id: number;
  id_document_type: number;
  file_name: string;
  url: string | null;
  notes: string | null;
}

export function useLcrPhotos(
  idCustomer: number,
  options: { readonly: Ref<boolean>; isEditMode: ComputedRef<boolean>; editingSiteIdLcr: ComputedRef<number | null> },
) {
  const { success, error: notifyError } = useNotification();
  const documentsApi = createResourceApi(`/customers/${idCustomer}/documents`);
  const documentTypesApi = createResourceApi("/customer-document-types");

  const documentTypeMap = reactive<Record<string, number>>({});
  let documentTypeMapReady: Promise<void> | null = null;

  const pendingUploadFiles = reactive<Record<PhotoField, File[]>>(
    Object.fromEntries(LCR_PHOTO_CATEGORIES.map((c) => [c.field, [] as File[]])) as Record<PhotoField, File[]>,
  );
  const pendingUploadCaptions: Record<PhotoField, Map<File, string>> = Object.fromEntries(
    LCR_PHOTO_CATEGORIES.map((c) => [c.field, new Map<File, string>()]),
  ) as Record<PhotoField, Map<File, string>>;
  const editUploadSelection = reactive<Record<PhotoField, File[] | null>>(
    Object.fromEntries(LCR_PHOTO_CATEGORIES.map((c) => [c.field, null])) as Record<PhotoField, File[] | null>,
  );
  const lcrDocuments = reactive<Record<PhotoField, LcrDocumentRecord[]>>(
    Object.fromEntries(LCR_PHOTO_CATEGORIES.map((c) => [c.field, [] as LcrDocumentRecord[]])) as Record<
      PhotoField,
      LcrDocumentRecord[]
    >,
  );

  const captionUpdateTimers = new Map<number, ReturnType<typeof setTimeout>>();

  onBeforeUnmount(() => {
    for (const timer of captionUpdateTimers.values()) clearTimeout(timer);
    captionUpdateTimers.clear();
  });

  async function ensureDocumentTypeMapLoaded(): Promise<void> {
    if (documentTypeMapReady) await documentTypeMapReady;
  }

  function fetchDocumentTypeMap(): Promise<void> {
    documentTypeMapReady = (async () => {
      try {
        const { data } = await documentTypesApi.getAll({ as_list: true });
        const list = Array.isArray(data) ? data : [];
        for (const type of list) {
          if (typeof type.code === "string" && type.code.startsWith("lcr_")) {
            documentTypeMap[type.code] = type.id;
          }
        }
      } catch (e: any) {
        notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat tipe dokumen LCR.");
      }
    })();
    return documentTypeMapReady;
  }

  async function fetchLcrDocuments(idLcr: number): Promise<void> {
    await ensureDocumentTypeMapLoaded();
    try {
      const { data } = await documentsApi.getAll({ id_lcr: idLcr });
      const list: LcrDocumentRecord[] = Array.isArray(data) ? data : [];
      for (const category of LCR_PHOTO_CATEGORIES) {
        lcrDocuments[category.field] = list.filter((d) => d.id_document_type === documentTypeMap[category.code]);
      }
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat foto site LCR.");
    }
  }

  async function uploadLcrDocument(
    file: File,
    categoryCode: string,
    idLcr: number,
    notes: string,
  ): Promise<LcrDocumentRecord> {
    await ensureDocumentTypeMapLoaded();
    const formData = new FormData();
    formData.append("id_document_type", String(documentTypeMap[categoryCode]));
    formData.append("file", file);
    formData.append("id_lcr", String(idLcr));
    if (notes) formData.append("notes", notes);

    const { data } = await documentsApi.store(formData);
    return {
      id: data.id,
      id_document_type: data.id_document_type,
      file_name: data.file_name,
      url: data.url,
      notes: data.notes,
    };
  }

  async function deleteLcrDocument(id: number): Promise<void> {
    await documentsApi.destroy(id);
  }

  async function updateLcrDocumentNotes(id: number, notes: string): Promise<LcrDocumentRecord> {
    const { data } = await documentsApi.update(id, { notes });
    return {
      id: data.id,
      id_document_type: data.id_document_type,
      file_name: data.file_name,
      url: data.url,
      notes: data.notes,
    };
  }

  function toExistingFiles(
    records: LcrDocumentRecord[],
  ): { id: number; name: string; url: string; caption: string | null }[] {
    return records.map((r) => ({ id: r.id, name: r.file_name, url: r.url ?? "", caption: r.notes }));
  }

  function photoModelValue(field: PhotoField): File[] {
    return options.isEditMode.value ? (editUploadSelection[field] ?? []) : pendingUploadFiles[field];
  }

  function photoExistingFiles(field: PhotoField): { id: number; name: string; url: string }[] {
    return options.isEditMode.value ? toExistingFiles(lcrDocuments[field]) : [];
  }

  async function handlePhotoFileChange(field: PhotoField, value: File | File[] | null): Promise<void> {
    if (options.readonly.value) return;

    if (!options.isEditMode.value) {
      pendingUploadFiles[field] = Array.isArray(value) ? value : value ? [value] : [];
      return;
    }

    const idLcr = options.editingSiteIdLcr.value;
    if (!idLcr) return;

    const files = Array.isArray(value) ? value : value ? [value] : [];
    const category = LCR_PHOTO_CATEGORIES.find((c) => c.field === field)!;
    for (const file of files) {
      try {
        const uploaded = await uploadLcrDocument(file, category.code, idLcr, "");
        lcrDocuments[field].push(uploaded);
      } catch (e: any) {
        notifyError("Gagal", e.response?.data?.message ?? "Gagal mengunggah foto.");
      }
    }
    editUploadSelection[field] = null;
  }

  async function handleRemoveExistingPhoto(
    field: PhotoField,
    file: { id?: string | number; name: string; url: string },
  ): Promise<void> {
    if (options.readonly.value) return;

    const id = Number(file.id);
    if (Number.isNaN(id)) return;

    try {
      await deleteLcrDocument(id);
      lcrDocuments[field] = lcrDocuments[field].filter((d) => d.id !== id);
      success("Berhasil", "Foto berhasil dihapus.");
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal menghapus foto.");
    }
  }

  function handlePhotoCaptionChange(
    field: PhotoField,
    file: File | { id?: string | number; name: string; url: string },
    caption: string,
  ): void {
    if (options.readonly.value) return;

    if (file instanceof File) {
      pendingUploadCaptions[field].set(file, caption);
      return;
    }
    const id = Number(file.id);
    if (Number.isNaN(id)) return;

    const existingTimer = captionUpdateTimers.get(id);
    if (existingTimer) clearTimeout(existingTimer);

    captionUpdateTimers.set(
      id,
      setTimeout(async () => {
        try {
          await updateLcrDocumentNotes(id, caption);
          const doc = lcrDocuments[field].find((d) => d.id === id);
          if (doc) doc.notes = caption;
        } catch (e: any) {
          notifyError("Gagal", e.response?.data?.message ?? "Gagal menyimpan keterangan foto.");
        } finally {
          captionUpdateTimers.delete(id);
        }
      }, 600),
    );
  }

  function resetPhotoState(): void {
    for (const category of LCR_PHOTO_CATEGORIES) {
      pendingUploadFiles[category.field] = [];
      pendingUploadCaptions[category.field].clear();
      editUploadSelection[category.field] = null;
      lcrDocuments[category.field] = [];
    }
  }

  function hasAnyPhoto(): boolean {
    return LCR_PHOTO_CATEGORIES.some((c) =>
      options.isEditMode.value ? lcrDocuments[c.field].length > 0 : pendingUploadFiles[c.field].length > 0,
    );
  }

  async function uploadPendingPhotos(idLcr: number): Promise<string[]> {
    const failedCategories: string[] = [];
    for (const category of LCR_PHOTO_CATEGORIES) {
      const files = pendingUploadFiles[category.field];
      if (!files.length) continue;
      for (const file of files) {
        try {
          const caption = pendingUploadCaptions[category.field].get(file) ?? "";
          const uploaded = await uploadLcrDocument(file, category.code, idLcr, caption);
          lcrDocuments[category.field].push(uploaded);
        } catch {
          if (!failedCategories.includes(category.label)) failedCategories.push(category.label);
        }
      }
    }
    for (const category of LCR_PHOTO_CATEGORIES) {
      pendingUploadFiles[category.field] = [];
      pendingUploadCaptions[category.field].clear();
    }
    return failedCategories;
  }

  return {
    fetchDocumentTypeMap,
    fetchLcrDocuments,
    photoModelValue,
    photoExistingFiles,
    handlePhotoFileChange,
    handleRemoveExistingPhoto,
    handlePhotoCaptionChange,
    resetPhotoState,
    hasAnyPhoto,
    uploadPendingPhotos,
  };
}
