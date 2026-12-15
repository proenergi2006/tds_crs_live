<template>
  <CardSection title="Riwayat Verifikasi">
    <template #meta>
      <span class="text-caption">Terbaru di atas</span>
    </template>

    <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[100px] text-ink-secondary">
      <Lucide icon="Loader2" class="w-5 h-5 animate-spin" />
      <span class="text-body">Memuat riwayat verifikasi...</span>
    </div>

    <div v-else-if="error" class="bg-danger-subtle px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text">
      {{ error }}
    </div>

    <div v-else-if="history.length === 0"
      class="flex flex-col items-center gap-2 bg-subtle px-6 py-10 border border-line-strong border-dashed rounded-lg text-center">
      <Lucide icon="Inbox" class="w-6 h-6 text-ink-tertiary" />
      <div class="text-body">Belum ada riwayat verifikasi.</div>
    </div>

    <SimpleTable v-else :hover="false">
      <template #head>
        <tr class="text-left">
          <th>Status</th>
          <th>Diajukan</th>
          <th>Diputuskan</th>
          <th>Limit</th>
          <th>TOP</th>
          <th class="w-28 text-center">Aksi</th>
        </tr>
      </template>

      <tr v-for="row in history" :key="row.id_verification" class="align-top" :class="isCurrent(row) ? 'bg-subtle' : ''">
        <td>
          <VerificationCycleBadges :status="row.status" :status-label="row.status_label" :is-scheduled="row.is_scheduled" />
          <div v-if="row.reject_note" class="mt-1 text-caption !text-danger-text">{{ row.reject_note }}</div>
        </td>
        <td>
          <div class="text-body">{{ formatDateTime(row.submitted_at) ?? '-' }}</div>
          <div class="text-caption text-ink-secondary">{{ row.submitted_by?.name ?? '-' }}</div>
        </td>
        <td>
          <template v-if="row.reviewed_at">
            <div class="text-body">{{ formatDateTime(row.reviewed_at) }}</div>
            <div class="text-caption text-ink-secondary">{{ row.reviewed_by?.name ?? '-' }}</div>
          </template>
          <span v-else class="text-body">-</span>
        </td>
        <td>
          <div class="num-sm">{{ formatCurrency(row.requested_limit_snapshot) }}</div>
          <div v-if="row.approved_limit !== null" class="text-caption text-ink-secondary">
            Disetujui: {{ formatCurrency(row.approved_limit) }}
          </div>
        </td>
        <td>
          <div class="num-sm">{{ formatTop(row.requested_top_snapshot) }}</div>
          <div v-if="row.approved_top !== null" class="text-caption text-ink-secondary">
            Disetujui: {{ formatTop(row.approved_top) }}
          </div>
        </td>
        <td class="text-center">
          <span v-if="isCurrent(row)" class="text-caption text-ink-secondary">Dilihat</span>
          <RowActions v-else
            :primary="{ label: 'Lihat', icon: 'Eye', to: { name: 'verification.customers.show', params: { id: row.id_verification } } }" />
        </td>
      </tr>
    </SimpleTable>
  </CardSection>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import axios from 'axios'

import Lucide from '@/components/Base/Lucide'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import SimpleTable from '@/components/SystemDesign/Data/SimpleTable.vue'
import RowActions from '@/components/SystemDesign/Data/RowActions.vue'
import { formatCurrency, formatDateTime } from '@/utils/format'
import type { CustomerVerificationHistoryResponse, CustomerVerificationHistoryRow } from '@/types'

import VerificationCycleBadges from './VerificationCycleBadges.vue'

const props = defineProps<{
  idVerification: number
}>()

const history = ref<CustomerVerificationHistoryRow[]>([])
const loading = ref<boolean>(true)
const error = ref<string | null>(null)

function isCurrent(row: CustomerVerificationHistoryRow): boolean {
  return row.id_verification === props.idVerification
}

function formatTop(value: number | null): string {
  return value === null ? '-' : `${value} hari`
}

async function fetchHistory(): Promise<void> {
  const requestedId = props.idVerification
  loading.value = true
  error.value = null
  try {
    const { data } = await axios.get<CustomerVerificationHistoryResponse>(`/api/customer-verifications/${requestedId}/history`)
    if (requestedId !== props.idVerification) return
    history.value = data.data
  } catch (e: any) {
    if (requestedId !== props.idVerification) return
    error.value = e.response?.data?.message ?? 'Gagal memuat riwayat verifikasi.'
  } finally {
    if (requestedId === props.idVerification) loading.value = false
  }
}

watch(() => props.idVerification, fetchHistory, { immediate: true })
</script>
