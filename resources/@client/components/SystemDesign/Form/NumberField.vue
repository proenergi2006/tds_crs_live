<script setup lang="ts">
import { computed, ref, useId, watch } from "vue";

import { FormInput, FormLabel } from "@/components/Base/Form";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";

const props = withDefaults(
  defineProps<{
    modelValue: number | string | null;
    format?: "number" | "currency";
    nullable?: boolean;
    label?: string;
    placeholder?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
    readonly?: boolean;
    prefix?: string;
    suffix?: string;
    min?: number;
    max?: number;
    decimals?: number;
    clamp?: boolean;
  }>(),
  {
    format: "number",
    nullable: false,
    label: "",
    placeholder: "0",
    error: "",
    required: false,
    disabled: false,
    readonly: false,
    prefix: "",
    suffix: "",
    min: undefined,
    max: undefined,
    decimals: 2,
    clamp: true,
  },
);

// tipe emit sengaja tetap number biar handler lama gak pecah, nullable ngirim null lewat cast
const emit = defineEmits<{ (e: "update:modelValue", value: number): void }>();

function emitEmpty() {
  emit("update:modelValue", null as unknown as number);
}

const isCurrency = computed(() => props.format === "currency");
const resolvedPrefix = computed(() => props.prefix || (isCurrency.value ? "Rp" : ""));
const resolvedDecimals = computed(() => (isCurrency.value ? 0 : props.decimals));
const inputId = useId();
const errorId = useId();
const hasError = computed(() => Boolean(props.error && props.error.trim()));

const displayValue = ref("");
watch(
  () => props.modelValue,
  (value) => {
    const sameNumber = parseNumber(displayValue.value) === toNumber(value);
    const sameEmptiness = !props.nullable || (displayValue.value === "") === isEmpty(value);
    if (!(sameNumber && sameEmptiness)) {
      displayValue.value = isEmpty(value) ? "" : formatDisplay(toNumber(value));
    }
  },
  { immediate: true },
);

function isEmpty(value: unknown) {
  return value === null || value === undefined || value === "";
}

function toNumber(value: unknown): number {
  if (isEmpty(value)) return 0;
  if (typeof value === "number") return Number.isFinite(value) ? (isCurrency.value ? Math.trunc(value) : value) : 0;

  const text = String(value).trim();

  if (isCurrency.value) {
    if (/^\d+\.\d{1,2}$/.test(text)) return Math.trunc(Number.parseFloat(text));
    const digits = text.replace(/[^\d]/g, "");
    return digits ? Number.parseInt(digits, 10) : 0;
  }

  return parseNumber(text);
}

function parseNumber(text: string): number {
  if (!text) return 0;
  const normalized = text.replace(/\./g, "").replace(",", ".");
  const n = Number.parseFloat(normalized);
  return Number.isFinite(n) ? n : 0;
}

function addThousandSep(intPart: string): string {
  return intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function formatDisplay(n: number): string {
  const str = String(n).replace(".", ",");
  const [intPart, decPart] = str.split(",");
  return decPart ? addThousandSep(intPart) + "," + decPart : addThousandSep(intPart);
}

function stripLeadingZeros(text: string): string {
  return text.replace(/^0+(\d)/, "$1");
}

function sanitize(raw: string): string {
  let digitsAndCommaOnly = raw.replace(/[^\d,]/g, "");

  const parts = digitsAndCommaOnly.split(",");
  if (parts.length > 2) digitsAndCommaOnly = parts[0] + "," + parts.slice(1).join("");

  const intPart = stripLeadingZeros(digitsAndCommaOnly.split(",")[0]);

  if (resolvedDecimals.value <= 0) {
    return addThousandSep(intPart);
  }

  if (digitsAndCommaOnly.includes(",")) {
    const decPart = digitsAndCommaOnly.split(",")[1].slice(0, resolvedDecimals.value);
    return addThousandSep(intPart) + "," + decPart;
  }

  return addThousandSep(intPart);
}

function handleInput(event: Event) {
  const input = event.target as HTMLInputElement;
  const clean = sanitize(input.value);
  input.value = clean;
  displayValue.value = clean;
  if (props.nullable && clean === "") {
    emitEmpty();
    return;
  }
  emit("update:modelValue", parseNumber(clean));
}

function handleBlur() {
  if (isCurrency.value) {
    const amount = parseNumber(displayValue.value);
    displayValue.value = amount ? formatDisplay(amount) : "";
    return;
  }

  if (props.nullable && displayValue.value === "") {
    if (!isEmpty(props.modelValue)) emitEmpty();
    return;
  }

  let n = parseNumber(displayValue.value);
  if (props.clamp) {
    if (props.min !== undefined && n < props.min) n = props.min;
    if (props.max !== undefined && n > props.max) n = props.max;
  }
  emit("update:modelValue", n);
  displayValue.value = n || props.nullable ? formatDisplay(n) : "";
}
</script>

<template>
  <div>
    <FormLabel v-if="label" :for="inputId">
      {{ label }}
      <RequiredAsterisk v-if="required" />
    </FormLabel>

    <FormInput
      :id="inputId"
      :model-value="displayValue"
      type="text"
      :inputmode="isCurrency ? 'numeric' : 'decimal'"
      autocomplete="off"
      :placeholder="placeholder"
      :disabled="disabled"
      :readonly="readonly"
      :prefix="resolvedPrefix"
      :suffix="suffix"
      :aria-invalid="hasError ? 'true' : undefined"
      :aria-describedby="hasError ? errorId : undefined"
      class="text-right tabular-nums"
      :class="hasError ? 'input-error' : ''"
      @input="handleInput"
      @blur="handleBlur"
    />

    <Transition name="field-error">
      <small v-if="hasError" :id="errorId" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>
