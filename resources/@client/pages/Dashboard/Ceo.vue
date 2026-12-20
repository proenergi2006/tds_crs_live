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
      <div class="gap-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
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
        <DashboardSummaryCard label="Antrian Approval PO" :value="kpiApprovalQueueTotal" icon="ClipboardCheck"
          icon-class="bg-info-subtle text-info-text" description="Menunggu verifikasi CEO"
          :link-to="{ name: 'verification.po-suppliers.index' }" link-label="Lihat semua" />
        <DashboardSummaryCard label="Nilai PO Supplier disetujui" :value="kpiApprovedPoValue" icon="Banknote"
          icon-class="bg-primary-subtle text-primary-text" description="Total PO Supplier disetujui tahun ini"
          :link-to="{ name: 'po-suppliers.index', query: { status: 'approved' } }" link-label="Lihat Supplier PO" />
        <DashboardSummaryCard label="Periode Harga Menunggu CEO" :value="kpiPendingCeoPriceTotal" icon="FileClock"
          icon-class="bg-warning-subtle text-warning-text" description="Margin/pricelist belum diisi"
          :link-to="{ name: 'product-prices' }" link-label="Kelola harga" />
      </div>

      <div class="gap-4 grid grid-cols-1 lg:grid-cols-2">
        <DashboardSummaryCard title="Tren PO Supplier per Bulan" :description="`Jumlah PO per bulan — ${selectedYear}`"
          icon="TrendingUp" icon-class="bg-info-subtle text-info-text">
          <template #action>
            <FormSelect v-model.number="selectedYear" class="!w-28">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
            </FormSelect>
          </template>
          <div v-if="monthlyTrendLoading" class="flex justify-center items-center h-full min-h-64">
            <div class="text-caption">Memuat data...</div>
          </div>
          <div v-else-if="!hasMonthlyTrendData" class="flex justify-center items-center h-full min-h-64">
            <div class="text-caption">Belum ada data PO di tahun {{ selectedYear }}.</div>
          </div>
          <div v-else class="h-full min-h-64">
            <Chart type="line" :data="monthlyTrendChartData" :options="monthlyTrendChartOptions" />
          </div>
        </DashboardSummaryCard>

        <DashboardSummaryCard title="Nilai PO Supplier per Supplier"
          :description="`Pembagian nilai PO Supplier disetujui per supplier — ${selectedSupplierYear}`" icon="Banknote"
          icon-class="bg-success-subtle text-success-text">
          <template #action>
            <FormSelect v-model.number="selectedSupplierYear" class="!w-28">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
            </FormSelect>
          </template>
          <div v-if="supplierValueLoading" class="flex justify-center items-center h-full min-h-64">
            <div class="text-caption">Memuat data...</div>
          </div>
          <div v-else-if="!hasSupplierData" class="flex justify-center items-center h-full min-h-64">
            <div class="text-caption">Belum ada PO Supplier disetujui di tahun {{ selectedSupplierYear }}.</div>
          </div>
          <div v-else class="h-full min-h-64">
            <Chart type="doughnut" :data="supplierChartData" :options="supplierChartOptions" />
          </div>
        </DashboardSummaryCard>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'

import axios from 'axios'
import { Chart as ChartJS, type ChartData, type ChartOptions, type Plugin } from 'chart.js/auto'

import Lucide from '@/components/Base/Lucide'
import Chart from '@/components/Base/Chart'
import { FormSelect } from '@/components/Base/Form'
import DashboardSummaryCard from '@/pages/Dashboard/components/DashboardSummaryCard.vue'
import { useAuthStore } from '@/stores/auth'
import type { ApiResponse } from '@/types'
import { getColor, getDonutColors } from '@/utils/colors'
import { formatCurrency } from '@/utils/format'

interface PoSupplierQueueItem {
  id_po: number
  nomor_po: string | null
  vendor_name: string | null
  total_order: number
  waiting_since: string
  aging_days: number
}

interface PoSupplierStatusBucket {
  count: number
  total_order: number
}

interface PoSupplierSupplierBucket {
  vendor_name: string | null
  count: number
  total_order: number
}

interface PendingCeoPricePeriodItem {
  start_date: string
  end_date: string
  jumlah_data: number
  jumlah_belum_lengkap: number
}

interface PoMonthlyTrendPoint {
  month: string
  label: string
  total: number
}

interface CeoSummary {
  po_supplier_approval_queue: { total: number; items: PoSupplierQueueItem[] }
  po_supplier_value_summary: {
    by_status: Record<string, PoSupplierStatusBucket>
    by_supplier: Record<string, PoSupplierSupplierBucket>
  }
  po_supplier_monthly_trend: PoMonthlyTrendPoint[]
  pending_ceo_price_period: { total: number; items: PendingCeoPricePeriodItem[] }
}

const auth = useAuthStore()

const summary = ref<CeoSummary | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)

const supplierValueBySupplier = ref<Record<string, PoSupplierSupplierBucket>>({})
const supplierValueLoading = ref(false)

async function fetchSupplierValueSummary(year: number) {
  supplierValueLoading.value = true
  try {
    const { data } = await axios.get('/api/dashboard/ceo-vendor-value-summary', { params: { year } })
    supplierValueBySupplier.value = data.by_supplier
  } catch (e: any) {
    supplierValueBySupplier.value = {}
  } finally {
    supplierValueLoading.value = false
  }
}

