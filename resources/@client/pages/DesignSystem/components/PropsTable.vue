<script setup lang="ts">
export interface PropRow {
  name: string;
  type: string;
  default?: string;
  description?: string;
}

export interface NamedRow {
  name: string;
  description?: string;
}

withDefaults(defineProps<{ props?: PropRow[]; slots?: NamedRow[]; emits?: NamedRow[] }>(), {
  props: () => [],
  slots: () => [],
  emits: () => [],
});
</script>

<template>
  <div class="space-y-4">
    <div v-if="props.length" class="overflow-x-auto">
      <table class="w-full text-left text-body">
        <thead>
          <tr class="border-b border-line text-overline">
            <th class="px-2 py-1.5">Prop</th>
            <th class="px-2 py-1.5">Tipe</th>
            <th class="px-2 py-1.5">Default</th>
            <th class="px-2 py-1.5">Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in props" :key="row.name" class="border-b border-line">
            <td class="px-2 py-1.5 font-mono">{{ row.name }}</td>
            <td class="px-2 py-1.5 font-mono text-ink-tertiary">{{ row.type }}</td>
            <td class="px-2 py-1.5 font-mono text-ink-tertiary">{{ row.default ?? "-" }}</td>
            <td class="px-2 py-1.5">{{ row.description ?? "-" }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="slots.length" class="overflow-x-auto">
      <table class="w-full text-left text-body">
        <thead>
          <tr class="border-b border-line text-overline">
            <th class="px-2 py-1.5">Slot</th>
            <th class="px-2 py-1.5">Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in slots" :key="row.name" class="border-b border-line">
            <td class="px-2 py-1.5 font-mono">{{ row.name }}</td>
            <td class="px-2 py-1.5">{{ row.description ?? "-" }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="emits.length" class="overflow-x-auto">
      <table class="w-full text-left text-body">
        <thead>
          <tr class="border-b border-line text-overline">
            <th class="px-2 py-1.5">Emit</th>
            <th class="px-2 py-1.5">Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in emits" :key="row.name" class="border-b border-line">
            <td class="px-2 py-1.5 font-mono">{{ row.name }}</td>
            <td class="px-2 py-1.5">{{ row.description ?? "-" }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
