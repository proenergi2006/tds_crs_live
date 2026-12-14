<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import ColorSwatch from "../../components/ColorSwatch.vue";
import ContrastList from "../../components/ContrastList.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";
import { buildTokenViews, collectScopeNames, readColorScope, summarizePairs } from "../../tokenColors";
import type { TokenScope } from "../../tokenColors";
import { CONTRAST_MIN, colorGroups } from "../../tokens.meta";
import type { ColorMode } from "../../tokens.meta";

const scopes = ref<Record<ColorMode, TokenScope> | null>(null);

const groupViews = computed(() => {
  const current = scopes.value;
  if (!current) return [];

  return colorGroups.map((group) => ({ group, views: buildTokenViews(group.tokens, current) }));
});

const summary = computed(() =>
  summarizePairs(groupViews.value.filter(({ group }) => group.modeDependent).flatMap(({ views }) => views)),
);

const modeColumns: { mode: ColorMode; label: string }[] = [
  { mode: "terang", label: "Terang" },
  { mode: "gelap", label: "Gelap" },
];

onMounted(() => {
  const names = collectScopeNames(colorGroups);
  scopes.value = { terang: readColorScope("terang", names), gelap: readColorScope("gelap", names) };
});
</script>

<template>
  <ShowcaseSection id="colors" title="Warna" source="assets/css/tokens.css">
    <div class="space-y-6">
      <div class="space-y-2">
        <p class="text-body">
          Nilai dibaca dari CSS yang sedang dimuat, terang dan gelap berdampingan tanpa mengganti mode halaman. Rasio
          kontras dihitung di browser dengan rumus WCAG dari nilai yang terbaca.
        </p>
        <p class="text-caption">
          Ambang: teks {{ CONTRAST_MIN.text }}:1, kontrol dan fokus {{ CONTRAST_MIN.ui }}:1. Pembanding:
          scripts/check-token-contrast.cjs.
        </p>
        <div v-if="scopes" class="flex flex-wrap gap-x-6 gap-y-1">
          <p v-for="column in modeColumns" :key="column.mode" class="text-caption">
            Mode {{ column.label.toLowerCase() }}: {{ summary[column.mode].total }} pasangan,
            {{ summary[column.mode].ok }} lolos, {{ summary[column.mode].exception }} pengecualian,
            <span :class="summary[column.mode].fail ? 'text-danger-text' : ''">
              {{ summary[column.mode].fail }} gagal
            </span>
          </p>
        </div>
      </div>

      <section v-for="{ group, views } in groupViews" :key="group.id">
        <h3 class="text-card-title">{{ group.title }}</h3>
        <p class="mb-2 text-caption">{{ group.description }}</p>

        <div v-if="!group.modeDependent" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          <div v-for="view in views" :key="view.token.name" class="min-w-0">
            <ColorSwatch :rgb="view.terang.rgb" :hex="view.terang.hex" />
            <p class="font-mono text-body-strong">{{ view.token.name }}</p>
            <p class="truncate font-mono text-caption">{{ view.token.cssVar }}</p>
            <p class="text-caption">{{ view.token.usage }}</p>
          </div>
        </div>

        <div v-else class="overflow-hidden rounded-lg border border-line">
          <div
            class="hidden border-b border-line-strong bg-subtle px-3 py-2 md:grid md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1fr)] md:gap-4"
          >
            <p class="text-overline">Token</p>
            <p v-for="column in modeColumns" :key="column.mode" class="text-overline">{{ column.label }}</p>
          </div>

          <div
            v-for="view in views"
            :key="view.token.name"
            class="grid gap-3 border-b border-line px-3 py-3 last:border-b-0 md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1fr)] md:gap-4"
          >
            <div class="min-w-0">
              <p class="font-mono text-body-strong">{{ view.token.name }}</p>
              <p class="truncate font-mono text-caption">{{ view.token.cssVar }}</p>
              <p class="mt-1 text-caption">{{ view.token.usage }}</p>
            </div>

            <div v-for="column in modeColumns" :key="column.mode" class="min-w-0">
              <p class="mb-1 text-overline md:hidden">{{ column.label }}</p>
              <ColorSwatch :rgb="view[column.mode].rgb" :hex="view[column.mode].hex" :alpha="view[column.mode].alpha" />
              <ContrastList :results="view[column.mode].pairs" />
            </div>
          </div>
        </div>
      </section>
    </div>
  </ShowcaseSection>
</template>
