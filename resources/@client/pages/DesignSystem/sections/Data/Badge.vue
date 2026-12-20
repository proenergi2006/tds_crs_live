<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const variants = [
  "soft-primary",
  "soft-secondary",
  "soft-success",
  "soft-info",
  "soft-warning",
  "soft-pending",
  "soft-danger",
  "soft-dark",
  "dark",
] as const;

const sizes = ["md", "sm"] as const;

const propRows = [
  { name: "variant", type: "BadgeVariant", default: '"soft-secondary"', description: "9 varian: 8 soft-* dan dark" },
  { name: "size", type: '"md" | "sm"', default: '"md"', description: "Ukuran padding dan teks" },
  { name: "icon", type: "Icon", default: "-", description: "Ikon Lucide di depan teks; menang atas dot" },
  { name: "dot", type: "boolean", default: "false", description: "Titik penanda di depan teks" },
];

const slotRows = [{ name: "default", description: "Isi badge" }];
</script>

<template>
  <ShowcaseSection id="data-badge" title="Badge" source="components/SystemDesign/Data/Badge.vue" :usage="45">
    <div class="space-y-4">
      <div v-for="size in sizes" :key="size">
        <h3 class="mb-2 text-form-label">size {{ size }}</h3>
        <div class="flex flex-wrap gap-2">
          <Badge v-for="variant in variants" :key="variant" :variant="variant" :size="size">{{ variant }}</Badge>
        </div>
      </div>
      <div>
        <h3 class="mb-2 text-form-label">icon dan dot</h3>
        <div class="flex flex-wrap items-center gap-2">
          <Badge variant="soft-danger" size="sm" icon="CalendarX">Kedaluwarsa sm</Badge>
          <Badge variant="soft-danger" icon="CalendarX">Kedaluwarsa md</Badge>
          <Badge variant="soft-success" size="sm" dot>Aktif sm</Badge>
          <Badge variant="soft-success" dot>Aktif md</Badge>
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
