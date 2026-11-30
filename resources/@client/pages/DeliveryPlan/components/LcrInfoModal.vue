<template>
  <Dialog :open="open" size="xl" @close="emit('close')">
    <Dialog.Panel>
      <div class="flex justify-between items-start gap-3 px-6 py-4 border-slate-200 border-b">
        <div class="min-w-0">
          <h3 class="text-section-title truncate">{{ detail?.site_name || 'Info LCR' }}</h3>
          <p v-if="subtitle" class="text-caption text-slate-500 truncate">{{ subtitle }}</p>
          <div v-if="modeLabel" class="mt-1.5 flex flex-wrap gap-1.5">
            <Badge variant="soft-dark">{{ modeLabel }}</Badge>
          </div>
        </div>
        <button type="button" class="text-slate-400 hover:text-slate-600" title="Tutup" @click="emit('close')">
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </div>

      <div class="p-6 max-h-[70vh] overflow-y-auto">
        <div v-if="loading" class="space-y-4 animate-pulse" aria-busy="true">
          <div class="bg-slate-100 rounded-xl h-10"></div>
          <div class="bg-slate-100 rounded-xl h-72"></div>
        </div>

        <div v-else-if="loadError" class="space-y-3">
          <Alert variant="soft-danger" class="flex items-start gap-2">
            <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
            <span>{{ loadError }}</span>
          </Alert>

          <Button v-if="!forbidden" type="button" variant="outline-secondary" class="inline-flex items-center gap-2"
            @click="load">
            <Lucide icon="RefreshCw" class="w-4 h-4" />
            Coba lagi
          </Button>
        </div>

        <LcrDetailView v-else-if="detail" :detail="detail" />
      </div>

      <div class="flex justify-end px-6 py-4 border-slate-200 border-t">
        <Button type="button" variant="outline-secondary" @click="emit('close')">Tutup</Button>
      </div>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import { Dialog } from '@/components/Base/Headless'
import Lucide from '@/components/Base/Lucide'
import Badge from '@/components/SystemDesign/Data/Badge.vue'

import { formatDate } from '@/utils/format'

import LcrDetailView from '@/pages/Customer/components/LcrDetailView.vue'

const props = defineProps<{ open: boolean; lcrId: number | null; customerId?: number }>()

const emit = defineEmits<{ (e: 'close'): void }>()

const detail = ref<any>(null)
const loading = ref(false)
const loadError = ref('')
const forbidden = ref(false)

let requestToken = 0

const subtitle = computed<string>(() => {
  const survey = [
    detail.value?.survey_date ? `disurvei ${formatDate(detail.value.survey_date)}` : '',
    detail.value?.surveyor_names ? `oleh ${detail.value.surveyor_names}` : '',
  ]
    .filter(Boolean)
    .join(' ')

  return [detail.value?.customer?.nama_perusahaan, survey].filter(Boolean).join(' · ')
})

const modeLabel = computed<string>(() => {
  if (detail.value?.supports_vessel_delivery === true) return 'Lewat kapal'
  if (detail.value?.supports_vessel_delivery === false) return 'Hanya truk'
  return ''
})

const detailUrl = computed<string>(() =>
  props.customerId !== undefined
    ? `/api/customers/${props.customerId}/lcr-sites/${props.lcrId}`
    : `/api/review/lcr-sites/${props.lcrId}`,
)

watch(
  () => props.open,
  isOpen => {
    if (isOpen) void load()
    else requestToken += 1
  },
)

async function load(): Promise<void> {
  if (props.lcrId === null) return

  const token = ++requestToken
  loading.value = true
  loadError.value = ''
  forbidden.value = false
  detail.value = null

  try {
    const { data } = await axios.get(detailUrl.value)
    if (token !== requestToken) return
    detail.value = data
  } catch (e: any) {
    if (token !== requestToken) return
    forbidden.value = e.response?.status === 403
    loadError.value = forbidden.value ? 'Anda tidak memiliki akses ke detail LCR.' : 'Gagal memuat detail LCR.'
  } finally {
    if (token === requestToken) loading.value = false
  }
}
</script>
