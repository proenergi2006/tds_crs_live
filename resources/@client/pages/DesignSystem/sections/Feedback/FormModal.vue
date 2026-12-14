<script setup lang="ts">
import { onBeforeUnmount, ref } from "vue";
import Button from "@/components/Base/Button";
import { FormInput, FormLabel } from "@/components/Base/Form";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type ModalSize = "sm" | "md" | "lg" | "xl" | "xxl";

const sizes: ModalSize[] = ["sm", "md", "lg", "xl", "xxl"];

const openSize = ref<ModalSize | null>(null);
const lastSize = ref<ModalSize>("md");
const loading = ref(false);
const errorMessage = ref<string | null>(null);
const blockers = ref<string[]>([]);
const name = ref("");
const loadingTimer = ref<ReturnType<typeof setTimeout> | null>(null);

function openModal(size: ModalSize): void {
  lastSize.value = size;
  openSize.value = size;
}

function closeModal(): void {
  openSize.value = null;
}

function submitLocally(): void {
  loading.value = true;
  loadingTimer.value = setTimeout(() => {
    loading.value = false;
    closeModal();
  }, 800);
}

function toggleBlockers(): void {
  blockers.value = blockers.value.length
    ? []
    : ["Nama ukuran wajib diisi.", "Satuan belum dipilih.", "Minimal satu produk terkait."];
}

function toggleError(): void {
  errorMessage.value = errorMessage.value ? null : "Data tidak dapat disimpan. Periksa isian Anda.";
}

onBeforeUnmount(() => {
  if (loadingTimer.value) clearTimeout(loadingTimer.value);
});

const propRows = [
  { name: "open", type: "boolean", description: "Menampilkan modal" },
  { name: "title", type: "string", description: "Judul modal" },
  { name: "description", type: "string", description: "Teks di bawah judul" },
  {
    name: "loading",
    type: "boolean",
    default: "false",
    description: "Spinner pada tombol simpan; modal tidak bisa ditutup",
  },
  { name: "error", type: "string | null", default: "null", description: "Kotak galat di atas isi" },
  { name: "size", type: '"sm" | "md" | "lg" | "xl" | "xxl"', default: '"md"', description: "Lebar modal" },
  { name: "submitText", type: "string", default: '"Simpan"' },
  { name: "cancelText", type: "string", default: '"Batal"' },
  { name: "submitIcon", type: "Icon", default: '"Save"' },
  { name: "closeOnLoading", type: "boolean", default: "false", description: "Mengizinkan menutup saat loading" },
  { name: "submitDisabled", type: "boolean", default: "false" },
  {
    name: "submitBlockers",
    type: "string[]",
    default: "[]",
    description: "Alasan tombol simpan terkunci; baris pertama tampil di footer",
  },
];

const slotRows = [{ name: "default", description: "Isi form" }];

const emitRows = [
  { name: "close", description: "Pengguna menutup modal" },
  { name: "submit", description: "Pengguna menekan tombol simpan" },
];
</script>

<template>
  <ShowcaseSection
    id="dialog-form-modal"
    title="FormModal"
    source="components/SystemDesign/Form/FormModal.vue"
    :usage="36"
  >
    <div class="space-y-3">
      <div class="flex flex-wrap gap-2">
        <Button v-for="size in sizes" :key="size" type="button" variant="outline-primary" @click="openModal(size)">
          Modal {{ size }}
        </Button>
      </div>

      <div class="flex flex-wrap gap-2">
        <Button type="button" variant="outline-secondary" @click="toggleError">
          error: {{ errorMessage ? "aktif" : "mati" }}
        </Button>
        <Button type="button" variant="outline-secondary" @click="toggleBlockers">
          submitBlockers: {{ blockers.length }}
        </Button>
      </div>
      <p class="text-caption">Tombol simpan hanya menutup modal setelah jeda singkat, tanpa mengirim data.</p>
    </div>

    <FormModal
      :open="openSize !== null"
      :size="lastSize"
      title="Tambah ukuran"
      description="Contoh isi form di dalam modal."
      :loading="loading"
      :error="errorMessage"
      :submit-blockers="blockers"
      @close="closeModal"
      @submit="submitLocally"
    >
      <div>
        <FormLabel>Nama ukuran</FormLabel>
        <FormInput v-model="name" placeholder="Mis. 20-40 mm" />
      </div>
    </FormModal>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
