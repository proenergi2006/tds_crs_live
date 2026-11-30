<template>
  <div class="inline-flex flex-wrap items-center gap-1.5">
    <Badge v-if="showMarker" variant="soft-warning">Verifikasi Ulang</Badge>
    <Badge :variant="STATUS_VARIANT[status]">{{ statusLabel }}</Badge>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Badge from '@/components/SystemDesign/Data/Badge.vue'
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

type BadgeVariant = 'soft-success' | 'soft-pending' | 'soft-danger'

const STATUS_VARIANT: Record<CustomerVerificationState, BadgeVariant> = {
  in_review: 'soft-pending',
  approved: 'soft-success',
  rejected: 'soft-danger',
}

const showMarker = computed<boolean>(() => props.isScheduled && (props.status !== 'approved' || props.showReverification))
</script>
