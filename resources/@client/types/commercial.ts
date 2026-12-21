import type { components as InvoiceTouchpointComponents } from './generated/invoice-touchpoints'

export type QuotationBrand = 'tds' | 'proenergi'

export type QuotationPriceTier = 'tier_1' | 'tier_2' | 'tier_3'

export type QuotationStatus ='draft' | 'waiting_verification' | 'approved' | 'rejected'

export type QuotationDisplayStatus = 'draft' | 'waiting_verification' | 'approved' | 'rejected'

export type QuotationPeriodStatus = 'active' | 'expired'

export type TransportBasis = 'loco' | 'franco'

export type TransportMode = 'tariff' | 'pickup'

export type TransportLegType = 'VESSEL' | 'TRUCK'

export interface QuotationTransport {
  id: number
  transport_type: TransportLegType
  transport_tariff_id: number
  transporter_id: number | null
  transport_area_id: number | null
  volume_id: number | null
  transporter: { company_name: string } | null
  transport_area: {
    name: string
    provinsi: { nama_provinsi: string } | null
    kabupaten: { nama_kabupaten: string } | null
    province: { name: string } | null
    regency: { name: string } | null
  } | null
  volume: { id: number; volume: number } | null
  price: string | null
  rate?: string | null
  margin?: string | null
}

export interface QuotationItemLine {
  product_id: string
  source_branch_id: string
  product_price_id: number | null
  source_name: string
  quantity: number
  unit_price: number
  harga_price_list: number
  cogs_basis: TransportBasis | null
  transport_price: number | null
  saved_transport_price: number | null
  refund: number
  other_cost: number
}

export interface QuotationIndexRowItem {
  product: {
    nama_produk: string
    ukuran: { nama_ukuran: string } | null
  } | null
}

export interface QuotationIndexRow {
  id: number
  nomor_penawaran: string | null
  keterangan: string | null
  user_id: number
  display_status: QuotationDisplayStatus
  display_status_label: string
  is_period_expired: boolean
  period_status: QuotationPeriodStatus
  brand: QuotationBrand
  sampai_dengan: string | null
  created_at: string | null
  total_volume: number | string | null
  dpp: number
  price_tier?: QuotationPriceTier | null
  verifier_role?: string | null
  can_verify: boolean
  customer: { id_customer: number; company_name: string } | null
  marketing: { name: string } | null
  lokasi_pengiriman: string | null
  items: QuotationIndexRowItem[]
}

export interface QuotationRefundLine {
  product_name: string
  volume: number
  refund: number
  other_cost: number
  refund_total: number
}

export interface PoCustomerRefundLine extends QuotationRefundLine {
  po_customer_item_id: number
  source_branch_name: string | null
  refund_per_unit: number
}

export interface QuotationRefundSummary {
  lines: QuotationRefundLine[]
  total: number
}

export interface QuotationPriceSummaryData {
  itemCount: number
  totalVolume: number | null
  material: number | null
  transport: number | null
  dpp: number | null
  ppnRate: number
  ppn: number | null
  total: number | null
}

export interface QuotationApprovalStep {
  title: string
  description: string | null
  status: 'completed' | 'active' | 'pending' | 'rejected'
  status_text?: string | null
  note?: string | null
  approval_status?: 'pending' | 'approved' | 'rejected' | 'cancelled' | null
  timestamp: string | null
}

export interface QuotationApprovalAttempt {
  label: string | null
  steps: QuotationApprovalStep[]
}

export interface QuotationDetailItem {
  id: number
  product_id: number | string
  quantity: number | string
  unit_price: number | string
  transport_price: number | string | null
  final_price: number | string
  final_total: number | string
  refund: string
  other_cost: string
  refund_per_unit: number
  refund_total: number
  cogs_basis: TransportBasis | null
  source_branch: { id: number; nama_cabang: string } | null
  product: {
    id_produk: number
    nama_produk: string
    ukuran: { nama_ukuran: string; satuan: { nama_satuan: string } | null } | null
  } | null
  price_tier?: QuotationPriceTier | null
  tier_limits?: QuotationTierLimits | null
  below_ceo_limit?: boolean
  cogs_material_price?: number | null
  margin_net_per_unit?: number | null
  transport_snapshot?: { cogs?: number | string | null; margin?: number | string | null } | null
}

export interface QuotationTierLimits {
  price_list?: number | string | null
  bm_price?: number | string | null
  om_price?: number | string | null
  ceo_price?: number | string | null
}

