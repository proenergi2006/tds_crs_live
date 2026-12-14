<template>
  <section class="bg-surface border border-line rounded-lg overflow-hidden shadow-sm max-md:rounded-sm max-md:shadow-none">
    <div v-if="title !== '' || $slots.meta || $slots.action || collapsible || ($slots['primary-action'] && !isPhone)" class="bg-surface border-b border-line px-4 py-2.5 flex items-center justify-between gap-3"
      :class="collapsible ? 'cursor-pointer select-none' : ''" @click="collapsible && (isOpen = !isOpen)">
      <div class="min-w-0">
        <div v-if="title" class="flex items-baseline gap-2">
          <h2 class="text-overline !text-ink-secondary">{{ title }}</h2>
          <InfoTip v-if="description" :content="description" class="!ml-0 self-center" />
        </div>
        <div v-if="$slots.meta" class="mt-0.5 flex items-baseline">
          <slot name="meta" />
        </div>
      </div>

      <div class="flex items-center gap-2">
        <div v-if="$slots.action" @click.stop>
          <slot name="action" />
        </div>

        <div v-if="$slots['primary-action'] && !isPhone" @click.stop>
          <slot name="primary-action" />
        </div>

        <Lucide v-if="collapsible" icon="ChevronDown"
          class="h-4 w-4 shrink-0 text-ink-tertiary transition-transform duration-200"
          :class="isOpen ? 'rotate-180' : ''" />
      </div>
    </div>

    <Transition name="card-collapse">
      <div v-show="!collapsible || isOpen">
        <div :class="collapsible ? 'overflow-hidden' : ''">
          <div :class="[flush ? 'p-0' : 'px-4 py-3.5', contentClass]">
            <slot />
          </div>

          <div v-if="$slots['primary-action'] && isPhone" class="border-t border-line px-4 py-3 [&>*]:w-full">
            <slot name="primary-action" />
          </div>

          <div v-if="$slots.footer" class="border-t border-line bg-subtle/60 px-4 py-2.5">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useViewport } from '@/composables/useViewport'
import Lucide from '@/components/Base/Lucide'
import InfoTip from '@/components/SystemDesign/Data/InfoTip.vue'

const props = withDefaults(
  defineProps<{
    title?: string;
    description?: string;
    flush?: boolean;
    contentClass?: string;
    collapsible?: boolean;
    defaultOpen?: boolean;
    open?: boolean;
  }>(),
  {
    title: '',
    description: '',
    flush: false,
    contentClass: '',
    collapsible: false,
    defaultOpen: true,
    open: undefined,
  },
)

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
}>()

const { isPhone } = useViewport()

const innerOpen = ref(props.defaultOpen)

const isOpen = computed({
  get: () => props.open ?? innerOpen.value,
  set: (value: boolean) => {
    innerOpen.value = value
    emit('update:open', value)
  },
})
</script>

<style scoped>
.card-collapse-enter-active,
.card-collapse-leave-active {
  display: grid;
  transition: grid-template-rows 0.25s ease, opacity 0.2s ease;
}

.card-collapse-enter-from,
.card-collapse-leave-to {
  grid-template-rows: 0fr;
  opacity: 0;
}

.card-collapse-enter-to,
.card-collapse-leave-from {
  grid-template-rows: 1fr;
  opacity: 1;
}
</style>
