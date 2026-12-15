<script setup lang="ts">
import { nextTick, onMounted, ref } from "vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

interface TypeStyle {
  cls: string;
  sample: string;
  role: string;
  usage: string;
  extraClass?: string;
}

const textStyles: TypeStyle[] = [
  { cls: "text-screen-title", sample: "Daftar Penawaran", role: "ink", usage: "Judul halaman, satu per layar." },
  { cls: "text-section-title", sample: "Informasi Customer", role: "ink", usage: "Judul seksi dan judul modal." },
  { cls: "text-card-title", sample: "Ringkasan Pembayaran", role: "ink", usage: "Judul kartu." },
  {
    cls: "text-body-lg",
    sample: "Penawaran berlaku selama periode harga aktif.",
    role: "ink-secondary",
    usage: "Paragraf pengantar dan empty state.",
  },
  {
    cls: "text-body",
    sample: "Penawaran berlaku selama periode harga aktif.",
    role: "ink",
    usage: "Teks bawaan, sel tabel, nilai field.",
  },
  {
    cls: "text-body-strong",
    sample: "Penawaran berlaku selama periode harga aktif.",
    role: "ink",
    usage: "Identitas baris dan penekanan.",
  },
  {
    cls: "text-caption",
    sample: "Diperbarui 12 Desember 2026",
    role: "ink-tertiary",
    usage: "Helper text, timestamp, metadata.",
  },
  {
    cls: "text-link",
    extraClass: "text-primary-text",
    sample: "Lihat rincian",
    role: "ikut induk",
    usage: "Tautan dalam teks; warna mengikuti konteks.",
  },
  {
    cls: "text-form-label",
    sample: "Nama perusahaan",
    role: "ink-secondary",
    usage: "Label field form, sentence case.",
  },
  { cls: "text-overline", sample: "Status dokumen", role: "ink-tertiary", usage: "Header tabel dan label kategori." },
];

const numberStyles: TypeStyle[] = [
  { cls: "num-micro", sample: "1.234.567,89", role: "ink-tertiary", usage: "Angka pendukung di samping label." },
  { cls: "num-sm", sample: "1.234.567,89", role: "ink", usage: "Angka di tabel." },
  { cls: "num-md", sample: "1.234.567,89", role: "ink", usage: "Nominal di field dan kartu kecil." },
  { cls: "num-lg", sample: "1.234.567,89", role: "ink", usage: "Nilai yang ditonjolkan di kartu ringkasan." },
  { cls: "num-xl", sample: "1.234.567,89", role: "ink", usage: "KPI di SummaryStrip." },
  { cls: "num-display", sample: "1.234.567", role: "ink", usage: "Satu metrik hero per dashboard." },
];

const root = ref<HTMLElement | null>(null);
const measured = ref<Record<string, string>>({});

function formatNumber(value: number): string {
  return String(Math.round(value * 100) / 100).replace(".", ",");
}

function measureStyles() {
  const result: Record<string, string> = {};

  root.value?.querySelectorAll<HTMLElement>("[data-sample-class]").forEach((sample) => {
    const style = getComputedStyle(sample);
    const parts = [`${formatNumber(parseFloat(style.fontSize))}px`, style.fontWeight];
    if (style.textTransform === "uppercase") parts.push("kapital");

    result[sample.dataset.sampleClass ?? ""] = parts.join(" / ");
  });

  measured.value = result;
}

onMounted(async () => {
  await nextTick();
  measureStyles();
});
</script>

<template>
  <ShowcaseSection id="typography" title="Tipografi" source="assets/css/components/base/_typography.css">
    <div ref="root" class="space-y-6">
      <div>
        <h3 class="mb-2 text-form-label">Teks</h3>
        <div class="divide-y divide-line">
          <div
            v-for="style in textStyles"
            :key="style.cls"
            class="grid items-baseline gap-x-4 gap-y-1 py-2.5 md:grid-cols-[240px_1fr]"
          >
            <div class="min-w-0">
              <p class="font-mono text-caption">.{{ style.cls }}</p>
              <p class="text-caption">{{ measured[style.cls] }} / {{ style.role }}</p>
              <p class="text-caption">{{ style.usage }}</p>
            </div>
            <p :class="[style.cls, style.extraClass]" :data-sample-class="style.cls">{{ style.sample }}</p>
          </div>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Angka</h3>
        <div class="divide-y divide-line">
          <div
            v-for="style in numberStyles"
            :key="style.cls"
            class="grid items-baseline gap-x-4 gap-y-1 py-2.5 md:grid-cols-[240px_1fr]"
          >
            <div class="min-w-0">
              <p class="font-mono text-caption">.{{ style.cls }}</p>
              <p class="text-caption">{{ measured[style.cls] }} / {{ style.role }} / tabular-nums</p>
              <p class="text-caption">{{ style.usage }}</p>
            </div>
            <p :class="style.cls" :data-sample-class="style.cls">{{ style.sample }}</p>
          </div>
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>