export interface QuotationDetail {
  id: number
  nomor_penawaran: string | null
  status: QuotationStatus
  display_status: QuotationDisplayStatus
  display_status_label: string
  is_period_expired: boolean
  period_status: QuotationPeriodStatus
  has_po_customer: boolean
  brand: QuotationBrand | null
  brand_label: string | null
  masa_berlaku: string | null
  sampai_dengan: string | null
  type_pengiriman: string | null
  metode: string | null
  lokasi_pengiriman: string | null
  keterangan: string | null
  tipe_pembayaran: string | null
  acuan_pembayaran: string | null
  dp_persen: number | string | null
  dp_keterangan: string | null
  repayment_persen: number | string | null
  repayment_hari: number | string | null
  order_method: string | null
  toleransi_penyusutan: number | string | null
  abrasi: string | null
  refund_total: number
  catatan: string | null
  syarat_ketentuan: string | null
  transport_basis: TransportBasis | null
  transport_mode: TransportMode | null
  can_edit_details: boolean
  can_reopen: boolean
  can_manage: boolean
  can_verify: boolean
  verifier_role?: string | null
  price_tier?: QuotationPriceTier | null
  below_ceo_limit?: boolean
  created_by_name: string | null
  submitted_at: string | null
  margin_material_total?: number | null
  margin_transport_total?: number | null
  margin_total?: number | null
  margin_net_total?: number | null
  margin_net_percent?: number | null
  customer: { company_name: string; head_office_address: { address_line: string | null } | null } | null
  customer_contact: { id_contact: number; full_name: string | null; position: string | null; mobile: string | null } | null
  branch: { nama_cabang: string } | null
  transports: QuotationTransport[]
  items: QuotationDetailItem[]
  subtotal_material: number
  transport_total: number
  dpp: number
  ppn_rate: number
  ppn: number
  total: number
  approval_attempts: QuotationApprovalAttempt[]
}

export type PoCustomerStatusKey = 'draft' | 'blocked' | 'in_progress' | 'approved' | 'closed'

export type PoCustomerInProgressStepKey = 'waiting_af' | 'waiting_bm' | 'rejected'

export type PoCustomerPaymentType = 'CBD' | 'COD' | 'CREDIT'

export type SalesConfirmationStatus = 1 | 2 | 4 | 5

export interface PoCustomerDeliveryProgress {
  ordered: number
  closed: number
  planned: number
  ready: number
  remaining_to_plan: number
}

export interface PoCustomerItem {
  id: number
  quotation_item_id: number
  product: { id: number; name: string; size: string | null } | null
  source_branch: { id: number; name: string } | null
  quantity_quoted: number
  volume: number
  closed_volume: number
  unit_price: number
  transport_price: number
  final_price: number
  line_total: number
  delivery_progress?: PoCustomerDeliveryProgress
}

export interface PoCustomerTotals {
  volume: number
  material_subtotal: number
  transport_total: number
  dpp: number
  ppn_rate: number
  ppn: number
  grand_total: number
}

export interface PoCustomerCustomerRef {
  id_customer: number
  customer_code: string | null
  company_name: string | null
}

export type PoCustomerDisplayStatus = 'draft' | 'in_review' | 'approved'

export type PoCustomerStatusFlag = 'blocked' | 'closed'

export interface PoCustomerIndexRow {
  id: number
  customer_po_number: string | null
  customer_po_date: string | null
  estimated_delivery_date: string | null
  status_key: PoCustomerStatusKey
  status_label: string
  progress_step: PoCustomerInProgressStepKey | null
  progress_step_label: string | null
  returned_note: string | null
  display_status: PoCustomerDisplayStatus
  display_status_label: string
  status_flag: PoCustomerStatusFlag | null
  payment_type: PoCustomerPaymentType | null
  payment_type_label: string | null
  customer: PoCustomerCustomerRef | null
  quotation: { id: number; nomor_penawaran: string | null; brand: QuotationBrand | null } | null
  total_volume: number
  total_value: number
  delivery_progress: PoCustomerDeliveryProgress
  delivery_plans_count: number
  items_count: number
  is_locked: boolean
  can_update: boolean
}

export type PoCustomerQueueTab = "needs_action" | "all";

export interface PoCustomerIndexSummary {
  total_count: number
  total_value: number
  running_volume: number
  unplanned_volume: number
  overdue_count: number
  awaiting_sc_count: number
  needs_action: number
}

export type DeliveryPlanningFilter = 'open' | 'complete'

