import { ref } from "vue";

import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { downloadPdfBlob } from "@/utils/pdfPreviewTab";
import { http } from "@/utils/resourceApi";

export function useInvoicePdf() {
  const { error: notifyError } = useNotification();
  const downloading = ref(false);

  async function downloadFrom(url: string, documentNumber: string) {
    if (downloading.value) return;

    downloading.value = true;

    try {
      const response = await http.get(url, { responseType: "blob" });

      downloadPdfBlob(
        response.data,
        response.headers["content-disposition"],
        `${documentNumber.replaceAll("/", "-")}.pdf`,
      );
    } catch {
      notifyError("Gagal", "Gagal mengunduh PDF.");
    } finally {
      downloading.value = false;
    }
  }

  const downloadInvoicePdf = (id: number, number: string) => downloadFrom(`/invoices/${id}/pdf`, number);
  const downloadGroupPdf = (id: number, number: string) => downloadFrom(`/invoice-groups/${id}/pdf`, number);

  return { downloading, downloadInvoicePdf, downloadGroupPdf };
}
