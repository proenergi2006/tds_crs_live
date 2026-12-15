<template>
  <div class="flex w-full" :class="[SIZE_CLASS[size], segmented ? 'gap-0.5' : 'overflow-hidden rounded-full bg-muted']">
    <template v-for="(segment, index) in segments" :key="segment.id">
      <div v-if="!segmented || widths[index] > 0"
        class="flex h-full items-center justify-center overflow-hidden whitespace-nowrap transition-[width] duration-200"
        :class="[
          segment.class,
          !segmented && size === 'lg' ? 'border-r-2 border-surface last:border-r-0' : '',
          highlightId === segment.id ? 'ring-2 ring-inset ring-ink' : '',
        ]"
        :style="{ width: `${widths[index]}%`, ...(segmented ? { borderRadius: edgeRadius(index) } : {}) }" :title="segment.title" @mouseenter="emit('hover', segment.id)"
        @mouseleave="emit('hover', null)">
        <span v-if="segment.label" class="px-1 text-caption !text-ink-on-solid">{{ segment.label }}</span>
      </div>
    </template>

    <div v-if="hasRemainder" class="h-full flex-1 bg-muted" :style="{ borderRadius: edgeRadius(segments.length) }"></div>

    <div v-if="gapLabel" class="flex h-full flex-1 items-center justify-center" :class="GAP_CLASS">
      <span class="px-1 text-caption">{{ gapLabel }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import type { ProgressBarSegment } from '@/types'

const props = withDefaults(
  defineProps<{
    total: number
    segments: ProgressBarSegment[]
    size?: 'sm' | 'md' | 'lg'
    gapLabel?: string
    highlightId?: number | string | null
    segmented?: boolean
  }>(),
  { size: 'md', gapLabel: '', highlightId: null, segmented: false },
)

const emit = defineEmits<{ (e: 'hover', id: number | string | null): void }>()

const SIZE_CLASS = { sm: 'h-1.5', md: 'h-2.5', lg: 'h-6' }
const GAP_CLASS =
  'bg-[repeating-linear-gradient(135deg,rgb(var(--c-muted))_0_7px,rgb(var(--c-line))_7px_14px)]'

const widths = computed(() => {
  let left = 100

  return props.segments.map(segment => {
    const raw = props.total > 0 ? (segment.value / props.total) * 100 : 0
    const width = Math.max(0, Math.min(left, raw))
    left -= width
    return width
  })
})

const remainderWidth = computed(() => 100 - widths.value.reduce((sum, width) => sum + width, 0))

const hasRemainder = computed(() => props.segmented && remainderWidth.value > 0.01)

const visibleIndexes = computed(() => {
  const indexes = widths.value.flatMap((width, index) => (width > 0 ? [index] : []))
  return hasRemainder.value ? [...indexes, props.segments.length] : indexes
})

const OUTER_RADIUS = '5px'
const INNER_RADIUS = '2px'

function edgeRadius(index: number): string {
  const position = visibleIndexes.value.indexOf(index)
  const left = position === 0 ? OUTER_RADIUS : INNER_RADIUS
  const right = position === visibleIndexes.value.length - 1 ? OUTER_RADIUS : INNER_RADIUS
  return `${left} ${right} ${right} ${left}`
}
</script>
