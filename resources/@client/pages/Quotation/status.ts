import type { QuotationDisplayStatus, QuotationRefundDisplay, QuotationRefundSource, QuotationStatus } from '@/types'

export const QUOTATION_STATUS = {
  Draft: 'draft',
  WaitingVerification: 'waiting_verification',
  Approved: 'approved',
  Rejected: 'rejected',
} as const satisfies Record<string, QuotationStatus>

export const QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS: { value: QuotationDisplayStatus | ''; label: string }[] = [
  { value: '', label: 'Semua' },
  { value: 'draft', label: 'Draft' },
  { value: 'waiting_verification', label: 'In Review' },
  { value: 'approved', label: 'Approved' },
  { value: 'expired', label: 'Expired' },
  { value: 'rejected', label: 'Rejected' },
]

export function quotationDisplayStatusBadgeClass(status: string | null | undefined): string {
  switch (status) {
    case 'draft':
      return 'bg-slate-100 text-slate-700'
    case 'waiting_verification':
      return 'bg-amber-100 text-amber-700'
    case 'approved':
      return 'bg-emerald-100 text-emerald-700'
    case 'expired':
      return 'bg-slate-200 text-slate-500 ring-1 ring-inset ring-slate-300'
    case 'rejected':
      return 'bg-rose-100 text-rose-700'
    default:
      return 'bg-slate-100 text-slate-500'
  }
}

export function priceTierLabel(tier: string | null | undefined): string {
  switch (tier) {
    case 'tier_1':
      return 'Tier I'
    case 'tier_2':
      return 'Tier II'
    case 'tier_3':
      return 'Tier III'
    default:
      return '-'
  }
}

export function priceTierBadgeClass(tier: string | null | undefined): string {
  switch (tier) {
    case 'tier_1':
      return 'bg-emerald-100 text-emerald-700'
    case 'tier_2':
      return 'bg-blue-100 text-blue-700'
    case 'tier_3':
      return 'bg-amber-100 text-amber-700'
    default:
      return 'bg-slate-100 text-slate-500'
  }
}

export function transportLegLabel(type: string | null | undefined): string {
  switch (type) {
    case 'VESSEL':
      return 'Kapal'
    case 'TRUCK':
      return 'Truck'
    default:
      return '-'
  }
}

export function transportBasisLabel(basis: string | null | undefined): string {
  switch (basis) {
    case 'loco':
      return 'Loco'
    case 'franco':
      return 'Franco'
    default:
      return '-'
  }
}

export function shrinkageToleranceText(raw: number | string | null | undefined): string {
  if (raw === null || raw === undefined || raw === '') return '-'

  return `${Number(raw).toLocaleString('id-ID')} %`
}

export function buildRefundDisplay(quotation: QuotationRefundSource | null | undefined): QuotationRefundDisplay | null {
  if (!quotation || !(Number(quotation.refund_per_unit) > 0)) return null

  return {
    perUnit: Number(quotation.refund),
    otherCost: Number(quotation.other_cost),
    totalPerUnit: Number(quotation.refund_per_unit),
    volume: Number(quotation.refund_volume),
    total: Number(quotation.refund_total),
  }
}
