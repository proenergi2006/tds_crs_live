<script setup lang="ts">
import Button from "@/components/Base/Button";
import { Menu } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const placements = ["bottom-start", "bottom-end", "top-start", "top-end"] as const;

const itemsProps = [
  {
    name: "placement",
    type: "top-start | top | top-end | right-start | right | right-end | bottom-start | bottom | bottom-end | left-start | left | left-end",
    description: "Posisi daftar terhadap tombol (Menu.Items)",
  },
];

const slotRows = [
  { name: "Menu.Button", description: "Pemicu; as dapat diisi komponen seperti Button" },
  { name: "Menu.Items", description: "Daftar pilihan" },
  { name: "Menu.Item", description: "Satu pilihan; as dapat diisi RouterLink atau elemen lain" },
  { name: "Menu.Divider, Menu.Header, Menu.Footer", description: "Pemisah, judul kelompok, dan penutup daftar" },
];
</script>

<template>
  <ShowcaseSection id="headless-menu" title="Menu" source="components/Base/Headless/Menu" :usage="3">
    <div class="flex flex-wrap gap-6">
      <Menu v-for="placement in placements" :key="placement">
        <Menu.Button :as="Button" variant="outline-secondary" type="button">
          {{ placement }}
          <Lucide icon="ChevronDown" class="ml-2 h-4 w-4" />
        </Menu.Button>
        <Menu.Items class="w-52" :placement="placement">
          <Menu.Item>
            <Lucide icon="Eye" class="mr-2 h-4 w-4" />
            Lihat detail
          </Menu.Item>
          <Menu.Item>
            <Lucide icon="Pencil" class="mr-2 h-4 w-4" />
            Ubah
          </Menu.Item>
          <Menu.Divider />
          <Menu.Item class="!text-danger-text">
            <Lucide icon="Trash2" class="mr-2 h-4 w-4" />
            Hapus
          </Menu.Item>
        </Menu.Items>
      </Menu>
    </div>

    <template #props>
      <PropsTable :props="itemsProps" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
