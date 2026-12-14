<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const variants = ["gradient", "flat", "plain", "index"] as const;

const propRows = [
  { name: "title", type: "string", description: "Judul halaman (wajib)" },
  { name: "description", type: "string", description: "Teks pendamping di bawah judul" },
  {
    name: "variant",
    type: '"gradient" | "flat" | "plain" | "index"',
    default: '"gradient"',
    description: "index dipakai di halaman daftar; action ditata sejajar judul pada layar lebar",
  },
];

const slotRows = [
  { name: "title-suffix", description: "Di samping judul, mis. badge status" },
  { name: "action", description: "Tombol aksi di sisi kanan" },
  { name: "body", description: "Konten di bawah judul, mis. ringkasan" },
];
</script>

<template>
  <ShowcaseSection id="page-header" title="PageHeader" source="components/SystemDesign/Page/PageHeader.vue" :usage="56">
    <div class="space-y-5">
      <div v-for="variant in variants" :key="variant">
        <h3 class="mb-2 text-form-label">{{ variant }}</h3>
        <PageHeader :variant="variant" title="Penawaran Harga" description="Kelola penawaran untuk customer aktif.">
          <template #title-suffix>
            <Badge variant="soft-success" size="sm">Aktif</Badge>
          </template>
          <template #action>
            <Button :variant="variant === 'gradient' ? 'white' : 'primary'" type="button">
              <Lucide icon="Plus" class="mr-2 h-4 w-4" />
              Tambah
            </Button>
          </template>
        </PageHeader>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Slot body</h3>
        <PageHeader variant="flat" title="Ringkasan Periode" description="Periode harga berjalan.">
          <template #body>
            <div class="flex flex-wrap gap-2">
              <Badge variant="soft-primary">12 penawaran</Badge>
              <Badge variant="soft-warning">3 menunggu</Badge>
              <Badge variant="soft-danger">1 ditolak</Badge>
            </div>
          </template>
        </PageHeader>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
