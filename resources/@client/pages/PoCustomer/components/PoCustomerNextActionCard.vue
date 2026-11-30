<template>
  <section class="space-y-2 p-5 border rounded-lg" aria-live="polite" :class="CARD_VARIANTS[variant].surface">
    <div class="text-overline" :class="CARD_VARIANTS[variant].overline">
      Perlu tindakan Anda
    </div>
    <div class="text-card-title">{{ action.title }}</div>
    <p class="text-body">{{ action.description }}</p>
    <div class="flex flex-wrap gap-2 pt-1">
      <Button v-for="item in action.actions" :key="item.key"
        :variant="item.primary ? 'primary' : 'outline-secondary'" :disabled="processing"
        @click="emit('run', item.key)">
        {{ item.label }}
      </Button>
    </div>
  </section>
</template>

<script setup lang="ts">
import Button from '@/components/Base/Button'
import { CARD_VARIANTS, DEFAULT_CARD_VARIANT, type CardVariant } from '@/components/SystemDesign/Page/cardVariants'
import type { PoCustomerNextAction, PoCustomerNextActionKey } from '@/types'

withDefaults(
  defineProps<{
    action: PoCustomerNextAction
    processing: boolean
    variant?: CardVariant
  }>(),
  { variant: DEFAULT_CARD_VARIANT },
)

const emit = defineEmits<{
  (e: 'run', key: PoCustomerNextActionKey): void
}>()
</script>
