<script lang="ts">
export { type SelectOption, type SelectOptionValue } from "./selectOption";
</script>

<script setup lang="ts">
import { computed, nextTick, ref, useId, type ComponentPublicInstance } from "vue";
import {
  Combobox as HeadlessCombobox,
  ComboboxButton as HeadlessComboboxButton,
  ComboboxInput as HeadlessComboboxInput,
  ComboboxLabel as HeadlessComboboxLabel,
  ComboboxOption as HeadlessComboboxOption,
  ComboboxOptions as HeadlessComboboxOptions,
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
    invalid?: boolean;
    required?: boolean;
    disabled?: boolean;
    multiple?: boolean;
    clearable?: boolean;
    allowCreate?: boolean;
    loading?: boolean;
    remote?: boolean;
    immediate?: boolean;
    emptyText?: string;
    size?: "sm" | "md" | "lg";
    placement?: Placement;
  }>(),
  {
    label: "",
    placeholder: "Cari atau pilih…",
    error: "",
    invalid: false,
    required: false,
    disabled: false,
    multiple: false,
    clearable: true,
    allowCreate: false,
    loading: false,
    remote: false,
    immediate: true,
    emptyText: "Tidak ada hasil yang cocok",
    size: "md",
    placement: "bottom-start",
  },
);

const emit = defineEmits<{
  (e: "update:modelValue", value: SelectOptionValue | SelectOptionValue[] | null): void;
  (e: "search", query: string): void;
}>();

const errorId = useId();
const query = ref("");
const triggerBoxRef = ref<HTMLElement | null>(null);
const inputComponentRef = ref<HTMLElement | ComponentPublicInstance | null>(null);
const toggleButtonRef = ref<HTMLElement | ComponentPublicInstance | null>(null);
const panelElRef = ref<HTMLElement | null>(null);
let skipFocusOpenUntil = 0;
let openingPending = false;

const { floatingStyles, isPositioned, transformOrigin } = useFloatingPanel(
  triggerBoxRef,
  panelElRef,
  computed(() => props.placement),
);

const { panelWidth } = useTriggerWidth(triggerBoxRef);

const optionByKey = computed(() => {
  const map = new Map<string, SelectOption>();
  for (const option of props.options) {
    map.set(String(option.value), option);
  }
  return map;
});

const selectedMultiOptions = computed(() => {
  if (!props.multiple) return [];

  return normalizeArrayValues(props.modelValue).map(
    (val) => optionByKey.value.get(String(val)) ?? { value: val, label: String(val) },
  );
});

const filteredOptions = computed(() => {
  const term = query.value.trim().toLowerCase();
  if (props.remote || !term) return props.options;

  const matches = props.options.filter(
    (option) =>
      option.label.toLowerCase().includes(term) ||
      (option.description ? option.description.toLowerCase().includes(term) : false) ||
      (option.keywords ? option.keywords.toLowerCase().includes(term) : false),
  );

  if (props.allowCreate) {
    const rawTerm = query.value.trim();
    const hasExactMatch = props.options.some(
      (option) => option.label.toLowerCase() === term || String(option.value).toLowerCase() === term,
    );
    if (!hasExactMatch) {
      return [...matches, { value: rawTerm, label: rawTerm, description: "Buat nilai baru" }];
    }
  }

  return matches;
});

const hasErrorText = computed(() => Boolean(props.error && props.error.trim()));
const hasError = computed(() => hasErrorText.value || props.invalid);
const hasSelection = computed(() => !isValueEmpty(props.modelValue, props.multiple));
const showClear = computed(() => props.clearable && (hasSelection.value || query.value.length > 0) && !props.disabled);
const emptyMessage = computed(() => (props.remote && !query.value.trim() ? "Ketik untuk mencari…" : props.emptyText));
const normalizedHeadlessValue = computed(() => {
  if (props.multiple) return normalizeArrayValues(props.modelValue);

  // Keep HeadlessCombobox controlled (`!== undefined`) and satisfy its strict `=== null` nullable check.
  return isValueEmpty(props.modelValue, false) ? null : props.modelValue;
});

const textSizeClass = computed(() => {
  if (props.size === "sm") return "text-xs";
  if (props.size === "lg") return "text-base";

  return "text-sm";
});

