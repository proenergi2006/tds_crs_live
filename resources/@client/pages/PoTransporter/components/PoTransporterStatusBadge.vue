<template>
  <Badge size="sm" class="whitespace-nowrap" :variant="poTransporterStatusBadgeVariant(status)">{{ label }}</Badge>
</template>

<script setup lang="ts">
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { PoTransporterWorklistStatus } from '@/types'
import { poTransporterStatusBadgeVariant } from '../status'

defineProps<{
  status: PoTransporterWorklistStatus
  label: string
}>()
</script>
