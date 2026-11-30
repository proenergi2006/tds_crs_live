import { toCents } from '@/utils/format'

export interface TripGroup {
  count: number | null
  volume: number | null
}

export function expandTripGroups(groups: TripGroup[]): number[] {
  return groups.flatMap(group => {
    const count = Math.floor(group.count ?? 0)
    const cents = toCents(group.volume ?? 0)
    if (count < 1 || cents <= 0) return []

    return Array.from({ length: count }, () => cents)
  })
}
