import type { Icon } from '@/components/Base/Lucide/Lucide.vue'
import { formatCurrency } from '@/utils/format'
import type {
  QuotationApprovalAttempt,
  QuotationDetailItem,
  QuotationDisplayStatus,
  QuotationPeriodStatus,
  QuotationStatus,
} from '@/types'

export const QUOTATION_STATUS = {
  Draft: 'draft',
  WaitingVerification: 'waiting_verification',
  Approved: 'approved',
  Rejected: 'rejected',
} as const satisfies Record<string, QuotationStatus>

export const BELOW_CEO_LIMIT_LABEL = 'Di bawah batas CEO'

const STICKY_SIDEBAR_MAX_STEPS = 5

const QUOTATION_STATUS_LABELS: Record<QuotationDisplayStatus, string> = {
  draft: 'Draft',
  waiting_verification: 'Ditinjau',
  approved: 'Disetujui',
  rejected: 'Ditolak',
}

const QUOTATION_PERIOD_STATUS_LABELS: Record<QuotationPeriodStatus, string> = {
  active: 'Aktif',
  expired: 'Kedaluwarsa',
}

export function quotationStatusLabel(status: string | null | undefined): string {
  return QUOTATION_STATUS_LABELS[status as QuotationDisplayStatus] ?? '-'
}

export function quotationPeriodStatusLabel(status: string | null | undefined): string {
  return QUOTATION_PERIOD_STATUS_LABELS[status as QuotationPeriodStatus] ?? '-'
}

export const QUOTATION_DISPLAY_STATUS_FILTER_OPTIONS: { value: QuotationDisplayStatus | ''; label: string }[] = [
  { value: '', label: 'Semua' },
  ...(Object.keys(QUOTATION_STATUS_LABELS) as QuotationDisplayStatus[]).map((value) => ({
    value,
    label: QUOTATION_STATUS_LABELS[value],
  })),
]

export const QUOTATION_PERIOD_STATUS_FILTER_OPTIONS: { value: QuotationPeriodStatus | ''; label: string }[] = [
  { value: '', label: 'Semua' },
  ...(Object.keys(QUOTATION_PERIOD_STATUS_LABELS) as QuotationPeriodStatus[]).map((value) => ({
    value,
    label: QUOTATION_PERIOD_STATUS_LABELS[value],
  })),
]

const QUOTATION_STATUS_MARKERS: Record<QuotationDisplayStatus, { icon?: Icon; dot?: boolean }> = {
  draft: { dot: true },
  waiting_verification: { icon: 'Clock' },
  approved: { icon: 'CheckCircle2' },
  rejected: { icon: 'XCircle' },
}

export function quotationStatusMarker(status: string | null | undefined): { icon?: Icon; dot?: boolean } {
  return QUOTATION_STATUS_MARKERS[status as QuotationDisplayStatus] ?? {}
}

export const QUOTATION_PERIOD_EXPIRED_LABEL = QUOTATION_PERIOD_STATUS_LABELS.expired

export const QUOTATION_PERIOD_EXPIRED_ICON = 'CalendarX'

export const QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT = 'soft-secondary' satisfies QuotationBadgeVariant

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

export function priceTierBadgeVariant(tier: string | null | undefined): QuotationBadgeVariant {
  switch (tier) {
    case 'tier_1':
      return 'soft-success'
    case 'tier_2':
      return 'soft-info'
    case 'tier_3':
      return 'soft-warning'
    default:
      return 'soft-secondary'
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

interface BreakdownRow {
  label: string
  value: string
  strong?: boolean
}

function breakdownTooltip(rows: BreakdownRow[]): string {
  const lines = rows.map(
    (row) =>
      `<div class="flex justify-between gap-4 whitespace-nowrap${row.strong ? ' font-semibold' : ''}"><span>${row.label}</span><span>${row.value}</span></div>`,
  )

  return `<div class="mb-1 opacity-70">Rincian per m³</div>${lines.join('')}`
}

export function refundBreakdownTooltip(item: QuotationDetailItem): string {
  return breakdownTooltip([
    { label: 'Refund', value: formatCurrency(Number(item.refund)) },
    { label: 'Other cost', value: formatCurrency(Number(item.other_cost)) },
    { label: 'Total', value: formatCurrency(Number(item.refund_per_unit)), strong: true },
  ])
}

export function costBreakdownTooltip(item: QuotationDetailItem): string {
  const cogs = item.cogs_material_price == null ? null : Number(item.cogs_material_price)
  const materialMargin = cogs === null ? null : Number(item.unit_price) - cogs

  return breakdownTooltip([
    { label: 'Harga material', value: formatCurrency(Number(item.unit_price)) },
    { label: '− COGS', value: formatCurrency(cogs, { empty: '—' }) },
    { label: 'Margin material', value: formatCurrency(materialMargin, { empty: '—' }), strong: true },
  ])
}

export function transportCostBreakdownTooltip(item: QuotationDetailItem): string {
  const snapshot = item.transport_snapshot
  const cogs = snapshot?.cogs == null ? null : Number(snapshot.cogs)
  const margin = snapshot?.margin == null ? null : Number(snapshot.margin)

  return breakdownTooltip([
    { label: 'Tarif transport', value: formatCurrency(Number(item.transport_price)) },
    { label: '− COGS', value: formatCurrency(cogs, { empty: '—' }) },
    { label: 'Margin transport', value: formatCurrency(margin, { empty: '—' }), strong: true },
  ])
}

export function marginPercentText(percent: number): string {
  return `${percent.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`
}

export function isQuotationSidebarSticky(attempts: QuotationApprovalAttempt[] | undefined): boolean {
  const stepCount = (attempts ?? []).reduce((count, attempt) => count + (attempt.steps?.length ?? 0), 0)

  return stepCount <= STICKY_SIDEBAR_MAX_STEPS
}

export type QuotationBadgeVariant =
  | 'soft-secondary'
  | 'soft-info'
  | 'soft-warning'
  | 'soft-success'
  | 'soft-danger'
  | 'soft-dark'

export function quotationDisplayStatusBadgeVariant(status: string | null | undefined): QuotationBadgeVariant {
  switch (status) {
    case 'draft':
      return 'soft-dark'
    case 'waiting_verification':
      return 'soft-warning'
    case 'approved':
      return 'soft-success'
    case 'rejected':
      return 'soft-danger'
    default:
      return 'soft-secondary'
  }
}
