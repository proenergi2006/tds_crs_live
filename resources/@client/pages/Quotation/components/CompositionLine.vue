<template>
  <div v-if="size" class="w-0 min-w-full">
    <Tippy :key="text" :content="text" :options="TOOLTIP_OPTIONS" as="div" class="truncate text-caption !cursor-[inherit]">
      {{ text }}
    </Tippy>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Props as TippyOptions } from 'tippy.js'

import Tippy from '@/components/Base/Tippy'

const props = defineProps<{
  size?: string | null
  unit?: string | null
}>()

const TOOLTIP_OPTIONS: Partial<TippyOptions> = {
  onShow: ({ reference }) => (reference.scrollWidth > reference.clientWidth ? undefined : false),
}

const text = computed<string>(() => `Komposisi: ${[props.size, props.unit].filter(Boolean).join(' ')}`)
</script>
