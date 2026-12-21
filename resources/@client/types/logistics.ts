import type { ApiPaginatedResponse, ApiPaginationLinks, ApiPaginationMeta, ApiResponse } from './api'
import type { PoCustomerDeliveryProgress } from './commercial'
import type { components } from './generated/delivery-plan-allocation-submission'
import type { paths as InvoiceTouchpointPaths } from './generated/invoice-touchpoints'

type GeneratedSchemas = components['schemas']

export type DeliveryPlanStatus = GeneratedSchemas['DeliveryPlanStatus']

export type DeliveryPlanAllocationRequestStatus = GeneratedSchemas['AllocationRequestStatus']

export type DeliveryPlanVolumeReturnReason = GeneratedSchemas['VolumeReturnReason']

export type DeliveryPlanEventActor = NonNullable<GeneratedSchemas['ActorRef']>

export type DeliveryPlanAllocationRequest = GeneratedSchemas['AllocationRequest']

export type DeliveryPlanVolumeReturn = GeneratedSchemas['VolumeReturn']

export type DeliveryPlanAllocationAbilities = GeneratedSchemas['AllocationRequestAbilities']

export type DeliveryPlanItemVolumes = GeneratedSchemas['ItemVolumes']

export type DeliveryPlanBadgeVariant =
  | 'soft-pending'
  | 'soft-warning'
  | 'soft-primary'
  | 'soft-success'
  | 'soft-info'
  | 'soft-dark'

export type DeliveryOrderStatus = 'planned' | 'allocated' | 'ready' | 'in_transit' | 'delivered' | 'rejected'

export type DeliveryOrderBadgeVariant =
  | 'soft-pending'
  | 'soft-warning'
  | 'soft-success'
  | 'soft-info'
  | 'soft-dark'
  | 'soft-danger'

export interface DeliveryProduct {
  id: number
  name: string
  size: string | null
}

export interface DeliverySourceBranch {
  id: number
  name: string
}

export interface DeliveryCustomerRef {
  id: number
  company_name: string | null
}

export interface DeliveryPoCustomerRef {
  id: number
  customer_po_number: string
}

export interface DeliveryPlanLcr {
  id: number
  site_name: string | null
  address: string | null
  supports_vessel_delivery: boolean
  max_truck_capacity_min: number | null
  max_truck_capacity_max: number | null
}

export interface DeliveryPlanAbilities extends DeliveryPlanAllocationAbilities {
  update: boolean
  delete: boolean
  manage_trips: boolean
}

export interface DeliveryPlanTripSplit {
  planned_volume: number
  split_volume: number
  remaining: number
  is_complete: boolean
  trips_count: number
}

export interface DeliveryPlanItem extends DeliveryPlanItemVolumes {
  id: number
  po_customer_item_id: number
  product: DeliveryProduct | null
  source_branch: DeliverySourceBranch | null
}

export type DeliveryPlanTurn = 'procurement' | 'logistics'

export interface DeliveryPlanPoTransporter {
  state: 'none' | 'draft'
  id: number | null
}

export interface DeliveryPlanIndexSummary {
  created_volume_month: number
  created_volume_prev_month: number
  due_week_count: number
  due_week_not_ready_count: number
  logistics_count: number
  procurement_count: number
}

export interface DeliveryPlanIndexRow {
  id: number
  number: string
  planned_date: string
  status: DeliveryPlanStatus
  status_label: string
  is_overdue: boolean
  overdue_days: number | null
  turn: DeliveryPlanTurn | null
  allocation_rejected: boolean
  po_transporter: DeliveryPlanPoTransporter | null
  po_customer: DeliveryPoCustomerRef
  customer: DeliveryCustomerRef | null
  lcr: { id: number; site_name: string | null } | null
  items_count: number
  total_volume: number
  notes: string | null
  trip_progress?: DeliveryPlanIndexTripProgress | null
}

export interface DeliveryPlanIndexTripProgress {
  trips: number
  split_volume: number
  with_issued_po: number
  with_draft_po: number
  allocated: number
}

export interface DeliveryPlanTripProgress {
  trips: number
  dispatched: number
  delivered: number
  split_volume: number
  with_issued_po: number
  with_draft_po: number
}

export interface PoCustomerDeliveryPlan {
  id: number
  number: string
  planned_date: string
  status: DeliveryPlanStatus
  status_label: string
  turn: DeliveryPlanTurn | null
  notes: string | null
  lcr: DeliveryPlanLcr | null
  items: DeliveryPlanItem[]
  total_volume: number
  creator: { id: number; name: string } | null
  created_at: string | null
  updated_at: string | null
  trip_split: DeliveryPlanTripSplit
  allocation_request: DeliveryPlanAllocationRequest
  volume_returns: DeliveryPlanVolumeReturn[]
  trip_progress?: DeliveryPlanTripProgress
  abilities: DeliveryPlanAbilities
}

