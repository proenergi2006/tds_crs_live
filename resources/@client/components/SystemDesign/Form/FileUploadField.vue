<template>
  <div class="space-y-2">
    <div v-if="label || hint" class="flex flex-col gap-1">
      <FormLabel v-if="label" class="mb-0">
        {{ label }}
        <RequiredAsterisk v-if="required" />
      </FormLabel>

      <p v-if="hint" class="text-caption">
        {{ hint }}
      </p>
    </div>

    <div v-if="variant === 'tile'">
      <input ref="inputRef" type="file" class="hidden" :accept="accept" :disabled="disabled" @change="onFileChange" />

      <div
        v-if="tileSelected || tileExisting"
        class="flex min-h-[8.75rem] items-center rounded-lg border-2 border-line p-4"
        :class="[displayError ? 'input-error' : '', disabled ? 'opacity-70' : '']"
        @dragover.prevent
        @drop.prevent
      >
        <div class="flex w-full items-center gap-3">
          <div
            class="flex h-[4.5rem] w-[4.5rem] shrink-0 items-center justify-center overflow-hidden rounded-md bg-primary-subtle text-primary-text"
          >
            <img v-if="previewUrl" :src="previewUrl" alt="" class="h-full w-full object-cover" />
            <Lucide v-else icon="FileText" class="h-6 w-6" />
          </div>

          <div class="min-w-0 flex-1">
            <p v-if="tileSelected" class="truncate text-body-strong">
              {{ tileSelected.name }}
            </p>
            <button
              v-else-if="tileExisting && openFile && tileExisting.url"
              type="button"
              class="block max-w-full truncate text-left text-body !text-primary-text underline"
              @click="openExisting(tileExisting)"
            >
              {{ tileExisting.name }}
            </button>
            <a
              v-else-if="tileExisting && tileExisting.url"
              :href="tileExisting.url"
              target="_blank"
              class="block truncate text-body !text-primary-text underline"
            >
              {{ tileExisting.name }}
            </a>
            <p v-else-if="tileExisting" class="truncate text-body-strong">
              {{ tileExisting.name }}
            </p>

            <div
              v-if="tileExtension || formatSize((tileSelected ?? tileExisting)?.size)"
              class="mt-1 flex items-center gap-2"
            >
              <Badge v-if="tileExtension" variant="soft-primary">{{ tileExtension }}</Badge>
              <span v-if="formatSize((tileSelected ?? tileExisting)?.size)" class="text-caption">
                {{ formatSize((tileSelected ?? tileExisting)?.size) }}
              </span>
            </div>
          </div>

          <div class="flex w-24 shrink-0 flex-col gap-2">
            <Button
              type="button"
              variant="outline-secondary"
              class="inline-flex h-8 items-center justify-center gap-1.5 !px-2 !py-0"
              :disabled="disabled"
              @click="openPicker"
            >
              <Lucide icon="RefreshCw" class="h-3.5 w-3.5" />
              Ganti
            </Button>

            <Button
              type="button"
              variant="outline-danger"
              class="inline-flex h-8 items-center justify-center gap-1.5 !px-2 !py-0"
              :disabled="disabled"
              aria-label="Hapus berkas"
              @click="tileSelected ? removeSelected(0) : tileExisting && removeExisting(tileExisting)"
            >
              <Lucide icon="Trash2" class="h-3.5 w-3.5" />
              Hapus
            </Button>
          </div>
        </div>
      </div>

      <div
        v-else
        role="button"
        :tabindex="disabled ? -1 : 0"
        :aria-disabled="disabled"
        class="flex min-h-[8.75rem] cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed px-4 py-6 text-center transition-[border-color,background-color,box-shadow] duration-motion-fast ease-motion-out motion-reduce:transition-none focus-visible:outline-none focus-visible:border-focus/55 focus-visible:ring-2 focus-visible:ring-focus/15"
        :class="[
          isDragging
            ? 'border-primary bg-primary-subtle'
            : displayError
              ? 'input-error'
              : 'border-line-input hover:border-ink-tertiary',
          disabled ? 'cursor-not-allowed opacity-70' : '',
        ]"
        @click="openPicker"
        @keydown.enter.prevent="openPicker"
        @keydown.space.prevent="openPicker"
        @dragover.prevent="onDragOver"
        @dragleave.prevent="onDragLeave"
        @drop.prevent="onDrop"
      >
        <Lucide icon="FolderOpen" class="w-10 h-10 text-primary-text fill-primary-text/15" />
        <p class="text-body">
          Seret berkas ke sini atau <span class="text-body-strong !text-primary-text">pilih berkas</span>
        </p>
        <p class="text-caption">{{ acceptedText }} - Maks {{ maxSizeMb }}MB</p>
      </div>
    </div>

    <div
      v-else
      class="rounded-lg border bg-surface p-3 transition-[border-color,background-color,box-shadow] duration-motion-fast ease-motion-out motion-reduce:transition-none"
      :class="[
        isDragging
          ? 'border-primary bg-primary-subtle'
          : displayError
            ? 'input-error'
            : 'border-line hover:border-line-strong',
        disabled ? 'opacity-70' : '',
      ]"
      @dragover.prevent="onDragOver"
      @dragleave.prevent="onDragLeave"
      @drop.prevent="onDrop"
    >
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <Button
            type="button"
            variant="outline-secondary"
            class="inline-flex items-center gap-2"
            :disabled="disabled"
            @click="openPicker"
          >
            <Lucide icon="Upload" class="h-4 w-4" />
            {{ chooseText }}
          </Button>

          <input
            ref="inputRef"
            type="file"
            class="hidden"
            :accept="accept"
            :multiple="multiple"
            :disabled="disabled"
            @change="onFileChange"
          />
        </div>

        <div class="text-caption">{{ acceptedText }} - Maks {{ maxSizeMb }}MB</div>
      </div>

      <TransitionGroup v-if="hasFiles" name="field-error" tag="div" :class="['mt-3', previewClass]">
        <div
          v-for="file in visibleExistingFiles"
          :key="`existing-${file.id ?? file.name}`"
          class="flex min-h-[64px] items-center gap-3 rounded-lg border border-line bg-subtle px-3 py-2"
        >
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-surface text-ink-tertiary">
            <Lucide icon="FileText" class="h-5 w-5" />
          </div>

          <div class="min-w-0 flex-1">
            <button
              v-if="openFile && file.url"
              type="button"
              class="block truncate text-body !text-primary-text underline text-left"
              @click="openExisting(file)"
            >
              {{ file.name }}
            </button>
            <a
              v-else-if="file.url"
              :href="file.url"
              target="_blank"
              class="block truncate text-body !text-primary-text underline"
            >
              {{ file.name }}
            </a>
            <p v-else class="truncate text-body-strong">
              {{ file.name }}
            </p>
            <p class="text-caption">
              File tersimpan <span v-if="formatSize(file.size)">- {{ formatSize(file.size) }}</span>
            </p>
          </div>

          <button
            type="button"
            aria-label="Hapus berkas"
            title="Hapus berkas"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-ink-tertiary transition-colors duration-motion-fast ease-motion-out hover:bg-surface hover:text-danger-text motion-reduce:transition-none"
            :disabled="disabled"
            @click="removeExisting(file)"
          >
            <Lucide icon="X" class="h-4 w-4" />
          </button>
        </div>

        <div
          v-for="(file, index) in selectedFiles"
          :key="`selected-${file.name}-${file.lastModified}-${index}`"
          class="flex min-h-[64px] items-center gap-3 rounded-lg border border-line bg-subtle px-3 py-2"
        >
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-surface text-ink-tertiary">
            <Lucide icon="File" class="h-5 w-5" />
          </div>

          <div class="min-w-0 flex-1">
            <p class="truncate text-body-strong">
              {{ file.name }}
            </p>
            <p class="text-caption">
              File baru <span v-if="formatSize(file.size)">- {{ formatSize(file.size) }}</span>
            </p>
          </div>

          <button
            type="button"
            aria-label="Hapus berkas"
            title="Hapus berkas"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-ink-tertiary transition-colors duration-motion-fast ease-motion-out hover:bg-surface hover:text-danger-text motion-reduce:transition-none"
            :disabled="disabled"
            @click="removeSelected(index)"
          >
            <Lucide icon="X" class="h-4 w-4" />
          </button>
        </div>
      </TransitionGroup>

      <p v-else class="text-body mt-3 rounded-lg border border-dashed border-line bg-subtle px-3 py-3">
        {{ emptyText }}
      </p>
    </div>

    <Transition name="field-error">
      <p v-if="displayError" class="input-error-text">
        {{ displayError }}
      </p>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";

