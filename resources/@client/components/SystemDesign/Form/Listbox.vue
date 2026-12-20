<script lang="ts">
export { type SelectOption, type SelectOptionValue } from "./selectOption";
</script>

<script setup lang="ts">
import { computed, ref, useId, watchEffect, type ComponentPublicInstance } from "vue";
import {
  Listbox as HeadlessListbox,
  ListboxButton as HeadlessListboxButton,
  ListboxLabel as HeadlessListboxLabel,
  ListboxOption as HeadlessListboxOption,
  ListboxOptions as HeadlessListboxOptions,
  Portal as HeadlessPortal,
  TransitionRoot,
} from "@headlessui/vue";
import { type Placement } from "@floating-ui/vue";

import Lucide from "@/components/Base/Lucide";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useFloatingPanel } from "@/composables/useFloatingPanel";
import { twMerge } from "@/utils/tw-merge";

import {
  isValueEmpty,
  normalizeArrayValues,
  resolveElement,
  useTriggerWidth,
  type SelectModelValue,
  type SelectOption,
  type SelectOptionValue,
} from "./selectOption";

const props = withDefaults(
  defineProps<{
    modelValue: SelectModelValue;
    options: SelectOption[];
    label?: string;
    placeholder?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
    multiple?: boolean;
    clearable?: boolean;
    loading?: boolean;
    emptyText?: string;
    size?: "sm" | "md" | "lg";
    placement?: Placement;
  }>(),
  {
    label: "",
    placeholder: "Pilih…",
    error: "",
    required: false,
    disabled: false,
    multiple: false,
    clearable: false,
    loading: false,
    emptyText: "Tidak ada pilihan",
    size: "md",
    placement: "bottom-start",
  },
);

const emit = defineEmits<{ (e: "update:modelValue", value: SelectOptionValue | SelectOptionValue[] | null): void }>();

const errorId = useId();
const triggerButtonRef = ref<HTMLElement | ComponentPublicInstance | null>(null);
const triggerElRef = ref<HTMLElement | null>(null);
const panelElRef = ref<HTMLElement | null>(null);

watchEffect(() => {
  triggerElRef.value = resolveElement(triggerButtonRef.value);
});

const { floatingStyles, isPositioned, transformOrigin } = useFloatingPanel(
  triggerElRef,
  panelElRef,
  computed(() => props.placement),
);

const { panelWidth } = useTriggerWidth(triggerElRef);

const optionByKey = computed(() => {
  const map = new Map<string, SelectOption>();
  for (const option of props.options) {
    map.set(String(option.value), option);
  }
  return map;
});

const selectedSingleOption = computed(() => {
  if (props.multiple || isValueEmpty(props.modelValue, false)) return null;

  return optionByKey.value.get(String(props.modelValue)) ?? null;
});

const selectedMultiOptions = computed(() => {
  if (!props.multiple) return [];

  return normalizeArrayValues(props.modelValue).map(
    (val) => optionByKey.value.get(String(val)) ?? { value: val, label: String(val) },
  );
});

const hasError = computed(() => Boolean(props.error && props.error.trim()));
const hasSelection = computed(() => !isValueEmpty(props.modelValue, props.multiple));
const showClear = computed(() => props.clearable && hasSelection.value && !props.disabled);

const sizeClass = computed(() => {
  if (props.size === "sm") return "min-h-8 py-1.5 pl-2.5 text-xs";
  if (props.size === "lg") return "min-h-12 py-2.5 pl-4 text-base";

  return "min-h-[44px] py-2 pl-3 text-sm";
});

const paddingRightClass = computed(() => {
  if (showClear.value) return props.size === "sm" ? "pr-12" : "pr-14";

  return props.size === "sm" ? "pr-7" : "pr-9";
});

function triggerClass(isOpen: boolean): string {
  return twMerge([
    "relative flex w-full items-center gap-2 rounded-md border border-line-input bg-surface text-left text-ink shadow-sm transition-[border-color,box-shadow,background-color] duration-motion-fast ease-motion-out motion-reduce:transition-none",
    "focus:outline-none focus-visible:border-focus/55 focus-visible:ring-2 focus-visible:ring-focus/15",
    sizeClass.value,
    paddingRightClass.value,
    isOpen && "border-focus/55 ring-2 ring-focus/10",
    hasError.value && "input-error",
    props.disabled ? "cursor-not-allowed bg-muted text-ink-disabled" : "cursor-pointer",
  ]);
}

function onUpdate(value: unknown) {
  emit("update:modelValue", value as SelectOptionValue | SelectOptionValue[] | null);
}

function clearSelection() {
  if (props.disabled) return;

  emit("update:modelValue", props.multiple ? [] : null);
}

function removeMultiItem(targetValue: SelectOptionValue) {
  if (props.disabled) return;

  const next = normalizeArrayValues(props.modelValue).filter((item) => item !== targetValue);
  emit("update:modelValue", next);
}
</script>

