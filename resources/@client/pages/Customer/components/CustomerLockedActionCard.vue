<template>
  <section class="space-y-2 bg-primary/10 p-5 border border-primary/20 rounded-lg" aria-label="Customer terverifikasi">
    <div class="!text-primary text-overline">Customer terverifikasi</div>
    <p class="text-body">Data terkunci. Ajukan perubahan atau verifikasi ulang untuk mengubahnya.</p>
    <div class="flex flex-wrap gap-2 pt-1">
      <Button variant="outline-secondary" disabled aria-describedby="locked-card-note">
        Ajukan perubahan data
      </Button>
      <Button variant="primary" :disabled="!canReverify || submitting" aria-describedby="locked-card-note"
        @click="emit('reverify')">
        Verifikasi ulang
      </Button>
    </div>
    <p id="locked-card-note" class="text-caption !text-slate-500">
      Pengajuan perubahan belum tersedia<template v-if="!canReverify">; verifikasi ulang saat jatuh tempo</template>.
    </p>
  </section>
</template>

<script setup lang="ts">
import Button from '@/components/Base/Button'

defineProps<{
  canReverify: boolean
  submitting?: boolean
}>()

const emit = defineEmits<{
  (e: 'reverify'): void
}>()
</script>
