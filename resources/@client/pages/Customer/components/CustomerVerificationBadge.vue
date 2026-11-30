<template>
  <Badge :variant="display.variant">{{ display.label }}</Badge>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { CustomerVerificationState } from '@/types'

const props = defineProps<{
  status: CustomerVerificationState | null | undefined
  needsReverification?: boolean
}>()

type BadgeVariant = 'soft-secondary' | 'soft-success' | 'soft-warning' | 'soft-pending' | 'soft-danger'

const display = computed<{ label: string; variant: BadgeVariant }>(() => {
  if (props.status === 'in_review') return { label: 'Dalam review', variant: 'soft-pending' }
  if (props.needsReverification) return { label: 'Perlu verifikasi ulang', variant: 'soft-warning' }
  if (props.status === 'approved') return { label: 'Terverifikasi', variant: 'soft-success' }
  if (props.status === 'rejected') return { label: 'Ditolak', variant: 'soft-danger' }
  return { label: 'Belum diajukan', variant: 'soft-secondary' }
})
</script>