const bySupplierList = computed(() =>
  Object.entries(supplierValueBySupplier.value).map(([idSupplier, bucket]) => ({
    idSupplier,
    ...bucket,
  })),
)

const userName = computed(() => auth.user?.name ?? 'CEO')

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 11) return 'Selamat Pagi'
  if (hour < 15) return 'Selamat Siang'
  if (hour < 18) return 'Selamat Sore'
  return 'Selamat Malam'
})
const kpiApprovalQueueTotal = computed(() => summary.value?.po_supplier_approval_queue.total ?? 0)
const kpiApprovedPoValue = computed(() => {
  const byStatus = summary.value?.po_supplier_value_summary.by_status
  return formatCurrency(byStatus?.approved?.total_order ?? 0)
})
const kpiPendingCeoPriceTotal = computed(() => summary.value?.pending_ceo_price_period.total ?? 0)

const currentYear = new Date().getFullYear()
const selectedYear = ref(currentYear)
const yearOptions = Array.from({ length: 5 }, (_, i) => currentYear - i)
const monthlyTrendPoints = ref<PoMonthlyTrendPoint[]>([])
const monthlyTrendLoading = ref(false)

async function fetchMonthlyTrend(year: number) {
  monthlyTrendLoading.value = true
  try {
    const { data } = await axios.get('/api/dashboard/ceo-po-monthly-trend', { params: { year } })
    monthlyTrendPoints.value = data.points
  } catch (e: any) {
    monthlyTrendPoints.value = []
  } finally {
    monthlyTrendLoading.value = false
  }
}

watch(selectedYear, year => { fetchMonthlyTrend(year) })

const dashedYGridPlugin: Plugin<'line'> = {
  id: 'dashedYGrid',
  beforeDraw(chart) {
    if (!(chart.options.plugins as Record<string, unknown>)?.dashedYGrid) return
    const { ctx, chartArea, scales } = chart
    if (!chartArea || !scales.y) return

    ctx.save()
    ctx.setLineDash([4, 4])
    ctx.strokeStyle = getColor('line.DEFAULT')
    ctx.lineWidth = 1
    scales.y.ticks.forEach((_, index) => {
      const y = scales.y.getPixelForTick(index)
      ctx.beginPath()
      ctx.moveTo(chartArea.left, y)
      ctx.lineTo(chartArea.right, y)
      ctx.stroke()
    })
    ctx.restore()
  },
}
ChartJS.register(dashedYGridPlugin)

const currentMonthIndex = new Date().getMonth() + 1
const relevantTotals = computed(() => {
  const points = monthlyTrendPoints.value
  return selectedYear.value === currentYear
    ? points.slice(0, currentMonthIndex).map(point => point.total)
    : points.map(point => point.total)
})

const hasMonthlyTrendData = computed(() => relevantTotals.value.some(total => total > 0))
const monthlyTrendChartData = computed<ChartData<'line'>>(() => {
  const points = monthlyTrendPoints.value
  return {
    labels: points.map(point => point.label),
    datasets: [
      {
        label: 'Jumlah PO',
        data: points.map((point, index) =>
          selectedYear.value === currentYear && index >= currentMonthIndex ? null : point.total,
        ),
        borderColor: getColor('primary'),
        backgroundColor: getColor('primary', 0.15),
        fill: true,
        tension: 0.3,
        pointRadius: 3,
        pointBackgroundColor: getColor('primary'),
      },
    ],
  }
})
const monthlyTrendYMax = computed(() => Math.max(0, ...relevantTotals.value) + 1)
const monthlyTrendChartOptions = computed<ChartOptions<'line'>>(() => ({
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    ...({ dashedYGrid: true } as Record<string, unknown>),
  },
  scales: {
    x: { grid: { display: false }, ticks: { color: getColor('ink.secondary') } },
    y: {
      beginAtZero: true,
      max: monthlyTrendYMax.value,
      ticks: { color: getColor('ink.secondary'), precision: 0, stepSize: 1 },
      grid: { display: false },
    },
  },
}))

const selectedSupplierYear = ref(currentYear)
watch(selectedSupplierYear, year => { fetchSupplierValueSummary(year) })

const hasSupplierData = computed(() => bySupplierList.value.length > 0)
const supplierChartData = computed<ChartData<'doughnut'>>(() => ({
  labels: bySupplierList.value.map(supplier => supplier.vendor_name ?? '-'),
  datasets: [
    {
      data: bySupplierList.value.map(supplier => supplier.total_order),
      backgroundColor: getDonutColors(bySupplierList.value.map(supplier => supplier.total_order)),
      borderWidth: 2,
      borderColor: getColor('surface'),
    },
  ],
}))
const supplierChartOptions = computed<ChartOptions<'doughnut'>>(() => ({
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
    const { data: response } = await axios.get<ApiResponse<CeoSummary>>('/api/dashboard/ceo-summary')
    const data = response.data
    summary.value = data
    monthlyTrendPoints.value = data.po_supplier_monthly_trend
    supplierValueBySupplier.value = data.po_supplier_value_summary.by_supplier
  } catch (e: any) {
    error.value = 'Gagal memuat data dashboard CEO. Silakan muat ulang halaman.'
  } finally {
    loading.value = false
  }
})
</script>
