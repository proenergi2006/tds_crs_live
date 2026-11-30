import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import type { PoCustomerIndexRow } from '@/types'

export type PoCustomerActionRecord = Pick<
  PoCustomerIndexRow,
  'id' | 'customer_po_number' | 'can_update' | 'status_key' | 'is_locked'
> & { can_edit?: boolean; can_submit_closure?: boolean }

export interface PoCustomerRowActionHandlers {
  remove: (record: PoCustomerActionRecord) => void
  submitClosure?: (record: PoCustomerActionRecord) => void
}

export function buildPoCustomerRowActions(
  record: PoCustomerActionRecord,
  handlers: PoCustomerRowActionHandlers,
): RowAction[] {
  const canModifyRow = record.can_edit
    ?? (record.can_update && !record.is_locked && ['draft', 'blocked'].includes(record.status_key))

  return [
    {
      key: 'edit',
      label: 'Edit',
      icon: 'Pencil',
      visible: canModifyRow,
      to: { name: 'po-customers.edit', params: { id: record.id } },
    },
    {
      key: 'submit-closure',
      label: 'Ajukan Penutupan',
      icon: 'Archive',
      visible: !!handlers.submitClosure && record.can_submit_closure === true,
      onClick: () => handlers.submitClosure?.(record),
    },
    {
      key: 'delete',
      label: 'Hapus',
      icon: 'Trash2',
      danger: true,
      visible: canModifyRow,
      onClick: () => handlers.remove(record),
    },
  ]
}