const sizeClass = computed(() => {
  if (props.size === "sm") return `min-h-8 py-1 pl-2.5 ${textSizeClass.value}`;
  if (props.size === "lg") return `min-h-12 py-2 pl-4 ${textSizeClass.value}`;

  return `min-h-[44px] py-1.5 pl-3 ${textSizeClass.value}`;
});

const paddingRightClass = computed(() => {
  if (showClear.value) return props.size === "sm" ? "pr-12" : "pr-14";

  return props.size === "sm" ? "pr-7" : "pr-9";
});

function boxClass(isOpen: boolean): string {
  return twMerge([
    "relative flex w-full flex-wrap items-center gap-1.5 rounded-md border border-line-input bg-surface text-ink shadow-sm transition-[border-color,box-shadow,background-color] duration-motion-fast ease-motion-out motion-reduce:transition-none",
    "focus-within:border-focus/55 focus-within:ring-2 focus-within:ring-focus/10",
    sizeClass.value,
    paddingRightClass.value,
    isOpen && "border-focus/55 ring-2 ring-focus/10",
    hasError.value && "input-error",
    props.disabled && "cursor-not-allowed bg-muted text-ink-disabled",
  ]);
}

function resolveDisplayValue(value: unknown): string {
  if (props.multiple) return query.value;
  if (value === null || value === undefined || value === "") return "";

  return optionByKey.value.get(String(value))?.label ?? String(value);
}

function suppressNextFocusOpen(ms = 250) {
  skipFocusOpenUntil = Date.now() + ms;
}

function focusInput() {
  if (props.disabled) return;

  const inputEl = resolveElement(inputComponentRef.value) as HTMLInputElement | null;
  inputEl?.focus();
}

function openPanelIfNeeded() {
  if (!props.immediate || props.disabled || openingPending) return;

  const inputEl = resolveElement(inputComponentRef.value) as HTMLInputElement | null;
  const buttonEl = resolveElement(toggleButtonRef.value) as HTMLButtonElement | null;
  if (!buttonEl || inputEl?.getAttribute("aria-expanded") === "true") return;

  // `@headlessui/vue` 1.7.x hardcodes `immediate` to false internally, so open via button click.
  openingPending = true;
  suppressNextFocusOpen(150);
  buttonEl.click();
  nextTick(() => {
    openingPending = false;
  });
}

function onInputFocus() {
  if (Date.now() < skipFocusOpenUntil) return;
  openPanelIfNeeded();
}

function onTriggerBoxClick() {
  if (props.disabled) return;

  focusInput();
  openPanelIfNeeded();
}

function onQueryChange(value: string) {
  query.value = value;
  emit("search", value);
}

function onUpdate(value: unknown) {
  emit("update:modelValue", value as SelectOptionValue | SelectOptionValue[] | null);

  if (props.multiple) {
    query.value = "";
    nextTick(() => {
      const inputEl = resolveElement(inputComponentRef.value) as HTMLInputElement | null;
      if (inputEl) inputEl.value = "";
    });
  }
}

function closeExpandedDropdown(inputEl: HTMLInputElement | null) {
  if (inputEl?.getAttribute("aria-expanded") !== "true") return;

  // Non-bubbling Escape closes only HeadlessCombobox without dismissing parent Popover/Dialog.
  inputEl.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: false, cancelable: true }));
}

function clearSelection() {
  if (props.disabled) return;

  query.value = "";
  emit("search", "");
  emit("update:modelValue", props.multiple ? [] : null);
  suppressNextFocusOpen(250);

  nextTick(() => {
    const inputEl = resolveElement(inputComponentRef.value) as HTMLInputElement | null;
    if (!inputEl) return;

    inputEl.value = "";
    closeExpandedDropdown(inputEl);
    inputEl.focus();
  });
}

function onInputTabCapture() {
  if (props.multiple || !isValueEmpty(props.modelValue, false) || query.value.trim()) return;

  closeExpandedDropdown(resolveElement(inputComponentRef.value) as HTMLInputElement | null);
}

function onInputEscape(open: boolean, event: KeyboardEvent) {
  if (open) event.stopPropagation();
}

function removeMultiItem(targetValue: SelectOptionValue) {
  if (props.disabled) return;

  const next = normalizeArrayValues(props.modelValue).filter((item) => item !== targetValue);
  emit("update:modelValue", next);
}