export interface DeliveryPlanDetail extends Omit<PoCustomerDeliveryPlan, 'turn'> {
  po_customer: DeliveryPoCustomerRef
  customer: DeliveryCustomerRef | null
}

export interface PoCustomerDeliveryItem {
  id: number
  product: DeliveryProduct | null
  source_branch: DeliverySourceBranch | null
  delivery_progress: PoCustomerDeliveryProgress
}

export interface PoCustomerDeliveryPlanning {
  po_customer: DeliveryPoCustomerRef
  items: PoCustomerDeliveryItem[]
  delivery_plans: PoCustomerDeliveryPlan[]
  abilities: { create: boolean }
}

export interface DeliveryLcrOption {
  id: number
  site_name: string | null
  address: string | null
  supports_vessel_delivery: boolean
}

export interface DeliveryPlanPayload {
  customer_lcr_id: number
  planned_date: string
  notes: string | null
  items: { po_customer_item_id: number; volume: string }[]
}

export interface DeliveryPlanForm {
  plannedDate: string
  lcrId: number | null
  notes: string
  volumes: Record<number, number>
}

export interface DeliveryPlanFormErrors {
  planned_date: string
  customer_lcr_id: string
  notes: string
  items: string
}

export interface DeliveryPlanFormRow {
  poCustomerItemId: number
  name: string
  caption: string | null
  available: number
  volume: number
  error: string
}

export type DeliveryScheduleStage = 'header' | 'split' | 'allocation' | 'transport' | 'loading' | 'pod'

export type DeliveryScheduleColumnKey =
  | 'no'
  | 'product'
  | 'volume'
  | 'location'
  | 'transporter'
  | 'type'
  | 'po'
  | 'rate'
  | 'unit'
  | 'driver'
  | 'planned_loading'
  | 'loaded_at'
  | 'loaded_volume'
  | 'received_at'
  | 'received_volume'
  | 'shrinkage'
  | 'invoice'

export type DeliveryScheduleRowInvoice = NonNullable<
  NonNullable<
    InvoiceTouchpointPaths['/api/delivery-plans/{deliveryPlan}/schedule']['get']['responses'][200]['content']['application/json']['data']['rows']
  >[number]['invoice']
>

export type DeliveryTransportType = 'truck' | 'vessel'

export interface DeliveryScheduleItem extends DeliveryPlanItemVolumes {
  delivery_plan_item_id: number
  product: DeliveryProduct | null
  source_branch: { id: number; name: string } | null
  split_volume: number
  remaining: number
  is_complete: boolean
}

export interface DeliveryScheduleHeader {
  id: number
  number: string
  status: DeliveryPlanStatus
  status_label: string
  planned_date: string | null
  notes: string | null
  po_customer: DeliveryPoCustomerRef
  customer: DeliveryCustomerRef | null
  lcr: {
    id: number
    site_name: string | null
    address: string | null
    truck_capacity: { min: number | null; max: number | null }
    supports_vessel_delivery: boolean | null
  } | null
  items: DeliveryScheduleItem[]
  allocation_request: DeliveryPlanAllocationRequest
  volume_returns: DeliveryPlanVolumeReturn[]
}

export type DeliveryProofResult = 'accepted' | 'rejected'

export interface DeliveryScheduleRowAbilities {
  dispatch: boolean
  cancel_dispatch: boolean
  record_pod: boolean
  verify_pod: boolean
  print_delivery_order: boolean
  edit_transport: boolean
}

export interface DeliveryScheduleRowPod {
  received_at: string | null
  received_volume: number | null
  shrinkage_volume: number | null
  result: DeliveryProofResult | null
  shrinkage_tolerance_percent: number | null
  verified: boolean
  has_document: boolean
  rejection_reason: string | null
  notes: string | null
}

