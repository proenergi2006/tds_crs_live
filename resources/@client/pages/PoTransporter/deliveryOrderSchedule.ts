import type { DeliveryOrderStatus, PoTransporterTrip } from "@/types";

const SCHEDULE_LOCKED_STATUSES: DeliveryOrderStatus[] = ["in_transit", "delivered", "rejected"];

export function isScheduleEditable(deliveryOrder: PoTransporterTrip): boolean {
  return !SCHEDULE_LOCKED_STATUSES.includes(deliveryOrder.status);
}

export function isFullyScheduled(deliveryOrder: PoTransporterTrip): boolean {
  return Boolean(deliveryOrder.estimated_loading_at && deliveryOrder.estimated_arrival_at);
}

export function hasAnyEstimate(deliveryOrder: PoTransporterTrip): boolean {
  return Boolean(deliveryOrder.estimated_loading_at || deliveryOrder.estimated_arrival_at);
}
