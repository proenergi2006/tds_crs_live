<script setup lang="ts">
import { TabPanel as HeadlessTabPanel, TransitionRoot } from "@headlessui/vue";

export interface PanelProps extends /* @vue-ignore */ ExtractProps<typeof HeadlessTabPanel> {}

defineProps<PanelProps>();
</script>

<template>
  <HeadlessTabPanel as="template" v-slot="{ selected }">
    <TransitionRoot
      appear
      as="div"
      :show="selected"
      enter="transition-[opacity,transform] ease-motion-out duration-motion-normal motion-reduce:transition-none motion-reduce:duration-0"
      enterFrom="opacity-0 translate-y-1"
      enterTo="opacity-100 translate-y-0"
    >
      <slot :selected="selected"></slot>
    </TransitionRoot>
  </HeadlessTabPanel>
</template>