export interface DeliveryScheduleRow {
  id: number
  number: string
  trip_no: number
  delivery_plan_item_id: number
  product: DeliveryProduct | null
  planned_volume: number
  status: DeliveryOrderStatus
  status_label: string
  is_locked: boolean
  stock_allocation: {
    id: number
    number: string | null
    status: StockAllocationStatus
    supplier: { id: number; name: string; address_missing: boolean } | null
  } | null
  transport: {
    transporter: { id: number; name: string | null } | null
    transport_type: DeliveryTransportType | null
    po_transporter: { id: number; number: string | null; status: PoTransporterStatus } | null
    rate: number | null
    unit: { truck_id: number | null; vessel_id: number | null; label: string } | null
    driver: { personnel_id: number; name: string } | null
    planned_loading_at: string | null
    planned_arrival_at: string | null
  }
  loading: { loaded_at: string | null; loaded_volume: number | null }
  pod: DeliveryScheduleRowPod
  abilities: DeliveryScheduleRowAbilities
  invoice?: DeliveryScheduleRowInvoice | null
}

export type DeliveryScheduleTab = 'ready' | 'in_transit' | 'done' | 'all'

export interface DeliveryScheduleListRow extends DeliveryScheduleRow {
  delivery_plan: { id: number; number: string; planned_date: string | null }
  po_customer: DeliveryPoCustomerRef
  customer: { company_name: string | null } | null
  destination: { site_name: string | null; address: string | null } | null
  branch: { id: number; name: string } | null
}

export interface DeliveryScheduleListMeta extends Omit<ApiPaginationMeta, 'links'> {
  counts: Record<DeliveryScheduleTab, number>
  transporter_options: { id: number; company_name: string }[]
  branch_options: { id: number; name: string }[]
}

export interface DeliveryScheduleListResponse extends ApiResponse<DeliveryScheduleListRow[]> {
  links: ApiPaginationLinks
  meta: DeliveryScheduleListMeta
}

export interface DeliveryScheduleAbilities extends DeliveryPlanAllocationAbilities {
  manage_trips: boolean
  allocate: boolean
  manage_transport: boolean
  record_loading: boolean
  record_pod: boolean
  view_detail: boolean
}

export interface DeliverySchedule {
  header: DeliveryScheduleHeader
  rows: DeliveryScheduleRow[]
  abilities: DeliveryScheduleAbilities
}

export type DeliveryScheduleResponse = ApiResponse<DeliverySchedule> & { meta?: { warnings?: string[] } }

export interface DispatchDeliveryOrderPayload {
  dispatched_at?: string
  truck_id?: number | null
  vessel_id?: number | null
  driver_personnel_id: number | null
  notes: string | null
}

export interface ProofOfDeliveryPayload {
  result: DeliveryProofResult
  received_at: string
  received_volume?: number
  rejection_reason?: string
  notes: string | null
}

export interface DispatchFormValues {
  unitId: number | null
  driverId: number | null
  useNow: boolean
  date: string
  time: string
  notes: string
}

export interface ProofFormValues {
  result: DeliveryProofResult
  receivedDate: string
  receivedTime: string
  receivedVolume: number
  rejectionReason: string
  notes: string
}

export interface DeliveryScheduleDraftRow {
  key: string
  id: number | null
  itemId: number
  volume: number | null
}

export interface ProgressBarSegment {
  id: number | string
  value: number
  class: string
  label?: string
  title?: string
}

export type SegmentedProgressTone = 'primary' | 'primary-soft' | 'warning' | 'danger' | 'muted'

export interface SegmentedProgressSegment {
  id: string
  label: string
  value: number
  tone: SegmentedProgressTone
}

export interface PoCustomerShipmentBreakdown {
  target: number
  delivered: number
  inTransit: number
  inTransitOrders: number
  notDeparted: number
  unplanned: number
  undelivered: number
  closed: number
  nextPlannedDate: string | null
  segments: ProgressBarSegment[]
}

export interface PoCustomerItemProgressView {
  total: number
  delivered: number
  plannedOnly: number
  remaining: number
  over: number
  closed: number
  segments: SegmentedProgressSegment[]
}

export type StockAllocationStatus = 'completed' | 'cancelled'

export type StockAllocationPlanTab = 'pending' | 'completed' | 'cancelled'

export interface StockBalance {
  product: { id: number; name: string; size: string | null } | null
  supplier: { id: number; name: string } | null
  on_hand: number | string
  on_order: number | string
  allocated: number | string
  in_transit: number | string
  blocked: number | string
}

export interface StockAllocationAbilities {
  cancel: boolean
}

export interface StockAllocationProduct {
  id: number
  label: string
}

export interface StockAllocationPlanRow {
  delivery_plan: { id: number; number: string; planned_date: string }
  lcr: { id: number; site_name: string } | null
  po_customer: { id: number; customer_po_number: string }
  customer: { company_name: string | null }
  products: StockAllocationProduct[]
  trips_total: number
  volume_total: number | string
  allocation: {
    id: number
    number: string
    supplier: { id: number; name: string } | null
    completed_at: string | null
  } | null
  cancelled_count: number
  cancelled_at: string | null
}

