<template>
  <article class="flex min-w-0 flex-col gap-3 rounded-lg border border-line bg-surface p-4 shadow-xs">
    <header v-if="title || $slots.title || $slots.status" class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <h3 v-if="title || $slots.title" class="line-clamp-2 break-words text-body-strong">
          <slot name="title">{{ title }}</slot>
        </h3>
        <p v-if="subtitle || $slots.subtitle" class="mt-0.5 line-clamp-2 break-words text-caption">
          <slot name="subtitle">{{ subtitle }}</slot>
        </p>
      </div>

      <div v-if="$slots.status" class="shrink-0">
        <slot name="status" />
      </div>
    </header>

    <dl v-if="fields?.length" class="grid grid-cols-2 gap-x-4 gap-y-2">
      <div v-for="field in fields" :key="field.label" class="min-w-0" :class="field.wide ? 'col-span-2' : ''">
        <dt class="text-caption">{{ field.label }}</dt>
        <dd class="break-words text-body">{{ field.value }}</dd>
      </div>
    </dl>

    <slot />

    <footer v-if="$slots.actions" class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-3">
      <slot name="actions" />
    </footer>
  </article>
</template>

<script setup lang="ts">
export interface DataCardField {
  label: string;
  value: string | number;
  wide?: boolean;
}

defineProps<{
  title?: string;
  subtitle?: string;
  fields?: DataCardField[];
}>();
</script>
