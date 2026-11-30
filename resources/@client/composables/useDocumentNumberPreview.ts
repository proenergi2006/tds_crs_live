import { ref, watch, type Ref } from "vue";
import axios from "axios";

import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, DocumentType } from "@/types";

interface DocumentNumberPreview {
  type: DocumentType;
  pattern: string;
  branch_code: string;
}

export function useDocumentNumberPreview(type: DocumentType, params: Ref<Record<string, number | string> | null>) {
  const pattern = ref<string | null>(null);
  const loading = ref(false);
  const errorMessage = ref("");
  let latestRequest = 0;

  async function fetchPreview() {
    const requestId = ++latestRequest;
    const query = params.value;
    pattern.value = null;
    errorMessage.value = "";
    loading.value = query !== null;
    if (query === null) return;

    try {
      const { data } = await axios.get<ApiResponse<DocumentNumberPreview>>("/api/document-numbers/preview", {
        params: { type, ...query },
      });
      if (requestId === latestRequest) pattern.value = data.data.pattern;
    } catch (e: unknown) {
      if (requestId === latestRequest) errorMessage.value = actionErrorMessage(e, "Gagal memuat pola nomor dokumen.");
    } finally {
      if (requestId === latestRequest) loading.value = false;
    }
  }

  watch(params, fetchPreview, { immediate: true });

  return { pattern, loading, errorMessage };
}
