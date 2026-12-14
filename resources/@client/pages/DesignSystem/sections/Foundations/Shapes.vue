<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import Lucide from "@/components/Base/Lucide";
import ShowcaseSection from "../../components/ShowcaseSection.vue";
import { readCssValue } from "../../tokenColors";
import { shapeGroups } from "../../tokens.meta";
import type { ShapeGroupMeta, ShapeTokenMeta } from "../../tokens.meta";

const layoutClass: Record<string, string> = {
  radius: "grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5",
  shadow: "grid grid-cols-2 gap-4 rounded-lg bg-canvas p-4 sm:grid-cols-3 lg:grid-cols-5",
  control: "grid gap-4 sm:grid-cols-3",
  icon: "grid grid-cols-2 gap-4 sm:grid-cols-4",
  row: "grid gap-4 sm:grid-cols-2",
  "z-index": "grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6",
};

const measuredProperty: Record<string, "height" | "width"> = { control: "height", row: "height", icon: "width" };

const root = ref<HTMLElement | null>(null);
const cssValues = ref<Record<string, string>>({});
const measuredSizes = ref<Record<string, string>>({});
let modeObserver: MutationObserver | null = null;

function stackIndex(group: ShapeGroupMeta, token: ShapeTokenMeta): number {
  return group.tokens.indexOf(token);
}

function stackStyle(index: number) {
  return { left: `${index * 4}rem`, top: `${index}rem` };
}

function measure() {
  const values: Record<string, string> = {};
  const sizes: Record<string, string> = {};

  for (const group of shapeGroups) {
    const property = measuredProperty[group.id];

    for (const token of group.tokens) {
      values[token.cssVar] = readCssValue(token.cssVar);

      const sample = root.value?.querySelector<HTMLElement>(`[data-shape="${token.name}"]`);
      const target = sample?.firstElementChild ?? sample;
      if (property && target) sizes[token.name] = getComputedStyle(target)[property];
    }
  }

  cssValues.value = values;
  measuredSizes.value = sizes;
}

onMounted(async () => {
  await nextTick();
  measure();

  modeObserver = new MutationObserver(measure);
  modeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ["class"] });
});

onBeforeUnmount(() => modeObserver?.disconnect());
</script>

<template>
  <ShowcaseSection id="shapes" title="Bentuk" source="assets/css/tokens.css">
    <div ref="root" class="space-y-6">
      <section v-for="group in shapeGroups" :key="group.id">
        <h3 class="text-card-title">{{ group.title }}</h3>
        <p class="mb-2 text-caption">{{ group.description }}</p>

        <div v-if="group.id === 'z-index'" class="mb-4 overflow-x-auto rounded-lg bg-canvas p-4">
          <div class="relative isolate h-44 min-w-[30rem]">
            <div
              v-for="token in [...group.tokens].reverse()"
              :key="token.name"
              :class="[
                'absolute h-20 w-32 rounded-md border border-line-strong bg-surface p-2 text-caption shadow-sm',
                token.name,
              ]"
              :style="stackStyle(stackIndex(group, token))"
            >
              {{ token.name }}
            </div>
          </div>
        </div>

        <div :class="layoutClass[group.id]">
          <div v-for="token in group.tokens" :key="token.name" class="min-w-0 space-y-2">
            <div
              v-if="group.id === 'radius'"
              :data-shape="token.name"
              :class="['h-14 border border-line-strong bg-muted', token.name]"
            />
            <div
              v-else-if="group.id === 'shadow'"
              :data-shape="token.name"
              :class="['h-16 rounded-lg bg-raised', token.name]"
            />
            <div
              v-else-if="group.id === 'control'"
              :data-shape="token.name"
              :class="['flex items-center rounded-md border border-line-input bg-surface px-3 text-body', token.name]"
            >
              Kontrol
            </div>
            <span v-else-if="group.id === 'icon'" :data-shape="token.name" class="inline-flex">
              <Lucide icon="Truck" :class="['text-ink-secondary', token.name]" />
            </span>
            <div
              v-else-if="group.id === 'row'"
              :data-shape="token.name"
              :class="['flex items-center border border-line bg-surface px-3 text-body', token.name]"
            >
              Baris tabel
            </div>

            <div class="min-w-0">
              <p class="font-mono text-body-strong">{{ token.name }}</p>
              <p class="break-words font-mono text-caption">
                {{ token.cssVar }}: {{ cssValues[token.cssVar] }}
                <template v-if="measuredSizes[token.name]">({{ measuredSizes[token.name] }})</template>
              </p>
              <p class="text-caption">{{ token.usage }}</p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </ShowcaseSection>
</template>
