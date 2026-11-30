<template>
  <div class="min-w-0" :class="full ? 'col-span-full' : ''">
    <label class="mb-1 flex flex-wrap items-center gap-1.5 text-form-label" :for="forId">
      {{ label }}
      <span v-if="optional" class="text-caption normal-case tracking-normal">opsional</span>
    </label>
    <slot />
    <small v-for="message in messages" :key="message" class="block input-error-text">{{ message }}</small>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  label: string
  optional?: boolean
  full?: boolean
  forId?: string
  errors?: (string | undefined)[]
}>()

const messages = computed(() => (props.errors ?? []).filter((message): message is string => !!message))
</script>
