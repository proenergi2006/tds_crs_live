<template>
  <div>
    <FormLabel>{{ label }}</FormLabel>
    <FormInput :model-value="displayValue" type="text" readonly class="num-md font-mono cursor-default" />
    <small v-if="hint" class="block mt-1 text-ink-tertiary text-caption">{{ hint }}</small>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import { FormInput, FormLabel } from '@/components/Base/Form'

const props = withDefaults(
  defineProps<{
    value?: string | null;
    pattern?: string | null;
    loading?: boolean;
    hint?: string;
    label?: string;
  }>(),
  {
    value: null,
    pattern: null,
    loading: false,
    hint: '',
    label: 'Nomor Dokumen',
  },
)

const displayValue = computed<string>(() => {
  if (props.value) return props.value
  if (props.loading) return 'Memuat…'
  return props.pattern || '—'
})
</script>
