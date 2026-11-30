import type {
  PoTransporterBadgeVariant,
  PoTransporterFilter,
  PoTransporterWorklistStatus,
} from '@/types'

const STATUS_BADGE_VARIANT: Record<PoTransporterWorklistStatus, PoTransporterBadgeVariant> = {
  waiting: 'soft-warning',
  draft: 'soft-secondary',
  issued: 'soft-success',
  completed: 'soft-dark',
  cancelled: 'soft-danger',
}

export const PO_TRANSPORTER_FILTER_TABS: { value: PoTransporterFilter; label: string }[] = [
  { value: 'all', label: 'Semua' },
  { value: 'needs_action', label: 'Perlu tindakan' },
  { value: 'issued', label: 'Terbit' },
  { value: 'cancelled', label: 'Dibatalkan' },
]

export function poTransporterStatusBadgeVariant(status: PoTransporterWorklistStatus): PoTransporterBadgeVariant {
  return STATUS_BADGE_VARIANT[status]
}
