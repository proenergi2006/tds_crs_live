<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Volume" description="Kelola data volume angkutan">
        <template #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <div>
        <DataTable
          min-width="760px"
          v-model:search="table.searchQuery.value"
          v-model:per-page="table.perPage.value"
          :loading="table.loading.value"
          :empty="paginatedRows.length === 0"
          numbered
          :colspan="5"
          :show-footer="true"
          :show-toolbar="true"
          :total="totalRecords"
          :current-page="table.currentPage.value"
          :total-pages="totalPages"
          :active-filter-count="activeFilterCount"
          search-placeholder="Cari volume..."
          loading-text="Memuat data volume..."
          empty-description="Belum ada volume untuk ditampilkan."
          @page-change="goToPage"
        >
          <template #filters="{ close }">
            <div class="space-y-4 p-1">
              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Satuan</div>

                <Combobox
                  :model-value="filters.satuanId.value"
                  :options="satuanOptions"
                  placeholder="Semua satuan"
                  clearable
                  @update:model-value="
                    (val) => {
                      setFilterSatuan(String(val ?? ''));
                      close();
                    }
                  "
                />
              </div>

              <div class="pt-3 border-line border-t">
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

          <template #head>
            <Table.Th>Volume</Table.Th>
            <Table.Th class="w-48">Satuan</Table.Th>
            <Table.Th class="w-36 text-center">Status</Table.Th>
            <Table.Th class="w-36 text-center right-0 z-10 sticky bg-subtle table-frozen-edge">Aksi</Table.Th>
          </template>

          <template #body>
            <Table.Tr v-for="(item, idx) in paginatedRows" :key="item.id" class="group hover:bg-subtle transition">
              <DataTableNumberCell :index="idx" />
              <Table.Td class="num-sm">{{ formatNumber(item.volume) }}</Table.Td>
              <Table.Td
                ><span class="line-clamp-2" :title="item.satuan?.nama_satuan ?? ''">{{
                  item.satuan?.nama_satuan ?? "-"
                }}</span></Table.Td
              >
              <Table.Td class="text-center">
                <Badge size="sm" :variant="item.is_active ? 'soft-success' : 'soft-secondary'">
                  {{ item.is_active ? "Aktif" : "Nonaktif" }}
                </Badge>
              </Table.Td>
              <Table.Td class="text-center right-0 z-10 sticky bg-surface table-frozen-edge">
                <RowActions
                  :primary="{ label: 'Ubah', icon: 'Edit', onClick: () => openEdit(item) }"
                  :actions="[
                    {
                      key: 'delete',
                      label: 'Hapus',
                      icon: 'Trash2',
                      danger: true,
                      onClick: () => confirmDelete(item.id),
                    },
                  ]"
                />
              </Table.Td>
            </Table.Tr>
          </template>

          <template #cards>
            <DataCard
              v-for="item in paginatedRows"
              :key="item.id"
              :title="formatNumber(item.volume)"
              :subtitle="item.satuan?.nama_satuan ?? '-'"
            >
              <template #status>
                <Badge size="sm" :variant="item.is_active ? 'soft-success' : 'soft-secondary'">
                  {{ item.is_active ? "Aktif" : "Nonaktif" }}
                </Badge>
              </template>

              <template #actions>
                <RowActions
                  :primary="{ label: 'Ubah', icon: 'Edit', onClick: () => openEdit(item) }"
                  :actions="[
                    {
                      key: 'delete',
                      label: 'Hapus',
                      icon: 'Trash2',
                      danger: true,
                      onClick: () => confirmDelete(item.id),
                    },
                  ]"
                />
              </template>
            </DataCard>
          </template>
        </DataTable>
      </div>

      <VolumeFormModal
        :open="formModal.isOpen.value"
        :mode="formModal.mode.value"
        :item="formModal.selectedItem.value"
        @close="formModal.isOpen.value = false"
        @success="handleFormSuccess"
      />

      <DeleteRecordDialog
        :open="deleteDialog.isOpen.value"
        title="Hapus Volume"
        :loading="deleteDialog.isLoading.value"
        @close="deleteDialog.isOpen.value = false"
        @confirm="submitDelete"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";
