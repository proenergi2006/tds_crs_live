<script lang="ts">
export default {
  inheritAttrs: false,
};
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

const props = withDefaults(defineProps<FormInputProps>(), {
  prefix: "",
  suffix: "",
});
const attrs = useAttrs();
const formInline = inject<ProvideFormInline>("formInline", false);
const inputGroup = inject<ProvideInputGroup>("inputGroup", false);

const computedClass = computed(() =>
  twMerge([
    "disabled:bg-slate-100 disabled:cursor-not-allowed dark:disabled:bg-darkmode-800/50 dark:disabled:border-transparent",
    "[&[readonly]]:bg-slate-100 [&[readonly]]:cursor-not-allowed [&[readonly]]:dark:bg-darkmode-800/50 [&[readonly]]:dark:border-transparent",
    "transition duration-200 ease-in-out w-full text-sm border-slate-200 shadow-sm rounded-md py-3 px-3 placeholder:text-slate-400 focus:ring-4 focus:ring-primary focus:ring-opacity-20 focus:border-primary focus:border-opacity-40 dark:bg-darkmode-800 dark:border-transparent dark:focus:ring-slate-700 dark:focus:ring-opacity-50 dark:placeholder:text-slate-500",
    props.formInputSize == "sm" && "text-xs py-1.5 px-2",
    props.formInputSize == "lg" && "text-lg py-1.5 px-4",
    props.rounded && "rounded-full",
    formInline && "flex-1",
    inputGroup &&
      "rounded-none [&:not(:first-child)]:border-l-transparent first:rounded-l last:rounded-r z-10",
    typeof attrs.class === "string" && attrs.class,
  ])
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

// Prefix/suffix di dalam field. Wrapper hanya dirender bila salah satunya diisi,
// jadi input biasa tidak berubah. Class dari pemanggil tetap menempel di <input>.
const AFFIX_GAP_PX = 8;

const hasAffix = computed(() => !!(props.prefix || props.suffix));
const prefixEl = ref<HTMLElement | null>(null);
const suffixEl = ref<HTMLElement | null>(null);
const paddingLeft = ref<string | undefined>(undefined);
const paddingRight = ref<string | undefined>(undefined);
let affixObserver: ResizeObserver | null = null;

const affixStyle = computed(() =>
  hasAffix.value
    ? { paddingLeft: paddingLeft.value, paddingRight: paddingRight.value }
    : undefined
);

function measureAffixes() {
  paddingLeft.value =
    props.prefix && prefixEl.value
      ? `${prefixEl.value.offsetWidth + AFFIX_GAP_PX}px`
      : undefined;
  paddingRight.value =
    props.suffix && suffixEl.value
      ? `${suffixEl.value.offsetWidth + AFFIX_GAP_PX}px`
      : undefined;
}

// ResizeObserver, bukan sekali ukur: lebar simbol berubah saat font web selesai dimuat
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
  () => nextTick(observeAffixes)
);
</script>

<template>
  <div v-if="hasAffix" :class="['relative w-full', formInline && 'flex-1']">
    <div
      v-if="prefix"
      ref="prefixEl"
      class="absolute inset-y-0 left-0 z-10 flex items-center whitespace-nowrap pl-3 text-sm text-slate-500 pointer-events-none"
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
      class="absolute inset-y-0 right-0 z-10 flex items-center whitespace-nowrap pr-3 text-sm text-slate-500 pointer-events-none"
    >
      {{ suffix }}
    </div>
  </div>

  <input
    v-else
    :class="computedClass"
    :type="props.type"
    v-bind="_.omit(attrs, 'class')"
    v-model="localValue"
  />
</template>
