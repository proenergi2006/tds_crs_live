<script setup lang="ts">
import { ref } from "vue";
import RadioCard from "@/components/SystemDesign/Form/RadioCard.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const delivery = ref("franco");

const options = [
  { value: "franco", title: "Franco", description: "Harga sudah termasuk pengiriman ke lokasi customer" },
  { value: "loco", title: "Loco", description: "Customer mengambil di lokasi supplier" },
  { value: "custom", title: "Khusus", description: "Tidak tersedia untuk periode ini", disabled: true },
];

const propRows = [
  { name: "modelValue", type: "string", description: "Nilai kartu yang terpilih dalam grup" },
  { name: "value", type: "string", description: "Nilai kartu ini" },
  { name: "title", type: "string", description: "Judul kartu" },
  { name: "description", type: "string", default: '""', description: "Teks pendukung di bawah judul" },
  { name: "disabled", type: "boolean", default: "false" },
];

const emitRows = [{ name: "update:modelValue", description: "Nilai kartu yang dipilih" }];
</script>

<template>
  <ShowcaseSection
    id="form-radio-card"
    title="RadioCard"
    source="components/SystemDesign/Form/RadioCard.vue"
    :usage="7"
  >
    <div class="grid gap-3 md:grid-cols-3">
      <RadioCard
        v-for="option in options"
        :key="option.value"
        v-model="delivery"
        :value="option.value"
        :title="option.title"
        :description="option.description"
        :disabled="option.disabled"
      />
    </div>
    <p class="mt-3 text-caption">Terpilih: {{ delivery }}</p>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
