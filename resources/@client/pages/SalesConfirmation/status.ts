import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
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

export function salesConfirmationBadgeVariant(
  value: number | string | null | undefined,
): BadgeVariant {
  switch (Number(value)) {
    case SALES_CONFIRMATION_STATUS.PendingAdmin:
      return "soft-warning";
    case SALES_CONFIRMATION_STATUS.InApproval:
      return "soft-info";
    case SALES_CONFIRMATION_STATUS.Confirmed:
      return "soft-success";
    case SALES_CONFIRMATION_STATUS.Rejected:
      return "soft-danger";
    default:
      return "soft-secondary";
  }
}

export const UNBLOCK_ROLE_ADMIN_FINANCE = 9;
