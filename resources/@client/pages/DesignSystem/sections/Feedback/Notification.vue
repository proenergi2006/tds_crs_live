<script setup lang="ts">
import Button from "@/components/Base/Button";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const notification = useNotification();

const validationItems = ["Nama customer wajib diisi.", "Tanggal berlaku tidak valid.", "Volume harus lebih dari 0."];

function showWithAction(): void {
  notification.info("Draft tersimpan", "Draft penawaran disimpan sebagai konsep.", {
    action: { label: "Lihat draft", variant: "primary", onClick: () => notification.success("Draft dibuka") },
  });
}

const propRows = [
  {
    name: "success / error / warning / info",
    type: "(title, message?, options?) => void",
    description: "Metode dari useNotification()",
  },
  { name: "title", type: "string", description: "Judul toast" },
  { name: "message", type: "string", default: '""', description: "Teks di bawah judul" },
  {
    name: "options.sticky",
    type: "boolean",
    default: "false",
    description: "Tidak hilang otomatis; ditutup lewat tombol close",
  },
  { name: "options.items", type: "string[]", default: "[]", description: "Daftar baris detail, mis. galat validasi" },
  {
    name: "options.action",
    type: "{ label; variant?; onClick }",
    description: "Tombol di toast; variant primary atau secondary (bawaan secondary)",
  },
];
</script>

<template>
  <ShowcaseSection
    id="feedback-notification"
    title="Notification"
    source="components/SystemDesign/Notification/useNotification.ts"
    :usage="96"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Jenis</h3>
        <div class="flex flex-wrap gap-2">
          <Button type="button" variant="outline-success" @click="notification.success('Berhasil', 'Data tersimpan.')">
            success
          </Button>
          <Button
            type="button"
            variant="outline-danger"
            @click="notification.error('Gagal', 'Data tidak dapat disimpan.')"
          >
            error
          </Button>
          <Button
            type="button"
            variant="outline-warning"
            @click="notification.warning('Perhatian', 'Periode harga hampir berakhir.')"
          >
            warning
          </Button>
          <Button
            type="button"
            variant="outline-primary"
            @click="notification.info('Informasi', 'Ada pembaruan data.')"
          >
            info
          </Button>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Opsi</h3>
        <div class="flex flex-wrap gap-2">
          <Button
            type="button"
            variant="outline-secondary"
            @click="notification.warning('Perlu ditutup manual', 'Toast ini tidak hilang sendiri.', { sticky: true })"
          >
            sticky
          </Button>
          <Button
            type="button"
            variant="outline-secondary"
            @click="notification.error('Gagal', 'Harap periksa isian Anda.', { items: validationItems })"
          >
            items
          </Button>
          <Button type="button" variant="outline-secondary" @click="showWithAction">action</Button>
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
