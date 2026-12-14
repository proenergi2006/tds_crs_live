<script setup lang="ts">
import Table from "@/components/Base/Table";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const rows = [
  { code: "P-001", name: "Batu Split 1/2", size: "10-20 mm", stock: "1.250" },
  { code: "P-002", name: "Batu Split 2/3", size: "20-30 mm", stock: "980" },
  { code: "P-003", name: "Abu Batu", size: "0-5 mm", stock: "2.400" },
];

const tableProps = [
  { name: "bordered", type: "boolean", default: "false", description: "Garis kiri dan kanan pada sel" },
  { name: "hover", type: "boolean", default: "false", description: "Sorot baris saat kursor di atasnya" },
  { name: "striped", type: "boolean", default: "false", description: "Latar selang-seling pada baris ganjil" },
  { name: "sm", type: "boolean", default: "false", description: "Padding sel lebih rapat" },
  { name: "dark", type: "boolean", default: "false", description: "Latar gelap untuk seluruh tabel" },
];

const theadProps = [
  { name: "variant", type: '"default" | "light" | "dark"', default: '"default"', description: "Gaya baris header" },
];

const slotRows = [
  { name: "Table.Thead", description: "Header tabel" },
  { name: "Table.Tbody", description: "Isi tabel" },
  { name: "Table.Tr, Table.Th, Table.Td", description: "Baris, sel header, dan sel data" },
];
</script>

<template>
  <ShowcaseSection id="base-table" title="Table" source="components/Base/Table" :usage="50">
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Standar</h3>
        <div class="overflow-x-auto">
          <Table>
            <Table.Thead>
              <Table.Tr>
                <Table.Th>Kode</Table.Th>
                <Table.Th>Nama</Table.Th>
                <Table.Th>Ukuran</Table.Th>
                <Table.Th class="text-right">Stok (ton)</Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              <Table.Tr v-for="row in rows" :key="row.code">
                <Table.Td class="text-body">{{ row.code }}</Table.Td>
                <Table.Td class="text-body">{{ row.name }}</Table.Td>
                <Table.Td class="text-body">{{ row.size }}</Table.Td>
                <Table.Td class="num-sm text-right">{{ row.stock }}</Table.Td>
              </Table.Tr>
            </Table.Tbody>
          </Table>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Thead light, hover, striped, sm</h3>
        <div class="overflow-x-auto">
          <Table hover striped sm>
            <Table.Thead variant="light">
              <Table.Tr>
                <Table.Th>Kode</Table.Th>
                <Table.Th>Nama</Table.Th>
                <Table.Th>Ukuran</Table.Th>
                <Table.Th class="text-right">Stok (ton)</Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              <Table.Tr v-for="row in rows" :key="row.code">
                <Table.Td class="text-body">{{ row.code }}</Table.Td>
                <Table.Td class="text-body">{{ row.name }}</Table.Td>
                <Table.Td class="text-body">{{ row.size }}</Table.Td>
                <Table.Td class="num-sm text-right">{{ row.stock }}</Table.Td>
              </Table.Tr>
            </Table.Tbody>
          </Table>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Bordered dengan Thead dark</h3>
        <div class="overflow-x-auto">
          <Table bordered>
            <Table.Thead variant="dark">
              <Table.Tr>
                <Table.Th>Kode</Table.Th>
                <Table.Th>Nama</Table.Th>
                <Table.Th>Ukuran</Table.Th>
                <Table.Th class="text-right">Stok (ton)</Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              <Table.Tr v-for="row in rows" :key="row.code">
                <Table.Td class="text-body">{{ row.code }}</Table.Td>
                <Table.Td class="text-body">{{ row.name }}</Table.Td>
                <Table.Td class="text-body">{{ row.size }}</Table.Td>
                <Table.Td class="num-sm text-right">{{ row.stock }}</Table.Td>
              </Table.Tr>
            </Table.Tbody>
          </Table>
        </div>
      </div>
    </div>

    <template #props>
      <div class="space-y-5">
        <div>
          <h3 class="mb-2 text-form-label">Table</h3>
          <PropsTable :props="tableProps" :slots="slotRows" />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Table.Thead</h3>
          <PropsTable :props="theadProps" />
        </div>
      </div>
    </template>
  </ShowcaseSection>
</template>
