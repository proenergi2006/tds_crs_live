<template>
  <section class="bg-white border border-[#DCE5E0] rounded-lg overflow-hidden shadow-[0_1px_2px_0_rgba(16,42,32,0.05),0_4px_12px_-2px_rgba(16,42,32,0.04)]">
    <div v-if="hasHeader" class="bg-[#F2F6F4] border-b border-[#E4ECE8] px-4 py-2.5 flex items-center justify-between gap-3"
      :class="collapsible ? 'cursor-pointer select-none' : ''" @click="collapsible && (isOpen = !isOpen)">
      <div class="min-w-0">
        <div v-if="title" class="flex items-baseline gap-2">
          <h2 class="text-overline !text-[#475851]">{{ title }}</h2>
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

        <Lucide v-if="collapsible" icon="ChevronDown"
          class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
          :class="isOpen ? 'rotate-180' : ''" />
      </div>
    </div>

    <Transition name="card-collapse">
      <div v-show="!collapsible || isOpen">
        <div :class="collapsible ? 'overflow-hidden' : ''">
          <div :class="[flush ? 'p-0' : 'px-4 py-3.5', contentClass]">
            <slot />
          </div>

          <div v-if="$slots.footer" class="border-t border-slate-200 bg-slate-50/60 px-4 py-2.5">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, useSlots } from 'vue'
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

const slots = useSlots()

const hasHeader = computed(() => props.title !== '' || Boolean(slots.meta) || Boolean(slots.action) || props.collapsible)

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
