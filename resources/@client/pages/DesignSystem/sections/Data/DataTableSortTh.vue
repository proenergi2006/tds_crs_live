<script setup lang="ts">
import { computed, ref } from "vue";
import Table from "@/components/Base/Table";
import DataTableSortTh from "@/components/SystemDesign/Data/DataTableSortTh.vue";
import type { SortDirection } from "@/composables/useDataTableSort";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const rows = [
  { code: "P-003", name: "Abu Batu", volume: 2400 },
  { code: "P-001", name: "Batu Split 1/2", volume: 1250 },
  { code: "P-002", name: "Batu Split 2/3", volume: 980 },
];

const activeKey = ref<string | null>("code");
const direction = ref<SortDirection>("asc");

const sortedRows = computed(() => {
  const key = activeKey.value as keyof (typeof rows)[number] | null;
  if (!key) return rows;

  const factor = direction.value === "asc" ? 1 : -1;
  return [...rows].sort((a, b) => (a[key] > b[key] ? factor : a[key] < b[key] ? -factor : 0));
});

function sortBy(key: string) {
  if (activeKey.value === key) {
    direction.value = direction.value === "asc" ? "desc" : "asc";
    return;
  }

  activeKey.value = key;
  direction.value = "asc";
}

const propRows = [
  { name: "sortKey", type: "string", description: "Kunci kolom ini (wajib)" },
  { name: "label", type: "string", description: "Teks header (wajib)" },
  { name: "activeKey", type: "string | null", description: "Kunci kolom yang sedang diurutkan (wajib)" },
  { name: "direction", type: '"asc" | "desc"', description: "Arah urutan; menentukan ikon dan aria-sort (wajib)" },
];

const emitRows = [{ name: "sort", description: "Header diklik; membawa sortKey" }];
</script>

<template>
  <ShowcaseSection
    id="data-table-sort-th"
    title="DataTableSortTh"
    source="components/SystemDesign/Data/DataTableSortTh.vue"
    :usage="5"
  >
    <div class="overflow-x-auto">
      <Table>
        <Table.Thead variant="light">
          <Table.Tr>
            <DataTableSortTh
              sort-key="code"
              label="Kode"
              :active-key="activeKey"
              :direction="direction"
              @sort="sortBy"
            />
            <DataTableSortTh
              sort-key="name"
              label="Produk"
              :active-key="activeKey"
              :direction="direction"
              @sort="sortBy"
            />
            <DataTableSortTh
              sort-key="volume"
              label="Volume (ton)"
              :active-key="activeKey"
              :direction="direction"
              @sort="sortBy"
            />
          </Table.Tr>
        </Table.Thead>
        <Table.Tbody>
          <Table.Tr v-for="row in sortedRows" :key="row.code">
            <Table.Td class="text-body">{{ row.code }}</Table.Td>
            <Table.Td class="text-body">{{ row.name }}</Table.Td>
            <Table.Td class="num-sm">{{ row.volume.toLocaleString("id-ID") }}</Table.Td>
          </Table.Tr>
        </Table.Tbody>
      </Table>
    </div>
    <p class="mt-2 text-caption">Klik header untuk mengurutkan; klik lagi untuk membalik arah.</p>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
