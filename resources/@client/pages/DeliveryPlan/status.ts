import type { DeliveryPlanBadgeVariant, DeliveryPlanStatus, DeliveryPlanVolumeReturnReason } from "@/types";

export const DELIVERY_PLAN_STATUS_TABS: readonly { value: DeliveryPlanStatus | ""; label: string }[] = [
  { value: "", label: "Semua" },
  { value: "waiting_split", label: "Bagi" },
  { value: "waiting_allocation", label: "Alokasi" },
  { value: "waiting_transport", label: "Angkutan" },
  { value: "ready", label: "Siap" },
];

export const DELIVERY_PLAN_OVERDUE_FILTER_OPTIONS: readonly { value: "" | "1"; label: string }[] = [
  { value: "", label: "Semua" },
  { value: "1", label: "Ya" },
];

export const DELIVERY_PLAN_RETURN_REASON_OPTIONS: readonly { value: DeliveryPlanVolumeReturnReason; label: string }[] =
  [
    { value: "stock_insufficient", label: "Stok tidak mencukupi" },
    { value: "fleet_unavailable", label: "Armada tidak tersedia" },
    { value: "transporter_unable", label: "Transportir tidak sanggup" },
    { value: "site_constraint", label: "Kendala lokasi muat atau bongkar" },
    { value: "other", label: "Lainnya" },
  ];

const STATUS_BADGE_VARIANT: Record<DeliveryPlanStatus, DeliveryPlanBadgeVariant> = {
  waiting_split: "soft-pending",
  waiting_allocation: "soft-warning",
  waiting_transport: "soft-primary",
  ready: "soft-success",
  in_delivery: "soft-info",
  completed: "soft-dark",
  returned: "soft-dark",
};

export function deliveryPlanStatusBadgeVariant(status: DeliveryPlanStatus): DeliveryPlanBadgeVariant {
  return STATUS_BADGE_VARIANT[status];
}

export function deliveryPlanDueHint(plannedDate: string): "today" | "tomorrow" | null {
  const now = new Date();
  const key = (d: Date): string =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
  const tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);

  if (plannedDate === key(now)) return "today";
  if (plannedDate === key(tomorrow)) return "tomorrow";
  return null;
}
