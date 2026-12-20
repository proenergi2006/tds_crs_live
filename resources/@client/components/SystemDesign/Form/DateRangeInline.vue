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
    error?: string;
    required?: boolean;
    disabled?: boolean;
    autoDefault?: boolean;
    options?: Partial<ILPConfiguration>;
  }>(),
  { label: "", error: "", required: false, disabled: false, autoDefault: true, options: () => ({}) },
);

defineEmits<{ (e: "update:modelValue", value: string): void }>();

const inputId = useId();
const errorId = useId();

const pickerOptions = computed(() => ({
  autoApply: true,
  format: "YYYY-MM-DD",
  singleMode: false,
  numberOfColumns: 2,
  numberOfMonths: 2,
  dropdowns: { minYear: 1990, maxYear: null, months: true, years: true },
  ...props.options,
}));

const rangeParts = computed(() => {
  const [start = "", end = ""] = props.modelValue.split(" - ");

  return { start: start || "Tanggal awal", end: end || "Tanggal akhir" };
});
</script>

<template>
  <div>
    <FormLabel v-if="label" :for="inputId">
      {{ label }}
      <RequiredAsterisk v-if="required" />
    </FormLabel>

    <div
      class="relative overflow-hidden rounded-xl border bg-surface p-4 shadow-sm transition-[border-color,box-shadow] duration-motion-fast ease-motion-out motion-reduce:transition-none has-[:focus-visible]:border-focus/55 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-focus/15"
      :class="[
        error ? 'input-error' : 'border-line-input hover:border-primary-text',
        disabled ? 'cursor-not-allowed opacity-70' : 'cursor-pointer',
      ]"
    >
      <div class="pointer-events-none flex items-center gap-3">
        <div
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-subtle text-primary-text"
        >
          <Lucide icon="CalendarRange" class="h-5 w-5" />
        </div>

        <div class="min-w-0 flex-1">
          <div class="text-overline">Rentang Tanggal</div>

          <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-[1fr_auto_1fr] sm:items-center">
            <div>
              <div class="text-caption">Dari</div>
              <div class="truncate text-body-strong">
                {{ rangeParts.start }}
              </div>
            </div>

            <Lucide icon="ArrowRight" class="hidden h-4 w-4 text-ink-tertiary sm:block" />

            <div>
              <div class="text-caption">Sampai</div>
              <div class="truncate text-body-strong">
                {{ rangeParts.end }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <Litepicker
        :id="inputId"
        :model-value="modelValue"
        :options="pickerOptions"
        :disabled="disabled"
        :auto-default="autoDefault"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? errorId : undefined"
        class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
        @update:model-value="$emit('update:modelValue', $event)"
      />
    </div>

    <Transition name="field-error">
      <small v-if="error" :id="errorId" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>
