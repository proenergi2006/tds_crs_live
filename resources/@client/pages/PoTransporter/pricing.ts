import { toCents } from '@/utils/format'
import type { PoTransporterRateVariant } from '@/types'

export interface PreviewLine {
  itemId: number
  volume: number
  rate: number | null
  amount: number | null
}

export interface PoTransporterPreview {
  lines: PreviewLine[]
  subtotal: number
  ppnAmount: number
  total: number
  complete: boolean
}

interface PreviewArgs {
  variant: PoTransporterRateVariant
  deliveryOrders: { itemId: number; volume: number }[]
  tariffRate: number | null
  manualRates: Record<number, number | null>
  francoCogs: Record<number, number | null>
  ppnPercent: number
}

function resolveRate(args: PreviewArgs, itemId: number): number | null {
  if (args.variant === 'tariff') return args.tariffRate
  if (args.variant === 'manual') return args.manualRates[itemId] ?? null

  return args.francoCogs[itemId] ?? null
}

export function previewPoTransporter(args: PreviewArgs): PoTransporterPreview {
  const volumeCentsByItem = new Map<number, number>()

  for (const deliveryOrder of args.deliveryOrders) {
    volumeCentsByItem.set(deliveryOrder.itemId, (volumeCentsByItem.get(deliveryOrder.itemId) ?? 0) + toCents(deliveryOrder.volume))
  }

  let subtotalCents = 0
  let complete = volumeCentsByItem.size > 0

  const lines: PreviewLine[] = [...volumeCentsByItem.entries()].map(([itemId, volumeCents]) => {
    const rate = resolveRate(args, itemId)

    if (rate === null) {
      complete = false

      return { itemId, volume: volumeCents / 100, rate: null, amount: null }
    }

    const amountCents = Math.floor((volumeCents * Math.round(rate * 100) + 50) / 100)
    subtotalCents += amountCents

    return { itemId, volume: volumeCents / 100, rate, amount: amountCents / 100 }
  })

  const basisPoints = Math.round(args.ppnPercent * 100)
  const ppnCents = Math.floor((subtotalCents * basisPoints + 5000) / 10000)

  return {
    lines,
    subtotal: subtotalCents / 100,
    ppnAmount: ppnCents / 100,
    total: (subtotalCents + ppnCents) / 100,
    complete,
  }
}
