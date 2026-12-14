<script setup lang="ts">
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const textStyles = [
  { cls: "text-screen-title", sample: "Daftar Penawaran", spec: "1.625rem, 700, line-height 1.2, slate-900" },
  { cls: "text-section-title", sample: "Informasi Customer", spec: "xl, 700, line-height 1.25, slate-900" },
  { cls: "text-card-title", sample: "Ringkasan Pembayaran", spec: "base, 600, line-height 1.3, slate-800" },
  {
    cls: "text-overline",
    sample: "Status dokumen",
    spec: "0.65625rem, 700, line-height 1.4, uppercase, tracking 0.08em, slate-500",
  },
  {
    cls: "text-form-label",
    sample: "Nama perusahaan",
    spec: "0.6875rem, 600, line-height 1.4, uppercase, tracking 0.05em, slate-500",
  },
  {
    cls: "text-body-lg",
    sample: "Penawaran berlaku selama periode harga aktif.",
    spec: "base, 400, line-height 1.6, slate-700",
  },
  {
    cls: "text-body",
    sample: "Penawaran berlaku selama periode harga aktif.",
    spec: "sm, 400, line-height 1.5, slate-800",
  },
  {
    cls: "text-body-medium",
    sample: "Penawaran berlaku selama periode harga aktif.",
    spec: "sm, 500, line-height 1.5, slate-900",
  },
  {
    cls: "text-body-strong",
    sample: "Penawaran berlaku selama periode harga aktif.",
    spec: "sm, 600, line-height 1.5, slate-900",
  },
  {
    cls: "text-link",
    extraClass: "text-primary",
    sample: "Lihat rincian",
    spec: "600, garis bawah, offset 2px; warna ikut konteks",
  },
  { cls: "text-caption", sample: "Diperbarui 12 Desember 2026", spec: "xs, 400, line-height 1.4, slate-500" },
];

const numberStyles = [
  { cls: "num-micro", sample: "1.234.567,89", spec: "0.6875rem, 500, tracking 0.02em, slate-500, tabular-nums" },
  { cls: "num-sm", sample: "1.234.567,89", spec: "0.875rem, 500, tracking 0.01em, slate-900, tabular-nums" },
  { cls: "num-md", sample: "1.234.567,89", spec: "lg, 600, tracking 0, slate-900, tabular-nums" },
  { cls: "num-lg", sample: "1.234.567,89", spec: "1.25rem, 700, tracking -0.01em, slate-900, tabular-nums" },
  { cls: "num-xl", sample: "1.234.567,89", spec: "1.5625rem, 700, tracking -0.015em, slate-900, tabular-nums" },
  { cls: "num-display", sample: "1.234.567", spec: "4xl, 800, tracking -0.02em, slate-900, tabular-nums" },
];
</script>

<template>
  <ShowcaseSection id="typography" title="Tipografi" source="assets/css/components/base/_typography.css">
    <div class="space-y-6">
      <div>
        <h3 class="mb-2 text-form-label">Teks</h3>
        <div class="divide-y divide-slate-200 dark:divide-darkmode-400">
          <div
            v-for="style in textStyles"
            :key="style.cls"
            class="grid items-baseline gap-x-4 gap-y-1 py-2.5 md:grid-cols-[200px_1fr]"
          >
            <div class="min-w-0">
              <p class="font-mono text-caption">.{{ style.cls }}</p>
              <p class="text-caption">{{ style.spec }}</p>
            </div>
            <p :class="[style.cls, style.extraClass]">{{ style.sample }}</p>
          </div>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Angka</h3>
        <div class="divide-y divide-slate-200 dark:divide-darkmode-400">
          <div
            v-for="style in numberStyles"
            :key="style.cls"
            class="grid items-baseline gap-x-4 gap-y-1 py-2.5 md:grid-cols-[200px_1fr]"
          >
            <div class="min-w-0">
              <p class="font-mono text-caption">.{{ style.cls }}</p>
              <p class="text-caption">{{ style.spec }}</p>
            </div>
            <p :class="style.cls">{{ style.sample }}</p>
          </div>
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>
