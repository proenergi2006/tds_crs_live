import type { SalesConfirmationApprovalStep } from './commercial'

export type SupplierDocumentType = 'npwp' | 'nib' | 'sppkp' | 'bank_account_letter' | 'company_profile'

export interface SupplierDocument {
  name: string
  url: string
}

export interface Supplier {
  id: number
  name: string
  code: string
  notes: string | null
  address: string | null
  is_active: boolean
  npwp_number: string | null
  nib_number: string | null
  sppkp_number: string | null
  documents: Record<SupplierDocumentType, SupplierDocument | null>
  created_by: number | null
  created_at: string | null
  updated_at: string | null
  can_update: boolean
  can_delete: boolean
}

export interface SupplierListOption {
  id: number
  name: string
  code: string
}

export interface BranchListOption {
  id_cabang: number
  nama_cabang: string
  is_active: boolean
}

export interface SupplyProductRef {
  id: number
  name: string
  size: string | null
}

export interface SupplyProductOption {
  id_produk: number
  nama_produk: string
  is_active: boolean
  ukuran: { nama_ukuran: string | null } | null
}

export type PoSupplierStatus = 'draft' | 'in_approval' | 'approved' | 'rejected'

export type PoSupplierPaymentTerm = 'CBD' | 'COD' | 'TOP'

export type PoSupplierTaxCode = 'E' | 'EC'

export type PoSupplierRealizationStatus = 'none' | 'partial' | 'complete'

export interface PoSupplierItemRealization {
  ordered: number
  received: number
  closed: number
  remaining: number
}

export interface PoSupplierRealization extends PoSupplierItemRealization {
  status: PoSupplierRealizationStatus
  status_label: string
}

export interface PoSupplierTerminalRef {
  id_terminal: number
  nama_terminal: string
  id_cabang: number | null
  cabang?: { id_cabang: number; nama_cabang: string } | null
}

export interface PoSupplierItem {
  id: number
  product: SupplyProductRef | null
  volume: number
  unit_price: number
  amount: number
  tax_code: PoSupplierTaxCode | null
  tax_amount: number
  realization: PoSupplierItemRealization
  closed_at: string | null
  closer: { id: number; name: string } | null
  close_reason: string | null
  can_close: boolean
}

export interface PoSupplierIndexRow {
  id: number
  number: string | null
  po_date: string | null
  status: PoSupplierStatus
  status_label: string
  supplier: SupplierListOption | null
  terminal: PoSupplierTerminalRef | null
  payment_term: PoSupplierPaymentTerm
  payment_term_label: string
  total: number
  realization: PoSupplierRealization
  items_count: number
  can_update: boolean
  can_delete: boolean
  can_submit: boolean
  can_decide: boolean
  can_reopen: boolean
}

export interface PoSupplierVerificationRow extends Omit<PoSupplierIndexRow, 'can_reopen'> {
  submitted_by: { id: number; name: string } | null
  waiting_since: string | null
  active_step: { step_order: number; step_name: string | null } | null
  awaiting_my_decision: boolean
}

export interface PoSupplierDetail extends Omit<PoSupplierIndexRow, 'items_count'> {
  number_preview: string | null
  payment_term_days: number | null
  notes: string | null
  terms_and_conditions: string | null
  ppn_rate: number
  subtotal: number
  ppn_amount: number
  items: PoSupplierItem[]
  approval_steps: SalesConfirmationApprovalStep[]
  created_by: number | null
  creator: { id: number; name: string } | null
  created_at: string | null
  pdf_url: string | null
}

export type GoodsReceiptStatus = 'active' | 'cancelled'

export interface GoodsReceiptPoRef {
  id: number
  number: string | null
  supplier: { id: number; name: string } | null
  terminal: PoSupplierTerminalRef | null
}

export interface GoodsReceiptItem {
  id: number
  po_supplier_item_id: number
  product: SupplyProductRef | null
  product_differs_from_po: boolean
  received_volume: number
  unit_price: number
}

export interface GoodsReceiptIndexRow {
  id: number
  number: string
  received_at: string | null
  status: GoodsReceiptStatus
  status_label: string
  po_supplier_id: number
  po_supplier: GoodsReceiptPoRef | null
  total_volume: number
  items_count: number
}

export interface GoodsReceiptDetail extends Omit<GoodsReceiptIndexRow, 'items_count'> {
  received_by_name: string
  items: GoodsReceiptItem[]
  file: SupplierDocument | null
  cancelled_at: string | null
  cancelled_by: number | null
  canceller: { id: number; name: string } | null
  cancel_reason: string | null
  created_by: number | null
  creator: { id: number; name: string } | null
  created_at: string | null
  can_cancel: boolean
}

export interface StockBalanceRow {
  product: SupplyProductRef | null
  supplier: { id: number; name: string } | null
  on_order: number
  on_hand: number
  allocated: number
  in_transit: number
  blocked: number
}

export interface StockOverviewSupplier {
  id: number
  name: string
  on_hand: number
  on_order: number
}

export interface StockOverviewProduct {
  id: number
  name: string
  size: string | null
  on_hand: number
}

export interface StockOverviewTopSupplier {
  supplier: { id: number; name: string }
  ordered: number
  received: number
  received_ratio: number
}

export interface StockOverviewOpenPoRealization {
  ordered: number
  received: number
  closed: number
  remaining: number
  received_ratio: number
  top_suppliers: StockOverviewTopSupplier[]
}

export type StockOverviewActivityType =
  | 'goods_receipt_recorded'
  | 'goods_receipt_cancelled'
  | 'po_approved'
  | 'po_rejected'
  | 'po_item_closed'

export interface StockOverviewActivity {
  type: StockOverviewActivityType
  title: string
  detail: string | null
  actor: string | null
  occurred_at: string
  link: { type: 'goods_receipt' | 'po_supplier'; id: number }
}

export interface StockOverview {
  unit: string
  by_supplier: StockOverviewSupplier[]
  by_product: StockOverviewProduct[]
  open_po_realization: StockOverviewOpenPoRealization
  recent_activities: StockOverviewActivity[]
}

export interface PoSupplierIndexSummary {
  awaiting_goods_receipt: number;
  oldest_awaiting_days: number | null;
}
