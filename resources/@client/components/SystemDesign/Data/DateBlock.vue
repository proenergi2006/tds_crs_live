<template>
  <div v-if="parts" :class="[baseClass, sizeClass.box, 'bg-primary text-ink-on-solid']"
    :role="size === 'sm' ? 'img' : undefined" :aria-label="size === 'sm' ? parts.fullDate : undefined">
    <span class="text-overline !text-ink-on-solid/85">{{ parts.month }}</span>
    <span :class="[sizeClass.day, '!text-ink-on-solid']">{{ parts.day }}</span>
    <span v-if="size === 'md'" class="text-caption !text-ink-on-solid/85">{{ parts.weekday }}</span>
  </div>
  <div v-else :class="[baseClass, sizeClass.box, 'bg-muted text-ink-tertiary']">
    <span :class="[sizeClass.day, '!text-ink-tertiary']">—</span>
    <span v-if="size === 'md'" class="text-caption">{{ placeholder }}</span>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import { toDateKey } from '@/utils/format'

const props = withDefaults(
  defineProps<{
    date: string | null
    placeholder?: string
    size?: 'md' | 'sm'
  }>(),
  { placeholder: 'Belum diisi', size: 'md' },
)

const baseClass = 'flex shrink-0 flex-col items-center justify-center'

const SIZE_CLASS = {
  md: { box: 'w-[76px] rounded-xl py-2', day: 'num-lg' },
  sm: { box: 'w-[46px] rounded-lg py-1', day: 'num-md' },
}

const sizeClass = computed(() => SIZE_CLASS[props.size])

const parts = computed(() => {
  const key = toDateKey(props.date)
  const date = key ? new Date(`${key}T00:00:00`) : null
  if (!date || Number.isNaN(date.getTime())) return null

  return {
    month: date.toLocaleDateString('id-ID', { month: 'short' }).replace('.', ''),
    day: date.toLocaleDateString('id-ID', { day: '2-digit' }),
    weekday: date.toLocaleDateString('id-ID', { weekday: 'long' }),
    fullDate: date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long' }),
  }
})
</script>
