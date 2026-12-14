<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const items = [
  { key: "number", label: "Nomor", value: "PNW-2026-0142", mono: true },
  { key: "customer", label: "Customer", value: "PT Batu Jaya Mandiri" },
  { key: "status", label: "Status", value: "Disetujui" },
  { key: "term", label: "Termin", value: "30 hari" },
  { key: "note", label: "Catatan", value: null },
  { key: "reference", label: "Referensi", value: "-" },
];

const propRows = [
  { name: "items", type: "DetailItem[]", description: "key, label, value, empty, mono" },
  { name: "columns", type: "1 | 2", default: "1", description: "Jumlah kolom pada layar sm ke atas" },
  { name: "labelWidth", type: "string", default: '"132px"', description: "Lebar kolom label" },
  {
    name: "collapseEmpty",
    type: "boolean",
    default: "true",
    description: "Item kosong (null, kosong, atau '-') diringkas jadi satu baris Belum diisi",
  },
];

const slotRows = [
  { name: "value-{key}", description: "Mengganti nilai item dengan key tersebut; menerima item dan index" },
  { name: "item", description: "Mengganti nilai semua item yang tak punya slot value-{key}" },
];
</script>

<template>
  <ShowcaseSection
    id="data-detail-list"
    title="DetailList"
    source="components/SystemDesign/Data/DetailList.vue"
    :usage="8"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">1 kolom, collapseEmpty (bawaan)</h3>
        <DetailList :items="items" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">2 kolom, labelWidth 96px, slot value-status</h3>
        <DetailList :items="items" :columns="2" label-width="96px">
          <template #value-status="{ item }">
            <Badge variant="soft-success" size="sm">{{ item.value }}</Badge>
          </template>
        </DetailList>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">collapseEmpty dimatikan</h3>
        <DetailList :items="items" :collapse-empty="false" />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