import Button from "@/components/Base/Button";
import { FormLabel } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";

type ExistingFile = { id?: string | number; name: string; url?: string; size?: number };

type ModelValue = File | File[] | null;

const props = withDefaults(
  defineProps<{
    modelValue: ModelValue;
    existingFiles?: ExistingFile[];
    label?: string;
    hint?: string;
    error?: string;
    required?: boolean;
    accept?: string;
    multiple?: boolean;
    maxSizeMb?: number;
    disabled?: boolean;
    chooseText?: string;
    emptyText?: string;
    openFile?: (file: ExistingFile) => void;
    variant?: "default" | "tile";
  }>(),
  {
    existingFiles: () => [],
    label: "",
    hint: "",
    error: "",
    required: false,
    accept: "",
    multiple: false,
    maxSizeMb: 4,
    disabled: false,
    chooseText: "Pilih berkas",
    emptyText: "Belum ada file dipilih",
    openFile: undefined,
    variant: "default",
  },
);

const emit = defineEmits<{
  (e: "update:modelValue", value: ModelValue): void;
  (e: "remove-existing", file: ExistingFile): void;
  (e: "error", message: string): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const localError = ref("");
const isDragging = ref(false);
const previewUrl = ref<string | null>(null);

const selectedFiles = computed<File[]>(() => {
  if (!props.modelValue) return [];

  return Array.isArray(props.modelValue) ? props.modelValue : [props.modelValue];
});

const visibleExistingFiles = computed(() => {
  if (!props.multiple && selectedFiles.value.length > 0) return [];

  return props.existingFiles;
});

const hasFiles = computed(() => {
  return selectedFiles.value.length > 0 || visibleExistingFiles.value.length > 0;
});

const previewClass = computed(() => {
  return props.multiple ? "grid grid-cols-1 gap-3 sm:grid-cols-2" : "grid grid-cols-1 gap-3";
});

const acceptedText = computed(() => {
  if (!props.accept) return "Semua tipe file";

  return props.accept
    .split(",")
    .map((item) => item.trim().replace(".", "").toUpperCase())
    .filter(Boolean)
    .join(", ");
});

const tileExisting = computed(() => visibleExistingFiles.value[0] ?? null);

const tileSelected = computed(() => selectedFiles.value[0] ?? null);

const tileExtension = computed(() => {
  const name = (tileSelected.value ?? tileExisting.value)?.name ?? "";
  const dot = name.lastIndexOf(".");

  return dot > 0 ? name.slice(dot + 1).toUpperCase() : "";
});

const displayError = computed(() => props.error || localError.value);

watch(
  tileSelected,
  (file) => {
    revokePreview();

    if (props.variant === "tile" && file && file.type.startsWith("image/"))
      previewUrl.value = URL.createObjectURL(file);
  },
  { immediate: true },
);

onBeforeUnmount(revokePreview);

function revokePreview(): void {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);

  previewUrl.value = null;
}

