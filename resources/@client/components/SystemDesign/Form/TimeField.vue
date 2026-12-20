<script lang="ts">
export default { inheritAttrs: false };
</script>

<script setup lang="ts">
import { computed, nextTick, ref, useId, watch } from "vue";

import { FormInput, FormLabel } from "@/components/Base/Form";
import Popover from "@/components/Base/Headless/Popover";
import Lucide from "@/components/Base/Lucide";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";

const props = withDefaults(
  defineProps<{
    modelValue: string;
    id?: string;
    label?: string;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    error?: string;
  }>(),
  { id: undefined, label: "", placeholder: "HH:MM", required: false, disabled: false, error: "" },
);

const fallbackId = useId();
const fieldId = computed(() => props.id ?? fallbackId);
const errorId = useId();

const emit = defineEmits<{ (e: "update:modelValue", value: string): void }>();

const FULL_TIME = /^([01]\d|2[0-3]):[0-5]\d$/;
const MINUTE_STEP = 5;

const HOUR_OPTIONS = Array.from({ length: 24 }, (_, index) => String(index).padStart(2, "0"));
const MINUTE_OPTIONS = Array.from({ length: 60 / MINUTE_STEP }, (_, index) =>
  String(index * MINUTE_STEP).padStart(2, "0"),
);

const inputRef = ref<{ $el: HTMLInputElement } | null>(null);
const text = ref(FULL_TIME.test(props.modelValue) ? props.modelValue : "");

const selectedHour = computed(() => (FULL_TIME.test(props.modelValue) ? props.modelValue.slice(0, 2) : ""));
const selectedMinute = computed(() => (FULL_TIME.test(props.modelValue) ? props.modelValue.slice(3, 5) : ""));

function committedValue(value: string): string {
  return FULL_TIME.test(value) ? value : "";
}

function digitsOf(value: string): string {
  return value.replace(/\D/g, "").slice(0, 4);
}

function formatDigits(digits: string, trailingColon: boolean): string {
  const hours: string[] = [];
  const minutes: string[] = [];

  for (const digit of digits) {
    if (hours.length < 2) {
      if (hours.length === 0) {
        if (digit > "2") hours.push("0", digit);
        else hours.push(digit);
      } else if (!(hours[0] === "2" && digit > "3")) {
        hours.push(digit);
      }
    } else if (minutes.length === 0) {
      if (digit > "5") minutes.push("0", digit);
      else minutes.push(digit);
    } else if (minutes.length === 1) {
      minutes.push(digit);
    }
  }

  const hh = hours.join("");
  const mm = minutes.join("");

  if (hh.length < 2) return hh;

  return mm.length > 0 || trailingColon ? `${hh}:${mm}` : hh;
}

function setText(value: string): void {
  text.value = value;

  if (inputRef.value) inputRef.value.$el.value = value;
}

function emitIfChanged(): void {
  const next = committedValue(text.value);

  if (next !== props.modelValue) emit("update:modelValue", next);
}

function handleInput(raw: string | number | undefined): void {
  const rawText = String(raw ?? "");
  const previous = text.value;
  const isDeleting = rawText.length < previous.length;

  let digits = digitsOf(rawText);

  if (isDeleting && digits === digitsOf(previous)) digits = digits.slice(0, -1);

  setText(formatDigits(digits, !isDeleting));
  emitIfChanged();
}

function handleBlur(): void {
  const [hh = "", mm = ""] = text.value.split(":");

  if (FULL_TIME.test(text.value)) {
    emitIfChanged();

    return;
  }

  if (hh.length === 2 && mm === "" && FULL_TIME.test(`${hh}:00`)) {
    setText(`${hh}:00`);
  } else {
    setText("");
  }

  emitIfChanged();
}

function selectHour(hour: string): void {
  emit("update:modelValue", `${hour}:${selectedMinute.value || "00"}`);
}