export interface StockAllocationPlanListMeta extends ApiPaginationMeta {
  plans_total: number
}

export interface StockAllocationRequirement {
  product: StockAllocationProduct
  volume: number | string
  trips: number
}

export interface StockAllocationTripRow {
  id: number
  number: string
  trip_no: number
  planned_volume: number | string
  product: StockAllocationProduct | null
  status: string
  status_label: string
  po_transporter: { id: number; number: string; status: string } | null
}

export interface StockAllocationActive {
  id: number
  number: string
  supplier: { id: number; name: string } | null
  completed_at: string | null
  completer: { id: number; name: string } | null
  lines: { product: StockAllocationProduct; volume: number | string }[]
  cancel_blocker: string | null
  abilities: StockAllocationAbilities
}

export interface StockAllocationHistoryEntry {
  id: number
  number: string
  supplier: { id: number; name: string } | null
  cancelled_at: string | null
  canceller: { id: number; name: string } | null
  cancel_reason: string | null
  lines: { product: StockAllocationProduct; volume: number | string }[]
}

export interface StockAllocationAllocateState {
  can_allocate: boolean
  blocker: string | null
}

export interface StockAllocationPlanItem extends DeliveryPlanItemVolumes {
  delivery_plan_item_id: number
  product: StockAllocationProduct | null
}

export interface StockAllocationPlanDetail {
  delivery_plan: { id: number; number: string; planned_date: string; status: string; status_label: string }
  lcr: { id: number; site_name: string; address: string | null } | null
  po_customer: { id: number; customer_po_number: string }
  customer: { company_name: string | null }
  volume_total: number | string
  split: { complete: boolean; plan_volume: number | string; split_volume: number | string }
  requirements: StockAllocationRequirement[]
  delivery_orders: StockAllocationTripRow[]
  allocation: StockAllocationActive | null
  history: StockAllocationHistoryEntry[]
  allocate: StockAllocationAllocateState
  items: StockAllocationPlanItem[]
  allocation_request: DeliveryPlanAllocationRequest
  volume_returns: DeliveryPlanVolumeReturn[]
  abilities: DeliveryPlanAllocationAbilities
}

export interface PlanSupplierLine {
  product: StockAllocationProduct
  onHand: number
  need: number
  short: number
}

export interface PlanSupplierOption {
  supplier: { id: number; name: string }
  ok: boolean
  lines: PlanSupplierLine[]
}

export type PoTransporterStatus = 'draft' | 'issued' | 'completed' | 'cancelled'

export type PoTransporterFilter = 'needs_action' | 'issued' | 'cancelled' | 'all'

export type PoTransporterWorklistStatus = PoTransporterStatus | 'waiting'

export interface PoTransporterWorklistRow {
  kind: 'po' | 'candidate'
  key: string
  id: number
  number: string | null
  status: PoTransporterWorklistStatus
  status_label: string
  transporter: { id: number; name: string | null } | null
  transport_type: DeliveryTransportType | null
  planned_date: string | null
  origins: { id: number; name: string }[]
  destination: { customer: string | null; site_name: string | null }
  delivery_plan: { id: number; number: string }
  po_customer: DeliveryPoCustomerRef | null
  trips_count: number
  pending_trips_count: number | null
  total_volume: number
  total: number | null
  issued_at: string | null
}

export interface PoTransporterWorklistMeta extends ApiPaginationMeta {
  needs_action_count: number
}

export interface PoTransporterWorklistResponse extends ApiPaginatedResponse<PoTransporterWorklistRow> {
  meta: PoTransporterWorklistMeta
}

export type TransportTypeCode = 'TRUCK' | 'VESSEL'

export type PoTransporterBasis = 'loco' | 'franco'

export type PoTransporterTransportSource = 'transport_tariff' | 'product_price' | 'pickup'

export interface PoTransporterOptionTransporter {
  id: number
  company_name: string
  transport_capability: string | null
}

export interface PoTransporterOptionTariff {
  id: number
  transporter_id: number
  transport_type: TransportTypeCode
  volume_class: { id: number; volume: number } | null
  rate: number
}

export interface PoTransporterQuotationLeg {
  transport_type: TransportTypeCode
  transporter_id: number | null
  transporter_name: string
  volume_class: number | null
  transport_tariff_id: number | null
  price: number
  usable: boolean
  unusable_reason: string | null
}

export interface PoTransporterOptionItem {
  delivery_plan_item_id: number
  product: DeliveryProduct | null
  transport_price: number
  transport_cogs: number | null
}

