<script setup lang="ts">
import DateBlock from "@/components/SystemDesign/Data/DateBlock.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const propRows = [
  { name: "date", type: "string | null", description: "Tanggal (YYYY-MM-DD); null menampilkan placeholder (wajib)" },
  { name: "placeholder", type: "string", default: '"Belum diisi"', description: "Teks saat date kosong (size md)" },
  { name: "size", type: '"md" | "sm"', default: '"md"', description: "sm tanpa nama hari" },
];
</script>

<template>
  <ShowcaseSection
    id="data-date-block"
    title="DateBlock"
    source="components/SystemDesign/Data/DateBlock.vue"
    :usage="2"
  >
    <div class="flex flex-wrap items-end gap-6">
      <div>
        <h3 class="mb-2 text-form-label">md</h3>
        <DateBlock date="2026-12-12" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">sm</h3>
        <DateBlock date="2026-12-12" size="sm" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">Kosong, md</h3>
        <DateBlock :date="null" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">Kosong, placeholder kustom</h3>
        <DateBlock :date="null" placeholder="Belum dijadwalkan" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">Kosong, sm</h3>
        <DateBlock :date="null" size="sm" />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
