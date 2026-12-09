<template>
  <CardSection title="Catatan dan syarat">
    <div v-if="catatan || syaratKetentuan" class="flex flex-col gap-4">
      <div v-if="catatan">
        <div class="text-form-label">Catatan</div>
        <p class="mt-0.5 text-body whitespace-pre-line">{{ catatan }}</p>
      </div>
      <div v-if="syaratKetentuan">
        <div class="text-form-label">Syarat & Ketentuan</div>
        <p class="mt-0.5 text-body whitespace-pre-line">{{ syaratKetentuan }}</p>
      </div>
    </div>

    <p
      v-if="unfilled.length"
      class="text-caption"
      :class="catatan || syaratKetentuan ? 'mt-4 pt-2 border-slate-200 border-t border-dashed' : ''"
    >
      Tidak diisi: {{ unfilled.join(', ') }}.
    </p>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import CardSection from '@/components/SystemDesign/Page/CardSection.vue'

const props = defineProps<{
  catatan: string | null
  syaratKetentuan: string | null
}>()

const unfilled = computed<string[]>(() => [
  ...(props.catatan ? [] : ['catatan']),
  ...(props.syaratKetentuan ? [] : ['syarat dan ketentuan']),
])
</script>
