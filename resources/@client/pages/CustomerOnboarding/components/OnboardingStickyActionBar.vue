<template>
  <div
    role="region"
    aria-label="Navigasi langkah"
    class="border-t border-line bg-surface px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-md"
  >
    <div class="flex items-center gap-2.5">
      <Button
        type="button"
        variant="outline-secondary"
        class="inline-flex flex-1 items-center justify-center gap-2 min-h-11"
        :disabled="currentStep === 1"
        @click="emit('back')"
      >
        <Lucide icon="ChevronLeft" class="h-4 w-4" />
        Kembali
      </Button>

      <Button
        v-if="!isLastStep"
        type="button"
        variant="primary"
        class="inline-flex flex-1 items-center justify-center gap-2 min-h-11"
        @click="emit('next')"
      >
        Lanjut
        <Lucide icon="ChevronRight" class="h-4 w-4" />
      </Button>

      <Button
        v-else
        type="button"
        variant="primary"
        class="inline-flex flex-1 items-center justify-center gap-2 min-h-11"
        :disabled="submitting"
        @click="emit('submit')"
      >
        <Lucide v-if="submitting" icon="Loader2" class="h-4 w-4 animate-spin" />
        <Lucide v-else icon="Check" class="h-4 w-4" />
        {{ submitting ? "Mengirim…" : "Kirim" }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";

withDefaults(defineProps<{ currentStep: number; isLastStep: boolean; submitting?: boolean }>(), { submitting: false });

const emit = defineEmits<{ (e: "back"): void; (e: "next"): void; (e: "submit"): void }>();
</script>
