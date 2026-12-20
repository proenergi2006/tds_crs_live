<script lang="ts">
export default { inheritAttrs: false };

export interface PanelProps extends /* @vue-ignore */ ExtractProps<typeof HeadlessDialogPanel> {
  as?: string | object;
}
</script>

<script setup lang="ts">
import { DialogPanel as HeadlessDialogPanel, TransitionChild } from "@headlessui/vue";
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { type ProvideSlideover } from "./Slideover.vue";
import { inject, useAttrs, computed } from "vue";

const { as = "div" } = defineProps<PanelProps>();

const slideover = inject<ProvideSlideover>("slideover");

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge([
    "w-[90%] ml-auto h-full flex flex-col bg-raised relative rounded-lg shadow-md transition-transform",
    slideover?.size == "md" && "sm:w-[460px]",
    slideover?.size == "sm" && "sm:w-[300px]",
    slideover?.size == "lg" && "sm:w-[600px]",
    slideover?.size == "xl" && "sm:w-[600px] lg:w-[900px]",
    slideover?.zoom.value && "scale-105",
    typeof attrs.class === "string" && attrs.class,
  ]),
);
</script>

<template>
  <TransitionChild
    as="div"
    enter="transition-opacity ease-motion-out duration-motion-slow motion-reduce:transition-none motion-reduce:duration-0"
    enterFrom="opacity-0"
    enterTo="opacity-100"
    leave="transition-opacity ease-motion-out duration-motion-slideover-leave motion-reduce:transition-none motion-reduce:duration-0"
    leaveFrom="opacity-100"
    leaveTo="opacity-0"
    class="fixed inset-0 bg-overlay backdrop-blur-sm"
    aria-hidden="true"
  />
  <TransitionChild
    as="div"
    enter="transition-[transform,opacity,filter] ease-motion-out duration-motion-slow will-change-[transform,opacity,filter] motion-reduce:transition-none motion-reduce:duration-0"
    enterFrom="opacity-0 translate-x-8 blur-[2px]"
    enterTo="opacity-100 translate-x-0 blur-0"
    leave="transition-[transform,opacity,filter] ease-motion-out duration-motion-slideover-leave will-change-[transform,opacity,filter] motion-reduce:transition-none motion-reduce:duration-0"
    leaveFrom="opacity-100 translate-x-0 blur-0"
    leaveTo="opacity-0 translate-x-8 blur-[2px]"
    class="fixed inset-y-0 right-0 p-2"
  >
    <HeadlessDialogPanel as="template">
      <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
        <slot></slot>
      </component>
    </HeadlessDialogPanel>
  </TransitionChild>
</template>
