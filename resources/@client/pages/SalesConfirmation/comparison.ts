import { formatNumber, VOLUME_UNIT } from '@/utils/format'
import type {
  PoCustomerItem,
  PoCustomerTotals,
  SalesConfirmationDetail,
  SalesConfirmationQuotationItem,
} from '@/types'

export type PaymentKind = 'CBD' | 'COD' | 'CREDIT'

export interface NormalizedPayment {
  kind: PaymentKind
  days: number | null
}

export type ItemRowState = 'full' | 'partial' | 'untaken'

export interface ItemRow {
  key: string
  name: string
  quotation: SalesConfirmationQuotationItem | null
  po: PoCustomerItem | null
  state: ItemRowState
}

export interface DifferencePart {
  text: string
  strong?: boolean
}

export interface Difference {
  key: string
  topic: string
  parts: DifferencePart[]
}

export interface Comparison {
  rows: ItemRow[]
  differences: Difference[]
  checked: string[]
  paymentDiffers: boolean
  quotationPayment: NormalizedPayment | null
  poPayment: NormalizedPayment | null
}

export interface ScTotals {
  volume: number
  material: number
  transport: number
  dpp: number
  ppnRate: number
  ppn: number
  total: number
}

const VOLUME_TOLERANCE = 0.005

export function normalizeQuotationPayment(
  type: string | null | undefined,
  days: number | string | null | undefined,
): NormalizedPayment | null {
  const value = String(type ?? '').trim().toUpperCase()
  if (value === 'CBD' || value === 'COD') return { kind: value, days: null }

  const top = value.match(/^TOP\s*(\d+)$/)
  if (top) return { kind: 'CREDIT', days: Number(top[1]) }

  if (value === 'CUSTOM') {
    const customDays = Number(days)
    return customDays > 0 ? { kind: 'CREDIT', days: customDays } : null
  }

  return null
}

export function normalizePoPayment(
  type: string | null | undefined,
  days: number | string | null | undefined,
): NormalizedPayment | null {
  if (type === 'CBD' || type === 'COD') return { kind: type, days: null }
  if (type !== 'CREDIT') return null

  const termDays = Number(days)
  return { kind: 'CREDIT', days: termDays > 0 ? termDays : null }
}

export function formatPayment(payment: NormalizedPayment): string {
  if (payment.kind !== 'CREDIT') return payment.kind
  return payment.days ? `Kredit · ${payment.days} hari` : 'Kredit'
}

function paymentsDiffer(quotation: NormalizedPayment | null, po: NormalizedPayment | null): boolean {
  if (!quotation || !po) return false
  if (quotation.kind !== po.kind) return true
  return quotation.days !== null && po.days !== null && quotation.days !== po.days
}

export function buildItemRows(detail: SalesConfirmationDetail): ItemRow[] {
  const quotationItems = detail.quotation?.items ?? []
  const poItems = detail.po_customer.items

  const rows = quotationItems.map((quotation): ItemRow => {
    const po = poItems.find(item => item.quotation_item_id === quotation.id && Number(item.volume) > 0) ?? null
    const partial = po !== null && Number(po.volume) < Number(quotation.quantity) - VOLUME_TOLERANCE

    return {
      key: `q-${quotation.id}`,
      name: quotation.produk || '-',
      quotation,
      po,
      state: po === null ? 'untaken' : partial ? 'partial' : 'full',
    }
  })

  const matched = new Set(rows.flatMap(row => (row.po ? [row.po.id] : [])))
  poItems
    .filter(item => Number(item.volume) > 0 && !matched.has(item.id))
    .forEach(po => rows.push({ key: `p-${po.id}`, name: po.product?.name || '-', quotation: null, po, state: 'full' }))

  return rows
}

export function buildComparison(detail: SalesConfirmationDetail): Comparison {
  const rows = buildItemRows(detail)
  const quotationPayment = normalizeQuotationPayment(detail.quotation?.tipe_pembayaran, detail.quotation?.repayment_hari)
  const poPayment = normalizePoPayment(detail.po_customer.payment_type, detail.po_customer.payment_term_days)
  const approvedTop = detail.credit?.approved_top != null ? Number(detail.credit.approved_top) : null
  const paymentDiffers = paymentsDiffer(quotationPayment, poPayment)
  const poDays = poPayment?.kind === 'CREDIT' ? poPayment.days : null

  const differences: Difference[] = []

  if (paymentDiffers && quotationPayment && poPayment) {
    differences.push({
      key: 'payment',
      topic: 'Pembayaran',
      parts: [
        { text: 'Quotation ' },
        { text: formatPayment(quotationPayment), strong: true },
        { text: ', PO Customer ' },
        { text: formatPayment(poPayment), strong: true },
        { text: '.' },
      ],
    })
  }

  if (poDays !== null && approvedTop !== null && poDays > approvedTop) {
    differences.push({
      key: 'top',
      topic: 'TOP',
      parts: [
        { text: 'TOP PO ' },
        { text: `${poDays} hari`, strong: true },
        { text: ' melebihi TOP hasil verifikasi kredit ' },
        { text: `${approvedTop} hari`, strong: true },
        { text: '.' },
      ],
    })
  }

  rows
    .filter(row => row.state === 'partial' && row.po && row.quotation)
    .forEach(row => {
      differences.push({
        key: `volume-${row.key}`,
        topic: 'Volume',
        parts: [
          { text: `${row.name} diambil ` },
          { text: `${formatNumber(row.po!.volume)} dari ${formatNumber(row.quotation!.quantity)} ${VOLUME_UNIT}`, strong: true },
          { text: '.' },
        ],
      })
    })

  const untaken = rows.filter(row => row.state === 'untaken')
  if (untaken.length) {
    differences.push({
      key: 'untaken',
      topic: 'Produk',
      parts: [{ text: `${untaken.length} produk Quotation tidak diambil: ${untaken.map(row => row.name).join(', ')}.` }],
    })
  }

  const checked = [
    ...(quotationPayment && poPayment ? ['pembayaran'] : []),
    ...(poDays !== null && approvedTop !== null ? ['TOP'] : []),
    'produk',
    'volume',
  ]

  return { rows, differences, checked, paymentDiffers, quotationPayment, poPayment }
}

export function poTotals(totals: PoCustomerTotals): ScTotals {
  return {
    volume: totals.volume,
    material: totals.material_subtotal,
    transport: totals.transport_total,
    dpp: totals.dpp,
    ppnRate: totals.ppn_rate,
    ppn: totals.ppn,
    total: totals.grand_total,
  }
}
