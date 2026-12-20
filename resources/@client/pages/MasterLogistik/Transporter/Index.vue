<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Transporter" description="Kelola data mitra transporter">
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
          search-placeholder="Cari transporter..."
          loading-text="Memuat data transporter..."
          empty-description="Belum ada transporter untuk ditampilkan."
          @page-change="goToPage"
        >
          <template #filters="{ close }">
            <div class="space-y-4 p-1">
              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Status</div>
                <Listbox
                  :model-value="filters.isActive.value"
                  :options="statusOptions"
                  placeholder="Semua status"
                  clearable
                  @update:model-value="
                    (val) => {
                      filters.isActive.value = (val as 'active' | 'inactive' | null) ?? '';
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
            <Table.Th>Nama Perusahaan</Table.Th>
            <Table.Th class="w-32">Singkatan</Table.Th>
            <Table.Th class="w-48">Kemampuan Angkut</Table.Th>
            <Table.Th class="w-36">Kepemilikan</Table.Th>
            <Table.Th class="w-28 text-center">Status</Table.Th>
            <Table.Th class="w-36 text-center right-0 z-10 sticky bg-subtle table-frozen-edge">Aksi</Table.Th>
          </template>

          <template #body>
            <Table.Tr v-for="(item, idx) in paginatedRows" :key="item.id" class="group hover:bg-subtle transition">
              <DataTableNumberCell :index="idx" />
              <Table.Td
                ><span class="line-clamp-2" :title="item.company_name">{{ item.company_name }}</span></Table.Td
              >
              <Table.Td
                ><span class="line-clamp-2" :title="item.short_name ?? ''">{{ item.short_name ?? "-" }}</span></Table.Td
              >
              <Table.Td>
                <Badge
                  v-if="item.transport_capability"
                  size="sm"
                  :variant="capabilityBadgeVariant(item.transport_capability.value)"
                >
                  {{ item.transport_capability.label }}
                </Badge>
                <span v-else>-</span>
              </Table.Td>
              <Table.Td>
                <Badge v-if="item.ownership" size="sm">{{ item.ownership.label }}</Badge>
                <span v-else>-</span>
              </Table.Td>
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
              :title="item.company_name"
              :subtitle="item.short_name ?? undefined"
            >
              <template #status>
                <Badge size="sm" :variant="item.is_active ? 'soft-success' : 'soft-secondary'">
                  {{ item.is_active ? "Aktif" : "Nonaktif" }}
                </Badge>
              </template>

              <div class="flex flex-wrap gap-2">
                <Badge
                  v-if="item.transport_capability"
                  size="sm"
                  :variant="capabilityBadgeVariant(item.transport_capability.value)"
                >
                  {{ item.transport_capability.label }}
                </Badge>
                <Badge v-if="item.ownership" size="sm">{{ item.ownership.label }}</Badge>
              </div>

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

      <TransporterFormModal
        :open="formModal.isOpen.value"
        :mode="formModal.mode.value"
        :item="formModal.selectedItem.value"
        @close="formModal.isOpen.value = false"
        @success="handleFormSuccess"
      />

      <DeleteRecordDialog
        :open="deleteDialog.isOpen.value"
        :title="deleteDialog.conflict.value ? 'Transporter Tidak Dapat Dihapus' : 'Hapus Transporter'"
        :loading="deleteDialog.isLoading.value"
        :show-confirm="!deleteDialog.conflict.value"
        :cancel-text="deleteDialog.conflict.value ? 'Tutup' : 'Batal'"
        @close="closeDeleteDialog"
        @confirm="submitDelete"
      >
        <template v-if="deleteDialog.conflict.value">
          <p class="mt-2 text-body">{{ deleteDialog.conflict.value.message }}</p>
          <ul v-if="deleteDialog.conflict.value.dependents" class="mt-2 pl-5 text-body list-disc">
            <li>Personel: {{ deleteDialog.conflict.value.dependents.personnels }}</li>
            <li>Kapal: {{ deleteDialog.conflict.value.dependents.vessels }}</li>
            <li>Truk: {{ deleteDialog.conflict.value.dependents.trucks }}</li>
          </ul>
          <p class="mt-2 text-body">Hapus atau pindahkan data tersebut terlebih dahulu.</p>
        </template>
      </DeleteRecordDialog>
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
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";

import TransporterFormModal from "./Form.vue";
import type { Transporter, TransporterDependents } from "./types";
import type { DeleteConflict, FormMode } from "../types";

const transporterApi = createResourceApi("/transporters");
const { success, error } = useNotification();

const table = {
  allRows: ref<Transporter[]>([]),
  searchQuery: ref(""),
  perPage: ref(10),
  currentPage: ref(1),
  loading: ref(false),
};

const filters = { isActive: ref<"" | "active" | "inactive">("") };

const formModal = { isOpen: ref(false), mode: ref<FormMode>("create"), selectedItem: ref<Transporter | null>(null) };

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  targetId: ref<number | null>(null),
  conflict: ref<DeleteConflict<TransporterDependents> | null>(null),
};

