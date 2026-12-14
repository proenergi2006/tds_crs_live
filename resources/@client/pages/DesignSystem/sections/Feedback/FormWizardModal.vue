<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import { FormInput, FormLabel } from "@/components/Base/Form";
import FormWizardModal from "@/components/SystemDesign/Form/FormWizardModal.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type ModalSize = "sm" | "md" | "lg" | "xl";

const sizes: ModalSize[] = ["sm", "md", "lg", "xl"];

const steps = [
  { title: "Identitas", description: "Nama produk" },
  { title: "Volume", description: "Jumlah dan satuan" },
  { title: "Harga", description: "Nilai per ton" },
];

const open = ref(false);
const size = ref<ModalSize>("lg");
const currentStep = ref(0);
const errorMessage = ref<string | null>(null);
const name = ref("");
const unit = ref("ton");
const volume = ref<number | string | null>(0);
const price = ref<number | string | null>(0);

function openWizard(option: ModalSize): void {
  size.value = option;
  currentStep.value = 0;
  open.value = true;
}

function closeWizard(): void {
  open.value = false;
}

function goBack(): void {
  currentStep.value = Math.max(0, currentStep.value - 1);
}

function goNext(): void {
  currentStep.value = Math.min(steps.length - 1, currentStep.value + 1);
}

function toggleError(): void {
  errorMessage.value = errorMessage.value ? null : "Data tidak dapat disimpan. Periksa isian Anda.";
}

const propRows = [
  { name: "open", type: "boolean", description: "Menampilkan modal (wajib)" },
  { name: "title", type: "string", description: "Judul modal (wajib)" },
  { name: "description", type: "string", description: "Teks di bawah judul" },
  { name: "steps", type: "{ title: string; description?: string }[]", description: "Daftar langkah (wajib)" },
  { name: "currentStep", type: "number", description: "Indeks langkah aktif, dimulai dari 0 (wajib)" },
  { name: "loading", type: "boolean", default: "false", description: "Spinner pada tombol simpan" },
  { name: "error", type: "string | null", default: "null", description: "Kotak galat di atas isi" },
  { name: "size", type: '"sm" | "md" | "lg" | "xl"', default: '"lg"', description: "Lebar modal" },
  { name: "submitText / cancelText", type: "string", default: '"Simpan" / "Batal"' },
  { name: "staticBackdrop", type: "boolean", default: "false", description: "Klik latar tidak menutup" },
  { name: "hideSubmit", type: "boolean", default: "false", description: "Menyembunyikan tombol simpan" },
];

const slotRows = [
  { name: "default", description: "Isi langkah aktif; dipilih lewat v-if pada currentStep" },
  { name: "footer-start", description: "Konten di sisi kiri footer" },
];

const emitRows = [
  { name: "close", description: "Pengguna menutup modal" },
  { name: "back", description: "Tombol Kembali ditekan" },
  { name: "next", description: "Tombol Lanjut ditekan" },
  { name: "submit", description: "Tombol simpan di langkah terakhir ditekan" },
];
</script>

<template>
  <ShowcaseSection
    id="dialog-form-wizard-modal"
    title="FormWizardModal"
    source="components/SystemDesign/Form/FormWizardModal.vue"
    :usage="1"
  >
    <div class="space-y-3">
      <div class="flex flex-wrap items-center gap-2">
        <Button
          v-for="option in sizes"
          :key="option"
          type="button"
          variant="outline-primary"
          @click="openWizard(option)"
        >
          Wizard {{ option }}
        </Button>
        <Button type="button" variant="outline-secondary" @click="toggleError">
          error: {{ errorMessage ? "aktif" : "mati" }}
        </Button>
      </div>
      <p class="text-caption">
        Tiga langkah dengan isian tiruan. Tombol simpan di langkah terakhir hanya menutup modal, tanpa mengirim data.
      </p>
    </div>

    <FormWizardModal
      :open="open"
      :size="size"
      title="Tambah produk"
      description="Contoh wizard tiga langkah."
      :steps="steps"
      :current-step="currentStep"
      :error="errorMessage"
      @close="closeWizard"
      @back="goBack"
      @next="goNext"
      @submit="closeWizard"
    >
      <div v-if="currentStep === 0" class="space-y-4">
        <div>
          <FormLabel>Nama produk</FormLabel>
          <FormInput v-model="name" placeholder="Mis. Batu split 1/2" />
        </div>
      </div>

      <div v-else-if="currentStep === 1" class="space-y-4">
        <NumberField v-model="volume" label="Volume" suffix="ton" />
        <div>
          <FormLabel>Satuan</FormLabel>
          <FormInput v-model="unit" />
        </div>
      </div>

      <div v-else class="space-y-4">
        <NumberField v-model="price" label="Harga per ton" format="currency" />
        <p class="text-body">Ringkasan: {{ name || "(tanpa nama)" }}, {{ volume }} {{ unit }}.</p>
      </div>
    </FormWizardModal>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
