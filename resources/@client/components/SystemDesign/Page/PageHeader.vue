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
        variant === 'index' ? 'flex-col md:flex-row md:items-center' : 'flex-row items-center',
      ]">
      <div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
          <h2 class="text-screen-title" :class="variant === 'gradient' ? '!text-ink-on-solid' : '!text-ink'">
            {{ title }}
          </h2>

          <slot name="title-suffix" />
        </div>

        <p v-if="description" class="mt-1 text-body-lg"
          :class="variant === 'gradient' ? '!text-ink-on-solid/80' : '!text-ink-tertiary'">
          {{ description }}
        </p>
      </div>

      <div v-if="variant === 'index' && $slots.action" class="flex shrink-0 items-center gap-2">
        <slot name="action" />
      </div>

      <div v-if="variant !== 'index' && $slots.action">
        <slot name="action" />
      </div>
    </div>

    <div v-if="$slots.body" class="z-10 relative mt-4">
      <slot name="body" />
    </div>
  </div>
</template>

<script setup lang="ts">
type Variant = "gradient" | "flat" | "plain" | "index";

const { variant = "gradient" } = defineProps<{
  title: string;
  description?: string;
  variant?: Variant;
}>();
</script>
