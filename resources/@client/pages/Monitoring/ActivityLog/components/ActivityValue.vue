<template>
  <span v-if="value === null || value === undefined || value === ''" class="text-slate-400">(kosong)</span>

  <span v-else-if="typeof value === 'boolean'">{{ value ? 'Ya' : 'Tidak' }}</span>

  <Badge v-else-if="value === '[MASKED]'" variant="soft-secondary">Disamarkan</Badge>

  <pre v-else-if="typeof value === 'object'"
    class="bg-slate-50 p-2 border border-slate-200 rounded-md max-h-40 overflow-auto font-mono text-caption !text-slate-700 whitespace-pre-wrap [overflow-wrap:anywhere]">{{ JSON.stringify(value, null, 2) }}</pre>

  <span v-else class="whitespace-pre-wrap [overflow-wrap:anywhere]">{{ value }}</span>
</template>

<script setup lang="ts">
import Badge from '@/components/SystemDesign/Data/Badge.vue'

defineProps<{
  value: unknown
}>()
</script>
