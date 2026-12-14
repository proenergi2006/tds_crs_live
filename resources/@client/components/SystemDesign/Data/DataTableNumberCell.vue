<template>
  <Table.Td class="text-center num-sm whitespace-nowrap">{{ start + index + 1 }}.</Table.Td>
</template>

<script setup lang="ts">
import { computed, inject } from 'vue';

import Table from '@/components/Base/Table';
import { DATA_TABLE_NUMBER_START } from './dataTableNumber';

const props = defineProps<{
  index: number;
}>();

const startOffset = inject(DATA_TABLE_NUMBER_START, null);
const start = computed(() => startOffset?.value ?? 0);
</script>
