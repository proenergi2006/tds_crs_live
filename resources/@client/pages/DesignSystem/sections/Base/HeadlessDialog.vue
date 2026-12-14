<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import { Dialog } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type DialogSize = "sm" | "md" | "lg" | "xl";

const openSize = ref<DialogSize | null>(null);
const staticOpen = ref(false);
const openPosition = ref<"top" | "center" | null>(null);

const sizes: DialogSize[] = ["sm", "md", "lg", "xl"];

const dialogProps = [
  { name: "open", type: "boolean", description: "Menampilkan dialog" },
  { name: "size", type: '"sm" | "md" | "lg" | "xl"', default: '"md"', description: "Lebar panel" },
  {
    name: "position",
    type: '"top" | "center"',
    default: '"top"',
    description: "Posisi panel. top untuk form atau isi dinamis, center untuk konfirmasi singkat",
  },
  {
    name: "staticBackdrop",
    type: "boolean",
    description: "Klik di luar panel tidak menutup, hanya menggetarkan panel",
  },
];

const slotRows = [
  { name: "Dialog.Panel", description: "Kotak dialog dengan latar belakang" },
  { name: "Dialog.Title", description: "Baris judul" },
  { name: "Dialog.Description", description: "Area isi" },
  { name: "Dialog.Footer", description: "Baris tombol" },
];

const emitRows = [{ name: "close", description: "Pengguna meminta dialog ditutup" }];
</script>

<template>
  <ShowcaseSection id="headless-dialog" title="Dialog" source="components/Base/Headless/Dialog" :usage="15">
    <div class="flex flex-wrap gap-2">
      <Button v-for="size in sizes" :key="size" type="button" variant="outline-primary" @click="openSize = size">
        Dialog {{ size }}
      </Button>
      <Button type="button" variant="outline-secondary" @click="staticOpen = true">Dialog staticBackdrop</Button>
      <Button type="button" variant="outline-primary" @click="openPosition = 'top'">Posisi top</Button>
      <Button type="button" variant="outline-primary" @click="openPosition = 'center'">Posisi center</Button>
    </div>

    <Dialog :open="openSize !== null" :size="openSize ?? 'md'" @close="openSize = null">
      <Dialog.Panel>
        <Dialog.Title class="justify-between px-5 py-4">
          <h2 class="text-section-title">Judul dialog</h2>
          <button type="button" title="Tutup" @click="openSize = null">
            <Lucide icon="X" class="h-5 w-5 text-ink-tertiary" />
          </button>
        </Dialog.Title>
        <Dialog.Description class="px-5 py-4">
          <p class="text-body">Isi dialog ukuran {{ openSize }}.</p>
        </Dialog.Description>
        <Dialog.Footer class="flex justify-end gap-2 px-5 py-4">
          <Button type="button" variant="outline-secondary" @click="openSize = null">Batal</Button>
          <Button type="button" variant="primary" @click="openSize = null">Simpan</Button>
        </Dialog.Footer>
      </Dialog.Panel>
    </Dialog>

    <p class="text-caption mt-3">
      Gunakan position top untuk form atau isi dinamis, dan center untuk konfirmasi singkat.
    </p>

    <Dialog :open="openPosition !== null" :position="openPosition ?? 'top'" @close="openPosition = null">
      <Dialog.Panel>
        <Dialog.Title class="px-5 py-4">
          <h2 class="text-section-title">Dialog posisi {{ openPosition }}</h2>
        </Dialog.Title>
        <Dialog.Description class="px-5 py-4">
          <p class="text-body">Panel ditempatkan di posisi {{ openPosition }}.</p>
        </Dialog.Description>
        <Dialog.Footer class="flex justify-end px-5 py-4">
          <Button type="button" variant="primary" @click="openPosition = null">Tutup</Button>
        </Dialog.Footer>
      </Dialog.Panel>
    </Dialog>

    <Dialog :open="staticOpen" static-backdrop @close="staticOpen = false">
      <Dialog.Panel>
        <Dialog.Title class="px-5 py-4">
          <h2 class="text-section-title">Dialog tidak bisa ditutup dari luar</h2>
        </Dialog.Title>
        <Dialog.Description class="px-5 py-4">
          <p class="text-body">Klik di luar panel hanya menggetarkan dialog. Gunakan tombol untuk menutup.</p>
        </Dialog.Description>
        <Dialog.Footer class="flex justify-end px-5 py-4">
          <Button type="button" variant="primary" @click="staticOpen = false">Tutup</Button>
        </Dialog.Footer>
      </Dialog.Panel>
    </Dialog>

    <template #props>
      <PropsTable :props="dialogProps" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
