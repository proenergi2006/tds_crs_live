<template>
  <div>
    <dl class="gap-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3">
      <div v-for="field in fields" :key="field.label" class="min-w-0" :class="field.wide ? 'col-span-full' : ''">
        <dt class="text-form-label">{{ field.label }}</dt>
        <dd
          class="mt-0.5 break-words whitespace-pre-line text-body-strong"
          :class="field.missing ? '!text-amber-700' : ''"
        >
          {{ field.value }}
        </dd>
      </div>
    </dl>

    <p v-if="unfilled.length" class="mt-4 pt-2 border-slate-200 border-t border-dashed text-caption">
      Tidak diisi: {{ unfilled.join(", ") }}.
    </p>
  </div>
</template>

<script setup lang="ts">
export interface FieldGridItem {
  label: string;
  value: string;
  missing?: boolean;
  wide?: boolean;
}

withDefaults(defineProps<{ fields: FieldGridItem[]; unfilled?: string[] }>(), { unfilled: () => [] });
</script>
