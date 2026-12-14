<script setup lang="ts">
import { ref } from "vue";
import DocumentField from "@/components/SystemDesign/Form/DocumentField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type DocumentExistingFile = { name: string; url?: string };

const emptyNumber = ref("");
const emptyFile = ref<File | null>(null);
const storedNumber = ref("0123456789012345");
const storedFile = ref<File | null>(null);
const storedDocument = ref<DocumentExistingFile | null>({ name: "npwp-perusahaan.pdf", url: "#" });
const errorNumber = ref("");
const errorFile = ref<File | null>(null);
const disabledNumber = ref("0123456789012345");
const disabledFile = ref<File | null>(null);

function openFileLocally(): void {}

function removeStored(): void {
  storedDocument.value = null;
}

const propRows = [
  { name: "v-model:number", type: "string", default: '""', description: "Nomor dokumen" },
  {
    name: "v-model:file",
    type: "File | null",
    default: "null",
    description: "Berkas terpilih (lokal, tidak diunggah)",
  },
  { name: "label", type: "string", description: "Judul kartu dokumen" },
  { name: "required", type: "boolean", default: "false" },
  { name: "numberLabel", type: "string", default: '"Nomor"' },
  { name: "numberPlaceholder", type: "string", default: '""' },
  { name: "accept", type: "string", default: '""' },
  { name: "maxSizeMb", type: "number", default: "4" },
  { name: "existingFile", type: "{ name; url? } | null", default: "null", description: "Berkas tersimpan" },
  { name: "openFile", type: "(file) => void", description: "Menangani klik nama berkas tersimpan" },
  { name: "numberError", type: "string", default: '""' },
  { name: "fileError", type: "string", default: '""' },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "hint", type: "string", default: '""' },
];

const slotRows = [{ name: "meta", description: "Isi tambahan di bawah field nomor dan berkas" }];

const emitRows = [{ name: "remove-existing", description: "Pengguna menghapus berkas tersimpan" }];
</script>

<template>
  <ShowcaseSection
    id="form-document-field"
    title="DocumentField"
    source="components/SystemDesign/Form/DocumentField.vue"
    :usage="1"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <DocumentField
        v-model:number="emptyNumber"
        v-model:file="emptyFile"
        label="NPWP"
        required
        number-placeholder="Nomor NPWP"
        accept=".pdf,.jpg,.png"
        hint="Nomor dan berkas hanya disimpan di halaman ini."
      />
      <DocumentField
        v-model:number="storedNumber"
        v-model:file="storedFile"
        label="NPWP tersimpan"
        :existing-file="storedDocument"
        :open-file="openFileLocally"
        @remove-existing="removeStored"
      >
        <template #meta>
          <p class="mt-3 text-caption">Berlaku sampai 2027-12-31</p>
        </template>
      </DocumentField>
      <DocumentField
        v-model:number="errorNumber"
        v-model:file="errorFile"
        label="SIUP"
        required
        number-error="Nomor wajib diisi."
        file-error="Berkas wajib diunggah."
      />
      <DocumentField v-model:number="disabledNumber" v-model:file="disabledFile" label="SIUP" disabled />
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
