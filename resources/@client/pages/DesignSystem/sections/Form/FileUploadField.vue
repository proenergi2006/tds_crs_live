<script setup lang="ts">
import { ref } from "vue";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type ExistingFile = { id?: string | number; name: string; url?: string; size?: number };

const defaultFile = ref<File | File[] | null>(null);
const multipleFiles = ref<File[] | null>(null);
const errorFile = ref<File | File[] | null>(null);
const disabledFile = ref<File | File[] | null>(null);
const tileEmpty = ref<File | File[] | null>(null);
const tileExistingValue = ref<File | File[] | null>(null);
const tileError = ref<File | File[] | null>(null);

const storedFiles = ref<ExistingFile[]>([
  { id: 1, name: "akta-pendirian.pdf", url: "#", size: 482000 },
  { id: 2, name: "npwp.pdf", size: 126000 },
]);
const tileStored = ref<ExistingFile[]>([{ id: 3, name: "siup-2026.pdf", url: "#", size: 910000 }]);

function openFileLocally(): void {}

function removeStored(file: ExistingFile): void {
  storedFiles.value = storedFiles.value.filter((item) => item.id !== file.id);
}

function removeTileStored(file: ExistingFile): void {
  tileStored.value = tileStored.value.filter((item) => item.id !== file.id);
}

const propRows = [
  { name: "modelValue", type: "File | File[] | null", description: "Berkas terpilih (lokal, tidak diunggah)" },
  {
    name: "existingFiles",
    type: "ExistingFile[]",
    default: "[]",
    description: "Berkas tersimpan: id, name, url, size",
  },
  { name: "label", type: "string", default: '""' },
  { name: "hint", type: "string", default: '""', description: "Teks bantu di bawah label" },
  { name: "error", type: "string", default: '""', description: "Pesan galat; digabung dengan galat ukuran atau tipe" },
  { name: "accept", type: "string", default: '""', description: "Tipe berkas, mis. .pdf,.jpg" },
  { name: "multiple", type: "boolean", default: "false", description: "Hanya untuk variant default" },
  { name: "maxSizeMb", type: "number", default: "4" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "chooseText", type: "string", default: '"Choose file"', description: "Teks tombol (variant default)" },
  { name: "emptyText", type: "string", default: '"Belum ada file dipilih"' },
  { name: "openFile", type: "(file: ExistingFile) => void", description: "Menangani klik nama berkas tersimpan" },
  {
    name: "variant",
    type: '"default" | "tile"',
    default: '"default"',
    description: "tile: satu berkas dengan area seret",
  },
];

const emitRows = [
  { name: "update:modelValue", description: "Berkas terpilih yang baru" },
  { name: "remove-existing", description: "Pengguna menghapus berkas tersimpan" },
  { name: "error", description: "Pesan galat ukuran atau tipe berkas" },
];
</script>

<template>
  <ShowcaseSection
    id="form-file-upload-field"
    title="FileUploadField"
    source="components/SystemDesign/Form/FileUploadField.vue"
    :usage="14"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Default</h3>
        <FileUploadField
          v-model="defaultFile"
          label="Lampiran"
          hint="Berkas hanya dipilih di halaman ini, tidak dikirim ke mana pun."
          accept=".pdf,.jpg,.png"
        />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Default, multiple, existingFiles, openFile</h3>
        <FileUploadField
          v-model="multipleFiles"
          label="Dokumen pendukung"
          multiple
          :existing-files="storedFiles"
          :open-file="openFileLocally"
          @remove-existing="removeStored"
        />
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <h3 class="mb-2 text-form-label">Error</h3>
          <FileUploadField v-model="errorFile" label="Surat kuasa" error="Berkas wajib diunggah." />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Disabled</h3>
          <FileUploadField v-model="disabledFile" label="Surat kuasa" disabled />
        </div>
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <h3 class="mb-2 text-form-label">Tile, kosong</h3>
          <FileUploadField v-model="tileEmpty" variant="tile" accept=".pdf,.jpg,.png" />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Tile, existingFiles</h3>
          <FileUploadField
            v-model="tileExistingValue"
            variant="tile"
            :existing-files="tileStored"
            :open-file="openFileLocally"
            @remove-existing="removeTileStored"
          />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Tile, error</h3>
          <FileUploadField v-model="tileError" variant="tile" error="Berkas wajib diunggah." />
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
