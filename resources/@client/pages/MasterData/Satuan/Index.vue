<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Master Satuan" description="Kelola data satuan produk">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <DataTable
        min-width="760px"
        numbered
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="satuans.length === 0"
        :colspan="canManage ? 5 : 4"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        search-placeholder="Cari satuan..."
        loading-text="Memuat data satuan..."
        empty-description="Belum ada satuan untuk ditampilkan."
        @page-change="goToPage"
      >
        <template #head>
          <Table.Th class="w-60">Nama Satuan</Table.Th>
          <Table.Th>Deskripsi</Table.Th>
          <Table.Th class="w-28 text-center">Status</Table.Th>
          <Table.Th v-if="canManage" class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(item, idx) in satuans" :key="item.id_satuan" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />
            <Table.Td>
              <span class="line-clamp-2" :title="item.nama_satuan">{{ item.nama_satuan }}</span>
            </Table.Td>
            <Table.Td class="text-ink-secondary">
              <span class="line-clamp-2" :title="item.deskripsi || '-'">{{ item.deskripsi || "-" }}</span>
            </Table.Td>
            <Table.Td class="text-center">
              <Badge size="sm" :variant="statusBadgeVariant(item.is_active)">
                {{ item.is_active ? "Active" : "Inactive" }}
              </Badge>
            </Table.Td>
            <Table.Td v-if="canManage" class="text-center">
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                :actions="[
                  {
                    key: 'delete',
                    label: 'Hapus',
                    icon: 'Trash2',
                    danger: true,
                    onClick: () => confirmDelete(item.id_satuan),
                  },
                ]"
              />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="item in satuans"
            :key="item.id_satuan"
            :title="item.nama_satuan"
            :fields="satuanFields(item)"
          >
            <template #status>
              <Badge size="sm" :variant="statusBadgeVariant(item.is_active)">
                {{ item.is_active ? "Active" : "Inactive" }}
              </Badge>
            </template>

            <template v-if="canManage" #actions>
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                :actions="[
                  {
                    key: 'delete',
                    label: 'Hapus',
                    icon: 'Trash2',
                    danger: true,
                    onClick: () => confirmDelete(item.id_satuan),
                  },
                ]"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <SatuanFormModal
        :open="formModal"
        :mode="formMode"
        :item="selectedSatuan"
        @close="formModal = false"
        @success="handleFormSuccess"
      />

      <DeleteRecordDialog
        :open="deleteModal"
        title="Hapus Satuan"
        :loading="deleteLoading"
        @close="deleteModal = false"
        @confirm="submitDelete"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from "vue";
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
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SatuanFormModal from "./Form.vue";

import { createResourceApi } from "@/utils/resourceApi.js";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";

const satuanApi = createResourceApi("/satuans");
const auth = useAuthStore();
const { success, error } = useNotification();

const allSatuans = ref<any[]>([]);

const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const loading = ref(false);

const formModal = ref(false);
const formMode = ref<"create" | "edit">("create");
const selectedSatuan = ref<any | null>(null);

const deleteModal = ref(false);
const deleteLoading = ref(false);
const deleteTarget = ref<number | null>(null);

const canManage = computed(() => auth.can("master-data.manage"));

onMounted(() => {
  fetchData();
});

watch(searchQuery, debounce(resetToFirstPage, 300));
watch(perPage, resetToFirstPage);

const filteredSatuans = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  if (!query) return allSatuans.value;

  return allSatuans.value.filter((item) => {
    return [item.nama_satuan, item.deskripsi, item.is_active ? "active" : "inactive"].some((value) =>
      String(value || "")
        .toLowerCase()
        .includes(query),
    );
  });
});

const totalRecords = computed(() => filteredSatuans.value.length);

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(totalRecords.value / perPage.value));
});

const satuans = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;

  return filteredSatuans.value.slice(start, start + perPage.value);
});

function statusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? "soft-success" : "soft-secondary";
}

function satuanFields(item: any): DataCardField[] {
  return [{ label: "Deskripsi", value: item.deskripsi || "-", wide: true }];
}

async function fetchData() {
  loading.value = true;

  try {
    const { data } = await satuanApi.getAll({ as_list: true });

    allSatuans.value = Array.isArray(data) ? data : [];
    currentPage.value = 1;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data");
  } finally {
    loading.value = false;
  }
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return;
  currentPage.value = page;
}

function resetToFirstPage() {
  currentPage.value = 1;
}

function openCreate() {
  formMode.value = "create";
  selectedSatuan.value = null;
  formModal.value = true;
}

function openEdit(target: any) {
  formMode.value = "edit";
  selectedSatuan.value = target;
  formModal.value = true;
}

function handleFormSuccess(data: any, mode: "create" | "edit") {
  syncSatuan(data, mode);
  formModal.value = false;
}

function syncSatuan(data: any, mode: "create" | "edit") {
  if (mode === "create") {
    allSatuans.value.unshift(data);
    return;
  }

  const index = allSatuans.value.findIndex((item) => item.id_satuan === data.id_satuan);

  if (index !== -1) {
    allSatuans.value[index] = data;
  }
}

function confirmDelete(id: number) {
  deleteTarget.value = id;
  deleteModal.value = true;
}

async function submitDelete() {
  if (!deleteTarget.value) return;

  deleteLoading.value = true;

  try {
    await satuanApi.destroy(deleteTarget.value);

    allSatuans.value = allSatuans.value.filter((item) => item.id_satuan !== deleteTarget.value);

    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value;
    }

    deleteModal.value = false;
    success("Berhasil", "Satuan berhasil dihapus.");
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteLoading.value = false;
    deleteTarget.value = null;
  }
}
</script>
