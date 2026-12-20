<script setup lang="ts">
import { computed, useId } from "vue";
import type { ILPConfiguration } from "litepicker/dist/types/interfaces.d";

import Litepicker from "@/components/Base/Litepicker";
import Lucide from "@/components/Base/Lucide";
import { FormLabel } from "@/components/Base/Form";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";

const props = withDefaults(
  defineProps<{
    modelValue: string;
    label?: string;
    placeholder?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
    readonly?: boolean;
    clearable?: boolean;
    options?: Partial<ILPConfiguration>;
  }>(),
  {
    label: "",
    placeholder: "Pilih rentang tanggal",
    error: "",
    required: false,
    disabled: false,
    readonly: false,
    clearable: false,
    options: () => ({}),
  },
);

const emit = defineEmits<{ (e: "update:modelValue", value: string): void }>();

const inputId = useId();
const errorId = useId();

const showClear = computed(() => props.clearable && Boolean(props.modelValue) && !props.disabled && !props.readonly);

const pickerOptions = computed(() => ({
  autoApply: true,
  format: "YYYY-MM-DD",
  singleMode: false,
  numberOfColumns: 2,
  numberOfMonths: 2,
  dropdowns: { minYear: 1990, maxYear: null, months: true, years: true },
  ...props.options,
}));
</script>

<template>
  <div>
    <FormLabel v-if="label" :for="inputId">
      {{ label }}
      <RequiredAsterisk v-if="required" />
    </FormLabel>

    <div class="relative">
      <div
        class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-10 items-center justify-center text-ink-tertiary"
      >
        <Lucide icon="CalendarRange" class="h-4 w-4" />
      </div>

      <Litepicker
        :id="inputId"
        :model-value="modelValue"
        :options="pickerOptions"
        :placeholder="placeholder"
        :disabled="disabled"
        :readonly="readonly"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? errorId : undefined"
        class="pl-10"
        :class="[showClear ? 'pr-9' : '', error ? 'input-error' : '']"
        @update:model-value="emit('update:modelValue', $event)"
      />

      <Transition
        enter-active-class="transition-[opacity,transform] duration-motion-fast ease-motion-out motion-reduce:transition-none"
        enter-from-class="opacity-0 scale-75"
        enter-to-class="opacity-100 scale-100"
        leave-active-class="transition-[opacity,transform] duration-motion-fast ease-motion-in motion-reduce:transition-none"
        leave-from-class="opacity-100 scale-100"
        leave-to-class="opacity-0 scale-75"
      >
        <button
          v-if="showClear"
          type="button"
          aria-label="Bersihkan rentang tanggal"
          title="Bersihkan"
          class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-ink-tertiary transition-colors duration-motion-fast ease-motion-out hover:bg-muted hover:text-ink-secondary motion-reduce:transition-none"
          @click="emit('update:modelValue', '')"
        >
          <Lucide icon="X" class="h-3.5 w-3.5" />
        </button>
      </Transition>
    </div>

    <Transition name="field-error">
      <small v-if="error" :id="errorId" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>
