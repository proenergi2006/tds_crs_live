import type { PlanSupplierLine, PlanSupplierOption, StockAllocationRequirement, StockBalance } from '@/types'
import { toCents } from '@/utils/format'

export function buildBalanceIndex(balances: StockBalance[]): Map<number, StockBalance[]> {
  const index = new Map<number, StockBalance[]>()

  for (const balance of balances) {
    if (!balance.product || !balance.supplier) continue

    const bucket = index.get(balance.product.id)

    if (bucket) {
      bucket.push(balance)
    } else {
      index.set(balance.product.id, [balance])
    }
  }

  return index
}

export function planSupplierOptions(
  requirements: StockAllocationRequirement[],
  index: Map<number, StockBalance[]>,
): PlanSupplierOption[] {
  const suppliers = new Map<number, { id: number; name: string }>()

  for (const requirement of requirements) {
    for (const balance of index.get(requirement.product.id) ?? []) {
      if (!balance.supplier) continue

      suppliers.set(balance.supplier.id, { id: balance.supplier.id, name: balance.supplier.name })
    }
  }

  const options: PlanSupplierOption[] = []

  for (const supplier of suppliers.values()) {
    const lines = requirements.map((requirement): PlanSupplierLine => {
      const need = Number(requirement.volume)
      const onHand = (index.get(requirement.product.id) ?? [])
        .filter((balance) => balance.supplier?.id === supplier.id)
        .reduce((sum, balance) => sum + Number(balance.on_hand), 0)

      return {
        product: requirement.product,
        onHand,
        need,
        short: Math.max(0, toCents(need) - toCents(onHand)) / 100,
      }
    })

    options.push({ supplier, ok: lines.every((line) => line.short === 0), lines })
  }

  return options.sort((a, b) => {
    if (a.ok !== b.ok) return a.ok ? -1 : 1

    return a.supplier.name.localeCompare(b.supplier.name)
  })
}

export function autoSelectSupplierId(options: PlanSupplierOption[]): number | null {
  const sufficient = options.filter((option) => option.ok)

  return sufficient.length === 1 ? sufficient[0].supplier.id : null
}