export type PoCustomerException = 'blocked' | 'sc_rejected'

export type PoCustomerProgressStepKey =
  | 'po_customer'
  | 'sales_confirmation'
  | 'delivery_plan'
  | 'plan_trip'
  | 'stock_allocation'
  | 'po_transporter'
  | 'delivery_schedule'
  | 'pod'
  | 'invoice'

export type PoCustomerProgressStepState = 'done' | 'current' | 'todo'

export interface PoCustomerProgressStep {
  key: PoCustomerProgressStepKey
  label: string
  state: PoCustomerProgressStepState
  detail: string | null
}

export interface PoCustomerProgressDelivery {
  ordered: number
  planned: number
  in_transit: number
  delivered: number
  plans_count: number
  trips_count: number
  next_planned_date: string | null
  closed: number
  not_departed: number
  undelivered: number
  in_transit_orders_count: number
}

export type PoCustomerScStepState = 'done' | 'current' | 'todo' | 'blocked' | 'rejected'

export interface PoCustomerScStepView {
  key: 'created' | 'submitted' | 'admin_verification' | 'bm_verification' | 'approved'
  title: string
  state: PoCustomerScStepState
  lines: string[]
}

export interface PoCustomerProgressItem {
  po_customer_item_id: number
  ordered: number
  planned: number
  delivered: number
}

export interface PoCustomerProgress {
  steps: PoCustomerProgressStep[]
  delivery: PoCustomerProgressDelivery
  items: PoCustomerProgressItem[]
}

export type PoCustomerNextActionKey = 'process_sc' | 'reprocess_sc' | 'edit_po' | 'open_sc' | 'plan_delivery'

export interface PoCustomerNextAction {
  key: PoCustomerNextActionKey
  tone: 'info' | 'warning'
  title: string
  description: string
  actions: { key: PoCustomerNextActionKey; label: string; primary: boolean }[]
}

export interface PoCustomerCreditPosition {
  limit: number
  ar_outstanding: number
  order_value: number
  remaining_after_order: number
  is_over_limit: boolean
}

export type PoCustomerClosureStatus = 'pending' | 'approved' | 'rejected'

export interface PoCustomerClosure {
  id: number
  po_customer_id: number
  status: PoCustomerClosureStatus
  status_label: string
  reason: string
  revised_customer_po_number: string | null
  revised_customer_po_file_path: string | null
  revised_customer_po_file_name: string | null
  created_by: number | null
  created_at: string | null
  creator: { id: number; name: string } | null
  approval_steps: SalesConfirmationApprovalStep[]
  can_decide: boolean
  po_customer?: {
    id: number
    customer_po_number: string | null
    customer: { customer_code: string | null; company_name: string | null } | null
    brand: QuotationBrand | null
  }
}

export type PoCustomerBilling = InvoiceTouchpointComponents['schemas']['PoCustomerBilling']

export interface PoCustomerDetail {
  id: number
  customer_id: number
  quotation_id: number
  customer_po_number: string | null
  customer_po_date: string | null
  estimated_delivery_date: string | null
  payment_type: PoCustomerPaymentType | null
  payment_type_label: string | null
  payment_term_days: number | null
  customer_po_file_path: string | null
  customer_po_file_name: string | null
  status_key: PoCustomerStatusKey
  status_label: string
  progress_step: PoCustomerInProgressStepKey | null
  progress_step_label: string | null
  returned_note: string | null
  is_locked: boolean
  sc_process_state: string | null
  created_by: number | null
  created_at: string | null
  creator: { id: number; name: string } | null
  customer: PoCustomerCustomerRef | null
  quotation: {
    id: number
    nomor_penawaran: string | null
    brand: QuotationBrand | null
    masa_berlaku: string | null
    sampai_dengan: string | null
    transport_basis: TransportBasis | null
    metode: string | null
    acuan_pembayaran: string | null
    customer_contact: { full_name: string | null; position: string | null; phone: string | null; mobile: string | null } | null
    approved_by: { name: string; role: string | null } | null
    price_tier: QuotationPriceTier | null
    refund_lines: PoCustomerRefundLine[]
    refund_total: number
    can_view: boolean
  } | null
  items: PoCustomerItem[]
  totals: PoCustomerTotals
  sales_confirmation: {
    id: number
    disposisi: SalesConfirmationStatus
    disposisi_label: string
    admin_submitted_by: string | null
    admin_submitted_at: string | null
    approval_steps: SalesConfirmationApprovalStep[]
  } | null
  closure: PoCustomerClosure | null
  closures: PoCustomerClosure[]
  can_submit_closure: boolean
  can_update: boolean
  can_edit: boolean
  exception: PoCustomerException | null
  progress: PoCustomerProgress
  next_action: PoCustomerNextAction | null
  credit_position: PoCustomerCreditPosition | null
  billing?: PoCustomerBilling
}

