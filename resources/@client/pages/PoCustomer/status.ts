import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import type {
  DeliveryPlanningFilter,
  PoCustomerDisplayStatus,
  PoCustomerIndexRow,
} from "@/types";

export function poCustomerDisplayStatusBadgeVariant(
  status: PoCustomerDisplayStatus | null | undefined,
): BadgeVariant {
  switch (status) {
    case "in_review":
      return "soft-warning";
    case "approved":
      return "soft-success";
    default:
      return "soft-secondary";
  }
}

export const PO_CUSTOMER_DISPLAY_STATUS_TABS: readonly {
  value: PoCustomerDisplayStatus | "";
  label: string;
}[] = [
  { value: "", label: "Semua" },
  { value: "draft", label: "Draft" },
  { value: "in_review", label: "In Review" },
  { value: "approved", label: "Approved" },
];

export function poCustomerOverdueDays(
  row: Pick<
    PoCustomerIndexRow,
    "display_status" | "status_flag" | "estimated_delivery_date" | "delivery_progress"
  >,
): number {
  if (row.display_status !== "approved" || row.status_flag === "closed") return 0;
  if (!row.estimated_delivery_date) return 0;
  if (row.delivery_progress.remaining_to_plan <= 0) return 0;

  const due = new Date(row.estimated_delivery_date);
  if (isNaN(due.getTime())) return 0;

  const today = new Date();
  const dueDay = new Date(due.getFullYear(), due.getMonth(), due.getDate());
  const todayDay = new Date(today.getFullYear(), today.getMonth(), today.getDate());
  const days = Math.round((todayDay.getTime() - dueDay.getTime()) / 86_400_000);

  return days > 0 ? days : 0;
}

export const DELIVERY_PLANNING_FILTER_OPTIONS: readonly {
  value: DeliveryPlanningFilter | "";
  label: string;
}[] = [
  { value: "", label: "Semua" },
  { value: "open", label: "Masih ada sisa" },
  { value: "complete", label: "Selesai" },
];

export function poCustomerStatusBadgeVariant(
  key: string | null | undefined,
): BadgeVariant {
  switch (key) {
    case "blocked":
      return "soft-danger";
    case "in_progress":
      return "soft-warning";
    case "approved":
      return "soft-success";
    default:
      return "soft-secondary";
  }
}
