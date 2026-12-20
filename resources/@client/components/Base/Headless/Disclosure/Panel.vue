<script lang="ts">
export default { inheritAttrs: false };

export interface PanelProps extends /* @vue-ignore */ ExtractProps<typeof HeadlessDisclosurePanel> {
  as?: string | object;
}
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { DisclosurePanel as HeadlessDisclosurePanel, TransitionRoot } from "@headlessui/vue";
import { useAttrs, computed } from "vue";

const { as = "div" } = defineProps<PanelProps>();

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge(["mt-3 text-ink-secondary leading-relaxed", typeof attrs.class === "string" && attrs.class]),
);
</script>

<template>
  <TransitionRoot
    as="div"
    class="grid"
    enter="transition-[grid-template-rows,opacity] ease-motion-out duration-motion-moderate motion-reduce:transition-none motion-reduce:duration-0"
    enterFrom="grid-rows-[0fr] opacity-0"
    enterTo="grid-rows-[1fr] opacity-100"
    entered="grid-rows-[1fr]"
    leave="transition-[grid-template-rows,opacity] ease-motion-in duration-motion-normal motion-reduce:transition-none motion-reduce:duration-0"
    leaveFrom="grid-rows-[1fr] opacity-100"
    leaveTo="grid-rows-[0fr] opacity-0"
  >
    <div class="min-h-0 overflow-hidden">
      <HeadlessDisclosurePanel as="template">
        <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
          <slot></slot>
        </component>
      </HeadlessDisclosurePanel>
    </div>
  </TransitionRoot>
</template>
