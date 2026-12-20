<script setup lang="ts">
import { defineAsyncComponent, h } from "vue";

import { FormLabel } from "@/components/Base/Form";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";

const QuillEditor = defineAsyncComponent({
  loader: () => import("@/components/Base/Quill/QuillEditor.vue"),
  loadingComponent: { render: () => h("div", { class: "h-40 animate-pulse rounded-lg border border-line bg-subtle" }) },
  delay: 0,
});

const props = withDefaults(
  defineProps<{
    modelValue: string;
    label?: string;
    required?: boolean;
    disabled?: boolean;
    error?: string;
    maxHeight?: string;
  }>(),
  { label: "", required: false, disabled: false, error: "", maxHeight: "400px" },
);

defineEmits<{ (e: "update:modelValue", value: string): void }>();
</script>

<template>
  <div class="rich-text-field" :style="{ '--rich-text-max-height': props.maxHeight }">
    <FormLabel v-if="label">
      {{ label }}
      <RequiredAsterisk v-if="required" />
    </FormLabel>

    <QuillEditor
      :model-value="modelValue"
      :disabled="disabled"
      :class="error && error.trim() ? 'input-error' : ''"
      @update:model-value="(v: string) => $emit('update:modelValue', v)"
    />

    <Transition name="field-error">
      <small v-if="error && error.trim()" class="block input-error-text">
        {{ error }}
      </small>
    </Transition>
  </div>
</template>

<style scoped>
.rich-text-field :deep(.ql-editor) {
  max-height: var(--rich-text-max-height);
  overflow-y: auto;
}
</style>
