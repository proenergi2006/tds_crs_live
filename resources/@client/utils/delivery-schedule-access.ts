export const DELIVERY_SCHEDULE_PERMISSION_GROUPS: string[][] = [
  ['dispatch.manage', 'proof-of-delivery.manage'],
  ['logistik.delivery-plan.view', 'stock-allocation.view'],
]

export function hasEveryPermissionGroup(groups: string[][], can: (permission: string) => boolean): boolean {
  return groups.every(group => group.some(permission => can(permission)))
}

export function canViewDeliverySchedule(can: (permission: string) => boolean): boolean {
  return hasEveryPermissionGroup(DELIVERY_SCHEDULE_PERMISSION_GROUPS, can)
}
