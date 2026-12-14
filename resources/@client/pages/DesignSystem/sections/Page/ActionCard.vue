<script setup lang="ts">
import Button from "@/components/Base/Button";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const propRows = [
  {
    name: "variant",
    type: "CardVariant",
    default: '"soft-primary"',
    description: "Salah satu dari 7 varian soft-* (lihat cardVariants)",
  },
  { name: "icon", type: "Icon", default: '"ArrowRight"', description: "Nama ikon Lucide di lingkaran" },
  { name: "overline", type: "string", description: "Teks kecil kapital di atas judul (wajib)" },
  { name: "title", type: "string", description: "Judul kartu (wajib)" },
  { name: "description", type: "string", description: "Teks pendamping" },
];

const slotRows = [
  { name: "default", description: "Isi aksi di bawah judul, ditumpuk vertikal" },
  { name: "secondary", description: "Baris bawah bergaris atas, untuk aksi sekunder" },
];
</script>

<template>
  <ShowcaseSection id="action-card" title="ActionCard" source="components/SystemDesign/Page/ActionCard.vue" :usage="3">
    <div class="grid gap-4 md:grid-cols-2">
      <ActionCard
        variant="soft-warning"
        icon="AlertTriangle"
        overline="Perlu tindakan"
        title="Menunggu persetujuan"
        description="Penawaran menunggu keputusan Anda."
      >
        <Button variant="primary" type="button">Setujui</Button>
        <Button variant="outline-danger" type="button">Tolak</Button>
        <template #secondary>
          <span class="text-caption">Batas waktu 3 hari</span>
          <Button variant="outline-secondary" size="sm" type="button">Lihat riwayat</Button>
        </template>
      </ActionCard>

      <ActionCard overline="Informasi" title="Tanpa slot" description="Hanya judul dan deskripsi." />
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
