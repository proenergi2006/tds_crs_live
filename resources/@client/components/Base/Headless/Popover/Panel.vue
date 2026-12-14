<script lang="ts">
export default { inheritAttrs: false };

export interface PanelProps extends /* @vue-ignore */ ExtractProps<typeof HeadlessPopoverPanel> {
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
import { PopoverPanel as HeadlessPopoverPanel, TransitionRoot } from "@headlessui/vue";
import { useFloatingPanel } from "@/composables/useFloatingPanel";
import { PopoverTriggerKey } from "./context";

const { as = "div", placement = "bottom-end" } = defineProps<PanelProps>();

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge(["p-2 shadow-md bg-raised border-transparent rounded-md", typeof attrs.class === "string" && attrs.class]),
);

const triggerElRef = inject(PopoverTriggerKey);
const panelElRef = ref<HTMLElement | null>(null);
const { floatingStyles, isPositioned, placement: resolvedPlacement } = useFloatingPanel(
  triggerElRef ?? ref(null),
  panelElRef,
  computed(() => placement),
);

// Panel tumbuh dari sisi yang menempel ke pemicunya (mengikuti hasil flip), bukan dari tengah.
const transformOrigin = computed(() => {
  const [side, align = "center"] = resolvedPlacement.value.split("-");
  const cross = { start: side === "top" || side === "bottom" ? "left" : "top", end: side === "top" || side === "bottom" ? "right" : "bottom", center: "center" }[align] ?? "center";

  if (side === "bottom") return `${cross} top`;
  if (side === "top") return `${cross} bottom`;
  if (side === "right") return `left ${cross}`;

  return `right ${cross}`;
});
</script>

<template>
  <Teleport to="body">
    <TransitionRoot
      as="template"
      enter="transition-[opacity,transform,filter] duration-200 ease-[cubic-bezier(.2,.8,.2,1)] motion-reduce:transition-none"
      enterFrom="opacity-0 scale-95 blur-[2px]"
      enterTo="opacity-100 scale-100 blur-0"
      leave="transition-[opacity,transform] duration-100 ease-in motion-reduce:transition-none"
      leaveFrom="opacity-100 scale-100"
      leaveTo="opacity-0 scale-[.98]"
    >
      <div ref="panelElRef" class="z-[9999]" :style="[floatingStyles, { transformOrigin }, !isPositioned ? { visibility: 'hidden' } : {}]">
        <HeadlessPopoverPanel :as="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
          <slot></slot>
        </HeadlessPopoverPanel>
      </div>
    </TransitionRoot>
  </Teleport>
</template>
