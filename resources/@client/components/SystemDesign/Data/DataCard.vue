<template>
  <article
    class="flex min-w-0 flex-col gap-3 rounded-lg border border-line bg-surface p-4 shadow-xs"
    :class="
      isLinked &&
      'relative transition-transform duration-150 active:scale-[.98] motion-reduce:transition-none motion-reduce:active:scale-100'
    "
  >
    <header v-if="title || $slots.title || $slots.status" class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <h3 v-if="title || $slots.title" class="line-clamp-2 break-words text-body-strong">
          <RouterLink
            v-if="isLinked && to"
            :to="to"
            class="rounded-lg after:absolute after:inset-0 after:rounded-lg after:content-[''] focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-focus/20"
          >
            <slot name="title">{{ title }}</slot>
          </RouterLink>
          <slot v-else name="title">{{ title }}</slot>
        </h3>
        <p v-if="subtitle || $slots.subtitle" class="mt-0.5 line-clamp-2 break-words text-caption">
          <slot name="subtitle">{{ subtitle }}</slot>
        </p>
      </div>

      <div v-if="$slots.status" class="shrink-0" :class="isLinked && 'relative z-10'">
        <slot name="status" />
      </div>
    </header>

    <dl v-if="fields?.length" class="grid grid-cols-2 gap-x-4 gap-y-2">
      <div v-for="field in fields" :key="field.label" class="min-w-0" :class="field.wide ? 'col-span-2' : ''">
        <dt class="text-caption">{{ field.label }}</dt>
        <dd class="break-words text-body">{{ field.value }}</dd>
      </div>
    </dl>

    <div v-if="isLinked" class="relative z-10"><slot /></div>
    <slot v-else />

    <footer
      v-if="$slots.actions"
      class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-3"
      :class="isLinked && 'relative z-10'"
    >
      <slot name="actions" />
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed, useSlots } from "vue";
import type { RouteLocationRaw } from "vue-router";

export interface DataCardField {
  label: string;
  value: string | number;
  wide?: boolean;
}

const props = defineProps<{ title?: string; subtitle?: string; fields?: DataCardField[]; to?: RouteLocationRaw }>();

const slots = useSlots();
const isLinked = computed(() => !!props.to && !!(props.title || slots.title));
</script>
