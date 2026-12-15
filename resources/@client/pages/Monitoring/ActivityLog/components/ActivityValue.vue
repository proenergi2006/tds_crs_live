<template>
  <span v-if="value === null || value === undefined || value === ''" class="text-ink-tertiary">(kosong)</span>

  <span v-else-if="typeof value === 'boolean'">{{ value ? 'Ya' : 'Tidak' }}</span>

  <Badge v-else-if="value === '[MASKED]'" size="sm" variant="soft-secondary">Disamarkan</Badge>

  <pre v-else-if="typeof value === 'object'"
    class="bg-subtle p-2 border border-line rounded-md max-h-40 overflow-auto font-mono text-caption !text-ink whitespace-pre-wrap [overflow-wrap:anywhere]">{{ JSON.stringify(value, null, 2) }}</pre>

  <span v-else class="whitespace-pre-wrap [overflow-wrap:anywhere]">{{ value }}</span>
</template>

<script setup lang="ts">
import Badge from '@/components/SystemDesign/Data/Badge.vue'

defineProps<{
  value: unknown
}>()
</script>
