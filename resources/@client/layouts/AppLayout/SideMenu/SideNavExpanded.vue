<script setup lang="ts">
import { ref } from "vue";
import { useRoute } from "vue-router";
import type { VisibleNavSection } from "@/stores/menu";
import SideNavSection from "./SideNavSection.vue";
import { useSlidingMenuIndicator } from "./side-menu";

const props = defineProps<{ sections: VisibleNavSection[]; openItems: Set<string>; settled?: boolean }>();

const emit = defineEmits<{ (e: "toggle-item", itemKey: string): void }>();

const route = useRoute();
const treeRef = ref<HTMLElement | null>(null);
const { indicator } = useSlidingMenuIndicator(treeRef, [() => route.name, () => props.sections]);
</script>

<template>
  <div ref="treeRef" class="side-nav__tree" :class="settled && indicator.visible && 'side-nav__tree--sliding'">
    <span
      v-if="settled && indicator.visible"
      aria-hidden="true"
      class="side-nav__active-pill"
      :class="indicator.animating && 'side-nav__active-pill--animate'"
      :style="{ height: `${indicator.height}px`, transform: `translateY(${indicator.top}px)` }"
    ></span>
    <ul>
      <SideNavSection
        v-for="section in sections"
        :key="section.key"
        :section="section"
        :open-items="openItems"
        @toggle-item="emit('toggle-item', $event)"
      />
    </ul>
  </div>
</template>