const activeFilterCount = computed(() => (filters.isActive.value ? 1 : 0));

const statusOptions: SelectOption[] = [
  { value: "active", label: "Aktif" },
  { value: "inactive", label: "Nonaktif" },
];

const CAPABILITY_BADGE_VARIANTS: Record<string, "soft-info" | "dark" | "soft-primary"> = {
  VESSEL: "soft-info",
  TRUCK: "dark",
  VESSEL_TRUCK: "soft-primary",
};

function capabilityBadgeVariant(value: string) {
  return CAPABILITY_BADGE_VARIANTS[value] ?? "soft-secondary";
}

const filteredRows = computed(() => {
  const query = table.searchQuery.value.trim().toLowerCase();

  return table.allRows.value.filter((item) => {
    const matchesStatus =
      !filters.isActive.value || (filters.isActive.value === "active" ? item.is_active : !item.is_active);
    const matchesSearch =
      !query ||
      [item.company_name, item.short_name].some((value) =>
        String(value ?? "")
          .toLowerCase()
          .includes(query),
      );

    return matchesStatus && matchesSearch;
  });
});

const totalRecords = computed(() => filteredRows.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / table.perPage.value)));

const paginatedRows = computed(() => {
  const start = (table.currentPage.value - 1) * table.perPage.value;
  return filteredRows.value.slice(start, start + table.perPage.value);
});

watch([table.searchQuery, filters.isActive], debounce(resetToFirstPage, 300));
watch(table.perPage, resetToFirstPage);

onMounted(() => {
  fetchData();
});

async function fetchData() {
  table.loading.value = true;

  try {
    const { data } = await transporterApi.getAll({ as_list: true });
    table.allRows.value = data.data;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data transporter");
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

function resetFilters() {
  filters.isActive.value = "";
}

function openCreate() {
  formModal.mode.value = "create";
  formModal.selectedItem.value = null;
  formModal.isOpen.value = true;
}

function openEdit(item: Transporter) {
  formModal.mode.value = "edit";
  formModal.selectedItem.value = item;
  formModal.isOpen.value = true;
}

function handleFormSuccess(data: Transporter, mode: FormMode) {
  syncRow(data, mode);
  formModal.isOpen.value = false;
  fetchData();
}

function syncRow(data: Transporter, mode: FormMode) {
  if (mode === "create") {
    table.allRows.value.unshift(data);
    return;
  }

  const index = table.allRows.value.findIndex((item) => item.id === data.id);
  if (index !== -1) table.allRows.value[index] = data;
}

function confirmDelete(id: number) {
  deleteDialog.targetId.value = id;
  deleteDialog.conflict.value = null;
  deleteDialog.isOpen.value = true;
}

async function submitDelete() {
  if (!deleteDialog.targetId.value) return;

  deleteDialog.isLoading.value = true;

  try {
    await transporterApi.destroy(deleteDialog.targetId.value);

    table.allRows.value = table.allRows.value.filter((item) => item.id !== deleteDialog.targetId.value);

    if (table.currentPage.value > totalPages.value) {
      table.currentPage.value = totalPages.value;
    }

    deleteDialog.isOpen.value = false;
    success("Berhasil", "Transporter berhasil dihapus.");
  } catch (e: any) {
    if (e.response?.status === 409) {
      deleteDialog.conflict.value = {
        message: e.response.data.message,
        dependents: e.response.data.dependents ?? null,
      };
    } else {
      deleteDialog.isOpen.value = false;
      error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
    }
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

function closeDeleteDialog() {
  deleteDialog.isOpen.value = false;
  deleteDialog.conflict.value = null;
  deleteDialog.targetId.value = null;
}
</script>
