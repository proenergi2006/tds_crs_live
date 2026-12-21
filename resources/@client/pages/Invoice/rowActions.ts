import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import { useAuthStore } from "@/stores/auth";
import type { InvoiceListItem } from "./types";

export type InvoiceActionRecord = Pick<
  InvoiceListItem,
  "id" | "number" | "group" | "status" | "payment_status" | "total"
>;

export interface InvoiceRowActionHandlers {
  downloadPdf: (record: InvoiceActionRecord) => void;
  downloadGroupPdf: (record: InvoiceActionRecord) => void;
  pay: (record: InvoiceActionRecord) => void;
}

export function buildInvoiceRowActions(record: InvoiceActionRecord, handlers: InvoiceRowActionHandlers): RowAction[] {
  const auth = useAuthStore();
  const canRecordPayment =
    auth.can("invoice.manage") && record.status === "issued" && record.payment_status === "unpaid";

  return [
    {
      key: "record-payment",
      label: "Bayar",
      icon: "Wallet",
      onClick: () => handlers.pay(record),
      visible: canRecordPayment,
    },
    { key: "pdf", label: "Unduh PDF", icon: "Download", onClick: () => handlers.downloadPdf(record) },
    {
      key: "group-pdf",
      label: "Unduh PDF kelompok",
      icon: "FileDown",
      onClick: () => handlers.downloadGroupPdf(record),
      visible: record.group !== null,
    },
  ];
}
