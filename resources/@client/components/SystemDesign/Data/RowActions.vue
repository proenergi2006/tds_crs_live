<template>
  <div class="inline-flex justify-center items-center gap-2 max-md:[&_button]:!min-h-10 max-md:[&_button]:!min-w-10 max-md:[&_a]:!min-h-10 max-md:[&_a]:!min-w-10">
    <Button v-if="primary" :as="primary.to && !isInactive(primary) ? RouterLink : 'button'"
      :to="isInactive(primary) ? undefined : primary.to"
      :type="primary.to && !isInactive(primary) ? undefined : 'button'" variant="soft-secondary"
      class="!shadow-none !px-3 !py-0 !h-8 whitespace-nowrap text-body" :class="{ 'pointer-events-none': isInactive(primary) }"
      :disabled="isInactive(primary)" :aria-disabled="isInactive(primary) || undefined"
      @click="!isInactive(primary) && primary.onClick?.()">
      <Lucide v-if="primary.loading" icon="Loader2" class="mr-1.5 w-4 h-4 animate-spin" />
      {{ primary.label }}
    </Button>

    <template v-if="singleAction">
      <Button v-if="singleVisible" :as="singleAction.to && !isInactive(singleAction) ? RouterLink : 'button'"
        :to="isInactive(singleAction) ? undefined : singleAction.to"
        :type="singleAction.to && !isInactive(singleAction) ? undefined : 'button'"
        :variant="singleAction.danger ? 'soft-danger' : 'soft-secondary'" class="!shadow-none !p-0 !w-8 !h-8"
        :class="{ 'pointer-events-none': isInactive(singleAction) }" :title="singleAction.label"
        :disabled="isInactive(singleAction)" :aria-disabled="isInactive(singleAction) || undefined"
        @click="!isInactive(singleAction) && singleAction.onClick?.()">
        <Lucide :icon="singleAction.loading ? 'Loader2' : singleAction.icon" class="w-4 h-4"
          :class="{ 'animate-spin': singleAction.loading }" />
      </Button>
      <span v-else-if="!compact" class="inline-block w-8 h-8" aria-hidden="true"></span>
    </template>

    <ActionMenu v-else-if="actions.length > 1 && hasVisibleActions" :actions="actions" />
    <span v-else-if="actions.length > 1 && !compact" class="inline-block w-8 h-8" aria-hidden="true"></span>
  </div>
</template>

<script lang="ts">
import type { RouteLocationRaw } from 'vue-router'
import type { Icon } from '@/components/Base/Lucide/Lucide.vue'

export interface RowAction {
  key: string
  label: string
  hint?: string
  icon: Icon
  to?: RouteLocationRaw
  onClick?: () => void
  visible?: boolean
  danger?: boolean
  disabled?: boolean
  loading?: boolean
}

export interface RowPrimaryAction {
  label: string
  icon: Icon
  to?: RouteLocationRaw
  onClick?: () => void
  disabled?: boolean
  loading?: boolean
}
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ActionMenu from './ActionMenu.vue'

const props = withDefaults(
  defineProps<{
    primary?: RowPrimaryAction
    actions?: RowAction[]
    compact?: boolean
  }>(),
  { actions: () => [], compact: false },
)

const singleAction = computed(() => (props.actions.length === 1 ? props.actions[0] : null))
const singleVisible = computed(() => singleAction.value?.visible !== false)
const hasVisibleActions = computed(() => props.actions.some((action) => action.visible !== false))

const isInactive = (action: { disabled?: boolean; loading?: boolean }) =>
  !!(action.disabled || action.loading)
</script>
