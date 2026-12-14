<template>
  <li role="presentation" class="side-nav__heading">
    <span class="side-nav__label">{{ section.title }}</span>
  </li>
  <SideNavItem
    v-for="item in section.items"
    :key="navItemKey(section.key, item)"
    :item="item"
    :section-key="section.key"
    :is-open="isItemOpen(navItemKey(section.key, item))"
    @toggle-item="emitToggleItem"
  />
</template>

<script setup lang="ts">
import type { VisibleNavSection } from "@/stores/menu";
import SideNavItem from "./SideNavItem.vue";
import { navItemKey } from "./side-menu";

const props = defineProps<{
  section: VisibleNavSection;
  openItems: Set<string>;
}>();

const emit = defineEmits<{
  (e: "toggle-item", itemKey: string): void;
}>();

const isItemOpen = (itemKey: string) => props.openItems.has(itemKey);

const emitToggleItem = (itemKey: string) => {
  emit("toggle-item", itemKey);
};
</script>
