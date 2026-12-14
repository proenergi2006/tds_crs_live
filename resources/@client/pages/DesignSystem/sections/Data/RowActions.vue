<script setup lang="ts">
import RowActions, { type RowAction, type RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const target = { hash: "#data-row-actions" };

const primary: RowPrimaryAction = { label: "Proses", icon: "Play", to: target };
const detail: RowAction = { key: "detail", label: "Detail", icon: "Eye", to: target };
const edit: RowAction = { key: "edit", label: "Ubah", icon: "Pencil", to: target, hint: "Ubah data utama" };
const remove: RowAction = { key: "delete", label: "Hapus", icon: "Trash2", danger: true, to: target };
const hidden: RowAction = { key: "hidden", label: "Tersembunyi", icon: "EyeOff", visible: false };
const disabled: RowAction = { key: "disabled", label: "Nonaktif", icon: "Lock", disabled: true };

const propRows = [
  {
    name: "primary",
    type: "RowPrimaryAction",
    description: "Tombol berlabel (label, icon, to, onClick, disabled, loading)",
  },
  {
    name: "actions",
    type: "RowAction[]",
    default: "[]",
    description: "Satu aksi tampil sebagai tombol ikon; lebih dari satu masuk ActionMenu",
  },
  {
    name: "compact",
    type: "boolean",
    default: "false",
    description: "Tidak menyisakan ruang kosong bila aksi tersembunyi",
  },
];

const rowActionRows = [
  { name: "key, label, icon", type: "string", description: "Identitas, teks, dan ikon aksi" },
  { name: "hint", type: "string", description: "Keterangan kecil di menu" },
  { name: "to / onClick", type: "RouteLocationRaw / () => void", description: "Tujuan atau handler" },
  { name: "visible, disabled, loading, danger", type: "boolean", description: "Status tampilan aksi" },
];
</script>

<template>
  <ShowcaseSection
    id="data-row-actions"
    title="RowActions"
    source="components/SystemDesign/Data/RowActions.vue"
    :usage="47"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Primary saja</h3>
        <RowActions :primary="primary" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Satu aksi (tombol ikon)</h3>
        <RowActions :actions="[detail]" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Primary dan banyak aksi (menu, aksi danger terpisah)</h3>
        <RowActions :primary="primary" :actions="[detail, edit, remove]" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Aksi nonaktif dan primary nonaktif</h3>
        <RowActions :primary="{ ...primary, disabled: true }" :actions="[detail, disabled]" />
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <h3 class="mb-2 text-form-label">Aksi tersembunyi, tanpa compact (ruang tetap)</h3>
          <div class="flex items-center gap-2 rounded-md border border-slate-200 p-2">
            <RowActions :actions="[hidden]" />
            <span class="text-caption">kolom tetap selebar tombol</span>
          </div>
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Aksi tersembunyi, compact</h3>
          <div class="flex items-center gap-2 rounded-md border border-slate-200 p-2">
            <RowActions :actions="[hidden]" compact />
            <span class="text-caption">tanpa ruang kosong</span>
          </div>
        </div>
      </div>
    </div>

    <template #props>
      <div class="space-y-4">
        <PropsTable :props="propRows" />
        <div>
          <h3 class="mb-2 text-form-label">RowAction dan RowPrimaryAction</h3>
          <PropsTable :props="rowActionRows" />
        </div>
      </div>
    </template>
  </ShowcaseSection>
</template>
