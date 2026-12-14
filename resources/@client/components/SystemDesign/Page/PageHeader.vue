<template>
  <div class="relative rounded-lg overflow-hidden"
    :class="[
      variant === 'plain' || variant === 'index' ? 'p-0' : 'px-6 py-6',
      variant === 'gradient' ? 'bg-gradient-to-r from-primary/85 via-primary to-primary-hover text-ink-on-solid shadow-lg' : variant === 'flat' ? 'box' : '',
    ]">
    <template v-if="variant === 'gradient'">
      <div class="-top-8 -right-8 absolute bg-ink-on-solid/10 blur-2xl rounded-full w-32 h-32"></div>
      <div class="-bottom-8 left-10 absolute bg-ink-on-solid/10 blur-2xl rounded-full w-24 h-24"></div>
    </template>

    <div class="z-10 relative flex justify-between gap-4"
      :class="[
        variant === 'plain' || variant === 'index' ? 'p-0' : 'p-2',
        variant === 'index' ? 'flex-col md:flex-row md:items-center' : 'max-md:flex-col md:flex-row md:items-center',
      ]">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
          <h2 class="text-screen-title max-md:line-clamp-2 max-md:min-w-0 max-md:break-words"
            :class="variant === 'gradient' ? '!text-ink-on-solid' : '!text-ink'">
            {{ title }}
          </h2>

          <slot name="title-suffix" />
        </div>

        <p v-if="description" class="mt-1 text-body-lg max-md:line-clamp-2"
          :class="variant === 'gradient' ? '!text-ink-on-solid/80' : '!text-ink-tertiary'">
          {{ description }}
        </p>
      </div>

      <div v-if="$slots.action || visibleSecondaryActions.length > 0" class="max-md:flex max-md:w-full max-md:items-center max-md:gap-2 max-md:[&>*]:flex-1"
        :class="variant === 'index' ? 'md:flex md:shrink-0 md:items-center md:gap-2' : 'md:block'">
        <slot name="action" />

        <div v-if="visibleSecondaryActions.length > 0" class="!flex-none">
          <ActionMenu :actions="visibleSecondaryActions" title="Aksi lainnya" />
        </div>
      </div>
    </div>

    <div v-if="$slots.body" class="z-10 relative mt-4">
      <slot name="body" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";

type Variant = "gradient" | "flat" | "plain" | "index";

const { variant = "gradient", secondaryActions = [] } = defineProps<{
  title: string;
  description?: string;
  variant?: Variant;
  secondaryActions?: RowAction[];
}>();

const visibleSecondaryActions = computed(() => secondaryActions.filter((action) => action.visible !== false));
</script>
