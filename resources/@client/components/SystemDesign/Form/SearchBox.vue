<script setup lang="ts">
import { useId } from "vue";

import { FormInput, FormLabel } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";

withDefaults(
  defineProps<{ modelValue: string; label?: string; placeholder?: string; disabled?: boolean; clearable?: boolean }>(),
  { label: "", placeholder: "Cari…", disabled: false, clearable: true },
);

const emit = defineEmits<{ (e: "update:modelValue", value: string): void }>();

const inputId = useId();

function onInput(event: Event) {
  emit("update:modelValue", (event.target as HTMLInputElement).value);
}

function clear() {
  emit("update:modelValue", "");
}
</script>

<template>
  <div>
    <FormLabel v-if="label" :for="inputId">{{ label }}</FormLabel>

    <div class="relative">
      <Lucide
        icon="Search"
        class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-tertiary"
      />

      <FormInput
        :id="inputId"
        :model-value="modelValue"
        type="text"
        autocomplete="off"
        :placeholder="placeholder"
        :disabled="disabled"
        :class="['pl-9', clearable && modelValue ? 'pr-9' : '']"
        @input="onInput"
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
          v-if="clearable && modelValue"
          type="button"
          aria-label="Bersihkan"
          class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-ink-tertiary transition-colors duration-motion-fast ease-motion-out hover:bg-muted hover:text-ink-secondary motion-reduce:transition-none"
          title="Bersihkan"
          @click="clear"
        >
          <Lucide icon="X" class="h-3.5 w-3.5" />
        </button>
      </Transition>
    </div>
  </div>
</template>