import { formatNumber } from "@/utils/format";

import VolumeFormModal from "./Form.vue";
import type { Volume } from "./types";
import type { FormMode } from "../types";

const volumeApi = createResourceApi("/volumes");
const { success, error } = useNotification();

const table = {
  allRows: ref<Volume[]>([]),
  searchQuery: ref(""),
  perPage: ref(10),
  currentPage: ref(1),
  loading: ref(false),
};

const filters = { satuanId: ref("") };

const formModal = { isOpen: ref(false), mode: ref<FormMode>("create"), selectedItem: ref<Volume | null>(null) };

const deleteDialog = { isOpen: ref(false), isLoading: ref(false), targetId: ref<number | null>(null) };

const satuanOptions = computed<SelectOption[]>(() => {
  const options = new Map<string, string>();

  table.allRows.value.forEach((item) => {
    if (item.satuan) {
      options.set(String(item.satuan.id_satuan), item.satuan.nama_satuan);
    }
  });

  return Array.from(options.entries())
    .map(([value, label]) => ({ value, label }))
    .sort((a, b) => a.label.localeCompare(b.label, "id"));
});

const activeFilterCount = computed(() => (filters.satuanId.value ? 1 : 0));

const filteredRows = computed(() => {
  const query = table.searchQuery.value.trim().toLowerCase();

  return table.allRows.value.filter((item) => {
    const matchesSatuan = !filters.satuanId.value || String(item.satuan?.id_satuan ?? "") === filters.satuanId.value;
    const matchesSearch =
      !query ||
      [item.volume, item.satuan?.nama_satuan].some((value) =>
        String(value ?? "")
          .toLowerCase()
          .includes(query),
      );

    return matchesSatuan && matchesSearch;
  });
});

const totalRecords = computed(() => filteredRows.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / table.perPage.value)));

const paginatedRows = computed(() => {
  const start = (table.currentPage.value - 1) * table.perPage.value;
  return filteredRows.value.slice(start, start + table.perPage.value);
});

watch([table.searchQuery, filters.satuanId], debounce(resetToFirstPage, 300));
watch(table.perPage, resetToFirstPage);

onMounted(() => {
  fetchData();
});

async function fetchData() {
  table.loading.value = true;

  try {
    const { data } = await volumeApi.getAll({ as_list: true });
    table.allRows.value = data.data;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data volume");
  } finally {
    table.loading.value = false;
  }
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return;
  table.currentPage.value = page;
}

function resetToFirstPage() {
  table.currentPage.value = 1;
}

function setFilterSatuan(value: string) {
  filters.satuanId.value = value;
}

function resetFilters() {
  filters.satuanId.value = "";
}

function openCreate() {
  formModal.mode.value = "create";
  formModal.selectedItem.value = null;
  formModal.isOpen.value = true;
}

function openEdit(item: Volume) {
  formModal.mode.value = "edit";
  formModal.selectedItem.value = item;
  formModal.isOpen.value = true;
}

function handleFormSuccess(data: Volume, mode: FormMode) {
  syncRow(data, mode);
  formModal.isOpen.value = false;
}

function syncRow(data: Volume, mode: FormMode) {
  if (mode === "create") {
    table.allRows.value.unshift(data);
    return;
  }

  const index = table.allRows.value.findIndex((item) => item.id === data.id);
  if (index !== -1) table.allRows.value[index] = data;
}

function confirmDelete(id: number) {
  deleteDialog.targetId.value = id;
  deleteDialog.isOpen.value = true;
}

async function submitDelete() {
  if (!deleteDialog.targetId.value) return;

  deleteDialog.isLoading.value = true;

  try {
    await volumeApi.destroy(deleteDialog.targetId.value);

    table.allRows.value = table.allRows.value.filter((item) => item.id !== deleteDialog.targetId.value);

    if (table.currentPage.value > totalPages.value) {
      table.currentPage.value = totalPages.value;
    }

    deleteDialog.isOpen.value = false;
    success("Berhasil", "Volume berhasil dihapus.");
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteDialog.isLoading.value = false;
    deleteDialog.targetId.value = null;
  }
}
</script>