<template>
  <div>
    <HeadlessListbox
      :model-value="modelValue ?? (multiple ? [] : undefined)"
      :multiple="multiple"
      :disabled="disabled"
      v-slot="{ open }"
      @update:model-value="onUpdate"
    >
      <HeadlessListboxLabel v-if="label" class="inline-block mb-2 text-form-label">
        {{ label }}
        <RequiredAsterisk v-if="required" />
      </HeadlessListboxLabel>

      <div class="relative">
        <HeadlessListboxButton
          ref="triggerButtonRef"
          :class="triggerClass(open)"
          :aria-invalid="hasError ? 'true' : undefined"
          :aria-describedby="hasError ? errorId : undefined"
        >
          <template v-if="multiple">
            <span v-if="!selectedMultiOptions.length" class="truncate text-ink-tertiary">
              {{ placeholder }}
            </span>

            <span v-else class="flex flex-1 flex-wrap items-center gap-1">
              <span
                v-for="item in selectedMultiOptions"
                :key="String(item.value)"
                class="inline-flex items-center gap-1 rounded bg-muted px-2 py-0.5 text-xs font-medium text-ink"
              >
                <span class="max-w-[14rem] truncate">{{ item.label }}</span>
                <span
                  v-if="!disabled"
                  role="button"
                  tabindex="-1"
                  :aria-label="`Hapus ${item.label}`"
                  class="rounded text-ink-tertiary transition-colors duration-motion-fast hover:text-danger-text motion-reduce:transition-none"
                  @mousedown.prevent.stop
                  @click.stop="removeMultiItem(item.value)"
                >
                  <Lucide icon="X" class="h-3 w-3" />
                </span>
              </span>
            </span>
          </template>

          <template v-else>
            <Lucide
              v-if="selectedSingleOption?.icon"
              :icon="selectedSingleOption.icon"
              class="h-4 w-4 shrink-0 text-ink-secondary"
            />
            <span class="flex-1 truncate" :class="!selectedSingleOption ? 'text-ink-tertiary' : ''">
              {{ selectedSingleOption?.label ?? placeholder }}
            </span>
          </template>

          <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center">
            <Lucide
              icon="ChevronDown"
              class="h-4 w-4 text-ink-tertiary transition-transform duration-motion-fast ease-motion-out motion-reduce:transition-none"
              :class="open ? 'rotate-180' : ''"
            />
          </span>
        </HeadlessListboxButton>

        <button
          v-if="showClear"
          type="button"
          aria-label="Bersihkan pilihan"
          title="Bersihkan"
          class="absolute right-8 top-1/2 -translate-y-1/2 rounded p-0.5 text-ink-tertiary transition-colors duration-motion-fast hover:bg-muted hover:text-ink-secondary motion-reduce:transition-none"
          @mousedown.prevent.stop
          @click.stop="clearSelection"
        >
          <Lucide icon="X" class="h-3.5 w-3.5" />
        </button>
      </div>

      <HeadlessPortal>
        <TransitionRoot
          :show="open"
          as="template"
          enter="transition-[opacity,transform,filter] duration-motion-normal ease-motion-popover motion-reduce:transition-none motion-reduce:duration-0"
          enterFrom="opacity-0 scale-95 blur-[2px]"
          enterTo="opacity-100 scale-100 blur-0"
          leave="transition-[opacity,transform] duration-motion-fast ease-motion-in motion-reduce:transition-none motion-reduce:duration-0"
          leaveFrom="opacity-100 scale-100"
          leaveTo="opacity-0 scale-[.98]"
        >
          <div
            ref="panelElRef"
            class="z-[10000]"
            :style="[
              floatingStyles,
              { transformOrigin, width: panelWidth },
              !isPositioned ? { visibility: 'hidden' } : {},
            ]"
          >
            <HeadlessListboxOptions
              static
              class="max-h-60 overflow-y-auto rounded-lg border border-line bg-raised p-1 shadow-md focus:outline-none"
            >
              <div v-if="loading" class="flex items-center justify-center gap-2 px-3 py-4 text-body text-ink-tertiary">
                <Lucide icon="Loader2" class="h-4 w-4 animate-spin" />
                Memuat…
              </div>

              <div v-else-if="!options.length" class="px-3 py-4 text-center text-body text-ink-tertiary">
                {{ emptyText }}
              </div>

              <template v-else>
                <HeadlessListboxOption
                  v-for="option in options"
                  :key="String(option.value)"
                  :value="option.value"
                  :disabled="option.disabled"
                  as="template"
                  v-slot="{ active, selected, disabled: optionDisabled }"
                >
                  <li
                    class="flex items-center gap-2.5 rounded-md px-2.5 py-2 text-sm transition-colors duration-motion-fast ease-motion-out motion-reduce:transition-none"
                    :class="[
                      active && !optionDisabled ? 'bg-muted text-ink' : 'text-ink',
                      selected ? 'font-medium' : '',
                      optionDisabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
                    ]"
                  >
                    <slot name="option" :option="option" :active="active" :selected="selected">
                      <Lucide v-if="option.icon" :icon="option.icon" class="h-4 w-4 shrink-0 text-ink-secondary" />

                      <div class="min-w-0 flex-1">
                        <div class="truncate">{{ option.label }}</div>
                        <div v-if="option.description" class="truncate text-caption">
                          {{ option.description }}
                        </div>
                      </div>

                      <Lucide v-if="selected" icon="Check" class="h-4 w-4 shrink-0 text-primary-text" />
                    </slot>
                  </li>
                </HeadlessListboxOption>
              </template>
            </HeadlessListboxOptions>
          </div>
        </TransitionRoot>
      </HeadlessPortal>
    </HeadlessListbox>

    <Transition name="field-error">
      <small v-if="hasError" :id="errorId" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>
