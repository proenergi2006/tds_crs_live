<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import { Slideover } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type SlideoverSize = "sm" | "md" | "lg" | "xl";

const openSize = ref<SlideoverSize | null>(null);

const sizes: SlideoverSize[] = ["sm", "md", "lg", "xl"];

const slideoverProps = [
  { name: "open", type: "boolean", description: "Menampilkan panel" },
  {
    name: "size",
    type: '"sm" | "md" | "lg" | "xl"',
    default: '"md"',
    description: "Lebar panel: 300, 460, 600 px, dan xl 900 px di layar lebar",
  },
  { name: "staticBackdrop", type: "boolean", description: "Klik di luar panel tidak menutup" },
];

const slotRows = [
  { name: "Slideover.Panel", description: "Panel geser dari kanan" },
  { name: "Slideover.Title", description: "Baris judul" },
  { name: "Slideover.Description", description: "Area isi" },
  { name: "Slideover.Footer", description: "Baris tombol" },
];

const emitRows = [{ name: "close", description: "Pengguna meminta panel ditutup" }];
</script>

<template>
  <ShowcaseSection id="headless-slideover" title="Slideover" source="components/Base/Headless/Slideover" :usage="4">
    <div class="flex flex-wrap gap-2">
      <Button v-for="size in sizes" :key="size" type="button" variant="outline-primary" @click="openSize = size">
        Slideover {{ size }}
      </Button>
    </div>

    <Slideover :open="openSize !== null" :size="openSize ?? 'md'" @close="openSize = null">
      <Slideover.Panel>
        <a href="#" class="absolute left-0 right-auto top-0 -ml-12 mt-4" @click.prevent="openSize = null">
          <Lucide icon="X" class="h-8 w-8 text-ink-tertiary" />
        </a>
        <Slideover.Title class="p-5">
          <h2 class="text-section-title">Judul panel</h2>
        </Slideover.Title>
        <Slideover.Description class="p-5">
          <p class="text-body">Isi panel ukuran {{ openSize }}.</p>
        </Slideover.Description>
        <Slideover.Footer class="flex justify-end gap-2 p-5">
          <Button type="button" variant="outline-secondary" @click="openSize = null">Tutup</Button>
        </Slideover.Footer>
      </Slideover.Panel>
    </Slideover>

    <template #props>
      <PropsTable :props="slideoverProps" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
