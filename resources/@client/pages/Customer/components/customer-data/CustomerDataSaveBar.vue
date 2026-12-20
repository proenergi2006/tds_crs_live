<template>
  <div
    role="region"
    aria-label="Simpan data customer"
    class="sticky bottom-0 z-header flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-line bg-surface px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-md"
  >
    <div class="min-w-0 flex-1">
      <span class="text-caption !text-warning-text" aria-live="polite">
        {{ statusText }}
      </span>
    </div>

    <div class="flex shrink-0 items-center gap-2">
      <Button
        type="button"
        size="sm"
        variant="outline-secondary"
        class="max-md:min-h-11"
        :disabled="saving"
        @click="emit('cancel')"
      >
        Batal
      </Button>
      <Button
        type="button"
        size="sm"
        variant="primary"
        class="inline-flex max-md:min-h-11 items-center gap-1"
        :disabled="saving"
        @click="emit('save')"
      >
        <Lucide v-if="saving" icon="Loader2" class="h-4 w-4 animate-spin" />
        <Lucide v-else icon="Save" class="h-4 w-4" />
        {{ submitLabel }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { useHideBottomBar } from "@/stores/mobileNav";

export type CustomerDataSavePhase = "idle" | "saving-data" | "uploading-documents";

useHideBottomBar();

const props = defineProps<{
  dirtySectionCount: number;
  pendingDocumentCount: number;
  saving: boolean;
  savePhase: CustomerDataSavePhase;
}>();

const emit = defineEmits<{ (e: "cancel"): void; (e: "save"): void }>();

const statusText = computed(() => {
  if (props.savePhase === "saving-data") return "Menyimpan data customer…";
  if (props.savePhase === "uploading-documents") return "Mengunggah dokumen tertunda…";

  const parts: string[] = [];
  if (props.dirtySectionCount > 0) parts.push(`${props.dirtySectionCount} bagian`);
  if (props.pendingDocumentCount > 0) parts.push(`${props.pendingDocumentCount} dokumen tertunda`);
  return parts.length > 0 ? `${parts.join(" & ")} belum disimpan` : "";
});

const submitLabel = computed(() => {
  if (props.savePhase === "uploading-documents") return "Mengunggah…";
  if (props.saving) return "Menyimpan…";
  return "Simpan";
});
</script>
