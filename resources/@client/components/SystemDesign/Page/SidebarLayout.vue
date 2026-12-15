<template>
  <div :class="gridClass">
    <div :class="MAIN_CLASS[width]">
      <slot />
    </div>

    <component :is="asideTag" v-if="showSidebar" :class="asideClass" :aria-label="sidebarLabel">
      <div :class="innerClass">
        <slot name="sidebar" />
      </div>
    </component>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

type SidebarWidth = 'narrow' | 'default' | 'wide'

const props = withDefaults(
  defineProps<{
    width?: SidebarWidth;
    sticky?: boolean;
    sidebarFirstOnMobile?: boolean;
    showSidebar?: boolean;
    sidebarLabel?: string;
  }>(),
  {
    width: 'default',
    sticky: true,
    sidebarFirstOnMobile: false,
    showSidebar: true,
    sidebarLabel: undefined,
  },
)

const GRID_CLASS: Record<SidebarWidth, string> = {
  narrow: 'grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]',
  default: 'grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-3',
  wide: 'grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(360px,2fr)]',
}

const MAIN_CLASS: Record<SidebarWidth, string> = {
  narrow: 'min-w-0 space-y-4',
  default: 'space-y-4 md:space-y-6 xl:col-span-2',
  wide: 'min-w-0 space-y-4',
}

const ASIDE_CLASS: Record<SidebarWidth, string> = {
  narrow: 'min-w-0',
  default: 'xl:col-span-1',
  wide: 'min-w-0',
}

const ASIDE_FIRST_CLASS: Record<SidebarWidth, string> = {
  narrow: 'order-first lg:order-none',
  default: 'order-first xl:order-none',
  wide: 'order-first lg:order-none',
}

const ASIDE_STICKY_CLASS: Record<SidebarWidth, string> = {
  narrow: 'lg:sticky lg:top-4',
  default: '',
  wide: 'lg:sticky lg:top-4',
}

const INNER_STICKY_CLASS: Record<SidebarWidth, string> = {
  narrow: '',
  default: 'xl:sticky xl:top-6',
  wide: '',
}

const INNER_CLASS: Record<SidebarWidth, string> = {
  narrow: 'space-y-4',
  default: 'space-y-4 md:space-y-6',
  wide: 'space-y-4',
}

const gridClass = computed(() => (props.showSidebar ? GRID_CLASS[props.width] : 'grid grid-cols-1'))

const asideTag = computed(() => (props.width === 'default' ? 'div' : 'aside'))

const asideClass = computed(() => [
  ASIDE_CLASS[props.width],
  props.sidebarFirstOnMobile ? ASIDE_FIRST_CLASS[props.width] : '',
  props.sticky ? ASIDE_STICKY_CLASS[props.width] : '',
])

const innerClass = computed(() => [
  INNER_CLASS[props.width],
  props.sticky ? INNER_STICKY_CLASS[props.width] : '',
])
</script>
