<script setup lang="ts">
import ShowcaseSection from "../../components/ShowcaseSection.vue";
import "../../../../assets/css/fonts/courier-prime.css";

const fonts = [
  { id: "jetbrains-mono", name: "JetBrains Mono", fontClass: "font-mono", note: "Font mono aplikasi saat ini." },
  {
    id: "courier-prime",
    name: "Courier Prime",
    fontClass: "ds-courier-prime",
    note: "Font mono sebelumnya; pembanding, hanya dimuat di halaman ini.",
  },
];

const documentNumbers = ["SO/2026/XII/0042", "QT/JKT/2026/0042", "JKT-0017/2026"];
const tableNumbers = ["1.234.567,89", "12.500.000", "143.200.000", "0,115"];
const digits = "0123456789";
const lookalikes = "Il1| O0o 5S 8B";
</script>

<template>
  <ShowcaseSection id="mono-font" title="Font mono: JetBrains Mono vs Courier Prime" source="tailwind.config.js">
    <div class="grid gap-4 md:grid-cols-2">
      <div v-for="font in fonts" :key="font.id" class="min-w-0 rounded-lg border border-line p-4">
        <h3 class="text-card-title">{{ font.name }}</h3>
        <p class="mb-3 text-caption">{{ font.note }}</p>

        <div :class="['space-y-4', font.fontClass]">
          <div>
            <p class="mb-1 font-sans text-overline">Nomor dokumen</p>
            <p v-for="number in documentNumbers" :key="number" class="text-body-strong">{{ number }}</p>
            <p v-for="number in documentNumbers" :key="`${number}-regular`" class="text-body">{{ number }}</p>
          </div>

          <div>
            <p class="mb-1 font-sans text-overline">Angka tabel</p>
            <p v-for="number in tableNumbers" :key="number" class="text-body text-right tabular-nums">{{ number }}</p>
          </div>

          <div>
            <p class="mb-1 font-sans text-overline">Digit dan karakter mirip</p>
            <p class="text-body-lg">{{ digits }}</p>
            <p class="text-body-lg">{{ lookalikes }}</p>
          </div>
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>

<style scoped>
.ds-courier-prime {
  font-family: "Courier Prime", ui-monospace, monospace;
}
</style>
