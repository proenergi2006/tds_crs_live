<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Truk" description="Kelola data armada truk">
        <template #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <div>
        <DataTable
          min-width="1040px"
          v-model:search="table.searchQuery.value"
          v-model:per-page="table.perPage.value"
          :loading="table.loading.value"
          :empty="paginatedRows.length === 0"
          numbered
          :colspan="7"
          :show-footer="true"
          :show-toolbar="true"
          :total="totalRecords"
          :current-page="table.currentPage.value"
          :total-pages="totalPages"
          :active-filter-count="activeFilterCount"
          search-placeholder="Cari truk..."
          loading-text="Memuat data truk..."
          empty-description="Belum ada truk untuk ditampilkan."
          @page-change="goToPage"
        >
          <template #filters="{ close }">
            <div class="space-y-4 p-1">
              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Transporter</div>

                <Combobox
                  :model-value="filters.transporterId.value"
                  :options="transporterOptions"
                  placeholder="Semua transporter"
                  clearable
                  @update:model-value="
                    (val) => {
                      setFilterTransporter(String(val ?? ''));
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
            <Table.Th class="w-40">Plat Nomor</Table.Th>
            <Table.Th>Transporter</Table.Th>
            <Table.Th class="w-36">Jenis</Table.Th>
            <Table.Th class="w-40">Kapasitas Maks</Table.Th>
            <Table.Th class="w-36 text-center">Status</Table.Th>
            <Table.Th class="w-36 text-center right-0 z-10 sticky bg-subtle table-frozen-edge">Aksi</Table.Th>
          </template>

          <template #body>
            <Table.Tr v-for="(item, idx) in paginatedRows" :key="item.id" class="group hover:bg-subtle transition">
              <DataTableNumberCell :index="idx" />
              <Table.Td
                ><span class="line-clamp-2" :title="item.license_plate">{{ item.license_plate }}</span></Table.Td
              >
              <Table.Td
                ><span class="line-clamp-2" :title="item.transporter?.company_name ?? ''">{{
                  item.transporter?.company_name ?? "-"
                }}</span></Table.Td
              >
              <Table.Td
                ><span class="line-clamp-2" :title="item.type">{{ item.type }}</span></Table.Td
              >
              <Table.Td class="num-sm">{{ formatNumber(item.max_capacity) }}</Table.Td>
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
              :title="item.license_plate"
              :subtitle="item.transporter?.company_name ?? '-'"
              :fields="truckFields(item)"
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

      <TruckFormModal
        :open="formModal.isOpen.value"
        :mode="formModal.mode.value"
        :item="formModal.selectedItem.value"
        @close="formModal.isOpen.value = false"
        @success="handleFormSuccess"
      />

      <DeleteRecordDialog
        :open="deleteDialog.isOpen.value"
        title="Hapus Truk"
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
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";
import { formatNumber } from "@/utils/format";

import TruckFormModal from "./Form.vue";
import type { Truck } from "./types";
import type { FormMode } from "../types";

const truckApi = createResourceApi("/trucks");
const { success, error } = useNotification();

const table = {
  allRows: ref<Truck[]>([]),
  searchQuery: ref(""),
  perPage: ref(10),
  currentPage: ref(1),
  loading: ref(false),
};

const filters = { transporterId: ref("") };

const formModal = { isOpen: ref(false), mode: ref<FormMode>("create"), selectedItem: ref<Truck | null>(null) };

const deleteDialog = { isOpen: ref(false), isLoading: ref(false), targetId: ref<number | null>(null) };

const transporterOptions = computed<SelectOption[]>(() => {
  const options = new Map<string, string>();

  table.allRows.value.forEach((item) => {
    if (item.transporter) {
      options.set(String(item.transporter.id), item.transporter.company_name);
    }
  });

  return Array.from(options.entries())
    .map(([value, label]) => ({ value, label }))
    .sort((a, b) => a.label.localeCompare(b.label, "id"));
});

const activeFilterCount = computed(() => (filters.transporterId.value ? 1 : 0));

const filteredRows = computed(() => {
  const query = table.searchQuery.value.trim().toLowerCase();

  return table.allRows.value.filter((item) => {
    const matchesTransporter =
      !filters.transporterId.value || String(item.transporter?.id ?? "") === filters.transporterId.value;
    const matchesSearch =
      !query ||
      [item.license_plate, item.name, item.transporter?.company_name].some((value) =>
        String(value ?? "")
          .toLowerCase()
          .includes(query),
      );

    return matchesTransporter && matchesSearch;
  });
});

const totalRecords = computed(() => filteredRows.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / table.perPage.value)));

const paginatedRows = computed(() => {
  const start = (table.currentPage.value - 1) * table.perPage.value;
  return filteredRows.value.slice(start, start + table.perPage.value);
});

watch([table.searchQuery, filters.transporterId], debounce(resetToFirstPage, 300));
watch(table.perPage, resetToFirstPage);

onMounted(() => {
  fetchData();
});

async function fetchData() {
  table.loading.value = true;

  try {
    const { data } = await truckApi.getAll({ as_list: true });
    table.allRows.value = data.data;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data truk");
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

function setFilterTransporter(value: string) {
  filters.transporterId.value = value;
}

function resetFilters() {
  filters.transporterId.value = "";
}

function openCreate() {
  formModal.mode.value = "create";
  formModal.selectedItem.value = null;
  formModal.isOpen.value = true;
}

function openEdit(item: Truck) {
  formModal.mode.value = "edit";
  formModal.selectedItem.value = item;
  formModal.isOpen.value = true;
}

function handleFormSuccess(data: Truck, mode: FormMode) {
  syncRow(data, mode);
  formModal.isOpen.value = false;
  fetchData();
}

function syncRow(data: Truck, mode: FormMode) {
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
    await truckApi.destroy(deleteDialog.targetId.value);

    table.allRows.value = table.allRows.value.filter((item) => item.id !== deleteDialog.targetId.value);

    if (table.currentPage.value > totalPages.value) {
      table.currentPage.value = totalPages.value;
    }

    deleteDialog.isOpen.value = false;
    success("Berhasil", "Truk berhasil dihapus.");
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteDialog.isLoading.value = false;
    deleteDialog.targetId.value = null;
  }
}

function truckFields(item: Truck): DataCardField[] {
  return [
    { label: "Jenis", value: item.type || "-" },
    { label: "Kapasitas maks", value: formatNumber(item.max_capacity) },
  ];
}
</script>
