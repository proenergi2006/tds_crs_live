<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import {
  computed,
  type InputHTMLAttributes,
  useAttrs,
  inject,
  ref,
  watch,
  nextTick,
  onMounted,
  onBeforeUnmount,
} from "vue";
import { type ProvideFormInline } from "./FormInline.vue";
import { type ProvideInputGroup } from "./InputGroup/InputGroup.vue";

interface FormInputProps extends /* @vue-ignore */ InputHTMLAttributes {
  value?: InputHTMLAttributes["value"];
  modelValue?: InputHTMLAttributes["value"];
  formInputSize?: "sm" | "lg";
  rounded?: boolean;
  prefix?: string;
  suffix?: string;
}

interface FormInputEmit {
  (e: "update:modelValue", value: string): void;
}

const props = withDefaults(defineProps<FormInputProps>(), { prefix: "", suffix: "" });
const attrs = useAttrs();
const formInline = inject<ProvideFormInline>("formInline", false);
const inputGroup = inject<ProvideInputGroup>("inputGroup", false);

const computedClass = computed(() =>
  twMerge([
    "disabled:bg-muted disabled:text-ink-disabled disabled:cursor-not-allowed",
    "[&[readonly]]:bg-muted [&[readonly]]:cursor-not-allowed",
    "transition-[border-color,box-shadow,background-color] duration-motion-fast ease-motion-out motion-reduce:transition-none w-full text-sm bg-surface text-ink border-line-input shadow-sm rounded-md py-3 px-3 placeholder:text-ink-tertiary focus:outline-none focus:ring-2 focus:ring-focus/10 focus:border-focus/55",
    props.formInputSize == "sm" && "text-xs py-1.5 px-2",
    props.formInputSize == "lg" && "text-lg py-1.5 px-4",
    props.rounded && "rounded-full",
    formInline && "flex-1",
    inputGroup && "rounded-none [&:not(:first-child)]:border-l-transparent first:rounded-l last:rounded-r z-10",
    typeof attrs.class === "string" && attrs.class,
  ]),
);

const emit = defineEmits<FormInputEmit>();

const localValue = computed({
  get() {
    return props.modelValue === undefined ? props.value : props.modelValue;
  },
  set(newValue) {
    emit("update:modelValue", newValue);
  },
});

const AFFIX_GAP_PX = 8;

const hasAffix = computed(() => !!(props.prefix || props.suffix));
const prefixEl = ref<HTMLElement | null>(null);
const suffixEl = ref<HTMLElement | null>(null);
const paddingLeft = ref<string | undefined>(undefined);
const paddingRight = ref<string | undefined>(undefined);
let affixObserver: ResizeObserver | null = null;

const affixStyle = computed(() =>
  hasAffix.value ? { paddingLeft: paddingLeft.value, paddingRight: paddingRight.value } : undefined,
);

function measureAffixes() {
  paddingLeft.value = props.prefix && prefixEl.value ? `${prefixEl.value.offsetWidth + AFFIX_GAP_PX}px` : undefined;
  paddingRight.value = props.suffix && suffixEl.value ? `${suffixEl.value.offsetWidth + AFFIX_GAP_PX}px` : undefined;
}

function observeAffixes() {
  affixObserver?.disconnect();
  if (!hasAffix.value) return;
  affixObserver = new ResizeObserver(measureAffixes);
  if (prefixEl.value) affixObserver.observe(prefixEl.value);
  if (suffixEl.value) affixObserver.observe(suffixEl.value);
  measureAffixes();
}

onMounted(observeAffixes);
onBeforeUnmount(() => affixObserver?.disconnect());
watch(
  () => [props.prefix, props.suffix],
  () => nextTick(observeAffixes),
);
</script>

<template>
  <div v-if="hasAffix" :class="['relative w-full', formInline && 'flex-1']">
    <div
      v-if="prefix"
      ref="prefixEl"
      class="absolute inset-y-0 left-0 z-10 flex items-center whitespace-nowrap pl-3 text-sm text-ink-tertiary pointer-events-none"
    >
      {{ prefix }}
    </div>

    <input
      :class="computedClass"
      :type="props.type"
      v-bind="_.omit(attrs, 'class')"
      :style="affixStyle"
      v-model="localValue"
    />

    <div
      v-if="suffix"
      ref="suffixEl"
      class="absolute inset-y-0 right-0 z-10 flex items-center whitespace-nowrap pr-3 text-sm text-ink-tertiary pointer-events-none"
    >
      {{ suffix }}
    </div>
  </div>

  <input v-else :class="computedClass" :type="props.type" v-bind="_.omit(attrs, 'class')" v-model="localValue" />
</template>
