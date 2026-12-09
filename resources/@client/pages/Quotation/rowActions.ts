import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import { useAuthStore } from '@/stores/auth'
import { canManageQuotationBrand } from '@/utils/quotation-brand'
import type { QuotationIndexRow } from '@/types'

export type QuotationActionRecord = Pick<
  QuotationIndexRow,
  'id' | 'nomor_penawaran' | 'user_id' | 'display_status' | 'brand' | 'is_period_expired'
>

export interface QuotationRowActionHandlers {
  remove: (record: QuotationActionRecord) => void
}

export function buildQuotationRowActions(
  record: QuotationActionRecord,
  handlers: QuotationRowActionHandlers,
): RowAction[] {
  const auth = useAuthStore()
  const canManageBrand = canManageQuotationBrand(auth.can, record.brand)

  const canModifyDraft =
    record.display_status === 'draft' && Number(record.user_id) === Number(auth.user?.id) && canManageBrand
  const canEditRejected =
    record.display_status === 'rejected' &&
    !record.is_period_expired &&
    Number(record.user_id) === Number(auth.user?.id) &&
    canManageBrand
  const canCreatePoCustomerFrom = record.display_status === 'approved' && !record.is_period_expired && canManageBrand

  return [
    {
      key: 'edit',
      label: 'Edit',
      icon: 'Edit',
      to: { name: 'quotations.edit', params: { id: record.id } },
      visible: canModifyDraft || canEditRejected,
    },
    {
      key: 'create-po-customer',
      label: 'Buat PO Customer',
      icon: 'ShoppingCart',
      to: { name: 'po-customers.create', query: { quotation_id: record.id } },
      visible: canCreatePoCustomerFrom,
    },
    {
      key: 'delete',
      label: 'Hapus',
      icon: 'Trash2',
      danger: true,
      onClick: () => handlers.remove(record),
      visible: canModifyDraft,
    },
  ]
}
