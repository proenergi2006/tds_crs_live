<template>
  <CardSection v-if="catatan || syaratKetentuan" title="Catatan & Syarat">
    <div class="flex flex-col gap-4">
      <div v-if="catatan">
        <div class="text-form-label">Catatan</div>
        <p class="mt-0.5 text-body whitespace-pre-line">{{ catatan }}</p>
      </div>
      <div v-if="syaratKetentuan">
        <div class="text-form-label">Syarat & Ketentuan</div>
        <p class="mt-0.5 text-body whitespace-pre-line">{{ syaratKetentuan }}</p>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'

defineProps<{
  catatan: string | null
  syaratKetentuan: string | null
}>()
</script>
