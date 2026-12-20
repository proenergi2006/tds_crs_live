<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import axios from 'axios'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import { FormCheck } from '@/components/Base/Form'
import { Slideover } from '@/components/Base/Headless'
import SearchBox from '@/components/SystemDesign/Form/SearchBox.vue'
import type { QuotationItemLine, TransportBasis } from '@/types'
import { formatCurrency } from '@/utils/format'
import CompositionLine from './CompositionLine.vue'

const props = withDefaults(
  defineProps<{
    open: boolean
    pricePeriodId: string | number | null
    periodLabel?: string
    branchId: number | string
    branchLabel?: string
    produks: any[]
    initialItems?: QuotationItemLine[]
    usePe?: boolean
  }>(),
  { periodLabel: '', branchLabel: '', initialItems: () => [], usePe: false },
)

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'save', items: QuotationItemLine[]): void
}>()

const rows = ref<any[]>([])
const loadingRows = ref(false)
const search = ref('')
const selected = ref<Set<string>>(new Set())
const selectionTouched = ref(false)

function priceRowKey(priceId: number | string): string {
  return `price-${priceId}`
}

function legacyKeyOf(productId: number | string, branchId: number | string): string {
  return `legacy-${productId}-${branchId}`
}

function rowPrice(r: any): number {
  const pe = Number(r.price_list_pe ?? 0)
  const pl = Number(r.price_list ?? 0)
  return props.usePe && pe > 0 ? pe : pl
}

async function fetchRows() {
  rows.value = []
  if (!props.pricePeriodId || props.pricePeriodId === 'custom') return
  loadingRows.value = true
  try {
    const { data } = await axios.get('/api/product-prices', {
      params: { price_period_id: props.pricePeriodId, as_list: 1 },
    })
    rows.value = data.data || data || []
    if (!selectionTouched.value) selected.value = initialSelection()
  } catch {
    rows.value = []
  } finally {
    loadingRows.value = false
  }
}

watch(
  () => [props.open, props.pricePeriodId],
  () => { if (props.open) fetchRows() },
  { immediate: true },
)

function initialKeyOf(item: QuotationItemLine): string {
  if (item.product_price_id != null) return priceRowKey(item.product_price_id)

  const matches = rows.value.filter(
    r => String(r.product_id) === String(item.product_id) && String(r.branch_id) === String(item.source_branch_id),
  )

  return matches.length === 1
    ? priceRowKey(matches[0].id)
    : legacyKeyOf(String(item.product_id ?? ''), String(item.source_branch_id ?? ''))
}

const initialByKey = computed<Map<string, QuotationItemLine>>(() => {
  const m = new Map<string, QuotationItemLine>()
  for (const it of props.initialItems || []) m.set(initialKeyOf(it), it)
  return m
})

function initialSelection(): Set<string> {
  return new Set(
    [...initialByKey.value]
      .filter(([, item]) => String(item.source_branch_id) === String(props.branchId))
      .map(([key]) => key),
  )
}

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return

    selectionTouched.value = false
    selected.value = initialSelection()
    search.value = ''
  },
  { immediate: true },
)

const produkById = computed<Record<string, any>>(() => {
  const m: Record<string, any> = {}
  for (const p of props.produks) m[String(p.id_produk)] = p
  return m
})

const referenceRows = computed(() => {
  const q = search.value.trim().toLowerCase()
  return rows.value
    .filter(r => String(r.branch_id) === String(props.branchId))
    .map(r => {
      const p = produkById.value[String(r.product_id)]
      const ukuran = p?.ukuran?.nama_ukuran
        ? `${p.ukuran.nama_ukuran}${p.ukuran?.satuan?.nama_satuan ? ' ' + p.ukuran.satuan.nama_satuan : ''}`
        : ''
      return {
        key: priceRowKey(r.id),
        nama: (p?.nama_produk || r.product?.nama_produk || `#${r.product_id}`) as string,
        jenis: (p?.jenis?.nama || '') as string,
        ukuran,
        harga: rowPrice(r),
      }
    })
    .filter(r => !q || r.nama.toLowerCase().includes(q) || r.jenis.toLowerCase().includes(q))
    .sort((a, b) => a.nama.localeCompare(b.nama) || a.ukuran.localeCompare(b.ukuran))
})

function toggle(r: { key: string; harga: number }) {
  selectionTouched.value = true
  const next = new Set(selected.value)
  if (next.has(r.key)) {
    next.delete(r.key)
  } else {
    if (r.harga <= 0) return
    const row = rows.value.find(candidate => priceRowKey(candidate.id) === r.key)
    if (row) {
      for (const sibling of rows.value) {
        if (String(sibling.product_id) === String(row.product_id) && String(sibling.branch_id) === String(row.branch_id)) {
          next.delete(priceRowKey(sibling.id))
        }
      }
      next.delete(legacyKeyOf(String(row.product_id), String(row.branch_id)))
    }
    next.add(r.key)
  }
  selected.value = next
}

