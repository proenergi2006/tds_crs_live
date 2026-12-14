<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, useAttrs, inject } from "vue";
import { type ProvideTable } from "./Table.vue";
import { type ProvideThead } from "./Thead.vue";

const table = inject<ProvideTable>("table", { dark: false, bordered: false, hover: false, striped: false, sm: false });
const thead = inject<ProvideThead>("thead", { variant: "default" });

const attrs = useAttrs();

const computedClass = computed(() =>
  twMerge([
    "font-medium px-5 py-3 border-b-2 border-line",
    thead?.variant === "light" && "border-b-0 text-ink-secondary",
    thead?.variant === "dark" && "border-b-0",
    table?.dark && "border-ink-secondary",
    table?.bordered && "border-l border-r border-t",
    table?.sm && "px-4 py-2",
    typeof attrs.class === "string" && attrs.class,
  ]),
);
</script>

<template>
  <th :class="computedClass" v-bind="_.omit(attrs, 'class')">
    <slot></slot>
  </th>
</template>
