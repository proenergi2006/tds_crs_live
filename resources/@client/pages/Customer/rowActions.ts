import type { RowAction } from '@/components/SystemDesign/Data/RowActions.vue'
import { useAuthStore } from '@/stores/auth'

export interface CustomerActionRecord {
  id_customer: number
  id_user: number | string
}

export interface CustomerRowActionHandlers {
  remove: (record: CustomerActionRecord) => void
}

export function buildCustomerRowActions(
  record: CustomerActionRecord,
  handlers: CustomerRowActionHandlers,
): RowAction[] {
  const auth = useAuthStore()
  const canManageRow =
    auth.can('customer.manage') &&
    (auth.can('customer.viewAny') || Number(record.id_user) === Number(auth.user?.id))

  return [
    {
      key: 'delete',
      label: 'Hapus',
      icon: 'Trash2',
      danger: true,
      visible: canManageRow,
      onClick: () => handlers.remove(record),
    },
  ]
}
