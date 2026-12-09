<template>
  <section aria-label="Ringkasan PO Customer" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 px-5 py-4">
      <div class="flex min-w-0 flex-1 basis-[320px] flex-col gap-1.5">
        <h1 class="text-screen-title font-mono !text-slate-800">{{ poCustomer.customer_po_number ?? '-' }}</h1>
        <div class="text-body-lg !text-slate-700">{{ poCustomer.customer?.company_name || '-' }}</div>
      </div>

      <div class="flex flex-col items-end gap-0.5 text-right">
        <span class="text-caption">Nilai PO Customer (incl. PPN)</span>
        <span class="num-display !text-primary">{{ formatCurrency(poCustomer.totals.grand_total) }}</span>
        <span class="text-caption">{{ formatVolume(poCustomer.totals.volume) }} · {{ poCustomer.items.length }} produk</span>
      </div>
    </div>

    <div v-if="exceptionNotice" role="alert"
      class="flex items-start gap-2.5 border-t border-amber-200 bg-amber-50 px-5 py-2.5 text-body !text-amber-800">
      <Lucide icon="AlertTriangle" class="mt-0.5 h-4 w-4 shrink-0" />
      <div>
        <strong class="font-semibold">{{ exceptionNotice.title }}</strong>{{ exceptionNotice.detail }}
      </div>
    </div>

    <dl class="grid border-t border-slate-100 [grid-template-columns:repeat(auto-fit,minmax(150px,1fr))]">
      <div v-for="(cell, index) in metaCells" :key="cell.key" class="min-w-0 px-5 py-3"
        :class="index > 0 ? 'sm:border-l sm:border-slate-100' : ''">
        <dt class="text-overline">{{ cell.label }}</dt>
        <dd class="mt-0.5 min-w-0">
          <a v-if="cell.href" :href="cell.href" target="_blank" rel="noopener"
            class="inline-flex max-w-full items-center gap-1.5 text-body-strong !text-primary hover:underline">
            <Lucide icon="Paperclip" class="h-3.5 w-3.5 shrink-0" />
            <span class="truncate">{{ cell.value }}</span>
          </a>
          <span v-else class="text-body-strong" :class="cell.muted ? '!font-normal !text-slate-500' : ''">
            {{ cell.value }}
          </span>
        </dd>
      </div>
    </dl>

    <ol ref="listEl" class="flex w-full items-center overflow-x-auto border-t border-primary bg-primary px-4 py-3"
      aria-label="Tahapan PO Customer">
      <template v-for="(step, index) in steps" :key="step.key">
        <li class="shrink-0">
          <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full py-1 pl-1 pr-2.5 text-caption"
            :class="[PILL_CLASS[step.state], step.state === 'todo' ? '' : 'font-semibold']" :title="stepDetail(step)"
            :aria-current="step.state === 'current' ? 'step' : undefined">
            <span class="flex h-[18px] w-[18px] items-center justify-center rounded-full num-micro"
              :class="DOT_CLASS[step.state]">
              <Lucide v-if="step.state === 'done'" icon="Check" class="h-3 w-3" />
              <template v-else>{{ index + 1 }}</template>
            </span>
            {{ step.label }}
          </span>
        </li>
        <li v-if="index < steps.length - 1" aria-hidden="true" role="presentation"
          class="mx-1 h-0.5 min-w-3.5 flex-1 rounded" :class="step.state === 'done' ? 'bg-white' : 'bg-white/25'"></li>
      </template>
    </ol>

  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'

import Lucide from '@/components/Base/Lucide'
import { formatCurrency, formatDate, formatVolume } from '@/utils/format'
import type { PoCustomerDetail, PoCustomerProgressStep } from '@/types'

const props = defineProps<{
  poCustomer: PoCustomerDetail
}>()

const PILL_CLASS: Record<PoCustomerProgressStep['state'], string> = {
  done: 'bg-white/15 !text-white',
  current: 'bg-white !text-primary',
  todo: 'bg-white/10 !text-white/60',
}

const DOT_CLASS: Record<PoCustomerProgressStep['state'], string> = {
  done: 'bg-white text-primary',
  current: 'bg-primary text-white',
  todo: 'bg-white/20 text-white/70',
}

const listEl = ref<HTMLOListElement | null>(null)

const steps = computed<PoCustomerProgressStep[]>(() => props.poCustomer.progress.steps)

const exceptionNotice = computed<{ title: string; detail: string } | null>(() => {
  const order = props.poCustomer

  if (order.exception === 'blocked') {
    return {
      title: 'Limit kredit customer tidak mencukupi.',
      detail: ' Nilai PO ini melebihi sisa limit, jadi belum bisa lanjut ke Sales Confirmation.',
    }
  }

  if (order.exception === 'sc_rejected') {
    const rejected = order.sales_confirmation?.approval_steps.find((step) => step.status === 'rejected')
    const actor = rejected?.actor_name ? ` oleh ${rejected.actor_name}` : ''
    const reason = rejected?.decision_note ? ` Alasan: ${rejected.decision_note}` : ''

    return { title: `Sales Confirmation ditolak${actor}.`, detail: reason }
  }

  return null
})

const metaCells = computed<{ key: string; label: string; value: string; href?: string; muted?: boolean }[]>(() => {
  const order = props.poCustomer
  const paymentLabel = order.payment_type_label ?? order.payment_type
  const payment =
    paymentLabel && order.payment_type === 'CREDIT' && order.payment_term_days
      ? `${paymentLabel} · ${order.payment_term_days} hari`
      : paymentLabel

  const file: { key: string; label: string; value: string; href?: string; muted?: boolean } = {
    key: 'file',
    label: 'File PO customer',
    value: 'Belum diunggah',
    muted: true,
  }

  if (order.customer_po_file_path) {
    file.value = order.customer_po_file_name || 'Lihat file'
    file.href = `/storage/${order.customer_po_file_path}`
    file.muted = false
  }

  return [
    {
      key: 'date',
      label: 'Tanggal PO customer',
      value: order.customer_po_date ? formatDate(order.customer_po_date) : '-',
    },
    { key: 'method', label: 'Metode kirim', value: order.quotation?.metode || '-' },
    { key: 'payment', label: 'Pembayaran', value: payment || '-' },
    file,
  ]
})

watch(steps, scrollActiveIntoView)

onMounted(scrollActiveIntoView)

function stepDetail(step: PoCustomerProgressStep): string {
  if (step.detail) return step.detail

  return step.state === 'current' ? 'Belum tersedia' : 'Belum dimulai'
}

function scrollActiveIntoView(): void {
  nextTick(() => {
    const list = listEl.value
    const pill = list?.querySelector<HTMLElement>('[aria-current="step"]')
    if (!list || !pill || list.scrollWidth <= list.clientWidth) return

    const offsetLeft = pill.getBoundingClientRect().left - list.getBoundingClientRect().left + list.scrollLeft
    list.scrollLeft = offsetLeft - (list.clientWidth - pill.offsetWidth) / 2
  })
}
</script>
