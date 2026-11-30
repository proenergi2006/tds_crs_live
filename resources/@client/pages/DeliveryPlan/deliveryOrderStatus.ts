import type { DeliveryOrderBadgeVariant, DeliveryOrderStatus } from '@/types'

const DELIVERY_ORDER_STATUS_BADGE_VARIANT: Record<DeliveryOrderStatus, DeliveryOrderBadgeVariant> = {
  planned: 'soft-pending',
  allocated: 'soft-warning',
  ready: 'soft-success',
  in_transit: 'soft-info',
  delivered: 'soft-dark',
  rejected: 'soft-danger',
}

export function deliveryOrderStatusBadgeVariant(status: DeliveryOrderStatus): DeliveryOrderBadgeVariant {
  return DELIVERY_ORDER_STATUS_BADGE_VARIANT[status]
}
