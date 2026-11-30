<template>
  <CardSection title="Produk & Pengiriman">
    <div class="flex flex-col gap-5">
      <dl
        class="grid grid-cols-1 sm:grid-cols-3 bg-slate-50 rounded-xl sm:divide-x divide-y sm:divide-y-0 divide-slate-200">
        <div class="px-5 py-3.5 min-w-0">
          <dt class="text-form-label">Total produk & volume</dt>
          <dd class="mt-0.5 text-body-strong">{{ items.length }} produk · {{ formatVolume(totalVolume) }}</dd>
        </div>
        <div class="px-5 py-3.5 min-w-0">
          <dt class="text-form-label">Basis produk jual</dt>
          <dd class="mt-0.5 text-body-strong">{{ basisLabel ?? '-' }}</dd>
        </div>
        <div class="px-5 py-3.5 min-w-0">
          <dt class="text-form-label">Source</dt>
          <dd class="mt-0.5 text-body-strong">{{ sourceText }}</dd>
        </div>
      </dl>

      <section>
        <div class="items-stretch gap-4 grid grid-cols-12">
          <dl class="flex flex-col gap-4 p-4 border border-slate-200 rounded-xl min-w-0"
            :class="showTransport ? 'col-span-12 md:col-span-5' : 'col-span-12'">
            <div>
              <dt class="text-form-label">Type & metode kirim</dt>
              <dd class="mt-0.5 text-body-strong">{{ typeAndMethod }}</dd>
            </div>
            <div>
              <dt class="text-form-label">Lokasi kirim</dt>
              <dd class="mt-0.5 text-body-strong whitespace-pre-line">{{ quotation.lokasi_pengiriman || '-' }}</dd>
            </div>
            <div>
              <dt class="text-form-label">Titik serah terima & T&C bongkar</dt>
              <dd class="mt-0.5 text-body-strong whitespace-pre-line">{{ handoverNote || '-' }}</dd>
            </div>
          </dl>

          <div v-if="showTransport" class="col-span-12 md:col-span-7 min-w-0">
            <QuotationTransportLegs :mode="quotation.transport_mode" :transports="quotation.transports" class="h-full" />
          </div>
        </div>
      </section>

      <section>
        <h3 class="text-card-title">Daftar produk</h3>
        <div class="mt-3">
          <SimpleTable min-width="860px">
            <template #head>
              <tr>
                <th class="w-12 text-left">No</th>
                <th class="text-left">Produk</th>
                <th v-if="hasMultipleSources" class="w-40 text-left">Source</th>
                <th class="w-28 text-right">Volume</th>
                <th class="w-36 text-right">Material/m³</th>
                <th class="w-36 text-right">Transport/m³</th>
                <th class="w-36 text-right">Final/m³</th>
                <th class="w-40 text-right">Subtotal</th>
              </tr>
            </template>

            <tr v-for="(item, index) in items" :key="item.id">
              <td class="num-sm">{{ index + 1 }}.</td>
              <td>
                <div class="text-body-strong">{{ item.product?.nama_produk || '-' }}</div>
                <div class="mt-0.5 text-caption">
                  {{ item.product?.jenis?.nama || '-' }}
                  <span class="mx-1">·</span>
                  {{ item.product?.ukuran?.nama_ukuran || '-' }}
                </div>
              </td>
              <td v-if="hasMultipleSources" class="text-body">{{ item.source_branch?.nama_cabang ?? '-' }}</td>
              <td class="text-right num-sm">{{ formatNumber(item.quantity) }} {{ VOLUME_UNIT }}</td>
              <td class="text-slate-600 text-right num-sm">{{ formatCurrency(item.unit_price) }}</td>
              <td class="text-slate-600 text-right num-sm">{{ formatCurrency(item.transport_price) }}</td>
              <td class="text-right">
                <span class="font-semibold num-sm">{{ formatCurrency(item.final_price) }}</span>
              </td>
              <td class="text-right num-sm">{{ formatCurrency(item.final_total) }}</td>
            </tr>
          </SimpleTable>
        </div>
      </section>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import SimpleTable from '@/components/SystemDesign/Data/SimpleTable.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import { VOLUME_UNIT, formatCurrency, formatNumber, formatVolume } from '@/utils/format'
import type { QuotationDetail, QuotationDetailItem } from '@/types'
import QuotationTransportLegs from './QuotationTransportLegs.vue'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const items = computed<QuotationDetailItem[]>(() => props.quotation.items ?? [])

const isFranco = computed<boolean>(() => props.quotation.transport_basis === 'franco')

const showTransport = computed<boolean>(
  () => !isFranco.value && (props.quotation.transport_mode === 'pickup' || (props.quotation.transports ?? []).length > 0),
)

const typeAndMethod = computed<string>(
  () => [props.quotation.type_pengiriman, props.quotation.metode].filter(Boolean).join(' - ') || '-',
)

const totalVolume = computed<number>(() =>
  items.value.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0),
)

const sourceNames = computed<string[]>(() => [
  ...new Set(items.value.map((item) => item.source_branch?.nama_cabang ?? '')),
])

const hasMultipleSources = computed<boolean>(() => sourceNames.value.length > 1)

const sourceText = computed<string>(() => sourceNames.value.filter(Boolean).join(', ') || '-')

const basisLabel = computed<string | null>(() => {
  if (props.quotation.transport_basis === 'loco') return 'Loco'
  if (props.quotation.transport_basis === 'franco') return 'Franco'

  return null
})

const handoverNote = computed<string | null>(() => {
  const note = props.quotation.keterangan?.trim()
  if (!note) return null

  return note === props.quotation.lokasi_pengiriman?.trim() ? null : props.quotation.keterangan
})
</script>
