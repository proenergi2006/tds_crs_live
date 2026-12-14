<script setup lang="ts">
import Breadcrumb from "@/components/Base/Breadcrumb";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const crumbs = [
  { title: "Penjualan", to: "#base-breadcrumb" },
  { title: "Penawaran", to: "#base-breadcrumb" },
  { title: "Detail Penawaran", to: "#base-breadcrumb", active: true },
];

const breadcrumbProps = [
  { name: "light", type: "boolean", description: "Gaya terang untuk latar berwarna (Breadcrumb)" },
];

const linkProps = [
  { name: "to", type: "RouterLinkProps['to']", default: '""', description: "Tujuan RouterLink (Breadcrumb.Link)" },
  { name: "active", type: "boolean", default: "false", description: "Item aktif, teks tidak berupa tautan gaya biasa" },
  { name: "disabled", type: "boolean", default: "false", description: "Dirender sebagai teks tanpa tautan" },
];

const slotRows = [{ name: "default", description: "Deretan Breadcrumb.Link; isi tiap Link adalah teks" }];
</script>

<template>
  <ShowcaseSection id="base-breadcrumb" title="Breadcrumb" source="components/Base/Breadcrumb" :usage="1">
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Standar</h3>
        <Breadcrumb class="text-body">
          <Breadcrumb.Link v-for="crumb in crumbs" :key="crumb.title" :to="crumb.to" :active="crumb.active">
            {{ crumb.title }}
          </Breadcrumb.Link>
        </Breadcrumb>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">light di atas latar primary</h3>
        <div class="rounded-md bg-primary px-4 py-3">
          <Breadcrumb light class="text-body">
            <Breadcrumb.Link v-for="crumb in crumbs" :key="crumb.title" :to="crumb.to" :active="crumb.active">
              {{ crumb.title }}
            </Breadcrumb.Link>
          </Breadcrumb>
        </div>
      </div>
    </div>

    <template #props>
      <div class="space-y-5">
        <PropsTable :props="breadcrumbProps" :slots="slotRows" />
        <PropsTable :props="linkProps" />
      </div>
    </template>
  </ShowcaseSection>
</template>
