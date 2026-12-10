import type { TransportLegType } from './commercial'
import type { BranchListOption } from './supply'

export interface TransportMarginRow {
  id: number
  price_period_id: number
  branch: { id: number; name: string }
  product: { id: number; nama_produk: string; ukuran: string | null }
  cogs_transport_price: string | null
  margin_transport_amount: string | null
  suggested_oat: number | null
  is_ended: boolean
  updated_at: string | null
  updated_by: string | null
}

export interface TransportMarginPeriod {
  id: number
  start_date: string
  end_date: string
  is_ended: boolean
  franco_count: number
  filled_count: number
}

export interface TransportTariffCheck {
  id: number
  transport_type: TransportLegType
  transporter_id: number
  transport_area_id: number
  volume_id: number
  available: boolean
  price: string | null
}

export interface TransportTariffOption {
  id: number
  transport_type: TransportLegType
  transporter: { id: number; name: string }
  transport_area: { id: number; label: string }
  volume: { id: number; volume: string }
  available: boolean
  price: string | null
}

export interface TransportTariffIndexSummary {
  areas_without_active_tariff: number;
  areas_total: number;
}

export type DocumentType = 'qt' | 'so' | 'sa' | 'pot' | 'do' | 'sj' | 'po' | 'gr'

export interface Cabang extends BranchListOption {
  is_active: boolean
  inisial_cabang: string
  inisial_segel: string | null
  catatan_cabang: string | null
  created_time: string | null
  created_by: string | null
  lastupdate_time: string | null
  lastupdate_by: string | null
}

export interface Terminal {
  id_terminal: number
  nama_terminal: string
  id_cabang: number | null
  kategori_terminal: string | null
  inisial: string | null
  lokasi: string | null
  telp_terminal: string | null
  alamat: string | null
  fax: string | null
  pic: string | null
  cabang?: { id_cabang: number; nama_cabang: string } | null
  can_update: boolean
  can_delete: boolean
}

export interface TerminalListOption {
  id_terminal: number
  nama_terminal: string
  id_cabang: number | null
  inisial: string | null
}

export interface TerminalPayload {
  nama_terminal: string
  id_cabang: number | null
  kategori_terminal: string
  inisial: string | null
  lokasi: string | null
  telp_terminal: string | null
  alamat: string | null
  fax: string | null
  pic: string | null
}
