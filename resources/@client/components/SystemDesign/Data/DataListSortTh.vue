<template>
  <Table.Th class="p-0" :aria-sort="ariaSort">
    <button type="button"
      class="block w-full px-5 py-3 [text-align:inherit] [text-transform:inherit] transition hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40"
      :class="isActive ? 'text-slate-900' : ''" @click="$emit('sort', sortKey)">
      <span>{{ label }}</span>
      <Lucide :icon="icon" class="ml-1 inline-block h-3.5 w-3.5 align-[-2px]"
        :class="isActive ? 'text-slate-700' : 'text-slate-400'" aria-hidden="true" />
    </button>
  </Table.Th>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Lucide from '@/components/Base/Lucide'
import Table from '@/components/Base/Table'
import type { SortDirection } from '@/composables/useDataListSort'

const props = defineProps<{
  sortKey: string
  label: string
  activeKey: string | null
  direction: SortDirection
}>()

defineEmits<{
  (e: 'sort', key: string): void
}>()

const isActive = computed(() => props.activeKey === props.sortKey)

const ariaSort = computed<'ascending' | 'descending' | undefined>(() => {
  if (!isActive.value) return undefined
  return props.direction === 'asc' ? 'ascending' : 'descending'
})

const icon = computed(() => {
  if (!isActive.value) return 'ArrowUpDown'
  return props.direction === 'asc' ? 'ArrowUp' : 'ArrowDown'
})
</script>
