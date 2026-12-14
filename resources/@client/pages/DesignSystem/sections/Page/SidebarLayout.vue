<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const widths = ["narrow", "default", "wide"] as const;
const sticky = ref(true);
const sidebarFirstOnMobile = ref(false);

const propRows = [
  {
    name: "width",
    type: '"narrow" | "default" | "wide"',
    default: '"default"',
    description: "Proporsi kolom isi dan sidebar",
  },
  { name: "sticky", type: "boolean", default: "true", description: "Sidebar menempel saat isi di-scroll" },
  {
    name: "sidebarFirstOnMobile",
    type: "boolean",
    default: "false",
    description: "Sidebar tampil di atas isi pada layar sempit",
  },
  { name: "showSidebar", type: "boolean", default: "true", description: "Menyembunyikan sidebar" },
  { name: "sidebarLabel", type: "string", description: "aria-label sidebar (width selain default)" },
];

const slotRows = [
  { name: "default", description: "Kolom isi utama" },
  { name: "sidebar", description: "Kolom samping" },
];
</script>

<template>
  <ShowcaseSection
    id="sidebar-layout"
    title="SidebarLayout"
    source="components/SystemDesign/Page/SidebarLayout.vue"
    :usage="11"
  >
    <div class="mb-4 flex flex-wrap items-center gap-3">
      <Button variant="outline-secondary" size="sm" type="button" @click="sticky = !sticky">
        sticky: {{ sticky }}
      </Button>
      <Button variant="outline-secondary" size="sm" type="button" @click="sidebarFirstOnMobile = !sidebarFirstOnMobile">
        sidebarFirstOnMobile: {{ sidebarFirstOnMobile }}
      </Button>
    </div>

    <div class="space-y-5">
      <div v-for="width in widths" :key="width">
        <h3 class="mb-2 text-form-label">{{ width }}</h3>
        <div class="max-h-80 overflow-y-auto rounded-lg border border-dashed border-line-strong p-3">
          <SidebarLayout :width="width" :sticky="sticky" :sidebar-first-on-mobile="sidebarFirstOnMobile">
            <CardSection title="Isi utama">
              <p v-for="n in 8" :key="n" class="py-2 text-body">Baris isi {{ n }}</p>
            </CardSection>
            <template #sidebar>
              <CardSection title="Sidebar">
                <p class="text-body">Ringkasan dan catatan.</p>
              </CardSection>
            </template>
          </SidebarLayout>
        </div>
      </div>
    </div>

    <p class="mt-3 text-caption">
      Breakpoint mengikuti lebar jendela (lg untuk narrow dan wide, xl untuk default), bukan lebar kartu ini.
    </p>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
