<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, type InputHTMLAttributes, useAttrs } from "vue";

interface InputProps extends /* @vue-ignore */ InputHTMLAttributes {
  modelValue?: InputHTMLAttributes["value"];
  type: "radio" | "checkbox";
}

interface InputEmit {
  (e: "update:modelValue", value: string): void;
}

const props = defineProps<InputProps>();

const attrs = useAttrs();

const computedClass = computed(() =>
  twMerge([
    "transition-[background-color,border-color,box-shadow] duration-motion-fast ease-motion-out motion-reduce:transition-none",

    props.type == "radio" &&
      "bg-surface shadow-sm border-line-input cursor-pointer focus:ring-0 focus:ring-offset-0 focus-visible:ring-2 focus-visible:ring-offset-0 focus-visible:ring-focus/20",

    props.type == "checkbox" &&
      "bg-surface shadow-sm border-line-input cursor-pointer rounded focus:ring-0 focus:ring-offset-0 focus-visible:ring-2 focus-visible:ring-offset-0 focus-visible:ring-focus/20",

    "[&[type='radio']]:checked:bg-primary [&[type='radio']]:checked:border-primary [&[type='radio']]:checked:border-opacity-10",
    "[&[type='checkbox']]:checked:bg-primary [&[type='checkbox']]:checked:border-primary [&[type='checkbox']]:checked:border-opacity-10",

    "[&:disabled:not(:checked)]:bg-muted [&:disabled:not(:checked)]:cursor-not-allowed",

    "[&:disabled:checked]:opacity-70 [&:disabled:checked]:cursor-not-allowed",

    typeof attrs.class === "string" && attrs.class,
  ]),
);

const emit = defineEmits<InputEmit>();

const localValue = computed({
  get() {
    return props.modelValue;
  },
  set(newValue) {
    emit("update:modelValue", newValue);
  },
});
</script>

<template>
  <input :class="computedClass" :type="props.type" v-bind="_.omit(attrs, 'class')" v-model="localValue" />
</template>
