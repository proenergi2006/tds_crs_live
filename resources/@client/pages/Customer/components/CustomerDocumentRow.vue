<template>
  <div
    v-if="readonly"
    class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 px-3 py-2.5 [@container(min-width:560px)]:grid-cols-[minmax(0,1fr)_11rem_minmax(0,1.1fr)_5.5rem]"
    :class="isMissingRequired ? 'bg-danger-subtle' : ''"
  >
    <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
      <span class="break-words text-body-strong">{{ name }}</span>
      <Badge v-if="chip" :variant="chip.variant" class="!px-2 !py-0.5">{{ chip.label }}</Badge>
    </div>

    <div class="col-start-2 row-start-1 flex justify-end [@container(min-width:560px)]:col-start-4">
      <Button
        v-if="canOpen"
        as="a"
        size="sm"
        variant="soft-dark"
        :href="fileUrl ?? undefined"
        target="_blank"
        rel="noopener"
        class="inline-flex items-center gap-1 max-md:min-h-11 max-md:px-3"
      >
        <Lucide icon="ExternalLink" class="h-4 w-4" />
        Buka
      </Button>
    </div>

    <div
      v-if="showNumber"
      class="col-span-2 row-start-2 [@container(min-width:560px)]:col-span-1 [@container(min-width:560px)]:col-start-2 [@container(min-width:560px)]:row-start-1"
    >
      <span v-if="number" class="num-sm">
        <span class="text-caption [@container(min-width:560px)]:hidden">No. </span>
        <span class="font-mono">{{ number }}</span>
      </span>
      <span v-else class="text-caption">—</span>
    </div>
    <div v-else class="hidden [@container(min-width:560px)]:block"></div>

    <div
      class="col-span-2 row-start-3 min-w-0 [@container(min-width:560px)]:col-span-1 [@container(min-width:560px)]:col-start-3 [@container(min-width:560px)]:row-start-1"
    >
      <span class="block break-all text-caption" :class="isMissingRequired ? 'text-danger-text' : 'text-ink-tertiary'">
        {{ readonlyFileText }}
      </span>
    </div>
  </div>

  <div v-else class="px-3 py-2.5">
    <div
      class="grid grid-cols-[2rem_minmax(0,1fr)_auto] items-start gap-x-3 gap-y-2 [@container(min-width:560px)]:grid-cols-[2rem_minmax(0,1fr)_13rem_auto] [@container(min-width:560px)]:items-center"
    >
      <div class="flex h-8 w-8 items-center justify-center rounded-md" :class="tile.classes">
        <Lucide :icon="tile.icon" class="h-4 w-4" :class="status === 'uploading' ? 'animate-spin' : ''" />
      </div>

      <div class="min-w-0">
        <div v-if="nameEditable">
          <FormInput
            v-model="nameModel"
            type="text"
            :placeholder="namePlaceholder"
            :disabled="locked"
            aria-label="Nama dokumen baru"
            :aria-invalid="error ? true : undefined"
            :aria-describedby="error ? errorId : undefined"
            :class="
              'rounded-none border-0 border-b border-line-strong bg-transparent px-0 pb-0.5 pt-0 leading-tight shadow-none focus:border-b-2 focus:ring-0 disabled:bg-transparent ' +
              (error ? 'border-danger focus:border-danger' : 'focus:border-primary-border')
            "
          />
        </div>
        <div v-else class="flex flex-wrap items-center gap-x-2 gap-y-1">
          <span class="break-words text-body-strong">{{ name }}</span>
          <Badge v-if="chip" :variant="chip.variant" class="!px-2 !py-0.5">{{ chip.label }}</Badge>
        </div>

        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <template v-if="status === 'staged'">
            <span class="break-all text-body italic !text-warning-text">{{ fileName }}</span>
            <button
              type="button"
              title="Batalkan pilihan berkas"
              aria-label="Batalkan pilihan berkas"
              :disabled="locked"
              class="inline-flex h-5 w-5 items-center justify-center rounded border border-line text-ink-tertiary hover:text-ink-secondary disabled:cursor-not-allowed disabled:opacity-50 max-md:h-11 max-md:w-11"
              @click="emit('clear-staged')"
            >
              <Lucide icon="X" class="h-3 w-3" />
            </button>
          </template>
          <template v-else-if="status === 'broken'">
            <span class="text-caption text-danger-text">
              Berkas {{ fileName }} tidak ditemukan di server. Unggah ulang untuk memperbaikinya.
            </span>
          </template>
          <template v-else-if="status === 'stored' || status === 'uploading'">
            <span class="break-all text-caption">{{ fileName }}</span>
            <span v-if="meta" class="text-caption text-ink-tertiary">· {{ meta }}</span>
          </template>
          <span v-else class="text-caption">Belum ada file</span>
        </div>
      </div>

      <div
        class="col-start-3 row-start-1 flex items-center justify-end gap-1.5 [@container(min-width:560px)]:col-start-4"
      >
        <Button
          v-if="canOpen"
          as="a"
          size="sm"
          variant="soft-dark"
          :href="fileUrl ?? undefined"
          target="_blank"
          rel="noopener"
          title="Buka berkas"
          aria-label="Buka berkas"
          class="!h-8 !w-8 shrink-0 !p-0 !shadow-none max-md:!h-11 max-md:!w-11"
        >
          <Lucide icon="ExternalLink" class="h-4 w-4" />
        </Button>
        <Button
          v-if="pickable"
          size="sm"
          variant="outline-secondary"
          :disabled="locked"
          class="inline-flex shrink-0 items-center gap-1 max-md:min-h-11 max-md:px-3"
          @click="emit('pick')"
        >
          <Lucide :icon="pickIcon" class="h-3.5 w-3.5" />
          {{ pickLabel }}
        </Button>
        <Button
          v-if="removable"
          size="sm"
          variant="soft-danger"
          title="Hapus"
          aria-label="Hapus"
          :disabled="locked"
          class="!h-8 !w-8 shrink-0 !p-0 !shadow-none max-md:!h-11 max-md:!w-11"
          @click="emit('remove')"
        >
          <Lucide icon="Trash2" class="h-4 w-4" />
        </Button>
      </div>

      <div
        v-if="showNumber"
        class="col-span-2 col-start-2 min-w-0 [@container(min-width:560px)]:col-span-1 [@container(min-width:560px)]:col-start-3 [@container(min-width:560px)]:row-start-1"
      >
        <FormInput
          v-if="numberEditable"
          v-model="numberModel"
          type="text"
          :placeholder="numberPlaceholder"
          :aria-label="`Nomor dokumen ${name}`"
          :aria-invalid="numberError ? true : undefined"
          :aria-describedby="numberError ? numberErrorId : undefined"
          :class="numberError ? 'input-error' : ''"
          :disabled="locked"
        />
        <div v-else-if="number">
          <span class="text-caption">No. </span>
          <span class="num-sm font-mono">{{ number }}</span>
          <div class="text-caption text-ink-tertiary">
            Nomor mengikuti berkas. Unggah berkas baru untuk mengubahnya.
          </div>
        </div>
        <small v-if="numberError" :id="numberErrorId" class="block input-error-text">{{ numberError }}</small>
      </div>
    </div>

    <small v-if="error" :id="errorId" class="mt-1.5 block input-error-text [@container(min-width:560px)]:pl-11">
      {{ error }}
    </small>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from "vue";

