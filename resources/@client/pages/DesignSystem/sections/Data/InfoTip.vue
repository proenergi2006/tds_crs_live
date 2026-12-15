<script setup lang="ts">
import InfoTip from "@/components/SystemDesign/Data/InfoTip.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const propRows = [{ name: "content", type: "string", description: "Teks tooltip (wajib)" }];
</script>

<template>
  <ShowcaseSection id="data-info-tip" title="InfoTip" source="components/SystemDesign/Data/InfoTip.vue" :usage="3">
    <p class="text-body">
      Volume dialokasikan
      <InfoTip content="Volume yang sudah dipesan ke supplier dan belum dikirim." />
    </p>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
