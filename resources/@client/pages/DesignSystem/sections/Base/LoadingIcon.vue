<script setup lang="ts">
import LoadingIcon from "@/components/Base/LoadingIcon";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type LoadingIconName = InstanceType<typeof LoadingIcon>["$props"]["icon"];

const icons: LoadingIconName[] = [
  "audio",
  "ball-triangle",
  "bars",
  "circles",
  "grid",
  "hearts",
  "oval",
  "puff",
  "rings",
  "spinning-circles",
  "tail-spin",
  "three-dots",
];

const propRows = [
  {
    name: "icon",
    type: "string",
    description:
      "Salah satu dari 12 animasi: audio, ball-triangle, bars, circles, grid, hearts, oval, puff, rings, spinning-circles, tail-spin, three-dots",
  },
  {
    name: "color",
    type: "string",
    default: '"#2d3748"',
    description: "Warna isi atau garis; putih bila mode gelap aktif",
  },
];
</script>

<template>
  <ShowcaseSection
    id="base-loading-icon"
    title="LoadingIcon"
    source="components/Base/LoadingIcon/LoadingIcon.vue"
    :usage="2"
  >
    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
      <div
        v-for="icon in icons"
        :key="icon"
        class="flex flex-col items-center gap-2 rounded-md border border-slate-200 px-2 py-3 dark:border-darkmode-400"
      >
        <LoadingIcon :icon="icon" class="h-8 w-8" />
        <span class="font-mono text-caption">{{ icon }}</span>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
