<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, type InputHTMLAttributes, useAttrs } from "vue";
import FormCheck from "../FormCheck";

interface InputProps extends /* @vue-ignore */ InputHTMLAttributes {
  modelValue?: InputHTMLAttributes["value"];
  type: "checkbox";
}

interface InputEmit {
  (e: "update:modelValue", value: string): void;
}

const props = defineProps<InputProps>();

const attrs = useAttrs();

const computedClass = computed(() =>
  twMerge([
    "w-[38px] h-[24px] p-px rounded-full relative transition-colors duration-motion-fast ease-motion-out motion-reduce:transition-none",
    "before:w-[20px] before:h-[20px] before:shadow-xs before:bg-surface before:transition-[transform,background-color] before:duration-motion-normal before:ease-motion-out motion-reduce:before:transition-none before:absolute before:inset-y-0 before:my-auto before:rounded-full",

    "checked:bg-primary checked:border-primary checked:bg-none",
    "before:checked:translate-x-[14px] before:checked:bg-ink-on-solid",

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
  <FormCheck.Input :type="props.type" :class="computedClass" v-bind="_.omit(attrs, 'class')" v-model="localValue" />
</template>
