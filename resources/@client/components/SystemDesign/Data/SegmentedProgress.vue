<template>
  <div role="img" :aria-label="ariaLabel">
    <div class="flex items-center gap-2">
      <StackedBar class="flex-1 min-w-0" segmented :size="size" :total="total" :segments="barSegments" />
      <span v-if="showPercent" class="shrink-0 text-caption num-sm">{{ percent }}%</span>
    </div>

    <div class="flex justify-between gap-3 mt-1 text-caption">
      <span v-for="item in legend" :key="item.id" class="inline-flex items-center gap-2 min-w-0">
        <i class="rounded-full w-2 h-2 shrink-0" :class="item.dotClass"></i>
        <span class="truncate">{{ item.text }}</span>
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import StackedBar from '@/components/SystemDesign/Data/StackedBar.vue'
import { formatNumber } from '@/utils/format'
import type { SegmentedProgressSegment, SegmentedProgressTone } from '@/types'

const props = withDefaults(
  defineProps<{
    total: number
    segments: SegmentedProgressSegment[]
    showPercent?: boolean
    percentOf?: string
    remainderLabel?: string
    size?: 'sm' | 'md'
  }>(),
  { showPercent: false, percentOf: '', remainderLabel: '', size: 'md' },
)

const TONE_CLASS: Record<SegmentedProgressTone, string> = {
  primary: 'bg-primary',
  'primary-soft': 'bg-primary/40',
  warning: 'bg-amber-500',
  danger: 'bg-rose-500',
  muted: 'bg-slate-200',
}

const filled = computed(() => props.segments.reduce((sum, segment) => sum + Math.max(segment.value, 0), 0))
const remainder = computed(() => Math.max(props.total - filled.value, 0))

const barSegments = computed(() =>
  props.segments.map(segment => ({
    id: segment.id,
    value: segment.value,
    class: TONE_CLASS[segment.tone],
  })),
)

const percent = computed(() => {
  if (props.total <= 0) return 0
  const base = props.percentOf
    ? (props.segments.find(segment => segment.id === props.percentOf)?.value ?? 0)
    : filled.value
  return Math.min(Math.round((base / props.total) * 100), 100)
})

const legend = computed(() => {
  const items = props.segments.map(segment => ({
    id: segment.id,
    dotClass: TONE_CLASS[segment.tone],
    text: `${formatNumber(segment.value)} ${segment.label}`,
  }))

  if (props.remainderLabel) {
    items.push({
      id: '__remainder',
      dotClass: TONE_CLASS.muted,
      text: `${props.remainderLabel} ${formatNumber(remainder.value)}`,
    })
  }

  return items
})

const ariaLabel = computed(() => legend.value.map(item => item.text).join(', '))
</script>
