<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, type InputHTMLAttributes, useAttrs, inject, nextTick, onMounted, ref, watch } from "vue";
import { type ProvideFormInline } from "./FormInline.vue";
import { type ProvideInputGroup } from "./InputGroup/InputGroup.vue";

interface FormTextareaProps extends /* @vue-ignore */ InputHTMLAttributes {
  value?: InputHTMLAttributes["value"];
  modelValue?: InputHTMLAttributes["value"];
  formTextareaSize?: "sm" | "lg";
  rounded?: boolean;
  autoResize?: boolean;
}

interface FormTextareaEmit {
  (e: "update:modelValue", value: string): void;
}

const props = defineProps<FormTextareaProps>();
const attrs = useAttrs();
const formInline = inject<ProvideFormInline>("formInline", false);
const inputGroup = inject<ProvideInputGroup>("inputGroup", false);
const textareaRef = ref<HTMLTextAreaElement | null>(null);

const computedClass = computed(() =>
  twMerge([
    "disabled:bg-muted disabled:text-ink-disabled disabled:cursor-not-allowed",
    "[&[readonly]]:bg-muted [&[readonly]]:cursor-not-allowed",
    "transition-[border-color,box-shadow,background-color] duration-motion-fast ease-motion-out motion-reduce:transition-none w-full text-sm bg-surface text-ink border-line-input shadow-sm rounded-md py-3 px-3 placeholder:text-ink-tertiary focus:outline-none focus:ring-2 focus:ring-focus/10 focus:border-focus/55",
    props.formTextareaSize == "sm" && "text-xs py-1.5 px-2",
    props.formTextareaSize == "lg" && "text-lg py-1.5 px-4",
    props.rounded && "rounded-full",
    props.autoResize && "resize-none overflow-hidden",
    formInline && "flex-1",
    inputGroup && "rounded-none [&:not(:first-child)]:border-l-transparent first:rounded-l last:rounded-r z-10",
    typeof attrs.class === "string" && attrs.class,
  ]),
);

const emit = defineEmits<FormTextareaEmit>();

const localValue = computed({
  get() {
    return props.modelValue === undefined ? props.value : props.modelValue;
  },
  set(newValue) {
    emit("update:modelValue", newValue);
  },
});

function resizeTextarea() {
  if (!props.autoResize || !textareaRef.value) return;

  textareaRef.value.style.height = "auto";
  textareaRef.value.style.height = `${textareaRef.value.scrollHeight}px`;
}

function handleInput() {
  nextTick(resizeTextarea);
}

onMounted(() => {
  nextTick(resizeTextarea);
});

watch(
  () => localValue.value,
  () => {
    nextTick(resizeTextarea);
  },
);
</script>

<template>
  <textarea
    ref="textareaRef"
    :class="computedClass"
    v-bind="_.omit(attrs, 'class')"
    v-model="localValue"
    @input="handleInput"
  />
</template>
