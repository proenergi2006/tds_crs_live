<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Button from "@/components/Base/Button";
import { FormSelect } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type DisplayState = "data" | "loading" | "empty";
type StatusTab = "all" | "active" | "inactive";
type RowCategory = "split" | "sand" | "other";
type CategoryFilter = "" | RowCategory;

interface DummyRow {
  id: number;
  name: string;
  category: RowCategory;
  volume: number;
  active: boolean;
}

const categoryLabels: Record<RowCategory, string> = { split: "Batu split", sand: "Pasir", other: "Lainnya" };

const displayStates: { value: DisplayState; label: string }[] = [
  { value: "data", label: "Data" },
  { value: "loading", label: "Loading" },
  { value: "empty", label: "Empty" },
];

const rows: DummyRow[] = Array.from({ length: 23 }, (_, index) => {
  const category = (["split", "sand", "other"] as const)[index % 3];

  return {
    id: index + 1,
    name: `${categoryLabels[category]} contoh ${index + 1}`,
    category,
    volume: 500 + index * 125,
    active: index % 4 !== 3,
  };
});

const displayState = ref<DisplayState>("data");
const activeTab = ref<StatusTab>("all");
const search = ref("");
const category = ref<CategoryFilter>("");
const perPage = ref(5);
const currentPage = ref(1);

const tabs = computed(() => [
  { value: "all" as const, label: "Semua", count: rows.length },
  { value: "active" as const, label: "Aktif", count: rows.filter((row) => row.active).length },
  { value: "inactive" as const, label: "Nonaktif", count: rows.filter((row) => !row.active).length },
]);

const filteredRows = computed(() => {
  if (displayState.value === "empty") return [];

  const keyword = search.value.trim().toLowerCase();

  return rows.filter((row) => {
    const matchesTab = activeTab.value === "all" || (activeTab.value === "active") === row.active;
    const matchesCategory = !category.value || row.category === category.value;
    const matchesSearch = !keyword || row.name.toLowerCase().includes(keyword);

    return matchesTab && matchesCategory && matchesSearch;
  });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredRows.value.length / perPage.value)));

const pagedRows = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;

  return filteredRows.value.slice(start, start + perPage.value);
});

const isLoading = computed(() => displayState.value === "loading");
const isEmpty = computed(() => isLoading.value || filteredRows.value.length === 0);
const activeFilterCount = computed(() => (category.value ? 1 : 0));

function resetFilters(): void {
  category.value = "";
}

function goToPage(page: number): void {
  currentPage.value = page;
}

watch([activeTab, search, category, perPage, displayState], () => {
  currentPage.value = 1;
});

const propRows = [
  { name: "colspan", type: "number", description: "Jumlah kolom untuk baris loading dan empty (wajib)" },
  { name: "loading", type: "boolean", default: "true", description: "Loading penuh bila empty, bila tidak bar tipis" },
  { name: "empty", type: "boolean", default: "false", description: "Menampilkan state kosong" },
  { name: "total", type: "number", default: "0", description: "Total baris hasil filter" },
  { name: "currentPage / totalPages", type: "number", default: "1 / 1" },
  { name: "perPage", type: "number", default: "10", description: "v-model:perPage" },
  { name: "perPageOptions", type: "number[]", default: "[5, 10, 25, 50]" },
  { name: "search", type: "string", default: '""', description: "v-model:search" },
  { name: "showToolbar", type: "boolean", default: "false", description: "Toolbar pencarian, filter, dan aksi" },
  { name: "showFooter", type: "boolean", description: "Ringkasan jumlah dan paginasi" },
  { name: "paginated", type: "boolean", default: "true", description: "Selector baris dan tombol halaman" },
  { name: "activeFilterCount", type: "number", default: "0", description: "Badge jumlah filter aktif" },
  { name: "minWidth", type: "string", default: '"720px"', description: "Lebar minimum tabel" },
  { name: "emptyTitle / emptyDescription / loadingText", type: "string", description: "Teks state bawaan" },
  { name: "searchPlaceholder / searchLabel / compactSearch", type: "string / string / boolean" },
];

