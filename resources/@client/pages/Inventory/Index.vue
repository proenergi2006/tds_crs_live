<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Inventory" description="Ringkasan dan rincian stok per produk dan lokasi." />

      <DataTableTabs v-model="activeTab" :tabs="TABS" />

      <StockOverviewTab v-if="activeTab === 'overview'" />
      <StockBalanceTab v-else />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import DataTableTabs from '@/components/SystemDesign/Data/DataTableTabs.vue'
import PageHeader from '@/components/SystemDesign/Page/PageHeader.vue'
import StockBalanceTab from './components/StockBalanceTab.vue'
import StockOverviewTab from './components/StockOverviewTab.vue'

type InventoryTab = 'overview' | 'rinci'

const route = useRoute()
const router = useRouter()

const TABS: { value: InventoryTab; label: string }[] = [
  { value: 'overview', label: 'Overview' },
  { value: 'rinci', label: 'Rincian' },
]

const activeTab = computed<InventoryTab>({
  get: () => (route.query.tab === 'rinci' ? 'rinci' : 'overview'),
  set: (tab) => {
    router.replace({ query: { ...route.query, tab } })
  },
})
</script>
