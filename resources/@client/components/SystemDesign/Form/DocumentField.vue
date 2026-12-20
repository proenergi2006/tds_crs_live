<template>
  <div class="rounded-xl border border-line bg-surface p-4" :class="disabled ? 'opacity-70' : ''">
    <p class="text-body-strong">
      {{ label }}
      <RequiredAsterisk v-if="required" />
    </p>

    <p v-if="hint" class="mt-1 text-caption">
      {{ hint }}
    </p>

    <div class="mt-3 space-y-3">
      <div>
        <FormLabel :htmlFor="numberInputId" class="text-caption">{{ numberLabel }}</FormLabel>
        <FormInput
          :id="numberInputId"
          v-model="number"
          :placeholder="numberPlaceholder"
          :disabled="disabled"
          autocomplete="off"
          :aria-invalid="numberError ? 'true' : undefined"
          :aria-describedby="numberError ? numberErrorId : undefined"
          :class="numberError ? 'input-error' : ''"
        />
        <Transition name="field-error">
          <small v-if="numberError" :id="numberErrorId" class="block input-error-text">{{ numberError }}</small>
        </Transition>
      </div>

      <div>
        <FormLabel class="text-caption">Berkas</FormLabel>
        <FileUploadField
          v-model="file"
          variant="tile"
          :accept="accept"
          :max-size-mb="maxSizeMb"
          :existing-files="existingFiles"
          :open-file="openFile"
          :disabled="disabled"
          :error="fileError"
          @remove-existing="$emit('remove-existing', $event)"
        />
      </div>
    </div>

    <slot name="meta" />
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from "vue";

import { FormInput, FormLabel } from "@/components/Base/Form";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";

type DocumentExistingFile = { name: string; url?: string };

const number = defineModel<string>("number", { default: "" });
const file = defineModel<File | null>("file", { default: null });

const props = withDefaults(
  defineProps<{
    label: string;
    required?: boolean;
    numberLabel?: string;
    numberPlaceholder?: string;
    accept?: string;
    maxSizeMb?: number;
    existingFile?: DocumentExistingFile | null;
    openFile?: (file: DocumentExistingFile) => void;
    numberError?: string;
    fileError?: string;
    disabled?: boolean;
    hint?: string;
  }>(),
  {
    required: false,
    numberLabel: "Nomor",
    numberPlaceholder: "",
    accept: "",
    maxSizeMb: 4,
    existingFile: null,
    openFile: undefined,
    numberError: "",
    fileError: "",
    disabled: false,
    hint: "",
  },
);

defineEmits<{ (e: "remove-existing", file: DocumentExistingFile): void }>();

const numberInputId = useId();
const numberErrorId = useId();

const existingFiles = computed(() => (props.existingFile ? [props.existingFile] : []));
</script>
