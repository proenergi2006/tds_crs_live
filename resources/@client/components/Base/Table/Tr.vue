<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, useAttrs, inject } from "vue";
import { type ProvideTable } from "./Table.vue";

const table = inject<ProvideTable>("table", { dark: false, bordered: false, hover: false, striped: false, sm: false });

const attrs = useAttrs();

const computedClass = computed(() =>
  twMerge([
    table?.hover && "[&:hover_td]:bg-subtle",
    table?.striped && "[&:nth-of-type(odd)_td]:bg-muted",
    typeof attrs.class === "string" && attrs.class,
  ]),
);
</script>

<template>
  <tr :class="computedClass" v-bind="_.omit(attrs, 'class')">
    <slot></slot>
  </tr>
</template>