function selectMinute(minute: string, close: () => void): void {
  emit("update:modelValue", `${selectedHour.value || "00"}:${minute}`);
  close();
}

let scrolledPanel: Element | null = null;

function scrollColumnsToSelected(el: Element | null): void {
  if (!el) {
    scrolledPanel = null;

    return;
  }

  if (el === scrolledPanel) return;

  scrolledPanel = el;

  nextTick(() => {
    el.querySelectorAll<HTMLElement>("[data-time-column]").forEach((column) => {
      const target =
        column.querySelector<HTMLElement>('[aria-pressed="true"]') ?? column.querySelector<HTMLElement>("button");

      if (target) column.scrollTop = Math.max(0, target.offsetTop - column.clientHeight / 2 + target.offsetHeight / 2);
    });
  });
}

watch(
  () => props.modelValue,
  (value) => {
    if (value !== committedValue(text.value)) setText(committedValue(value));
  },
);
</script>

<template>
  <div>
    <FormLabel v-if="label" :for="fieldId">
      {{ label }}
      <RequiredAsterisk v-if="required" />
    </FormLabel>

    <div class="relative">
      <FormInput
        v-bind="$attrs"
        :id="fieldId"
        ref="inputRef"
        type="text"
        inputmode="numeric"
        maxlength="5"
        autocomplete="off"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? errorId : undefined"
        class="pr-10 tabular-nums"
        :class="error ? 'input-error' : ''"
        :model-value="text"
        :placeholder="placeholder"
        :disabled="disabled"
        @update:model-value="handleInput"
        @blur="handleBlur"
      />

      <Popover class="absolute inset-y-0 right-0 z-10" v-slot="{ close }">
        <Popover.Button
          as="button"
          type="button"
          aria-label="Pilih jam"
          :disabled="disabled"
          class="flex h-full w-10 items-center justify-center text-ink-tertiary transition-colors duration-motion-fast ease-motion-out hover:text-ink-secondary focus-visible:text-primary-text focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none"
        >
          <Lucide icon="Clock" class="h-4 w-4" />
        </Popover.Button>

        <Popover.Panel placement="bottom-end" class="w-40 border border-line">
          <div :ref="(el) => scrollColumnsToSelected(el as Element | null)" class="flex gap-2">
            <div class="flex-1">
              <p class="px-2 pb-1 text-caption text-ink-tertiary">Jam</p>
              <div data-time-column class="relative max-h-52 overflow-y-auto">
                <button
                  v-for="hour in HOUR_OPTIONS"
                  :key="hour"
                  type="button"
                  :aria-pressed="hour === selectedHour"
                  class="num-sm block w-full rounded-md px-2 py-1 text-center transition-colors duration-motion-fast ease-motion-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/25 motion-reduce:transition-none"
                  :class="hour === selectedHour ? 'bg-primary text-ink-on-solid' : 'hover:bg-muted'"
                  @click="selectHour(hour)"
                >
                  {{ hour }}
                </button>
              </div>
            </div>

            <div class="flex-1">
              <p class="px-2 pb-1 text-caption text-ink-tertiary">Menit</p>
              <div data-time-column class="relative max-h-52 overflow-y-auto">
                <button
                  v-for="minute in MINUTE_OPTIONS"
                  :key="minute"
                  type="button"
                  :aria-pressed="minute === selectedMinute"
                  class="num-sm block w-full rounded-md px-2 py-1 text-center transition-colors duration-motion-fast ease-motion-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/25 motion-reduce:transition-none"
                  :class="minute === selectedMinute ? 'bg-primary text-ink-on-solid' : 'hover:bg-muted'"
                  @click="selectMinute(minute, close)"
                >
                  {{ minute }}
                </button>
              </div>
            </div>
          </div>
        </Popover.Panel>
      </Popover>
    </div>

    <Transition name="field-error">
      <small v-if="error" :id="errorId" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>
