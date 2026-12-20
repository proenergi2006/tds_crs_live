import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import { formatDateShort } from "@/utils/format";
import type { SalesConfirmationStatus } from "@/types";

export const SALES_CONFIRMATION_STATUS = { PendingAdmin: 1, InApproval: 2, Confirmed: 4, Rejected: 5 } as const;

export const SALES_CONFIRMATION_BLOCKED_LABEL = "Terblokir";

const SALES_CONFIRMATION_STATUS_LABELS: Record<number, string> = {
  [SALES_CONFIRMATION_STATUS.PendingAdmin]: "Menunggu Admin Finance",
  [SALES_CONFIRMATION_STATUS.InApproval]: "Menunggu persetujuan",
  [SALES_CONFIRMATION_STATUS.Confirmed]: "Disetujui",
  [SALES_CONFIRMATION_STATUS.Rejected]: "Ditolak",
};

export const SALES_CONFIRMATION_STATUS_OPTIONS: readonly { value: SalesConfirmationStatus | ""; label: string }[] = [
  { value: "", label: "Semua status" },
  {
    value: SALES_CONFIRMATION_STATUS.PendingAdmin,
    label: SALES_CONFIRMATION_STATUS_LABELS[SALES_CONFIRMATION_STATUS.PendingAdmin],
  },
  {
    value: SALES_CONFIRMATION_STATUS.InApproval,
    label: SALES_CONFIRMATION_STATUS_LABELS[SALES_CONFIRMATION_STATUS.InApproval],
  },
  {
    value: SALES_CONFIRMATION_STATUS.Confirmed,
    label: SALES_CONFIRMATION_STATUS_LABELS[SALES_CONFIRMATION_STATUS.Confirmed],
  },
  {
    value: SALES_CONFIRMATION_STATUS.Rejected,
    label: SALES_CONFIRMATION_STATUS_LABELS[SALES_CONFIRMATION_STATUS.Rejected],
  },
];

export function salesConfirmationStatusLabel(
  value: number | string | null | undefined,
  processState?: string | null,
): string {
  if (processState === "blocked") return SALES_CONFIRMATION_BLOCKED_LABEL;
  return SALES_CONFIRMATION_STATUS_LABELS[Number(value)] ?? "-";
}

export function salesConfirmationBadgeVariant(value: number | string | null | undefined): BadgeVariant {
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

export function formatQueueAge(value: string | null | undefined): string {
  if (!value) return "";

  const normalized = value.includes("T") ? value : value.replace(" ", "T");
  const timestamp = new Date(normalized).getTime();
  if (Number.isNaN(timestamp)) return "";

  const diffMinutes = Math.floor(Math.max(0, Date.now() - timestamp) / 60_000);
  if (diffMinutes < 1) return "sejak baru saja";
  if (diffMinutes < 60) return `sejak ${diffMinutes} menit`;

  const diffHours = Math.floor(diffMinutes / 60);
  if (diffHours < 24) return `sejak ${diffHours} jam`;

  const diffDays = Math.floor(diffHours / 24);
  if (diffDays === 1) return "sejak kemarin";
  if (diffDays < 30) return `sejak ${diffDays} hari`;

  return `sejak ${formatDateShort(value)}`;
}

export const UNBLOCK_ROLE_ADMIN_FINANCE = 9;
