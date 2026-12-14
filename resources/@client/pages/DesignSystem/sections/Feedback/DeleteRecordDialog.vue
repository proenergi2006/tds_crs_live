<script setup lang="ts">
import { onBeforeUnmount, ref } from "vue";
import Button from "@/components/Base/Button";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type DemoKey = "default" | "loading" | "custom" | "withoutConfirm";

const activeKey = ref<DemoKey | null>(null);
const loadingTimer = ref<ReturnType<typeof setTimeout> | null>(null);

function openDemo(key: DemoKey): void {
  activeKey.value = key;

  if (key === "loading") {
    loadingTimer.value = setTimeout(closeDemo, 1500);
  }
}

function closeDemo(): void {
  if (loadingTimer.value) clearTimeout(loadingTimer.value);

  loadingTimer.value = null;
  activeKey.value = null;
}

onBeforeUnmount(() => {
  if (loadingTimer.value) clearTimeout(loadingTimer.value);
});

const propRows = [
  { name: "open", type: "boolean", description: "Menampilkan dialog" },
  { name: "title", type: "string", default: '"Hapus Data"' },
  { name: "description", type: "string", default: '"Anda yakin ingin menghapus data ini?"' },
  { name: "confirmText", type: "string", default: '"Hapus"' },
  { name: "cancelText", type: "string", default: '"Batal"' },
  { name: "loading", type: "boolean", default: "false", description: "Spinner dan menonaktifkan tombol" },
  { name: "showConfirm", type: "boolean", default: "true", description: "Menyembunyikan tombol konfirmasi bila false" },
];

const slotRows = [{ name: "default", description: "Mengganti paragraf deskripsi dan peringatan bawaan" }];

const emitRows = [
  { name: "close", description: "Pengguna membatalkan atau menutup dialog" },
  { name: "confirm", description: "Pengguna menekan tombol Hapus" },
];
</script>

<template>
  <ShowcaseSection
    id="dialog-delete-record-dialog"
    title="DeleteRecordDialog"
    source="components/SystemDesign/Dialog/DeleteRecordDialog.vue"
    :usage="32"
  >
    <div class="flex flex-wrap gap-2">
      <Button type="button" variant="outline-danger" @click="openDemo('default')">Bawaan</Button>
      <Button type="button" variant="outline-secondary" @click="openDemo('loading')">loading</Button>
      <Button type="button" variant="outline-secondary" @click="openDemo('custom')">Judul dan slot sendiri</Button>
      <Button type="button" variant="outline-secondary" @click="openDemo('withoutConfirm')"
        >showConfirm dimatikan</Button
      >
    </div>

    <DeleteRecordDialog
      :open="activeKey === 'default'"
      description="Anda yakin ingin menghapus ukuran 20-40 mm?"
      @close="closeDemo"
      @confirm="closeDemo"
    />

    <DeleteRecordDialog :open="activeKey === 'loading'" loading confirm-text="Menghapus" @close="closeDemo" />

    <DeleteRecordDialog
      :open="activeKey === 'custom'"
      title="Hapus supplier"
      confirm-text="Ya, hapus"
      cancel-text="Kembali"
      @close="closeDemo"
      @confirm="closeDemo"
    >
      <p class="mt-2 text-body">Supplier beserta seluruh dokumennya akan dihapus.</p>
    </DeleteRecordDialog>

    <DeleteRecordDialog
      :open="activeKey === 'withoutConfirm'"
      title="Data sedang dipakai"
      description="Data ini dipakai oleh transaksi lain."
      :show-confirm="false"
      cancel-text="Tutup"
      @close="closeDemo"
    />

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
