<script lang="ts">
export default { inheritAttrs: false };

export interface ItemsProps extends /* @vue-ignore */ ExtractProps<typeof HeadlessMenuItems> {
  as?: string | object;
  placement?:
    | "top-start"
    | "top"
    | "top-end"
    | "right-start"
    | "right"
    | "right-end"
    | "bottom-end"
    | "bottom"
    | "bottom-start"
    | "left-start"
    | "left"
    | "left-end";
}
</script>

<script setup lang="ts">
import { computed, inject, ref, useAttrs } from "vue";
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { MenuItems as HeadlessMenuItems, TransitionRoot } from "@headlessui/vue";
import { useFloatingPanel } from "@/composables/useFloatingPanel";
import { MenuTriggerKey } from "./context";

const { as = "div", placement = "bottom-end" } = defineProps<ItemsProps>();

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge(["p-2 shadow-md bg-raised border-transparent rounded-md", typeof attrs.class === "string" && attrs.class]),
);

const triggerElRef = inject(MenuTriggerKey);
const panelElRef = ref<HTMLElement | null>(null);
const { floatingStyles, isPositioned, transformOrigin } = useFloatingPanel(
  triggerElRef ?? ref(null),
  panelElRef,
  computed(() => placement),
);
</script>

<template>
  <Teleport to="body">
    <TransitionRoot
      as="template"
      enter="transition-[opacity,transform,filter] duration-motion-normal ease-motion-popover motion-reduce:transition-none motion-reduce:duration-0"
      enterFrom="opacity-0 scale-95 blur-[2px]"
      enterTo="opacity-100 scale-100 blur-0"
      leave="transition-[opacity,transform] duration-motion-fast ease-motion-in motion-reduce:transition-none motion-reduce:duration-0"
      leaveFrom="opacity-100 scale-100"
      leaveTo="opacity-0 scale-[.98]"
    >
      <div
        ref="panelElRef"
        class="z-[9999]"
        :style="[floatingStyles, { transformOrigin }, !isPositioned ? { visibility: 'hidden' } : {}]"
      >
        <HeadlessMenuItems as="template">
          <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
            <slot></slot>
          </component>
        </HeadlessMenuItems>
      </div>
    </TransitionRoot>
  </Teleport>
</template>
