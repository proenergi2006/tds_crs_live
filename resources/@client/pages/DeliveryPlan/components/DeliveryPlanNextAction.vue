<template>
  <section role="status" aria-live="polite"
    class="flex flex-wrap items-center gap-3.5 mb-3 px-4 py-3 border rounded-lg" :class="STYLES[action.tone].surface">
    <span class="flex justify-center items-center rounded-full w-9 h-9 shrink-0" :class="STYLES[action.tone].icon">
      <Lucide :icon="STYLES[action.tone].name" class="w-5 h-5" />
    </span>

    <div class="flex-1 min-w-0 basis-[260px]">
      <div class="text-overline" :class="STYLES[action.tone].label">{{ action.stage }}</div>
      <div class="text-body-strong">{{ action.title }}</div>
      <p v-if="action.description" class="text-caption break-words whitespace-pre-line">{{ action.description }}</p>
    </div>

    <Button v-if="action.action" type="button"
      :variant="action.action.key === 'withdraw-allocation' ? 'outline-secondary' : 'primary'"
      class="inline-flex items-center gap-2" @click="emit('run', action.action)">
      <Lucide :icon="BUTTON_ICONS[action.action.key]" class="w-4 h-4" />
      {{ action.action.label }}
    </Button>
  </section>
</template>

<script setup lang="ts">
import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'

import type { NextAction, NextActionButton } from '../nextAction'

defineProps<{
  action: NextAction
}>()

const emit = defineEmits<{
  (e: 'run', button: NextActionButton): void
}>()

const BUTTON_ICONS = {
  'create-po-transporter': 'FilePlus2',
  'withdraw-allocation': 'Undo2',
  'open-delivery-schedule': 'ExternalLink',
} as const

const STYLES = {
  mine: {
    surface: 'bg-success-subtle border-success-border',
    icon: 'bg-surface text-success-text',
    label: '!text-success-text',
    name: 'ArrowRight',
  },
  wait: {
    surface: 'bg-subtle border-line',
    icon: 'bg-muted text-ink-secondary',
    label: '!text-ink-tertiary',
    name: 'Clock',
  },
  done: {
    surface: 'bg-surface border-line',
    icon: 'bg-muted text-ink-secondary',
    label: '!text-ink-tertiary',
    name: 'CheckCircle2',
  },
  rejected: {
    surface: 'bg-danger-subtle border-danger-border',
    icon: 'bg-surface text-danger-text',
    label: '!text-danger-text',
    name: 'AlertTriangle',
  },
  returned: {
    surface: 'bg-surface border-line',
    icon: 'bg-muted text-ink-secondary',
    label: '!text-ink-tertiary',
    name: 'Undo2',
  },
} as const
</script>