const removedWithVolume = computed<number>(() => {
  let n = 0
  for (const [key, it] of initialByKey.value) {
    if (!selected.value.has(key) && Number(it.quantity) > 0) n++
  }
  return n
})

function buildNewItem(row: any): QuotationItemLine {
  const harga = rowPrice(row)
  return {
    product_id: String(row.product_id),
    source_branch_id: String(row.branch_id),
    product_price_id: row.id ?? null,
    harga_price_list: harga,
    source_name: props.branchLabel,
    quantity: 0,
    unit_price: harga,
    cogs_basis: (row.cogs_basis ?? null) as TransportBasis | null,
    transport_price: row.transport_price === null || row.transport_price === undefined ? null : Number(row.transport_price),
    saved_transport_price: null,
    refund: 0,
    other_cost: 0,
  }
}

function sortItems(items: QuotationItemLine[]): QuotationItemLine[] {
  return items.sort((a, b) => {
    const pa = produkById.value[String(a.product_id)] || {}
    const pb = produkById.value[String(b.product_id)] || {}
    return (
      String(pa.nama_produk ?? '').localeCompare(String(pb.nama_produk ?? ''), 'id') ||
      String(pa.ukuran?.nama_ukuran ?? '').localeCompare(String(pb.ukuran?.nama_ukuran ?? ''), 'id') ||
      String(a.source_name ?? '').localeCompare(String(b.source_name ?? ''), 'id')
    )
  })
}

function save() {
  const result: QuotationItemLine[] = []

  for (const key of selected.value) {
    const existing = initialByKey.value.get(key)
    if (existing) {
      result.push({ ...existing, source_name: existing.source_name || props.branchLabel })
      continue
    }

    const row = rows.value.find(r => priceRowKey(r.id) === key)
    if (row) result.push(buildNewItem(row))
  }

  emit('save', sortItems(result))
}
</script>

<template>
  <Slideover size="lg" :open="open" @close="emit('close')">
    <Slideover.Panel>
      <Slideover.Title class="items-start gap-3 px-6 py-5">
        <div class="flex-1 min-w-0">
          <h2 class="text-section-title">Pilih Produk</h2>
          <p class="mt-1 text-body">
            Cabang: {{ branchLabel }}<template v-if="periodLabel"> · Periode: {{ periodLabel }}</template>
          </p>
        </div>
        <button type="button" class="hover:bg-muted p-1 rounded-lg text-ink-tertiary hover:text-ink-secondary transition"
          @click="emit('close')">
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </Slideover.Title>

      <Slideover.Description class="px-6 py-5">
        <div class="mb-4">
          <SearchBox v-model="search" label="Cari Produk / Jenis" placeholder="Cari produk / jenis…" />
        </div>

        <div v-if="loadingRows" class="inline-flex items-center gap-2 py-4 text-body !text-ink-secondary">
          <Lucide icon="Loader2" class="w-4 h-4 animate-spin" /> Memuat harga…
        </div>

        <div v-else class="border border-line rounded-xl overflow-hidden">
          <ul class="divide-y divide-line">
            <li v-for="r in referenceRows" :key="r.key">
              <label class="flex items-center gap-3 px-4 py-3 transition"
                :class="r.harga <= 0 && !selected.has(r.key) ? 'cursor-not-allowed opacity-60' : 'cursor-pointer hover:bg-subtle'">
                <FormCheck.Input type="checkbox" :checked="selected.has(r.key)"
                  :disabled="r.harga <= 0 && !selected.has(r.key)" @change="toggle(r)" />
                <div class="flex-1 min-w-0">
                  <div class="text-body-strong leading-snug">{{ r.nama }}</div>
                  <CompositionLine :size="r.ukuran" />
                </div>
                <div class="num-sm text-right shrink-0">
                  <span v-if="r.harga > 0">{{ formatCurrency(r.harga) }}</span>
                  <span v-else class="text-form-label !text-warning-text">belum diisi</span>
                </div>
              </label>
            </li>
            <li v-if="referenceRows.length === 0" class="px-4 py-10 text-body !text-ink-secondary text-center">
              Tidak ada harga untuk cabang / pencarian ini.
            </li>
          </ul>
        </div>
      </Slideover.Description>

      <Slideover.Footer class="flex items-center gap-2 px-6 py-4">
        <div class="flex-1 min-w-0 text-left">
          <div class="text-body-strong">{{ selected.size }} produk dipilih</div>
          <div v-if="removedWithVolume" class="text-caption !text-warning-text">
            {{ removedWithVolume }} produk yang sudah berisi volume akan dihapus.
          </div>
        </div>

        <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2" @click="emit('close')">
          <Lucide icon="X" class="w-4 h-4" />
          Batal
        </Button>
        <Button type="button" variant="primary" class="inline-flex items-center gap-2" :disabled="selected.size === 0"
          @click="save">
          <Lucide icon="Check" class="w-4 h-4" />
          Terapkan
        </Button>
      </Slideover.Footer>
    </Slideover.Panel>
  </Slideover>
</template>