function onBackspaceEmpty() {
  if (!props.multiple || query.value.length > 0 || props.disabled) return;

  const current = normalizeArrayValues(props.modelValue);
  if (!current.length) return;

  emit("update:modelValue", current.slice(0, -1));
}

function onAfterLeave() {
  query.value = "";
}
</script>

<template>
  <div>
    <HeadlessCombobox
      :model-value="normalizedHeadlessValue"
      :multiple="multiple"
      :disabled="disabled"
      :nullable="!multiple && clearable"
      :immediate="immediate"
      v-slot="{ open }"
      @update:model-value="onUpdate"
    >
      <HeadlessComboboxLabel v-if="label" class="inline-block mb-2 text-form-label">
        {{ label }}
        <RequiredAsterisk v-if="required" />
      </HeadlessComboboxLabel>

      <div ref="triggerBoxRef" :class="boxClass(open)" @click="onTriggerBoxClick">
        <template v-if="multiple && selectedMultiOptions.length">
          <span
            v-for="item in selectedMultiOptions"
            :key="String(item.value)"
            class="inline-flex items-center gap-1 rounded bg-muted px-2 py-0.5 text-xs font-medium text-ink"
          >
            <span class="max-w-[14rem] truncate">{{ item.label }}</span>
            <button
              v-if="!disabled"
              type="button"
              :aria-label="`Hapus ${item.label}`"
              class="rounded text-ink-tertiary transition-colors duration-motion-fast hover:text-danger-text motion-reduce:transition-none"
              @mousedown.prevent.stop
              @click.stop="removeMultiItem(item.value)"
            >
              <Lucide icon="X" class="h-3 w-3" />
            </button>
          </span>
        </template>

        <HeadlessComboboxInput
          ref="inputComponentRef"
          :display-value="resolveDisplayValue"
          :placeholder="multiple && selectedMultiOptions.length ? '' : placeholder"
          :aria-invalid="hasError ? 'true' : undefined"
          :aria-describedby="hasError ? errorId : undefined"
          autocomplete="off"
          :class="[
            textSizeClass,
            'min-w-[5rem] flex-1 border-0 bg-transparent p-0 text-inherit placeholder:text-ink-tertiary focus:outline-none focus:ring-0 disabled:cursor-not-allowed',
          ]"
          @focus="onInputFocus"
          @change="onQueryChange(($event.target as HTMLInputElement).value)"
          @keydown.escape="(event: KeyboardEvent) => onInputEscape(open, event)"
          @keydown.tab.capture="onInputTabCapture"
          @keydown.backspace="onBackspaceEmpty"
        />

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

        <HeadlessComboboxButton
          ref="toggleButtonRef"
          aria-label="Buka pilihan"
          class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-ink-tertiary hover:text-ink-secondary focus:outline-none disabled:cursor-not-allowed"
          @pointerdown.stop="suppressNextFocusOpen(250)"
          @click.stop="suppressNextFocusOpen(250)"
        >
          <Lucide
            icon="ChevronDown"
            class="h-4 w-4 transition-transform duration-motion-fast ease-motion-out motion-reduce:transition-none"
            :class="open ? 'rotate-180' : ''"
          />
        </HeadlessComboboxButton>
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
          @after-leave="onAfterLeave"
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
            <HeadlessComboboxOptions
              static
              class="max-h-60 overflow-y-auto rounded-lg border border-line bg-raised p-1 shadow-md focus:outline-none"
              @click="!multiple && suppressNextFocusOpen(250)"
            >
              <div v-if="loading" class="flex items-center justify-center gap-2 px-3 py-4 text-body text-ink-tertiary">
                <Lucide icon="Loader2" class="h-4 w-4 animate-spin" />
                Memuat…
              </div>

              <div v-else-if="!filteredOptions.length" class="px-3 py-4 text-center text-body text-ink-tertiary">
                {{ emptyMessage }}
              </div>

              <template v-else>
                <HeadlessComboboxOption
                  v-for="option in filteredOptions"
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
                </HeadlessComboboxOption>
              </template>
            </HeadlessComboboxOptions>
          </div>
        </TransitionRoot>
      </HeadlessPortal>
    </HeadlessCombobox>

    <Transition name="field-error">
      <small v-if="hasErrorText" :id="errorId" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>