export type SalesConfirmationQueueTab = "needs_action" | "all";

export interface SalesConfirmationQueueSummary {
  needs_action: number;
  pending_admin: number;
  in_approval: number;
  blocked: number;
  confirmed: number;
  rejected: number;
}

export interface SalesConfirmationIndexRow {
  id: number
  customer_po_number: string | null
  customer_po_date: string | null
  customer: { customer_code: string | null; company_name: string | null } | null
  quotation: { nomor_penawaran: string | null } | null
  marketing_name: string | null
  disposisi: SalesConfirmationStatus | null
  disposisi_text: string | null
  disposisi_time: string | null
  sc_process_state: string | null
  total_volume: number
  total_value: number
}

export type SalesConfirmationApprovalStepStatus = 'pending' | 'approved' | 'rejected' | 'cancelled'

export interface SalesConfirmationApprovalStep {
  step_order: number
  step_name: string | null
  status: SalesConfirmationApprovalStepStatus | null
  actor_name: string | null
  acted_at: string | null
  decision_note: string | null
}

export interface SalesConfirmationApprovalFlow {
  current_step_order: number | null
  can_decide: boolean
  steps: SalesConfirmationApprovalStep[]
}

export interface SalesConfirmationAdminAttachment {
  path: string
  original_name: string | null
  url: string | null
  size_bytes: number | null
}

export interface SalesConfirmationQuotationItem {
  id: number
  produk: string | null
  ukuran: string | null
  satuan: string | null
  quantity: number
  unit_price: number
  transport_price: number
  final_price: number
  final_total: number
}

export interface SalesConfirmationQuotationApproval {
  step_order: number
  step_name: string | null
  status: string
  actor_name: string | null
  acted_at: string | null
}

export interface SalesConfirmationQuotation {
  nomor_penawaran: string
  marketing_name: string | null
  id?: number
  brand?: QuotationBrand | null
  masa_berlaku?: string | null
  sampai_dengan?: string | null
  dpp?: number
  subtotal_material?: number
  transport_total?: number
  total_volume?: number
  ppn_rate?: number
  total_harga_ppn?: number
  tipe_pembayaran?: string | null
  repayment_hari?: number | string | null
  type_pengiriman?: string | null
  metode?: string | null
  lokasi_pengiriman?: string | null
  refund_lines?: PoCustomerRefundLine[]
  refund_total?: number
  items?: SalesConfirmationQuotationItem[]
  approvals?: SalesConfirmationQuotationApproval[]
}

export interface SalesConfirmationDetail {
  po_customer: {
    id: number
    customer_po_number: string | null
    customer_po_date: string | null
    estimated_delivery_date: string | null
    payment_type: PoCustomerPaymentType | null
    payment_type_label: string | null
    payment_term_days: number | null
    customer_po_file_path: string | null
    customer_po_file_name: string | null
    created_by: number | null
    created_at: string | null
    creator: { id: number; name: string } | null
    totals: PoCustomerTotals
    items: PoCustomerItem[]
  }
  customer: { id_customer: number; customer_code: string | null; company_name: string | null; credit_limit: number }
  quotation: SalesConfirmationQuotation
  credit: {
    approved_top: number | null
    nilai_order_ppn: number
    sisa_limit_setelah_order: number
    gate: {
      type: 'cbd_cod' | 'auto' | 'unblock'
      unblock: { requested_by_name: string | null; requested_at: string | null; reason: string | null } | null
    }
  }
  arnya: Record<string, number | null>
  sc: { disposisi: SalesConfirmationStatus; disposisi_label: string; disposisi_time: string }
  sc_header: Record<string, number> | null
  approval: {
    adm_result: number
    adm_summary: string | null
    adm_result_date: string | null
    adm_pic: string | null
    adm_attachments: SalesConfirmationAdminAttachment[]
  } | null
  approval_flow: SalesConfirmationApprovalFlow | null
}

export type UnblockRequestedBy = { id: number; name: string; role_name: string | null }

export type UnblockAttachment = { path: string; original_name: string; size_bytes: number | null }

