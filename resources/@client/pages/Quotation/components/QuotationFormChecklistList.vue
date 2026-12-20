<template>
  <ul class="flex flex-col gap-1.5">
    <li v-for="item in items" :key="item.key" class="flex items-start gap-2">
      <Lucide v-if="!item.optional" :icon="item.complete ? 'CheckCircle2' : 'AlertCircle'" class="mt-0.5 w-4 h-4 shrink-0"
        :class="item.complete ? 'text-success-text' : 'text-warning-text'" />
      <a :href="`#${item.anchor}`" class="block py-1 max-md:py-2.5 min-w-0" @click.prevent="emit('select', item.anchor)">
        <span class="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
          <span class="text-body-strong hover:underline">{{ item.label }}</span>
          <Badge v-if="item.optional" size="sm">Opsional</Badge>
        </span>
        <span v-if="item.detail && !item.optional" class="block text-caption" :class="item.complete ? '' : '!text-warning-text'">{{
          item.detail }}</span>
      </a>
    </li>
  </ul>
</template>

<script setup lang="ts">
import Lucide from '@/components/Base/Lucide'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { QuotationFormChecklistItem } from '@/types'

defineProps<{
  items: QuotationFormChecklistItem[]
}>()

const emit = defineEmits<{
  (e: 'select', anchor: string): void
}>()
</script>
