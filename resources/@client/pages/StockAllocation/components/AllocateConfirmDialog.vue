<template>
  <ConfirmDialog
    :open="modelValue"
    variant="primary"
    icon="Boxes"
    title="Alokasikan stok?"
    :description="plan?.delivery_plan.number ?? ''"
    confirm-text="Alokasikan"
    cancel-text="Batal"
    :loading="loading"
    :confirm-disabled="!plan || supplier === null"
    @close="close"
    @confirm="emit('confirm')"
  >
    <div v-if="plan" class="flex flex-col gap-3 bg-slate-50 p-3 border border-slate-200 rounded-lg">
      <div class="flex flex-col gap-1">
        <span class="text-overline">Supplier sumber stok</span>
        <span class="text-body-strong">{{ supplier?.supplier.name ?? '-' }}</span>
      </div>

      <div class="flex flex-col gap-3 pt-3 border-slate-200 border-t">
        <div
          v-for="(row, index) in productRows"
          :key="row.line.product.id"
          class="flex flex-col gap-1"
          :class="index > 0 ? 'pt-3 border-slate-200 border-t' : ''"
        >
          <span class="text-body-strong">
            {{ row.line.product.label }}
            <span v-if="row.trips !== null" class="text-caption">· {{ row.trips }} trip</span>
          </span>
          <div class="flex justify-between items-center gap-3">
            <span class="text-body text-slate-500">Tersedia</span>
            <span class="num-sm">{{ formatVolume(row.line.onHand) }}</span>
          </div>
          <div class="flex justify-between items-center gap-3">
            <span class="text-body text-slate-500">Dialokasikan</span>
            <span class="num-sm">{{ formatVolume(row.line.need) }}</span>
          </div>
          <div class="flex justify-between items-center gap-3">
            <span class="text-body text-slate-500">Sisa setelah alokasi</span>
            <span class="num-sm font-semibold">{{ formatVolume(row.remaining) }}</span>
          </div>
        </div>

        <div
          v-if="productRows.length > 1"
          class="flex justify-between items-start gap-3 pt-3 border-slate-200 border-t"
        >
          <span class="text-body-strong">Total dialokasikan</span>
          <div class="flex flex-col items-end">
            <span class="num-sm">{{ formatVolume(Number(plan.volume_total)) }}</span>
            <span class="text-caption">{{ plan.delivery_orders.length }} trip</span>
          </div>
        </div>
      </div>
    </div>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { formatVolume, toCents } from '@/utils/format'
import type { PlanSupplierLine, PlanSupplierOption, StockAllocationPlanDetail } from '@/types'

const props = defineProps<{
  modelValue: boolean
  plan: StockAllocationPlanDetail | null
  supplier: PlanSupplierOption | null
  loading: boolean
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
  (e: 'confirm'): void
}>()

const productRows = computed<{ line: PlanSupplierLine; trips: number | null; remaining: number }[]>(() =>
  (props.supplier?.lines ?? []).map((line) => ({
    line,
    trips: props.plan?.requirements.find((requirement) => requirement.product.id === line.product.id)?.trips ?? null,
    remaining: (toCents(line.onHand) - toCents(line.need)) / 100,
  })),
)

function close(): void {
  if (props.loading) return

  emit('update:modelValue', false)
}
</script>
