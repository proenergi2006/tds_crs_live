<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Branch" description="Daftar Branch beserta inisial untuk penomoran dokumen.">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Branch
          </Button>
        </template>
      </PageHeader>

      <DataTable
        min-width="840px"
        numbered
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="cabangs.length === 0"
        :colspan="6"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari nama atau inisial"
        loading-text="Memuat data Branch..."
        :empty-description="emptyDescription"
        @page-change="goToPage"
      >
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Status</div>

              <FormSelect v-model="filters.isActive.value">
                <option value="">Semua</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
              </FormSelect>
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
          <Table.Th>Nama</Table.Th>
          <Table.Th class="w-40">Inisial Cabang</Table.Th>
          <Table.Th class="w-40">Inisial Segel</Table.Th>
          <Table.Th class="w-36 text-center">Status</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(row, idx) in cabangs" :key="row.id_cabang" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="text-body-strong line-clamp-2" :title="row.nama_cabang">{{ row.nama_cabang }}</div>
            </Table.Td>

            <Table.Td class="num-sm">
              {{ row.inisial_cabang || "-" }}
            </Table.Td>

            <Table.Td class="num-sm">
              {{ row.inisial_segel || "-" }}
            </Table.Td>

            <Table.Td class="text-center">
              <Badge size="sm" :variant="statusBadgeVariant(row.is_active)">
                {{ row.is_active ? "Aktif" : "Nonaktif" }}
              </Badge>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions
                v-if="canManage"
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(row) }"
                :actions="rowActions(row)"
              />
              <span v-else>-</span>
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard v-for="row in cabangs" :key="row.id_cabang" :title="row.nama_cabang" :fields="cabangFields(row)">
            <template #status>
              <Badge size="sm" :variant="statusBadgeVariant(row.is_active)">
                {{ row.is_active ? "Aktif" : "Nonaktif" }}
              </Badge>
            </template>

            <template v-if="canManage" #actions>
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(row) }"
                :actions="rowActions(row)"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <CabangFormModal
        :open="formModal.isOpen.value"
        :mode="formModal.mode.value"
        :item="formModal.target.value"
        @close="formModal.isOpen.value = false"
        @success="handleFormSuccess"
      />

      <ConfirmDialog
        :open="activeDialog.isOpen.value"
        :title="activeDialog.target.value?.is_active ? 'Nonaktifkan Branch' : 'Aktifkan Branch'"
        :description="
          activeDialog.target.value?.is_active
            ? `${activeDialog.target.value?.nama_cabang} akan ditandai nonaktif. Data yang sudah ada tidak berubah.`
            : `${activeDialog.target.value?.nama_cabang} akan ditandai aktif kembali.`
        "
        :confirm-text="activeDialog.target.value?.is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"
        :variant="activeDialog.target.value?.is_active ? 'danger' : 'success'"
        :loading="activeDialog.isLoading.value"
        @close="cancelActive"
        @confirm="submitActive"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import { FormSelect } from "@/components/Base/Form";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions, { type RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { createResourceApi } from "@/utils/resourceApi";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import type { ApiPaginatedResponse, ApiResponse, Cabang } from "@/types";

import CabangFormModal from "./Form.vue";

const auth = useAuthStore();
const { success, error: notifyError } = useNotification();
const cabangApi = createResourceApi("/cabangs");

const cabangs = ref<Cabang[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const totalPages = ref(1);
const totalRecords = ref(0);
const loading = ref(false);

const formModal = { isOpen: ref(false), mode: ref<"create" | "edit">("create"), target: ref<Cabang | null>(null) };

const activeDialog = { isOpen: ref(false), isLoading: ref(false), target: ref<Cabang | null>(null) };

const filters = { isActive: ref<"" | "1" | "0">("") };

const canManage = computed<boolean>(() => auth.can("master-data.cabang.manage"));

const activeFilterCount = computed<number>(() => (filters.isActive.value ? 1 : 0));

const emptyDescription = computed<string>(() =>
  activeFilterCount.value > 0 || searchQuery.value ? "Tidak ada Branch untuk filter ini." : "Belum ada Branch.",
);

watch(
  searchQuery,
  debounce(() => fetchData(1), 300),
);
watch(perPage, () => fetchData(1));
watch(filters.isActive, () => fetchData(1));

onMounted(() => fetchData(1));

async function fetchData(page = 1): Promise<void> {
  loading.value = true;
  try {
    const { data }: { data: ApiPaginatedResponse<Cabang> } = await cabangApi.getAll({
      page,
      per_page: perPage.value,
      search: searchQuery.value || undefined,
      is_active: filters.isActive.value || undefined,
    });
    cabangs.value = data.data ?? [];
    currentPage.value = data.meta.current_page ?? 1;
    totalPages.value = data.meta.last_page ?? 1;
    totalRecords.value = data.meta.total ?? cabangs.value.length;
  } catch (e: unknown) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat data Branch."));
  } finally {
    loading.value = false;
  }
}

function goToPage(page: number): void {
  if (page < 1 || page > totalPages.value) return;
  fetchData(page);
}

function resetFilters(): void {
  filters.isActive.value = "";
}

function openCreate(): void {
  formModal.mode.value = "create";
  formModal.target.value = null;
  formModal.isOpen.value = true;
}

function openEdit(row: Cabang): void {
  formModal.mode.value = "edit";
  formModal.target.value = row;
  formModal.isOpen.value = true;
}

async function handleFormSuccess(): Promise<void> {
  formModal.isOpen.value = false;
  await fetchData(currentPage.value);
}

function openActiveConfirm(row: Cabang): void {
  activeDialog.target.value = row;
  activeDialog.isOpen.value = true;
}

function cancelActive(): void {
  activeDialog.isOpen.value = false;
  activeDialog.target.value = null;
}

async function submitActive(): Promise<void> {
  const target = activeDialog.target.value;
  if (!target) return;

  activeDialog.isLoading.value = true;
  try {
    const { data }: { data: ApiResponse<Cabang> } = await axios.patch(`/api/cabangs/${target.id_cabang}/active`, {
      is_active: !target.is_active,
    });
    activeDialog.isOpen.value = false;
    activeDialog.target.value = null;
    success("Berhasil", data.message);
    await fetchData(currentPage.value);
  } catch (e: unknown) {
    activeDialog.isOpen.value = false;
    activeDialog.target.value = null;
    notifyError("Gagal", actionErrorMessage(e, "Gagal mengubah status Branch."));
  } finally {
    activeDialog.isLoading.value = false;
  }
}

function statusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? "soft-success" : "soft-secondary";
}

function cabangFields(row: Cabang): DataCardField[] {
  return [
    { label: "Inisial cabang", value: row.inisial_cabang || "-" },
    { label: "Inisial segel", value: row.inisial_segel || "-" },
  ];
}

function rowActions(row: Cabang): RowAction[] {
  return [
    {
      key: "toggle-active",
      label: row.is_active ? "Nonaktifkan" : "Aktifkan",
      icon: row.is_active ? "UserX" : "UserCheck",
      danger: row.is_active,
      onClick: () => openActiveConfirm(row),
    },
  ];
}
</script>
