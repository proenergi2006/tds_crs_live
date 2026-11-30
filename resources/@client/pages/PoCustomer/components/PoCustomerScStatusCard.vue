<template>
  <CardSection title="Status Sales Confirmation">
    <ol class="m-0 p-0 list-none">
      <li v-for="(step, index) in steps" :key="step.key" class="relative flex gap-3 pb-4 last:pb-0"
        :aria-current="step.state === 'current' ? 'step' : undefined">
        <span v-if="index < steps.length - 1" class="top-[26px] bottom-0 left-[10px] absolute bg-slate-200 w-px"
          aria-hidden="true" />
        <span class="z-[1] relative flex justify-center items-center rounded-full w-[22px] h-[22px] text-caption shrink-0"
          :class="markerClass(step.state)">
          <Lucide v-if="step.state === 'done'" icon="Check" class="w-3 h-3" />
          <Lucide v-else-if="step.state === 'blocked'" icon="AlertTriangle" class="w-3 h-3" />
          <Lucide v-else-if="step.state === 'rejected'" icon="X" class="w-3 h-3" />
          <template v-else>{{ index + 1 }}</template>
        </span>
        <div class="space-y-0.5 min-w-0">
          <div class="text-body-strong">{{ step.title }}</div>
          <div v-for="(line, lineIndex) in step.lines" :key="lineIndex" class="text-caption">{{ line }}</div>
        </div>
      </li>
    </ol>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Lucide from '@/components/Base/Lucide'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import type { PoCustomerDetail, PoCustomerScStepState, PoCustomerScStepView } from '@/types'

import { buildScSteps } from '../progress'

const props = defineProps<{
  poCustomer: PoCustomerDetail
}>()

const MARKER_CLASSES: Record<PoCustomerScStepState, string> = {
  done: 'bg-primary text-white',
  current: 'bg-white text-primary border-2 border-primary',
  todo: 'bg-slate-100 text-slate-500',
  blocked: 'bg-danger/10 text-danger',
  rejected: 'bg-danger/10 text-danger',
}

const steps = computed<PoCustomerScStepView[]>(() => buildScSteps(props.poCustomer))

function markerClass(state: PoCustomerScStepState): string {
  return MARKER_CLASSES[state]
}
</script>
