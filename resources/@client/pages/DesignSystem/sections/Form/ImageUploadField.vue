<script setup lang="ts">
import { ref } from "vue";
import ImageUploadField from "@/components/SystemDesign/Form/ImageUploadField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type ExistingImage = { id?: string | number; name: string; url: string; size?: number; caption?: string | null };

const placeholderFill = getComputedStyle(document.documentElement).getPropertyValue("--c-muted").trim();
const placeholderUrl = `data:image/svg+xml;utf8,${encodeURIComponent(
  `<svg xmlns="http://www.w3.org/2000/svg" width="160" height="96"><rect width="160" height="96" fill="rgb(${placeholderFill})"/></svg>`,
)}`;

const plainImages = ref<File | File[] | null>(null);
const captionedImages = ref<File | File[] | null>(null);
const errorImages = ref<File | File[] | null>(null);
const disabledImages = ref<File | File[] | null>(null);

const storedImages = ref<ExistingImage[]>([
  { id: 1, name: "lokasi-gudang.jpg", url: placeholderUrl, caption: "Pintu masuk gudang" },
  { id: 2, name: "tumpukan-batu.jpg", url: placeholderUrl, caption: null },
]);

function removeStored(file: ExistingImage): void {
  storedImages.value = storedImages.value.filter((item) => item.id !== file.id);
}

const propRows = [
  { name: "modelValue", type: "File | File[] | null", description: "Gambar terpilih (lokal, tidak diunggah)" },
  {
    name: "existingFiles",
    type: "ExistingImage[]",
    default: "[]",
    description: "Gambar tersimpan: id, name, url, size, caption",
  },
  { name: "label", type: "string", default: '""' },
  { name: "hint", type: "string", default: '""' },
  { name: "error", type: "string", default: '""' },
  { name: "accept", type: "string", default: '"image/*"' },
  { name: "multiple", type: "boolean", default: "true" },
  { name: "maxSizeMb", type: "number", default: "4" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "chooseText", type: "string", default: '"Pilih gambar"' },
  { name: "emptyText", type: "string", default: '"Belum ada gambar dipilih"' },
  {
    name: "withCaption",
    type: "boolean",
    default: "false",
    description: "Menampilkan input keterangan di bawah gambar",
  },
];

const emitRows = [
  { name: "update:modelValue", description: "Gambar terpilih yang baru" },
  { name: "remove-existing", description: "Pengguna menghapus gambar tersimpan" },
  { name: "error", description: "Pesan galat ukuran berkas" },
  { name: "update:caption", description: "Keterangan gambar berubah; menerima berkas dan teks" },
];
</script>

<template>
  <ShowcaseSection
    id="form-image-upload-field"
    title="ImageUploadField"
    source="components/SystemDesign/Form/ImageUploadField.vue"
    :usage="1"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Bawaan</h3>
        <ImageUploadField
          v-model="plainImages"
          label="Foto lokasi"
          hint="Gambar hanya dipilih di halaman ini, tidak dikirim ke mana pun."
        />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">withCaption dan existingFiles</h3>
        <ImageUploadField
          v-model="captionedImages"
          label="Foto site"
          with-caption
          :existing-files="storedImages"
          @remove-existing="removeStored"
        />
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <h3 class="mb-2 text-form-label">Error</h3>
          <ImageUploadField v-model="errorImages" label="Foto lokasi" error="Minimal satu gambar." />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Disabled</h3>
          <ImageUploadField v-model="disabledImages" label="Foto lokasi" disabled />
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
