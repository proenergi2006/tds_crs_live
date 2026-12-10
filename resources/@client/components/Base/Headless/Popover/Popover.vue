<script lang="ts">
export default {
  inheritAttrs: false,
};

export interface PopoverProps
  extends /* @vue-ignore */ ExtractProps<typeof HeadlessPopover> {
  as?: string | object;
}
</script>

<script setup lang="ts">
import { computed, provide, ref, useAttrs } from "vue";
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { Popover as HeadlessPopover } from "@headlessui/vue";
import { useCloseWhenTriggerHidden } from "@/composables/useCloseWhenTriggerHidden";
import { PopoverTriggerKey } from "./context";

const { as = "div" } = defineProps<PopoverProps>();

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge(["relative", typeof attrs.class === "string" && attrs.class])
);

const triggerElRef = ref<HTMLElement | null>(null);
provide(PopoverTriggerKey, triggerElRef);

let closePopover: () => void = () => {};
const setClosePopover = (close: () => void) => (closePopover = close);
useCloseWhenTriggerHidden(triggerElRef, () => closePopover());
</script>

<template>
  <HeadlessPopover
    :is="as"
    :class="computedClass"
    v-bind="_.omit(attrs, 'class')"
    v-slot="{ close }"
    @vue:mounted="setClosePopover(close)"
  >
    <slot :close="close"></slot>
  </HeadlessPopover>
</template>
