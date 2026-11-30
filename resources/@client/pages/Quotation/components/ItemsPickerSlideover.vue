<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import axios from 'axios'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import TomSelect from '@/components/Base/TomSelect'
import { FormCheck, FormLabel } from '@/components/Base/Form'
import { Slideover } from '@/components/Base/Headless'
import SearchBox from '@/components/SystemDesign/Form/SearchBox.vue'
import type { QuotationItemLine, TransportBasis } from '@/types'
import { formatCurrency } from '@/utils/format'

const props = withDefaults(
  defineProps<{
    open: boolean
    pricePeriodId: string | number | null
    periodLabel?: string
    cabangs: any[]
    produks: any[]
    initialItems?: QuotationItemLine[]
    usePe?: boolean
  }>(),
  { periodLabel: '', initialItems: () => [], usePe: false },
)

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'save', items: QuotationItemLine[]): void
}>()

const sourceBranchIds = ref<string[]>([])
const rows = ref<any[]>([])
const loadingRows = ref(false)
const search = ref('')
const selected = ref<Set<string>>(new Set())

function keyOf(productId: number | string, branchId: number | string): string {
  return `${productId}-${branchId}`
}

function branchName(id: string | number): string {
  return props.cabangs.find(c => String(c.id_cabang) === String(id))?.nama_cabang || `#${id}`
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

const initialByKey = computed<Map<string, QuotationItemLine>>(() => {
  const m = new Map<string, QuotationItemLine>()
  for (const it of props.initialItems || []) {
    m.set(keyOf(String(it.product_id ?? ''), String(it.source_branch_id ?? '')), it)
  }
  return m
})

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return

    selected.value = new Set(initialByKey.value.keys())
    search.value = ''

    const fromInitial = [...new Set((props.initialItems || []).map(d => String(d.source_branch_id ?? '')).filter(Boolean))]
    if (fromInitial.length) {
      sourceBranchIds.value = fromInitial
    } else {
      const jkt = props.cabangs.find(c => String(c.nama_cabang ?? '').toLowerCase().includes('jakarta'))
      const first = jkt || props.cabangs[0]
      sourceBranchIds.value = first ? [String(first.id_cabang)] : []
    }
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
  const allow = new Set(sourceBranchIds.value.map(String))
  return rows.value
    .filter(r => allow.has(String(r.branch_id)))
    .map(r => {
      const p = produkById.value[String(r.product_id)]
      const ukuran = p?.ukuran?.nama_ukuran
        ? `${p.ukuran.nama_ukuran}${p.ukuran?.satuan?.nama_satuan ? ' ' + p.ukuran.satuan.nama_satuan : ''}`
        : ''
      return {
        key: keyOf(r.product_id, r.branch_id),
        nama: (p?.nama_produk || r.product?.nama_produk || `#${r.product_id}`) as string,
        jenis: (p?.jenis?.nama || '') as string,
        ukuran,
        source: branchName(r.branch_id),
        harga: rowPrice(r),
      }
    })
    .filter(r => !q || r.nama.toLowerCase().includes(q) || r.jenis.toLowerCase().includes(q))
    .sort((a, b) => a.nama.localeCompare(b.nama) || a.source.localeCompare(b.source))
})

function toggle(r: { key: string; harga: number }) {
  const next = new Set(selected.value)
  if (next.has(r.key)) {
    next.delete(r.key)
  } else {
    if (r.harga <= 0) return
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
    source_name: branchName(row.branch_id),
    quantity: 0,
    unit_price: harga,
    cogs_basis: (row.cogs_basis ?? null) as TransportBasis | null,
    transport_price: row.transport_price === null || row.transport_price === undefined ? null : Number(row.transport_price),
    saved_transport_price: null,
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

// Item yang sudah ada dipertahankan apa adanya (volume & harga yang sudah diisi di tabel tidak hilang);
// hanya item baru yang diberi harga awal dari price list.
function save() {
  const result: QuotationItemLine[] = []

  for (const key of selected.value) {
    const existing = initialByKey.value.get(key)
    if (existing) {
      result.push({
        ...existing,
        source_name: existing.source_name || (existing.source_branch_id ? branchName(existing.source_branch_id) : ''),
      })
      continue
    }

    const row = rows.value.find(r => keyOf(r.product_id, r.branch_id) === key)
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
            {{ periodLabel ? `Periode: ${periodLabel}` : 'Centang produk yang masuk ke penawaran.' }}
          </p>
        </div>
        <button type="button" class="hover:bg-slate-100 p-1 rounded-lg text-slate-400 hover:text-slate-600 transition"
          @click="emit('close')">
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </Slideover.Title>

      <Slideover.Description class="px-6 py-5">
        <div class="gap-3 grid grid-cols-1 sm:grid-cols-2 mb-4">
          <div>
            <FormLabel>Source Harga</FormLabel>
            <TomSelect v-model="sourceBranchIds" multiple :options="{
              placeholder: 'Pilih cabang sumber harga…',
              create: false,
              dropdownParent: 'body' as const,
              onDelete: () => true,
            }" class="w-full">
              <option v-for="c in cabangs" :key="c.id_cabang" :value="String(c.id_cabang)">
                {{ c.nama_cabang }}
              </option>
            </TomSelect>
          </div>

          <SearchBox v-model="search" label="Cari Produk / Jenis" placeholder="Cari produk / jenis…" />
        </div>

        <div v-if="loadingRows" class="inline-flex items-center gap-2 py-4 text-body !text-slate-500">
          <Lucide icon="Loader2" class="w-4 h-4 animate-spin" /> Memuat harga…
        </div>

        <div v-else class="border border-slate-200 rounded-xl overflow-hidden">
          <ul class="divide-y divide-slate-200">
            <li v-for="r in referenceRows" :key="r.key">
              <label class="flex items-center gap-3 px-4 py-3 transition"
                :class="r.harga <= 0 && !selected.has(r.key) ? 'cursor-not-allowed opacity-60' : 'cursor-pointer hover:bg-slate-50'">
                <FormCheck.Input type="checkbox" :checked="selected.has(r.key)"
                  :disabled="r.harga <= 0 && !selected.has(r.key)" @change="toggle(r)" />
                <div class="flex-1 min-w-0">
                  <div class="text-body-strong leading-snug">
                    {{ r.nama }}<span v-if="r.jenis" class="text-body"> — {{ r.jenis }}</span>
                  </div>
                  <div class="text-caption">
                    <template v-if="r.ukuran">{{ r.ukuran }} · </template>{{ r.source }}
                  </div>
                </div>
                <div class="num-sm text-right shrink-0">
                  <span v-if="r.harga > 0">{{ formatCurrency(r.harga) }}</span>
                  <span v-else class="text-form-label !text-amber-600">belum diisi</span>
                </div>
              </label>
            </li>
            <li v-if="referenceRows.length === 0" class="px-4 py-10 text-body !text-slate-500 text-center">
              Tidak ada harga untuk source / pencarian ini.
            </li>
          </ul>
        </div>
      </Slideover.Description>

      <Slideover.Footer class="flex items-center gap-2 px-6 py-4">
        <div class="flex-1 min-w-0 text-left">
          <div class="text-body-strong">{{ selected.size }} produk dipilih</div>
          <div v-if="removedWithVolume" class="text-caption !text-amber-600">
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
