<script setup lang="ts">
import Lucide from "@/components/Base/Lucide";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import { CARD_VARIANTS, DEFAULT_CARD_VARIANT, type CardVariant } from "@/components/SystemDesign/Page/cardVariants";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const variants = Object.keys(CARD_VARIANTS) as CardVariant[];

const propRows = [
  {
    name: "CardVariant",
    type: "string union",
    description: "7 varian soft-*: primary, secondary, success, warning, pending, danger, dark",
  },
  {
    name: "DEFAULT_CARD_VARIANT",
    type: "CardVariant",
    default: `"${DEFAULT_CARD_VARIANT}"`,
    description: "Varian bawaan",
  },
  {
    name: "CARD_VARIANTS",
    type: "Record<CardVariant, { surface, icon, overline }>",
    description: "Kelas permukaan, ikon, dan overline per varian",
  },
];
</script>

<template>
  <ShowcaseSection
    id="card-variants"
    title="cardVariants"
    source="components/SystemDesign/Page/cardVariants.ts"
    :usage="4"
  >
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
      <div
        v-for="variant in variants"
        :key="variant"
        class="rounded-xl border p-3"
        :class="CARD_VARIANTS[variant].surface"
      >
        <div class="flex items-center gap-2">
          <span class="flex h-8 w-8 items-center justify-center rounded-full" :class="CARD_VARIANTS[variant].icon">
            <Lucide icon="Info" class="h-4 w-4" />
          </span>
          <div>
            <div class="text-overline" :class="CARD_VARIANTS[variant].overline">Overline</div>
            <div class="font-mono text-caption">{{ variant }}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-5 grid gap-3 md:grid-cols-2">
      <ActionCard
        v-for="variant in ['soft-primary', 'soft-danger'] as CardVariant[]"
        :key="variant"
        :variant="variant"
        overline="Contoh"
        :title="`ActionCard ${variant}`"
        description="Kartu memakai CARD_VARIANTS."
      />
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