function openPicker() {
  if (props.disabled) return;

  inputRef.value?.click();
}

function onFileChange(event: Event) {
  const input = event.target as HTMLInputElement;

  applyFiles(Array.from(input.files || []));

  input.value = "";
}

function applyFiles(files: File[]): void {
  localError.value = "";

  if (!files.length) return;

  const maxBytes = props.maxSizeMb * 1024 * 1024;
  const oversized = files.find((file) => file.size > maxBytes);

  if (oversized) {
    const message = `${oversized.name} melebihi ${props.maxSizeMb}MB.`;
    localError.value = message;
    emit("error", message);
    return;
  }

  if (props.multiple) {
    emit("update:modelValue", [...selectedFiles.value, ...files]);
  } else {
    emit("update:modelValue", files[0]);
  }
}

function isAccepted(file: File): boolean {
  const tokens = props.accept
    .split(",")
    .map((item) => item.trim().toLowerCase())
    .filter(Boolean);

  if (!tokens.length) return true;

  return tokens.some((token) => {
    if (token.startsWith(".")) return file.name.toLowerCase().endsWith(token);
    if (token.endsWith("/*")) return file.type.startsWith(token.slice(0, -1));

    return file.type === token;
  });
}

function onDragOver(): void {
  if (!props.disabled) isDragging.value = true;
}

function onDragLeave(): void {
  isDragging.value = false;
}

function onDrop(event: DragEvent): void {
  isDragging.value = false;

  if (props.disabled) return;

  const dropped = Array.from(event.dataTransfer?.files || []);
  const accepted = dropped.filter(isAccepted);

  if (dropped.length && !accepted.length) {
    const message = `Tipe berkas harus ${acceptedText.value}.`;
    localError.value = message;
    emit("error", message);
    return;
  }

  applyFiles(accepted);
}

function removeSelected(index: number) {
  if (props.disabled) return;

  if (!props.multiple) {
    emit("update:modelValue", null);
    return;
  }

  emit(
    "update:modelValue",
    selectedFiles.value.filter((_, fileIndex) => fileIndex !== index),
  );
}

function removeExisting(file: ExistingFile) {
  if (props.disabled) return;

  emit("remove-existing", file);
}

function openExisting(file: ExistingFile): void {
  props.openFile?.(file);
}

function formatSize(bytes?: number) {
  if (!bytes) return "";

  const units = ["B", "KB", "MB", "GB"];
  let size = bytes;
  let unitIndex = 0;

  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024;
    unitIndex += 1;
  }

  return `${size.toFixed(size >= 10 || unitIndex === 0 ? 0 : 1)} ${units[unitIndex]}`;
}
</script>
