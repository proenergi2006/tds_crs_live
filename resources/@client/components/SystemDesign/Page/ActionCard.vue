<template>
  <section class="p-4 border rounded-xl" aria-live="polite" :class="VARIANTS[variant].surface">
    <div class="flex items-start gap-3">
      <span class="flex justify-center items-center rounded-full w-9 h-9 shrink-0" :class="VARIANTS[variant].icon">
        <Lucide :icon="icon" class="w-5 h-5" />
      </span>

      <div class="min-w-0">
        <div class="text-overline" :class="VARIANTS[variant].overline">{{ overline }}</div>
        <div class="text-body-strong">{{ title }}</div>
        <p v-if="description" class="mt-0.5 text-caption">{{ description }}</p>
      </div>
    </div>

    <div v-if="$slots.default" class="flex flex-col gap-2 mt-3.5">
      <slot />
    </div>

    <div v-if="$slots.secondary" class="flex flex-wrap justify-between items-center gap-x-4 gap-y-2 mt-3.5 pt-3 border-slate-900/10 border-t">
      <slot name="secondary" />
    </div>
  </section>
</template>

<script setup lang="ts">
import Lucide from '@/components/Base/Lucide'
import { CARD_VARIANTS, DEFAULT_CARD_VARIANT, type CardVariant } from './cardVariants'

withDefaults(
  defineProps<{
    variant?: CardVariant
    icon?: string
    overline: string
    title: string
    description?: string
  }>(),
  {
    variant: DEFAULT_CARD_VARIANT,
    icon: 'ArrowRight',
    description: '',
  },
)

const VARIANTS = CARD_VARIANTS
</script>
