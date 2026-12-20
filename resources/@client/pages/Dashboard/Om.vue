<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import axios from 'axios'
import { type ChartData, type ChartOptions } from 'chart.js/auto'

import Lucide from '@/components/Base/Lucide'
import Chart from '@/components/Base/Chart'
import DashboardSummaryCard from '@/pages/Dashboard/components/DashboardSummaryCard.vue'
import { useAuthStore } from '@/stores/auth'
import { getColor, getDonutColors } from '@/utils/colors'
import type { QuotationBrand } from '@/types'

interface QuotationQueueItem {
  quotation_id: number
  brand: QuotationBrand
  nomor_penawaran: string
}

interface QuotationFunnel {
  draft: number
  waiting_bm: number
  waiting_om: number
  waiting_ceo: number
  approved: number
  rejected_bm: number
  rejected_om: number
}

interface OmSummary {
  penawaran_approval_queue: { total: number; items: QuotationQueueItem[] }
  penawaran_funnel: QuotationFunnel
}

const auth = useAuthStore()

const summary = ref<OmSummary | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)

const userName = computed(() => auth.user?.name ?? 'OM')

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 11) return 'Selamat Pagi'
  if (hour < 15) return 'Selamat Siang'
  if (hour < 18) return 'Selamat Sore'
  return 'Selamat Malam'
})

const kpiApprovalQueueTotal = computed(() => summary.value?.penawaran_approval_queue.total ?? 0)
const kpiApprovedTotal = computed(() => summary.value?.penawaran_funnel.approved ?? 0)

const funnelLabels: Record<keyof QuotationFunnel, string> = {
  draft: 'Draft',
  waiting_bm: 'Menunggu BM',
  waiting_om: 'Menunggu OM',
  waiting_ceo: 'Menunggu CEO',
  approved: 'Disetujui',
  rejected_bm: 'Ditolak BM',
  rejected_om: 'Ditolak OM',
}
const funnelOrder: Array<keyof QuotationFunnel> = [
  'draft',
  'waiting_bm',
  'waiting_om',
  'waiting_ceo',
  'approved',
  'rejected_bm',
  'rejected_om',
]

const funnelChartData = computed<ChartData<'doughnut'>>(() => {
  const values = funnelOrder.map(key => summary.value?.penawaran_funnel[key] ?? 0)
  return {
    labels: funnelOrder.map(key => funnelLabels[key]),
    datasets: [
      {
        data: values,
        backgroundColor: getDonutColors(values),
        borderWidth: 2,
        borderColor: getColor('surface'),
      },
    ],
  }
})
const funnelChartOptions = computed<ChartOptions<'doughnut'>>(() => ({
  maintainAspectRatio: false,
  cutout: '65%',
  plugins: {
    legend: {
      position: 'right',
      align: 'center',
      labels: {
        color: getColor('ink.secondary'),
        boxWidth: 10,
        padding: 12,
        generateLabels(chart) {
          const dataset = chart.data.datasets[0]
          const values = (dataset.data as number[]) ?? []
          const total = values.reduce((sum, value) => sum + (value ?? 0), 0)
          const colors = dataset.backgroundColor as string[]

          return (chart.data.labels as string[]).map((label, index) => {
            const value = values[index] ?? 0
            const percent = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0'
            return {
              text: `${label} (${percent}%)`,
              fillStyle: colors[index],
              strokeStyle: dataset.borderColor as string,
              lineWidth: dataset.borderWidth as number,
              hidden: false,
              index,
            }
          })
        },
      },
    },
  },
}))

onMounted(async () => {
  loading.value = true
  error.value = null
  try {
    const { data } = await axios.get('/api/dashboard/om-summary')
    summary.value = data
  } catch (e: any) {
    error.value = 'Gagal memuat data dashboard OM. Silakan muat ulang halaman.'
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="flex flex-col gap-4 intro-y">
    <div v-if="loading" class="p-8 rounded-2xl text-center box">
      <div class="text-body">Memuat data dashboard...</div>
    </div>

    <div v-else-if="error" class="bg-danger-subtle p-6 border border-danger-border rounded-2xl box">
      <div class="flex items-center gap-3">
        <Lucide icon="AlertCircle" class="w-5 h-5 text-danger-text shrink-0" />
        <div class="text-body !text-danger-text">{{ error }}</div>
      </div>
    </div>

    <template v-else-if="summary">
      <div class="gap-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
        <div
          class="relative flex flex-col justify-center bg-primary shadow-sm p-5 rounded-2xl overflow-hidden">
          <svg class="-right-6 -bottom-6 absolute text-ink-on-solid w-36 h-36 pointer-events-none" viewBox="0 0 160 160" fill="none"
            aria-hidden="true">
            <rect x="64" y="24" width="44" height="44" rx="6" transform="rotate(20 68 30)" stroke="currentColor"
              stroke-opacity="0.3" stroke-width="2" />
            <circle cx="112" cy="70" r="38" fill="currentColor" fill-opacity="0.1" />
            <circle cx="88" cy="118" r="24" stroke="currentColor" stroke-opacity="0.35" stroke-width="2" />
            <circle cx="128" cy="128" r="16" fill="currentColor" fill-opacity="0.2" />
            <circle cx="145" cy="95" r="9" fill="currentColor" fill-opacity="0.28" />
          </svg>

          <div class="z-10 relative">
            <div class="text-ink-on-solid/80 text-lg">{{ greeting }},</div>
            <div class="mt-1 font-bold text-ink-on-solid text-2xl">{{ userName }}</div>
          </div>
        </div>

        <DashboardSummaryCard label="Penawaran Disetujui" :value="kpiApprovedTotal" icon="BadgeCheck"
          icon-class="bg-success-subtle text-success-text" description="Total Penawaran yang sudah disetujui"
          :link-to="{ name: 'verification.quotations.index' }" link-label="Lihat semua" />

        <DashboardSummaryCard class="lg:row-span-2" label="Antrian Approval Penawaran" :value="kpiApprovalQueueTotal"
          icon="ClipboardCheck" icon-class="bg-info-subtle text-info-text" description="Menunggu verifikasi OM">
          <template #action>
            <div class="flex flex-col gap-3 px-5 pt-4 pb-5">
              <div class="text-form-label">Quick Links</div>
              <div v-if="!summary.penawaran_approval_queue.items.length" class="py-3 text-center">
                <div class="text-caption">Tidak ada Penawaran menunggu approval.</div>
              </div>
              <div v-else class="flex flex-col gap-2">
                <RouterLink v-for="p in summary.penawaran_approval_queue.items" :key="p.quotation_id"
                  :to="{ name: 'verification.quotations.show', params: { id: p.quotation_id } }"
                  class="flex justify-between items-center bg-surface hover:bg-subtle px-4 py-3 border border-line rounded-xl text-body text-sm">
                  <span class="font-mono">{{ p.nomor_penawaran }}</span>
                  <Lucide icon="ArrowRight" class="w-3.5 h-3.5 text-ink-tertiary shrink-0" />
                </RouterLink>
              </div>
            </div>
          </template>
        </DashboardSummaryCard>

        <DashboardSummaryCard class="lg:col-span-2" title="Funnel Penawaran"
          description="Distribusi status seluruh Penawaran" icon="BarChart3"
          icon-class="bg-success-subtle text-success-text">
          <div class="h-full min-h-64">
            <Chart type="doughnut" :data="funnelChartData" :options="funnelChartOptions" />
          </div>
        </DashboardSummaryCard>
      </div>
    </template>
  </div>
</template>
