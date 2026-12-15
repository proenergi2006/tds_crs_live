<script setup lang="ts">
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const rows = [
  { code: "P-001", name: "Batu Split 1/2", volume: 1250 },
  { code: "P-002", name: "Batu Split 2/3", volume: 980 },
  { code: "P-003", name: "Abu Batu", volume: 2400 },
];

const total = rows.reduce((sum, row) => sum + row.volume, 0).toLocaleString("id-ID");

const propRows = [
  { name: "hover", type: "boolean", default: "true", description: "Sorot baris saat kursor di atasnya" },
  { name: "minWidth", type: "string", description: "min-width tabel; wadah menggulir horizontal bila lebih sempit" },
];

const slotRows = [
  { name: "head", description: "Isi thead (baris th)" },
  { name: "default", description: "Isi tbody" },
  { name: "foot", description: "Isi tfoot; hanya dirender bila slot diberikan" },
];
</script>

<template>
  <ShowcaseSection
    id="data-simple-table"
    title="SimpleTable"
    source="components/SystemDesign/Data/SimpleTable.vue"
    :usage="15"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Head, isi, dan foot</h3>
        <SimpleTable>
          <template #head>
            <tr>
              <th class="text-left">Kode</th>
              <th class="text-left">Produk</th>
              <th class="text-right">Volume (ton)</th>
            </tr>
          </template>
          <tr v-for="row in rows" :key="row.code">
            <td class="text-body">{{ row.code }}</td>
            <td class="text-body">{{ row.name }}</td>
            <td class="num-sm text-right">{{ row.volume.toLocaleString("id-ID") }}</td>
          </tr>
          <template #foot>
            <tr>
              <td colspan="2" class="text-body-strong">Total</td>
              <td class="num-sm text-right">{{ total }}</td>
            </tr>
          </template>
        </SimpleTable>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Tanpa hover</h3>
        <SimpleTable :hover="false">
          <template #head>
            <tr>
              <th class="text-left">Kode</th>
              <th class="text-left">Produk</th>
            </tr>
          </template>
          <tr v-for="row in rows" :key="row.code">
            <td class="text-body">{{ row.code }}</td>
            <td class="text-body">{{ row.name }}</td>
          </tr>
        </SimpleTable>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">minWidth 640px, menggulir di wadah sempit</h3>
        <div class="max-w-md">
          <SimpleTable min-width="640px">
            <template #head>
              <tr>
                <th class="text-left">Kode</th>
                <th class="text-left">Produk</th>
                <th class="text-left">Catatan</th>
                <th class="text-right">Volume (ton)</th>
              </tr>
            </template>
            <tr v-for="row in rows" :key="row.code">
              <td class="text-body">{{ row.code }}</td>
              <td class="text-body">{{ row.name }}</td>
              <td class="text-body">Pengiriman bertahap</td>
              <td class="num-sm text-right">{{ row.volume.toLocaleString("id-ID") }}</td>
            </tr>
          </SimpleTable>
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
