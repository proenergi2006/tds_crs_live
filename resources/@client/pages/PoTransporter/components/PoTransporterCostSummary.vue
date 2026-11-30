<template>
  <CardSection title="Rincian biaya">
    <template v-if="ppnApplicable" #action>
      <div class="gap-0.5 grid grid-cols-2 bg-slate-100 p-0.5 rounded-lg" role="radiogroup" aria-label="Tampilan PPN">
        <button
          v-for="option in PPN_MODE_OPTIONS"
          :key="option.label"
          type="button"
          role="radio"
          :aria-checked="withPpn === option.value"
          class="flex justify-center items-center px-3 rounded-md h-8 text-body whitespace-nowrap transition"
          :class="withPpn === option.value ? 'bg-white shadow-sm text-body-strong' : 'text-slate-500 hover:text-slate-700'"
          @click="withPpn = option.value"
        >
          {{ option.label }}
        </button>
      </div>
    </template>

    <div class="flex flex-col gap-2">
      <div class="flex justify-between items-baseline gap-4">
        <span class="text-body">Total volume</span>
        <span class="text-body whitespace-nowrap">{{ formatVolume(totalVolume) }}</span>
      </div>

      <div>
        <div class="flex justify-between items-baseline gap-4">
          <span class="text-body">Sub total</span>
          <span class="text-body whitespace-nowrap">{{ formatCurrency(subtotal) }}</span>
        </div>
        <div v-if="rateNote" class="text-caption">{{ rateNote }}</div>
      </div>

      <div v-if="showPpn" class="flex justify-between items-baseline gap-4">
        <span class="text-body">{{ ppnLabel }}</span>
        <span class="text-body whitespace-nowrap">{{ formatCurrency(ppnAmount) }}</span>
      </div>

      <div class="flex justify-between items-baseline gap-4 mt-1 pt-2 border-slate-300 border-t-2">
        <span class="text-body-strong">Grand total</span>
        <span class="text-body-strong whitespace-nowrap">{{ formatCurrency(grandTotal) }}</span>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { formatCurrency, formatNumber, formatVolume } from '@/utils/format'

const props = defineProps<{
  totalVolume: number
  subtotal: number
  ppnPercent: number | null
  ppnAmount: number
  total: number
  rateNote?: string | null
}>()

const PPN_MODE_OPTIONS = [
  { label: 'Tanpa PPN', value: false },
  { label: 'Dengan PPN', value: true },
]

const withPpn = ref(true)

const ppnApplicable = computed(() => props.ppnPercent !== null && props.ppnPercent > 0)

const showPpn = computed(() => ppnApplicable.value && withPpn.value)

const ppnLabel = computed(() => `PPN ${formatNumber(props.ppnPercent ?? 0)}%`)

const grandTotal = computed(() => (ppnApplicable.value && !withPpn.value ? props.subtotal : props.total))
</script>
