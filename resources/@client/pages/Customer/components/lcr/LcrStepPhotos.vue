<template>
  <div class="space-y-5">
    <div
      v-for="category in visibleCategories"
      :key="category.field"
      class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4"
    >
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>{{ category.fieldLabel }}</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <ImageUploadField
          :model-value="photoModelValue(category.field)"
          multiple
          with-caption
          :disabled="readonly"
          :existing-files="photoExistingFiles(category.field)"
          @update:model-value="(v) => emit('photo-change', category.field, v)"
          @remove-existing="(f) => emit('remove-existing', category.field, f)"
          @update:caption="(f, c) => emit('caption-change', category.field, f, c)"
          @error="(msg: string) => emit('photo-error', msg)"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { FormLabel } from "@/components/Base/Form";
import ImageUploadField from "@/components/SystemDesign/Form/ImageUploadField.vue";

import { LCR_PHOTO_CATEGORIES, type PhotoField } from "../../composables/useLcrPhotos";
import type { LcrFormState } from "../../composables/useLcrWizard";

const props = defineProps<{
  form: LcrFormState;
  readonly: boolean;
  photoModelValue: (field: PhotoField) => File[];
  photoExistingFiles: (field: PhotoField) => { id: number; name: string; url: string }[];
}>();

const emit = defineEmits<{
  (e: "photo-change", field: PhotoField, value: File | File[] | null): void;
  (e: "remove-existing", field: PhotoField, file: { id?: string | number; name: string; url: string }): void;
  (
    e: "caption-change",
    field: PhotoField,
    file: File | { id?: string | number; name: string; url: string },
    caption: string,
  ): void;
  (e: "photo-error", message: string): void;
}>();

const visibleCategories = computed(() =>
  LCR_PHOTO_CATEGORIES.filter((c) => !c.vesselOnly || props.form.supports_vessel_delivery),
);
</script>
