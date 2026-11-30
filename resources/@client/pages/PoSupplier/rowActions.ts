import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import type { PoSupplierIndexRow } from '@/types'

export type PoSupplierActionRecord = Pick<
  PoSupplierIndexRow,
  'id' | 'number' | 'can_update' | 'can_delete' | 'can_submit'
> & { pdf_url?: string | null }

export interface PoSupplierRowActionHandlers {
  submit?: (record: PoSupplierActionRecord) => void
  openPdf?: (record: PoSupplierActionRecord) => void
  remove: (record: PoSupplierActionRecord) => void
}

export function buildPoSupplierRowActions(
  record: PoSupplierActionRecord,
  handlers: PoSupplierRowActionHandlers,
): RowAction[] {
  return [
    {
      key: 'edit',
      label: 'Edit',
      icon: 'Pencil',
      visible: record.can_update,
      to: { name: 'po-suppliers.edit', params: { id: record.id } },
    },
    {
      key: 'submit',
      label: 'Ajukan',
      icon: 'Send',
      visible: !!handlers.submit && record.can_submit,
      onClick: () => handlers.submit?.(record),
    },
    {
      key: 'pdf',
      label: 'PDF',
      icon: 'FileText',
      visible: !!handlers.openPdf,
      onClick: () => handlers.openPdf?.(record),
    },
    {
      key: 'delete',
      label: 'Hapus',
      icon: 'Trash2',
      danger: true,
      visible: record.can_delete,
      onClick: () => handlers.remove(record),
    },
  ]
}
