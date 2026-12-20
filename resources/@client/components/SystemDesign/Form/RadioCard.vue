<script setup lang="ts">
withDefaults(
  defineProps<{ modelValue: string; value: string; title: string; description?: string; disabled?: boolean }>(),
  { description: "", disabled: false },
);

const emit = defineEmits<{ (e: "update:modelValue", value: string): void }>();
</script>

<template>
  <label
    class="flex cursor-pointer items-start gap-3 rounded-md border px-4 py-3 transition-[border-color,background-color,box-shadow] duration-motion-fast ease-motion-out motion-reduce:transition-none has-[:focus-visible]:border-focus/55 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-focus/15"
    :class="[
      modelValue === value ? 'border-primary bg-primary-subtle' : 'border-line hover:bg-subtle',
      disabled ? 'cursor-not-allowed opacity-60 hover:bg-transparent' : '',
    ]"
  >
    <input
      type="radio"
      class="sr-only"
      :value="value"
      :checked="modelValue === value"
      :disabled="disabled"
      @change="emit('update:modelValue', value)"
    />

    <span
      class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 transition-colors duration-motion-fast ease-motion-out motion-reduce:transition-none"
      :class="modelValue === value ? 'border-primary' : 'border-line-strong'"
    >
      <span
        class="h-2 w-2 rounded-full bg-primary transition-transform duration-motion-fast ease-motion-out motion-reduce:transition-none"
        :class="modelValue === value ? 'scale-100' : 'scale-0'"
      />
    </span>

    <span class="text-sm">
      <span class="block font-medium" :class="modelValue === value ? 'text-ink' : 'text-ink-secondary'">
        {{ title }}
      </span>
      <span v-if="description" class="block mt-0.5 text-caption text-ink-tertiary">{{ description }}</span>
    </span>
  </label>
</template>
