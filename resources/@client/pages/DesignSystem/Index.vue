<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import SearchBox from "@/components/SystemDesign/Form/SearchBox.vue";
import { useDarkModeStore } from "@/stores/dark-mode";
import { catalogSections, filterSections, sectionsByGroup } from "./catalog";

const darkModeStore = useDarkModeStore();
const searchQuery = ref("");
const activeId = ref("");
let observer: IntersectionObserver | null = null;

const hasSections = catalogSections.length > 0;
const visibleSections = computed(() => filterSections(searchQuery.value));
const visibleGroups = computed(() => sectionsByGroup(visibleSections.value));

function toggleDarkMode() {
  darkModeStore.setDarkMode(!darkModeStore.darkModeValue);
}

function goToSection(id: string) {
  document.getElementById(id)?.scrollIntoView({ behavior: "smooth", block: "start" });
}

function onSelectChange(event: Event) {
  goToSection((event.target as HTMLSelectElement).value);
}

function observeSections() {
  observer?.disconnect();

  observer = new IntersectionObserver(
    (entries) => {
      const visibleEntry = entries.find((entry) => entry.isIntersecting);
      if (visibleEntry) activeId.value = visibleEntry.target.id;
    },
    { rootMargin: "-80px 0px -70% 0px" },
  );

  visibleSections.value.forEach((section) => {
    const element = document.getElementById(section.id);
    if (element) observer?.observe(element);
  });
}

onMounted(() => {
  observeSections();
  activeId.value = catalogSections[0]?.id ?? "";
});

onBeforeUnmount(() => observer?.disconnect());

watch(searchQuery, async () => {
  await nextTick();
  observeSections();
});
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-600 dark:bg-darkmode-800 dark:text-slate-300">
    <header
      class="sticky top-0 z-20 flex flex-wrap items-center gap-3 border-b border-slate-200 bg-white px-5 py-2.5 dark:border-darkmode-400 dark:bg-darkmode-600"
    >
      <h1 class="text-section-title text-primary dark:text-slate-200">Design System</h1>
      <span class="rounded-full bg-warning/20 px-2 py-0.5 text-overline text-warning">DEV ONLY</span>

      <div class="ml-auto flex items-center gap-2">
        <SearchBox v-model="searchQuery" placeholder="Cari komponen atau token…" class="w-72 max-w-full" />
        <Button variant="outline-secondary" type="button" @click="toggleDarkMode">
          <Lucide :icon="darkModeStore.darkModeValue ? 'Sun' : 'Moon'" class="mr-2 h-4 w-4" />
          Mode gelap
        </Button>
      </div>
    </header>

    <div class="border-b border-slate-200 bg-white px-5 py-2 dark:border-darkmode-400 dark:bg-darkmode-600 lg:hidden">
      <select
        class="w-full rounded-md border border-slate-200 bg-transparent px-3 py-2 text-body dark:border-darkmode-400"
        :value="activeId"
        @change="onSelectChange"
      >
        <optgroup v-for="entry in visibleGroups" :key="entry.group" :label="entry.group">
          <option v-for="section in entry.sections" :key="section.id" :value="section.id">
            {{ section.label }}
          </option>
        </optgroup>
      </select>
    </div>

    <div class="mx-auto grid max-w-[1280px] gap-6 p-5 lg:grid-cols-[240px_1fr]">
      <aside
        class="sticky top-16 hidden max-h-[calc(100vh-5.5rem)] self-start overflow-auto rounded-lg border border-slate-200 bg-white p-3 dark:border-darkmode-400 dark:bg-darkmode-600 lg:block"
      >
        <p v-if="!visibleGroups.length" class="px-2 text-caption text-slate-500">Tidak ada item.</p>

        <div v-for="entry in visibleGroups" :key="entry.group" class="mb-3 last:mb-0">
          <h4 class="mb-1 px-2 text-overline text-slate-500">{{ entry.group }}</h4>
          <a
            v-for="section in entry.sections"
            :key="section.id"
            :href="`#${section.id}`"
            :class="[
              'flex items-center justify-between rounded-md px-2 py-1 text-body',
              activeId === section.id ? 'bg-primary text-white' : 'hover:bg-slate-100 dark:hover:bg-darkmode-500',
            ]"
            @click.prevent="goToSection(section.id)"
          >
            <span>{{ section.label }}</span>
            <small v-if="section.usage !== undefined" class="text-caption opacity-60">{{ section.usage }}</small>
          </a>
        </div>
      </aside>

      <main class="min-w-0">
        <div
          v-if="!hasSections"
          class="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-body text-slate-500 dark:border-darkmode-400 dark:bg-darkmode-600"
        >
          Belum ada section yang terdaftar di katalog.
        </div>

        <component :is="section.component" v-for="section in visibleSections" :key="section.id" />
      </main>
    </div>
  </div>
</template>
