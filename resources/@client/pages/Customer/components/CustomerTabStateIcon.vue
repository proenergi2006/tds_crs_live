<template>
  <span class="inline-flex shrink-0" role="img" :title="meta.label" :aria-label="meta.label">
    <Lucide :icon="meta.icon" class="shrink-0" :class="[sizeClass, meta.iconClass]" />
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Lucide from '@/components/Base/Lucide'
import type { Icon } from '@/components/Base/Lucide/Lucide.vue'
import type { CustomerTabState } from '@/types'

const props = withDefaults(defineProps<{ state: CustomerTabState; sizeClass?: string }>(), {
  sizeClass: 'h-4 w-4',
})

const STATE_META: Record<CustomerTabState, { icon: Icon; iconClass: string; label: string }> = {
  empty: { icon: 'Circle', iconClass: 'text-slate-300', label: 'Belum diisi' },
  in_progress: { icon: 'Clock', iconClass: 'text-amber-500', label: 'Sedang diisi' },
  complete: { icon: 'CheckCircle', iconClass: 'text-emerald-500', label: 'Lengkap' },
  rejected: { icon: 'XCircle', iconClass: 'text-rose-500', label: 'Ditolak' },
}

const meta = computed(() => STATE_META[props.state] ?? STATE_META.empty)
</script>