export interface PoTransporterOptionTrip {
  id: number
  number: string
  trip_no: number
  delivery_plan_item_id: number
  planned_volume: number
  status: DeliveryOrderStatus
  status_label: string
  po_transporter: { id: number; number: string | null; status: PoTransporterStatus } | null
  eligible: boolean
  reason: string | null
}

export interface PoTransporterOptions {
  basis: PoTransporterBasis
  transport_source: PoTransporterTransportSource | null
  transport_area: { id: number; name: string; label: string } | null
  default_ppn_rate: number
  transporters: PoTransporterOptionTransporter[]
  tariffs: PoTransporterOptionTariff[]
  items: PoTransporterOptionItem[]
  quotation_legs: PoTransporterQuotationLeg[]
  trips: PoTransporterOptionTrip[]
}

export interface PoTransporterTrip {
  id: number
  number: string
  trip_no: number
  product: DeliveryProduct | null
  planned_volume: number
  status: DeliveryOrderStatus
  status_label: string
  supplier: { id: number; name: string; address: string | null } | null
  unit: { truck_id: number | null; vessel_id: number | null; label: string } | null
  driver: { personnel_id: number; name: string | null } | null
  estimated_loading_at: string | null
  estimated_arrival_at: string | null
}

export interface PoTransporterLine {
  id: number
  transport_type: DeliveryTransportType
  transport_tariff: { id: number; transport_area: string | null; volume_class: number | null } | null
  rate: number
  volume: number
  amount: number
  trips: PoTransporterTrip[]
}

export interface PoTransporterDeliveryOrderRow {
  line: PoTransporterLine
  deliveryOrder: PoTransporterTrip
}

export type PoTransporterNextStepTone = 'normal' | 'warn' | 'danger'

export interface PoTransporterNextStep {
  title: string
  description: string
  tone: PoTransporterNextStepTone
}

export type PoTransporterDeliveryOrderTab = 'all' | 'unscheduled' | 'scheduled' | 'ready' | 'departed'

export interface PoTransporterRouteGroup {
  key: string | number
  supplier: string
  address?: string | null
  orderCount: number
  volume: number
}

export interface PoTransporterRouteDestination {
  siteName: string | null
  address: string | null
}

export interface PoTransporterAbilities {
  update: boolean
  delete: boolean
  issue: boolean
  cancel: boolean
  manage_transport_details: boolean
}

export interface PoTransporterDetail {
  id: number
  number: string | null
  status: PoTransporterStatus
  status_label: string
  transport_type: DeliveryTransportType | null
  transporter: { id: number; name: string | null }
  delivery_plan: {
    id: number
    number: string
    planned_date: string | null
    lcr: { site_name: string | null; address: string | null } | null
    po_customer: DeliveryPoCustomerRef
    customer: { company_name: string | null } | null
  }
  lines: PoTransporterLine[]
  subtotal: number
  ppn_rate: number
  ppn_amount: number
  total: number
  notes: string | null
  issued_at: string | null
  issuer: { id: number; name: string } | null
  cancelled_at: string | null
  canceller: { id: number; name: string } | null
  cancel_reason: string | null
  warnings: string[]
  abilities: PoTransporterAbilities
}

export interface PoTransporterPayload {
  transporter_id: number
  transport_type: TransportTypeCode
  transport_tariff_id?: number
  manual_rates?: { delivery_plan_item_id: number; rate: number }[]
  trip_ids: number[]
}

export interface DeliveryOrderTransportPayload {
  truck_id?: number | null
  vessel_id?: number | null
  driver_personnel_id?: number | null
  estimated_loading_at?: string | null
  estimated_arrival_at?: string | null
}

export type PoTransporterBadgeVariant =
  | 'soft-secondary'
  | 'soft-pending'
  | 'soft-success'
  | 'soft-warning'
  | 'soft-danger'
  | 'soft-dark'

export type PoTransporterRateMode = 'tariff' | 'manual'

export type PoTransporterRateVariant = PoTransporterRateMode | 'franco'

export interface PoTransporterFormInput {
  transporterId: number
  transportType: TransportTypeCode
  rateMode: PoTransporterRateMode
  tariffId: number | null
  tripIds: number[]
}

export interface LogisticMasterRow {
  id: number
  name?: string | null
  license_plate?: string | null
  is_active: boolean
  transporter: { id: number; company_name: string } | null
}

export interface DeliveryOrderTransportFormValues {
  unitId: number | null
  driverId: number | null
  loadingDate: string
  loadingTime: string
  arrivalDate: string
  arrivalTime: string
}
