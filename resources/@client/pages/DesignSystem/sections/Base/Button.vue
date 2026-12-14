<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type ButtonVariant = NonNullable<InstanceType<typeof Button>["$props"]["variant"]>;

const colors = ["primary", "secondary", "success", "warning", "pending", "danger", "dark", "white", "info"] as const;

const variantGroups: { label: string; variants: ButtonVariant[] }[] = [
  { label: "Solid", variants: colors.map((color) => color) },
  { label: "Outline", variants: colors.map((color) => `outline-${color}` as ButtonVariant) },
  { label: "Soft", variants: colors.map((color) => `soft-${color}` as ButtonVariant) },
];

const propRows = [
  {
    name: "variant",
    type: "ButtonVariant",
    description: "27 varian: 9 warna dalam bentuk solid, outline-*, dan soft-*",
  },
  { name: "size", type: '"sm" | "lg"', description: "Tanpa nilai berarti ukuran standar" },
  { name: "rounded", type: "boolean", default: "false", description: "Bentuk pil (rounded-full)" },
  { name: "elevated", type: "boolean", default: "false", description: "Menambah shadow-md" },
  { name: "as", type: "string | object", default: '"button"', description: "Elemen atau komponen yang dirender" },
];

const slotRows = [{ name: "default", description: "Isi tombol" }];
</script>

<template>
  <ShowcaseSection id="base-button" title="Button" source="components/Base/Button/Button.vue" :usage="115">
    <div class="space-y-5">
      <div v-for="group in variantGroups" :key="group.label">
        <h3 class="mb-2 text-form-label">{{ group.label }}</h3>
        <div class="flex flex-wrap gap-2">
          <Button v-for="variant in group.variants" :key="variant" :variant="variant" type="button">
            {{ variant }}
          </Button>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Ukuran</h3>
        <div class="flex flex-wrap items-center gap-2">
          <Button variant="primary" size="sm" type="button">sm</Button>
          <Button variant="primary" type="button">standar</Button>
          <Button variant="primary" size="lg" type="button">lg</Button>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Bentuk dan elevasi</h3>
        <div class="flex flex-wrap items-center gap-2">
          <Button variant="primary" rounded type="button">rounded</Button>
          <Button variant="primary" elevated type="button">elevated</Button>
          <Button variant="outline-primary" rounded elevated type="button">rounded elevated</Button>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Dengan ikon, nonaktif, dan sebagai tautan</h3>
        <div class="flex flex-wrap items-center gap-2">
          <Button variant="primary" type="button">
            <Lucide icon="Plus" class="mr-2 h-4 w-4" />
            Tambah
          </Button>
          <Button variant="outline-secondary" type="button" disabled>Nonaktif</Button>
          <Button as="a" href="#base-button" variant="outline-primary">Sebagai tautan</Button>
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
