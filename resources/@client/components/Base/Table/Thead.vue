<script lang="ts">
export default { inheritAttrs: false };

export interface TheadProps extends /* @vue-ignore */ HTMLAttributes {
  variant?: "default" | "light" | "dark";
}
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, type HTMLAttributes, useAttrs, provide } from "vue";

export type ProvideThead = { variant?: "default" | "light" | "dark" };

const props = withDefaults(defineProps<TheadProps>(), { variant: "default" });

const attrs = useAttrs();

const computedClass = computed(() =>
  twMerge([
    props.variant === "light" && "bg-muted",
    props.variant === "dark" && "bg-inverse text-ink-inverse",
    typeof attrs.class === "string" && attrs.class,
  ]),
);

provide<ProvideThead>("thead", { variant: props.variant });
</script>

<template>
  <thead :class="computedClass" v-bind="_.omit(attrs, 'class')">
    <slot></slot>
  </thead>
</template>