const slotRows = [
  { name: "head", description: "Sel header tabel" },
  { name: "head-group", description: "Baris header grup di atas head" },
  { name: "body", description: "Baris data" },
  { name: "tabs", description: "Tab di toolbar" },
  { name: "filters", description: "Isi popover filter; menerima close" },
  { name: "actions", description: "Tombol di sisi kanan toolbar" },
  { name: "loading / empty", description: "Mengganti tampilan state bawaan" },
  { name: "footer-summary", description: "Mengganti teks ringkasan; menerima start, end, total" },
];

const emitRows = [
  { name: "update:search", description: "Pencarian berubah" },
  { name: "update:perPage", description: "Jumlah baris per halaman berubah" },
  { name: "page-change", description: "Tombol halaman ditekan; membawa nomor halaman" },
];
</script>

<template>
  <ShowcaseSection id="page-data-table" title="DataTable" source="components/SystemDesign/Data/DataTable.vue" :usage="44">
    <div class="space-y-3">
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-form-label">State:</span>
        <Button
          v-for="state in displayStates"
          :key="state.value"
          type="button"
          :variant="displayState === state.value ? 'primary' : 'outline-secondary'"
          @click="displayState = state.value"
        >
          {{ state.label }}
        </Button>
      </div>

      <DataTable
        v-model:search="search"
        v-model:per-page="perPage"
        :colspan="5"
        :loading="isLoading"
        :empty="isEmpty"
        :show-toolbar="true"
        :show-footer="true"
        :total="filteredRows.length"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nama produk"
        loading-text="Memuat data produk..."
        min-width="640px"
        @page-change="goToPage"
      >
        <template #tabs>
          <DataTableTabs v-model="activeTab" :tabs="tabs" />
        </template>

        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Kategori</div>
              <FormSelect v-model="category">
                <option value="">Semua</option>
                <option v-for="(label, key) in categoryLabels" :key="key" :value="key">{{ label }}</option>
              </FormSelect>
            </div>
            <div class="border-t border-line pt-3">
              <Button
                type="button"
                variant="outline-secondary"
                class="w-full"
                :disabled="activeFilterCount === 0"
                @click="resetFilters"
              >
                Reset filter
              </Button>
            </div>
          </div>
        </template>

        <template #actions>
          <Button type="button" variant="primary" class="inline-flex items-center gap-2">
            <Lucide icon="Plus" class="h-4 w-4" />
            Tambah
          </Button>
        </template>

        <template #head>
          <Table.Th class="w-16 text-center">No</Table.Th>
          <Table.Th>Nama</Table.Th>
          <Table.Th class="w-32 text-right">Volume (ton)</Table.Th>
          <Table.Th class="w-32 text-center">Status</Table.Th>
          <Table.Th class="w-28 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, index) in pagedRows" :key="row.id" class="transition hover:bg-subtle">
            <Table.Td class="text-center">{{ (currentPage - 1) * perPage + index + 1 }}.</Table.Td>
            <Table.Td>
              <div class="text-body-strong">{{ row.name }}</div>
              <div class="text-caption">{{ categoryLabels[row.category] }}</div>
            </Table.Td>
            <Table.Td class="num-sm text-right">{{ row.volume.toLocaleString("id-ID") }}</Table.Td>
            <Table.Td class="text-center">
              <Badge :variant="row.active ? 'soft-success' : 'soft-secondary'">
                {{ row.active ? "Aktif" : "Nonaktif" }}
              </Badge>
            </Table.Td>
            <Table.Td class="text-center">
              <RowActions :actions="[{ key: 'detail', label: 'Detail', icon: 'Eye', onClick: () => undefined }]" />
            </Table.Td>
          </Table.Tr>
        </template>
      </DataTable>

      <p class="text-caption">
        Data tiruan di sisi klien: pencarian, tab, filter, dan paginasi dihitung lokal. State Loading menampilkan
        loading penuh; pada halaman asli, loading dengan data yang sudah ada hanya memunculkan bar tipis di atas tabel.
        DataTableToolbar tidak dipakai langsung; ia dirender DataTable lewat showToolbar.
      </p>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