import Button from "@/components/Base/Button";
import { FormInput } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { CustomerDocumentRowStatus } from "@/types";

type BadgeVariant = "soft-primary" | "soft-secondary" | "soft-success" | "soft-pending" | "soft-danger";

const props = withDefaults(
  defineProps<{
    required?: boolean;
    status: CustomerDocumentRowStatus;
    fileName?: string;
    fileUrl?: string | null;
    meta?: string;
    showNumber?: boolean;
    numberEditable?: boolean;
    numberError?: string;
    numberPlaceholder?: string;
    error?: string;
    readonly?: boolean;
    busy?: boolean;
    removable?: boolean;
    pickable?: boolean;
    nameEditable?: boolean;
    namePlaceholder?: string;
  }>(),
  {
    required: false,
    fileName: "",
    fileUrl: null,
    meta: "",
    showNumber: true,
    numberEditable: false,
    numberError: "",
    numberPlaceholder: "Nomor dokumen",
    error: "",
    readonly: false,
    busy: false,
    removable: false,
    pickable: true,
    nameEditable: false,
    namePlaceholder: "Nama dokumen",
  },
);

const emit = defineEmits<{ (e: "pick"): void; (e: "clear-staged"): void; (e: "remove"): void }>();

const numberModel = defineModel<string>("number", { default: "" });
const nameModel = defineModel<string>("name", { default: "" });

const uid = useId();
const errorId = `${uid}-error`;
const numberErrorId = `${uid}-number-error`;

const locked = computed(() => props.busy || props.status === "uploading");

const canOpen = computed(() => (props.status === "stored" || props.status === "uploading") && !!props.fileUrl);
const isMissingRequired = computed(() => props.readonly && props.required && props.status === "empty");

const chip = computed<{ label: string; variant: BadgeVariant } | null>(() => {
  if (props.readonly) {
    if (props.status === "stored") return { label: "Ada", variant: "soft-success" };
    if (props.status === "broken") return { label: "File rusak", variant: "soft-danger" };
    if (props.required) return { label: "Belum ada", variant: "soft-danger" };
    return { label: "Belum ada", variant: "soft-secondary" };
  }
  if (props.status === "stored") return { label: "Terunggah", variant: "soft-success" };
  if (props.status === "staged") return { label: "Siap diunggah", variant: "soft-pending" };
  if (props.status === "uploading") return { label: "Sedang mengunggah", variant: "soft-primary" };
  if (props.status === "broken") return { label: "File rusak", variant: "soft-danger" };
  return props.required ? { label: "Wajib", variant: "soft-danger" } : null;
});

const tile = computed(() => {
  if (props.status === "stored") return { icon: "FileCheck2" as const, classes: "bg-success-subtle text-success-text" };
  if (props.status === "staged") return { icon: "Upload" as const, classes: "bg-pending-subtle text-pending-text" };
  if (props.status === "uploading") {
    return { icon: "Loader2" as const, classes: "bg-primary-subtle text-primary-text" };
  }
  if (props.status === "broken")
    return { icon: "AlertTriangle" as const, classes: "bg-danger-subtle text-danger-text" };
  return { icon: "FileX2" as const, classes: "bg-muted text-ink-tertiary" };
});

const pickLabel = computed(() => {
  if (props.status === "empty") return "Unggah";
  if (props.status === "broken") return "Unggah ulang";
  return "Ganti";
});
const pickIcon = computed(() => (props.status === "empty" || props.status === "broken" ? "Upload" : "RefreshCw"));

const readonlyFileText = computed(() => {
  if (props.status === "stored") return [props.fileName, props.meta].filter(Boolean).join(" · ");
  if (props.status === "broken") return "Berkas tidak ditemukan di server";
  return props.required ? "Wajib untuk kelengkapan Data Customer" : "—";
});
</script>
