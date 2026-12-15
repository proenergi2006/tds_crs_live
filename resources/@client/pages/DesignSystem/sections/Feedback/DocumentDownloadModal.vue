<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import DocumentDownloadModal, {
  type DocumentAction,
  type DownloadableDocument,
} from "@/components/SystemDesign/Dialog/DocumentDownloadModal.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const open = ref(false);
const lastChoice = ref("");

function recordChoice(document: DownloadableDocument, action: DocumentAction): void {
  lastChoice.value = `${document} - ${action}`;
}

const propRows = [
  { name: "open", type: "boolean", description: "Menampilkan modal" },
  {
    name: "loading",
    type: "boolean",
    default: "false",
    description: "Menonaktifkan tombol; spinner pada pilihan terakhir",
  },
  { name: "customerName", type: "string | null", default: "null", description: "Nama customer di bawah judul" },
  { name: "closeAfterAction", type: "boolean", default: "false", description: "Menutup modal saat loading selesai" },
];

const emitRows = [
  { name: "close", description: "Pengguna menutup modal" },
  { name: "select", description: "Pengguna memilih dokumen dan aksi (preview atau download)" },
];
</script>

<template>
  <ShowcaseSection
    id="dialog-document-download-modal"
    title="DocumentDownloadModal"
    source="components/SystemDesign/Dialog/DocumentDownloadModal.vue"
    :usage="3"
  >
    <div class="flex flex-wrap items-center gap-3">
      <Button type="button" variant="outline-primary" @click="open = true">Buka modal</Button>
      <span class="text-caption">Pilihan terakhir: {{ lastChoice || "-" }}</span>
    </div>

    <DocumentDownloadModal
      :open="open"
      customer-name="PT Batu Jaya Mandiri"
      @close="open = false"
      @select="recordChoice"
    />

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
