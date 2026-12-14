<script setup lang="ts">
import ColorSwatch from "../../components/ColorSwatch.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const semanticTokens = [
  { name: "primary", swatchClass: "bg-primary", note: "Berubah saat mode gelap aktif" },
  { name: "secondary", swatchClass: "bg-secondary" },
  { name: "success", swatchClass: "bg-success" },
  { name: "info", swatchClass: "bg-info" },
  { name: "warning", swatchClass: "bg-warning" },
  { name: "pending", swatchClass: "bg-pending" },
  { name: "danger", swatchClass: "bg-danger" },
  { name: "light", swatchClass: "bg-light" },
  { name: "dark", swatchClass: "bg-dark" },
];

const opacityTokens = [
  { name: "primary/10", swatchClass: "bg-primary/10" },
  { name: "success/10", swatchClass: "bg-success/10" },
  { name: "warning/10", swatchClass: "bg-warning/10" },
  { name: "danger/10", swatchClass: "bg-danger/10" },
  { name: "primary/50", swatchClass: "bg-primary/50" },
  { name: "danger/50", swatchClass: "bg-danger/50" },
];

const darkmodeTokens = [
  { name: "darkmode-50", swatchClass: "bg-darkmode-50" },
  { name: "darkmode-100", swatchClass: "bg-darkmode-100" },
  { name: "darkmode-200", swatchClass: "bg-darkmode-200" },
  { name: "darkmode-300", swatchClass: "bg-darkmode-300" },
  { name: "darkmode-400", swatchClass: "bg-darkmode-400" },
  { name: "darkmode-500", swatchClass: "bg-darkmode-500" },
  { name: "darkmode-600", swatchClass: "bg-darkmode-600" },
  { name: "darkmode-700", swatchClass: "bg-darkmode-700" },
  { name: "darkmode-800", swatchClass: "bg-darkmode-800" },
  { name: "darkmode-900", swatchClass: "bg-darkmode-900" },
];

const slateTokens = [
  { name: "slate-50", swatchClass: "bg-slate-50", note: "Override proyek" },
  { name: "slate-100", swatchClass: "bg-slate-100", note: "Override proyek" },
  { name: "slate-200", swatchClass: "bg-slate-200", note: "Override proyek" },
  { name: "slate-300", swatchClass: "bg-slate-300", note: "Override proyek" },
  { name: "slate-400", swatchClass: "bg-slate-400" },
  { name: "slate-500", swatchClass: "bg-slate-500" },
  { name: "slate-600", swatchClass: "bg-slate-600" },
  { name: "slate-700", swatchClass: "bg-slate-700" },
  { name: "slate-800", swatchClass: "bg-slate-800" },
  { name: "slate-900", swatchClass: "bg-slate-900" },
];

const neutralTokens = [
  { name: "white", swatchClass: "bg-white" },
  { name: "light", swatchClass: "bg-light" },
  { name: "transparent", swatchClass: "bg-transparent" },
];
</script>

<template>
  <ShowcaseSection id="colors" title="Warna" source="tailwind.config.js">
    <div class="space-y-6">
      <div>
        <h3 class="mb-2 text-form-label">Token semantik</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          <ColorSwatch v-for="token in semanticTokens" :key="token.name" v-bind="token" />
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Dengan opasitas</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
          <ColorSwatch v-for="token in opacityTokens" :key="token.name" v-bind="token" />
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Slate (netral)</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          <ColorSwatch v-for="token in slateTokens" :key="token.name" v-bind="token" />
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Darkmode</h3>
        <p class="mb-2 text-caption">Nilai hanya terdefinisi saat mode gelap aktif; di mode terang swatch kosong.</p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          <ColorSwatch v-for="token in darkmodeTokens" :key="token.name" v-bind="token" />
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Putih, terang, transparan</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          <ColorSwatch v-for="token in neutralTokens" :key="token.name" v-bind="token" />
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>
