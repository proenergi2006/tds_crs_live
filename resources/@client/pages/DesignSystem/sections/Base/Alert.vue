<script setup lang="ts">
import Alert from "@/components/Base/Alert";
import Lucide from "@/components/Base/Lucide";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type AlertVariant = NonNullable<InstanceType<typeof Alert>["$props"]["variant"]>;

const colors = ["primary", "secondary", "success", "warning", "pending", "danger", "dark"] as const;

const variantGroups: { label: string; variants: AlertVariant[] }[] = [
  { label: "Solid", variants: colors.map((color) => color) },
  { label: "Outline", variants: colors.map((color) => `outline-${color}` as AlertVariant) },
  { label: "Soft", variants: colors.map((color) => `soft-${color}` as AlertVariant) },
];

const propRows = [
  {
    name: "variant",
    type: "AlertVariant",
    description: "21 varian: 7 warna dalam bentuk solid, outline-*, dan soft-*",
  },
  { name: "dismissible", type: "boolean", description: "Menambah ruang kanan untuk Alert.DismissButton" },
  { name: "as", type: "string | object", default: '"div"', description: "Elemen atau komponen yang dirender" },
];

const slotRows = [{ name: "default", description: "Isi; menerima slot prop dismiss untuk menutup alert" }];
</script>

<template>
  <ShowcaseSection id="base-alert" title="Alert" source="components/Base/Alert/Alert.vue" :usage="26">
    <div class="space-y-5">
      <div v-for="group in variantGroups" :key="group.label">
        <h3 class="mb-2 text-form-label">{{ group.label }}</h3>
        <div class="grid gap-2 md:grid-cols-2">
          <Alert v-for="variant in group.variants" :key="variant" :variant="variant">
            <span class="text-body !text-inherit">{{ variant }}</span>
          </Alert>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Dapat ditutup</h3>
        <Alert v-slot="{ dismiss }" variant="soft-warning" dismissible>
          <span class="text-body">Periode harga akan berakhir dalam 3 hari.</span>
          <Alert.DismissButton @click="dismiss">
            <Lucide icon="X" class="h-4 w-4" />
          </Alert.DismissButton>
        </Alert>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
