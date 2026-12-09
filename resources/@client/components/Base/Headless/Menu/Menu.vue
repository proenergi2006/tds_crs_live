<script lang="ts">
export default {
  inheritAttrs: false,
};

export interface MenuProps
  extends /* @vue-ignore */ ExtractProps<typeof HeadlessMenu> {
  as?: string | object;
}
</script>

<script setup lang="ts">
import { computed, provide, ref, useAttrs } from "vue";
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { Menu as HeadlessMenu } from "@headlessui/vue";
import { useCloseWhenTriggerHidden } from "@/composables/useCloseWhenTriggerHidden";
import { MenuTriggerKey } from "./context";

const { as = "div" } = defineProps<MenuProps>();

const attrs = useAttrs();
const computedClass = computed(() =>
  twMerge(["relative", typeof attrs.class === "string" && attrs.class])
);

const triggerElRef = ref<HTMLElement | null>(null);
provide(MenuTriggerKey, triggerElRef);

let closeMenu: () => void = () => {};
const setCloseMenu = (close: () => void) => (closeMenu = close);
useCloseWhenTriggerHidden(triggerElRef, () => closeMenu());
</script>

<template>
  <HeadlessMenu as="template" v-slot="{ close }">
    <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')" @vue:mounted="setCloseMenu(close)">
      <slot></slot>
    </component>
  </HeadlessMenu>
</template>
