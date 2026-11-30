import type { DeliveryProduct } from '@/types'

export function deliveryProductLabel(product: DeliveryProduct | null | undefined): string {
  return [product?.name, product?.size].filter(Boolean).join(' ') || '-'
}