export type UnblockRequest = {
  id: number
  po_customer_id: number
  reason: string | null
  attachments: UnblockAttachment[]
  status: string | null
  status_label: string | null
  requested_by: UnblockRequestedBy | null
  created_at: string | null
}

export type UnblockContextPoCustomer = {
  id: number
  customer_po_number: string | null
  customer: { customer_code: string | null; company_name: string | null } | null
  nilai_order: number
  current_credit_limit: number
  exposure: number
  headroom: number
  status_key: PoCustomerStatusKey | null
  status_label: string | null
}

export type UnblockContext = { po_customer: UnblockContextPoCustomer }

export interface QuotationIndexSummary {
  ready_for_po_customer: number;
  expiring_soon: number;
  expiring_soon_days: number;
  ready_value: number;
  converted_to_po_customer: number;
  active_period_approved: number;
  active_period_pending: number;
  my_draft_active: number;
  my_rejected: number;
}

export interface ArAgingIndexSummary {
  ar_total: number;
  overdue_total: number;
  overdue_90_plus_total: number;
  overdue_customers_90_plus: number;
  last_updated_at: string | null;
  last_updated_by: string | null;
}

export type ArBucketKey =
  | 'outstanding_current'
  | 'overdue_1_30'
  | 'overdue_31_60'
  | 'overdue_61_90'
  | 'overdue_90_plus'

export type CustomerTabState = "empty" | "in_progress" | "complete" | "rejected";

export interface CustomerTabStatus {
  data_customer: CustomerTabState;
  review: CustomerTabState;
  credit: CustomerTabState;
  lcr: CustomerTabState;
}

export type CustomerDetailTabKey = "overview" | "data" | "review" | "credit" | "lcr";

export type CustomerVerificationState = "in_review" | "approved" | "rejected";

export interface CustomerUserRef {
  id: number;
  name: string;
}

export interface CustomerLatestVerification {
  id_verification: number;
  status: CustomerVerificationState;
  reject_note: string | null;
  submitted_at: string | null;
  reviewed_at: string | null;
  submitted_by: CustomerUserRef | null;
  reviewed_by: CustomerUserRef | null;
}

export type CustomerVerificationQueueTab = "needs_action" | "all";

export interface CustomerVerificationCustomerRef {
  id_customer: number;
  company_name: string;
  customer_code: string | null;
}

export interface CustomerVerificationQueueRow {
  id_verification: number;
  customer: CustomerVerificationCustomerRef;
  status: CustomerVerificationState;
  status_label: string;
  is_scheduled: boolean;
  submitted_at: string | null;
  submitted_by: CustomerUserRef | null;
  reviewed_at: string | null;
  reviewed_by: CustomerUserRef | null;
}

export interface CustomerVerificationQueueSummary {
  needs_action: number;
  all: number;
}

export interface CustomerVerificationQueueResponse {
  data: CustomerVerificationQueueRow[];
  meta: {
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    summary?: CustomerVerificationQueueSummary;
  };
}

export interface CustomerVerificationHistoryRow {
  id_verification: number;
  status: CustomerVerificationState;
  status_label: string;
  is_scheduled: boolean;
  submitted_at: string | null;
  submitted_by: CustomerUserRef | null;
  reviewed_at: string | null;
  reviewed_by: CustomerUserRef | null;
  reject_note: string | null;
  requested_limit_snapshot: number | null;
  requested_top_snapshot: number | null;
  approved_limit: number | null;
  approved_top: number | null;
}

export interface CustomerVerificationHistoryResponse {
  customer: CustomerVerificationCustomerRef;
  data: CustomerVerificationHistoryRow[];
}

export interface CustomerArBuckets {
  current: number;
  d1_30: number;
  d31_60: number;
  d61_90: number;
  d90_plus: number;
}

export interface CustomerCreditPosition {
  limit: number | null;
  ar_total: number;
  ar_buckets: CustomerArBuckets;
  headroom: number | null;
  is_over_limit: boolean;
  has_ar_data: boolean;
  ar_updated_at: string | null;
  ar_updated_by: CustomerUserRef | null;
}

export type CustomerTabMissingKey =
  | "corporate"
  | "address"
  | "payment"
  | "contact"
  | "documents"
  | "review_answers"
  | "credit_request"
  | "lcr_sites"
  | "lcr_approval";

export interface CustomerTabMissing {
  data_customer: CustomerTabMissingKey[];
  review: CustomerTabMissingKey[];
  credit: CustomerTabMissingKey[];
  lcr: CustomerTabMissingKey[];
}

