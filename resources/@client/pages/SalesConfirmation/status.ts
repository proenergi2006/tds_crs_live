import type { SalesConfirmationStatus } from "@/types";

export const SALES_CONFIRMATION_STATUS = {
  PendingAdmin: 1,
  InApproval: 2,
  Confirmed: 4,
  Rejected: 5,
} as const;

export const SALES_CONFIRMATION_STATUS_OPTIONS: readonly {
  value: SalesConfirmationStatus | "";
  label: string;
}[] = [
  { value: "", label: "Semua status" },
  { value: SALES_CONFIRMATION_STATUS.PendingAdmin, label: "In Review AF" },
  { value: SALES_CONFIRMATION_STATUS.InApproval, label: "In Review BM" },
  { value: SALES_CONFIRMATION_STATUS.Confirmed, label: "Disetujui" },
  { value: SALES_CONFIRMATION_STATUS.Rejected, label: "Ditolak" },
];

export function salesConfirmationBadgeClass(
  value: number | string | null | undefined,
): string {
  switch (Number(value)) {
    case SALES_CONFIRMATION_STATUS.PendingAdmin:
      return "bg-amber-100 text-amber-700";
    case SALES_CONFIRMATION_STATUS.InApproval:
      return "bg-blue-100 text-blue-700";
    case SALES_CONFIRMATION_STATUS.Confirmed:
      return "bg-emerald-100 text-emerald-700";
    case SALES_CONFIRMATION_STATUS.Rejected:
      return "bg-rose-100 text-rose-700";
    default:
      return "bg-slate-100 text-slate-700";
  }
}

export const UNBLOCK_ROLE_ADMIN_FINANCE = 9;
