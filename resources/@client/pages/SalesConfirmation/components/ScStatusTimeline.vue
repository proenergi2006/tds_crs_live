<template>
  <CardSection title="Status Sales Confirmation">
    <Stepper :steps="stepItems" direction="vertical" />
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import Stepper, { type StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'

import type { TimelineStep, TimelineStepState } from '../workflow'

const props = defineProps<{
  steps: TimelineStep[]
}>()

const STATUS_BY_STATE: Record<TimelineStepState, StepItem['status']> = {
  done: 'completed',
  current: 'active',
  todo: 'pending',
  skipped: 'pending',
  rejected: 'rejected',
}

const stepItems = computed<StepItem[]>(() =>
  props.steps.map(step => ({
    title: step.title,
    description: step.lines.filter(Boolean).join(' · ') || undefined,
    note: step.note ?? undefined,
    status: STATUS_BY_STATE[step.state],
  })),
)
</script>
