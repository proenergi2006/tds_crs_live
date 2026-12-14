<script setup lang="ts">
import ErrorState from "@/components/SystemDesign/Page/ErrorState.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const variants = ["403", "404"] as const;

const propRows = [{ name: "variant", type: '"403" | "404"', description: "Jenis galat (wajib)" }];
</script>

<template>
  <ShowcaseSection id="error-state" title="ErrorState" source="components/SystemDesign/Page/ErrorState.vue" :usage="2">
    <p class="mb-3 text-caption">
      Tombol Kembali dan Ke Dashboard menavigasi lewat router, jadi klik di contoh ini dihentikan agar halaman tidak
      berpindah.
    </p>

    <div class="grid gap-4 xl:grid-cols-2">
      <div
        v-for="variant in variants"
        :key="variant"
        class="rounded-lg border border-slate-200 dark:border-darkmode-400"
        @click.capture.stop.prevent
      >
        <ErrorState :variant="variant" />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
