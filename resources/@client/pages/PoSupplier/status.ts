import type { PoSupplierRealizationStatus, PoSupplierStatus } from "@/types";

type RealizationBadgeVariant = "soft-secondary" | "soft-pending" | "soft-success";

export const PO_SUPPLIER_STATUS_OPTIONS: readonly {
  value: PoSupplierStatus | "";
  label: string;
}[] = [
  { value: "", label: "Semua" },
  { value: "draft", label: "Draft" },
  { value: "in_approval", label: "Menunggu persetujuan" },
  { value: "approved", label: "Disetujui" },
  { value: "rejected", label: "Ditolak" },
];

export const PO_SUPPLIER_UNNUMBERED_LABEL = "Belum bernomor";

export function poSupplierNumberLabel(number: string | null | undefined): string {
  return number || PO_SUPPLIER_UNNUMBERED_LABEL;
}

export const REALIZATION_FILTER_OPTIONS = [
  { value: "", label: "Semua" },
  { value: "none", label: "Belum diterima" },
  { value: "partial", label: "Diterima sebagian" },
  { value: "none,partial", label: "Belum selesai" },
  { value: "complete", label: "Selesai" },
] as const;

export function poSupplierStatusBadgeClass(
  status: PoSupplierStatus | null | undefined,
): string {
  switch (status) {
    case "in_approval":
      return "bg-amber-100 text-amber-700";
    case "approved":
      return "bg-emerald-100 text-emerald-700";
    case "rejected":
      return "bg-rose-100 text-rose-700";
    default:
      return "bg-slate-100 text-slate-700";
  }
}

export function realizationBadgeVariant(
  status: PoSupplierRealizationStatus,
): RealizationBadgeVariant {
  switch (status) {
    case "partial":
      return "soft-pending";
    case "complete":
      return "soft-success";
    default:
      return "soft-secondary";
  }
}
