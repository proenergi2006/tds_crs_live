<template>
  <Menu v-if="visibleActions.length > 0">
    <Menu.Button :as="Button" :variant="triggerVariant"
      :class="isLabeled ? '' : '!h-8 !w-8 max-md:!h-10 max-md:!w-10 !p-0 !shadow-none'" :title="title">
      <template v-if="isLabeled">
        Aksi
        <Lucide icon="ChevronDown" class="ml-2 w-4 h-4" />
      </template>
      <Lucide v-else icon="MoreVertical" class="w-4 h-4" />
    </Menu.Button>
    <Menu.Items class="w-52" placement="bottom-end">
      <Menu.Item v-for="action in regularActions" :key="action.key"
        :as="action.to && !isInactive(action) ? RouterLink : 'a'" :to="isInactive(action) ? undefined : action.to"
        :class="inactiveItemClass(action)" :disabled="isInactive(action)"
        :aria-disabled="isInactive(action) || undefined" @click="!isInactive(action) && action.onClick?.()">
        <Lucide :icon="action.loading ? 'Loader2' : action.icon" class="mr-2 w-4 h-4"
          :class="{ 'animate-spin': action.loading }" />
        <span v-if="action.hint" class="flex flex-col">
          {{ action.label }}
          <span class="text-caption !text-ink-tertiary">{{ action.hint }}</span>
        </span>
        <template v-else>{{ action.label }}</template>
      </Menu.Item>

      <Menu.Divider v-if="regularActions.length > 0 && dangerActions.length > 0" />

      <Menu.Item v-for="action in dangerActions" :key="action.key"
        :as="action.to && !isInactive(action) ? RouterLink : 'a'" :to="isInactive(action) ? undefined : action.to"
        :class="['!text-danger-text', inactiveItemClass(action)]" :disabled="isInactive(action)"
        :aria-disabled="isInactive(action) || undefined" @click="!isInactive(action) && action.onClick?.()">
        <Lucide :icon="action.loading ? 'Loader2' : action.icon" class="mr-2 w-4 h-4"
          :class="{ 'animate-spin': action.loading }" />
        <span v-if="action.hint" class="flex flex-col">
          {{ action.label }}
          <span class="text-caption !text-ink-tertiary">{{ action.hint }}</span>
        </span>
        <template v-else>{{ action.label }}</template>
      </Menu.Item>
    </Menu.Items>
  </Menu>

  <Button v-else-if="!hideWhenEmpty" type="button" :variant="triggerVariant"
    :class="isLabeled ? '' : '!h-8 !w-8 max-md:!h-10 max-md:!w-10 !p-0 !shadow-none'" disabled title="Tidak ada aksi lain">
    <template v-if="isLabeled">
      Aksi
      <Lucide icon="ChevronDown" class="ml-2 w-4 h-4" />
    </template>
    <Lucide v-else icon="MoreVertical" class="w-4 h-4" />
  </Button>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import { Menu } from '@/components/Base/Headless'
import type { RowAction } from './RowActions.vue'

type ButtonVariant = NonNullable<InstanceType<typeof Button>['$props']['variant']>

const props = withDefaults(
  defineProps<{
    actions?: RowAction[]
    title?: string
    variant?: 'icon' | 'labeled'
    buttonVariant?: ButtonVariant
    hideWhenEmpty?: boolean;
  }>(),
  { actions: () => [], title: 'Aksi lainnya', variant: 'icon', hideWhenEmpty: false },
)

const visibleActions = computed(() => props.actions.filter((a) => a.visible !== false))
const regularActions = computed(() => visibleActions.value.filter((a) => !a.danger))
const dangerActions = computed(() => visibleActions.value.filter((a) => a.danger))
const isLabeled = computed(() => props.variant === 'labeled')
const triggerVariant = computed(() => props.buttonVariant ?? (isLabeled.value ? 'outline-secondary' : 'soft-secondary'))

const isInactive = (action: { disabled?: boolean; loading?: boolean }) =>
  !!(action.disabled || action.loading)

const inactiveItemClass = (action: RowAction) =>
  isInactive(action) ? 'opacity-50 cursor-not-allowed pointer-events-none' : ''
</script>