export interface CustomerLcrSummary {
  total: number
  approved: number
  in_progress: number
  rejected: number
  not_started: number
}

export type CustomerDataSection = 'corporate' | 'address' | 'payment'

export type CustomerDocumentHighlightTarget = 'corporate' | 'addresses' | 'payment'

export interface CustomerCorporateDraft {
  company_name: string
  parent_company: string
  phone: string
  email: string
  website: string
  business_type: string
  business_type_other: string
  ownership_type: string
  ownership_type_other: string
  inco_terms: string
  inco_terms_other: string
}

export interface CustomerAddressDraft {
  address_line: string
  province_id: string
  regency_id: string
  district_id: string
  village_id: string
  postal_code: string
  province_name: string
  regency_name: string
  district_name: string
  village_name: string
}

export interface CustomerPaymentDraft {
  payment_schedule: string
  payment_schedule_other: string
  payment_method: string
  payment_method_other: string
  invoice: boolean
  extra_notes: string
  bank_name: string
  account_number: string
  bank_address: string
  currency: string
  credit_facility: boolean
  creditor: string
  payment_term: string
  payment_term_days: number | null
  payment_term_basis: string
}

export interface CustomerDataDraft {
  corporate: CustomerCorporateDraft
  address: {
    head_office: CustomerAddressDraft
    npwp: CustomerAddressDraft
  }
  payment: CustomerPaymentDraft
}

export interface CustomerDocumentContact {
  full_name: string | null
  position: string | null
  phone: string | null
  mobile: string | null
  email: string | null
  id_lcr: number | null
}

export interface CustomerDocumentOtherAddress {
  type_label: string
  address_line: string
  province: string
  regency: string
  district: string
  village: string
  postal_code: string
}

export interface CustomerDocumentModel {
  corporate: {
    company_name: string
    parent_company: string
    website: string
    ownership: string
    email: string
    business_type: string
    phone: string
    inco_terms: string
  }
  addresses: {
    head_office: string
    npwp: string
    others: CustomerDocumentOtherAddress[]
  }
  contacts: {
    no: number
    name: string
    position: string
    phones: string[]
    email: string
  }[]
  payment: null | {
    calculate_method: string
    payment_method: string
    payment_method_other: string
    payment_term: string
    term_days: string
    term_basis: string
    bank_name: string
    account_number: string
    bank_address: string
    currency: string
    credit_facility: boolean
    creditor: string
    extra_notes: string
  }
  marketing_name: string
}

export type CustomerDocumentRowStatus = 'empty' | 'stored' | 'staged' | 'uploading' | 'broken'

export interface CustomerCompanyNameMatch {
  id_customer: number
  company_name: string
  marketing: { id: number | null; name: string | null }
}

export interface CustomerCompanyNameCheck {
  available: boolean
  matches: CustomerCompanyNameMatch[]
}

export interface CustomerOnboardingLink {
  already_exists: boolean
  token: string
  expires_at: string
  link: string
}

export interface QuotationFormChecklistItem {
  key: string
  label: string
  anchor: string
  complete: boolean
  detail: string
  optional?: boolean
}

export interface MarketingCustomerSummary {
  total: number;
  verified: number;
  unverified: number;
}

export interface MarketingQuotationSummary {
  total: number;
  approved: number;
  unapproved: number;
  converted_to_po_customer: number;
  ready_for_po_customer: number;
  my_draft_active: number;
  my_rejected: number;
  expiring_soon: number;
  expiring_soon_days: number;
  ready_value: number;
}

export type MarketingActivityType = "customer_created" | "penawaran_created" | "penawaran_status_changed";

export interface MarketingActivity {
  type: MarketingActivityType;
  subject_type: "quotation" | "customer";
  subject_id: number;
  subject_label: string;
  status: string | null;
  occurred_at: string;
}

export type MarketingActionReason = "expiring" | "rejected" | "draft";

export interface MarketingActionItem {
  quotation_id: number;
  nomor_penawaran: string | null;
  customer_name: string | null;
  keterangan: string | null;
  reason: MarketingActionReason;
  dpp: number;
  sampai_dengan: string | null;
  occurred_at: string | null;
  days_left: number | null;
}

export interface MarketingDashboardSummary {
  customers: MarketingCustomerSummary;
  quotations: MarketingQuotationSummary;
  recent_activities: MarketingActivity[];
  action_items: MarketingActionItem[];
}
