<script lang="ts">
export default { inheritAttrs: false };

export interface ButtonProps extends /* @vue-ignore */ ButtonHTMLAttributes {
  as?: string | object;
}
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, type ButtonHTMLAttributes, useAttrs, inject } from "vue";
import { type ProvideTab } from "./Tab/Provider.vue";
import { type ProvideList } from "./List.vue";

const { as = "a" } = defineProps<ButtonProps>();

const attrs = useAttrs();

const tab = inject<ProvideTab>("tab");
const list = inject<ProvideList>("list");

const computedClass = computed(() =>
  twMerge([
    "cursor-pointer block appearance-none px-3 py-2 border border-transparent text-ink-secondary transition-colors",

    list?.variant == "tabs" && "block border-transparent rounded-t-md",
    list?.variant == "tabs" && tab?.selected.value && "bg-surface border-line border-b-transparent font-medium",
    list?.variant == "tabs" && !tab?.selected.value && "hover:bg-muted",

    list?.variant == "pills" && "rounded-md border-0",
    list?.variant == "pills" && tab?.selected.value && "bg-primary text-ink-on-solid font-medium",

    list?.variant == "boxed-tabs" && "rounded-md py-1.5",
    list?.variant == "boxed-tabs" &&
      tab?.selected.value &&
      "text-ink-secondary border shadow-sm font-medium border-line bg-surface",

    list?.variant == "link-tabs" && "border-b-2 border-transparent",
    list?.variant == "link-tabs" && tab?.selected.value && "border-b-primary font-medium",

    typeof attrs.class === "string" && attrs.class,
  ]),
);
</script>

<template>
  <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
    <slot></slot>
  </component>
</template>
