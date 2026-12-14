<script setup lang="ts">
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const target = { hash: "#data-action-menu" };

const actions: RowAction[] = [
  { key: "detail", label: "Detail", icon: "Eye", to: target },
  { key: "edit", label: "Ubah", icon: "Pencil", to: target, hint: "Ubah data utama" },
  { key: "download", label: "Unduh", icon: "Download", disabled: true },
  { key: "delete", label: "Hapus", icon: "Trash2", danger: true, to: target },
];

const propRows = [
  {
    name: "actions",
    type: "RowAction[]",
    default: "[]",
    description: "Aksi biasa di atas, aksi danger di bawah pemisah",
  },
  { name: "title", type: "string", default: '"Aksi lainnya"', description: "Tooltip tombol" },
  {
    name: "variant",
    type: '"icon" | "labeled"',
    default: '"icon"',
    description: "Tombol ikon titik tiga atau tombol berlabel Aksi",
  },
  { name: "buttonVariant", type: "ButtonVariant", description: "Mengganti variant tombol pemicu" },
  {
    name: "hideWhenEmpty",
    type: "boolean",
    default: "false",
    description: "Tidak merender apa pun bila tak ada aksi terlihat",
  },
];
</script>

<template>
  <ShowcaseSection
    id="data-action-menu"
    title="ActionMenu"
    source="components/SystemDesign/Data/ActionMenu.vue"
    :usage="9"
  >
    <div class="flex flex-wrap items-center gap-6">
      <div>
        <h3 class="mb-2 text-form-label">icon</h3>
        <ActionMenu :actions="actions" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">labeled</h3>
        <ActionMenu :actions="actions" variant="labeled" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">labeled, buttonVariant</h3>
        <ActionMenu :actions="actions" variant="labeled" button-variant="primary" />
      </div>
      <div>
        <h3 class="mb-2 text-form-label">Tanpa aksi</h3>
        <ActionMenu :actions="[]" />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
