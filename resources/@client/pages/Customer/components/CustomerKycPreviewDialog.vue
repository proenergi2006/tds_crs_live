<template>
  <Dialog :open="open" size="xl" @close="emit('close')">
    <Dialog.Panel :class="PHONE_FULL_PANEL">
      <div class="flex justify-between items-start gap-3 px-6 py-4 border-line border-b" :class="PHONE_FULL_HEADER">
        <div class="flex items-start gap-3 min-w-0">
          <div
            class="flex justify-center items-center bg-primary-subtle rounded-full w-10 h-10 text-primary-text shrink-0"
          >
            <Lucide icon="FileText" class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <h3 class="text-section-title">{{ title }}</h3>
            <p class="text-caption text-ink-tertiary">Preview dokumen KYC</p>
          </div>
        </div>
        <button
          type="button"
          aria-label="Tutup"
          class="text-ink-tertiary hover:text-ink-secondary"
          :class="PHONE_CLOSE_BUTTON"
          @click="emit('close')"
        >
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </div>

      <div class="p-6 max-md:min-h-0 max-md:flex-1 max-md:overflow-y-auto">
        <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[360px] text-ink-tertiary">
          <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
          <span class="text-body">Memuat dokumen KYC...</span>
        </div>

        <Alert v-else-if="error" variant="soft-danger" class="flex items-start gap-2.5">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <span>{{ error }}</span>
        </Alert>

        <iframe
          v-else-if="url"
          :src="url"
          :title="title"
          class="w-full h-[65vh] max-md:h-full max-md:min-h-[60vh] rounded-lg border border-line bg-subtle"
        />
      </div>

      <div
        class="flex flex-wrap justify-between items-center gap-2 px-6 py-4 border-line border-t"
        :class="PHONE_FULL_FOOTER"
      >
        <a
          v-if="url && !loading && !error"
          :href="url"
          target="_blank"
          rel="noopener"
          class="inline-flex items-center gap-1.5 text-body-strong !text-primary-text hover:underline max-md:min-h-11"
        >
          <Lucide icon="ExternalLink" class="w-4 h-4" />
          Buka di tab baru
        </a>
        <span v-else />

        <div class="flex flex-wrap items-center gap-2 max-md:w-full max-md:justify-end">
          <Button
            v-if="url && !loading && !error"
            type="button"
            variant="outline-primary"
            class="inline-flex items-center gap-2 max-md:min-h-11"
            :disabled="downloading"
            @click="emit('download')"
          >
            <Lucide v-if="downloading" icon="Loader2" class="w-4 h-4 animate-spin" />
            <Lucide v-else icon="Download" class="w-4 h-4" />
            Unduh PDF
          </Button>
          <Button type="button" variant="outline-secondary" class="max-md:min-h-11" @click="emit('close')">
            Tutup
          </Button>
        </div>
      </div>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { Dialog } from "@/components/Base/Headless";
import {
  PHONE_CLOSE_BUTTON,
  PHONE_FULL_FOOTER,
  PHONE_FULL_HEADER,
  PHONE_FULL_PANEL,
} from "@/components/SystemDesign/Dialog/phoneFullScreen";

defineProps<{
  open: boolean;
  title: string;
  url: string | null;
  loading?: boolean;
  downloading?: boolean;
  error?: string | null;
}>();

const emit = defineEmits<{ (e: "close"): void; (e: "download"): void }>();
</script>
