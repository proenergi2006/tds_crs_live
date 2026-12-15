<template>
  <div class="inline-flex flex-wrap items-center gap-1.5">
    <Badge v-if="showMarker" variant="soft-warning" size="sm">Verifikasi Ulang</Badge>
    <Badge :variant="STATUS_VARIANT[status]" size="sm">{{ statusLabel }}</Badge>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { BadgeVariant } from '@/components/SystemDesign/Data/badge'
import type { CustomerVerificationState } from '@/types'

const props = withDefaults(
  defineProps<{
    status: CustomerVerificationState
    statusLabel: string
    isScheduled: boolean
    showReverification?: boolean
  }>(),
  {
    showReverification: true,
  },
)

const STATUS_VARIANT: Record<CustomerVerificationState, BadgeVariant> = {
  in_review: 'soft-pending',
  approved: 'soft-success',
  rejected: 'soft-danger',
}

const showMarker = computed<boolean>(() => props.isScheduled && (props.status !== 'approved' || props.showReverification))
</script>
