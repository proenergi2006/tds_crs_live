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
import { type ProvideDialog } from "./Dialog.vue";
import { inject, useAttrs, computed } from "vue";

const { as = "div" } = defineProps<PanelProps>();

const dialog = inject<ProvideDialog>("dialog");

const wrapperClass = computed(() =>
  dialog?.position.value === "center"
    ? "fixed inset-0 flex items-center justify-center p-4 origin-center"
    : "fixed inset-0 mt-16 origin-top",
);

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge([
    "w-[90%] mx-auto bg-raised relative rounded-lg shadow-md transition-transform",
    dialog?.size == "md" && "sm:w-[460px]",
    dialog?.size == "sm" && "sm:w-[300px]",
    dialog?.size == "lg" && "sm:w-[600px]",
    dialog?.size == "xl" && "sm:w-[600px] lg:w-[900px]",
    dialog?.position.value === "center" && "max-h-full overflow-y-auto",
    dialog?.zoom.value && "scale-105",
    typeof attrs.class === "string" && attrs.class,
  ]),
);
</script>

<template>
  <TransitionChild
    as="div"
    enter="transition-opacity ease-motion-out duration-motion-normal motion-reduce:transition-none motion-reduce:duration-0"
    enterFrom="opacity-0"
    enterTo="opacity-100"
    leave="transition-opacity ease-motion-in duration-motion-fast motion-reduce:transition-none motion-reduce:duration-0"
    leaveFrom="opacity-100"
    leaveTo="opacity-0"
    class="fixed inset-0 bg-overlay backdrop-blur-sm"
    aria-hidden="true"
  />
  <TransitionChild
    as="div"
    enter="transition-[transform,opacity,filter] ease-motion-out duration-motion-normal will-change-[transform,opacity,filter] motion-reduce:transition-none motion-reduce:duration-0"
    enterFrom="opacity-0 translate-y-2 scale-[0.97] blur-[2px]"
    enterTo="opacity-100 translate-y-0 scale-100 blur-0"
    leave="transition-[transform,opacity] ease-motion-in duration-motion-fast will-change-[transform,opacity] motion-reduce:transition-none motion-reduce:duration-0"
    leaveFrom="opacity-100 translate-y-0 scale-100"
    leaveTo="opacity-0 translate-y-1 scale-[0.98]"
    :class="wrapperClass"
  >
    <HeadlessDialogPanel as="template">
      <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
        <slot></slot>
      </component>
    </HeadlessDialogPanel>
  </TransitionChild>
</template>
