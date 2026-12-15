<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Jenis Dokumen Customer"
        description="Kelola master jenis dokumen legal customer (NIB, NPWP, Sertifikat, dst)."
      >
        <template #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <DataTable
        min-width="840px"
        numbered
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="documentTypes.length === 0"
        :colspan="5"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        search-placeholder="Cari kode / nama jenis dokumen..."
        loading-text="Memuat data jenis dokumen..."
        empty-description="Belum ada jenis dokumen untuk ditampilkan."
        @page-change="goToPage"
      >
        <template #head>
          <Table.Th class="w-72">Kode</Table.Th>
          <Table.Th>Nama Jenis Dokumen</Table.Th>
          <Table.Th class="w-36 text-center">Status</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(item, idx) in documentTypes" :key="item.id" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />
            <Table.Td class="text-body-strong">
              <div class="inline-flex items-center gap-2">
                <Badge v-if="item.category" size="sm" :variant="categoryBadgeVariant(item.category)">
                  {{ item.category }}
                </Badge>
                <span class="font-mono">{{ item.code }}</span>
              </div>
            </Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="item.name">{{ item.name }}</span>
            </Table.Td>
            <Table.Td class="text-center">
              <Badge size="sm" :variant="statusBadgeVariant(item.is_active)">
                {{ item.is_active ? "Active" : "Inactive" }}
              </Badge>
            </Table.Td>
            <Table.Td class="text-center">
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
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
            v-for="item in documentTypes"
            :key="item.id"
            :title="item.name"
            :subtitle="item.code"
            :fields="documentTypeFields(item)"
          >
            <template #status>
              <Badge size="sm" :variant="statusBadgeVariant(item.is_active)">
                {{ item.is_active ? "Active" : "Inactive" }}
              </Badge>
            </template>

            <template #actions>
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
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

      <CustomerDocumentTypeFormModal
        :open="formModal"
        :mode="formMode"
        :item="selectedDocumentType"
        @close="formModal = false"
        @success="handleFormSuccess"
      />

      <DeleteRecordDialog
        :open="deleteModal"
        title="Hapus Jenis Dokumen Customer"
        :loading="deleteLoading"
        @close="closeDeleteModal"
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
import CustomerDocumentTypeFormModal from "./Form.vue";

import { createResourceApi } from "@/utils/resourceApi";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";

type CustomerDocumentTypeRow = { id: number; code: string; name: string; is_active: boolean; category: string | null };

const categoryBadgeVariants: Record<string, BadgeVariant> = { onboarding: "soft-info", lcr: "soft-success" };

function categoryBadgeVariant(category: string | null): BadgeVariant {
  return (category && categoryBadgeVariants[category]) || "soft-secondary";
}

function statusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? "soft-success" : "soft-secondary";
}

function documentTypeFields(item: CustomerDocumentTypeRow): DataCardField[] {
  return [{ label: "Kategori", value: item.category ?? "-" }];
}

const customerDocumentTypeApi = createResourceApi("/customer-document-types");
const { success, error } = useNotification();

const allDocumentTypes = ref<CustomerDocumentTypeRow[]>([]);

const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const loading = ref(false);

const formModal = ref(false);
const formMode = ref<"create" | "edit">("create");
const selectedDocumentType = ref<CustomerDocumentTypeRow | null>(null);

const deleteModal = ref(false);
const deleteLoading = ref(false);
const deleteTarget = ref<number | null>(null);

onMounted(() => {
  fetchData();
});

watch(searchQuery, debounce(resetToFirstPage, 300));
watch(perPage, resetToFirstPage);

const filteredDocumentTypes = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  if (!query) return allDocumentTypes.value;

  return allDocumentTypes.value.filter((item) => {
    return [item.code, item.name, item.category, item.is_active ? "active" : "inactive"].some((value) =>
      String(value || "")
        .toLowerCase()
        .includes(query),
    );
  });
});

const totalRecords = computed(() => filteredDocumentTypes.value.length);

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(totalRecords.value / perPage.value));
});

const documentTypes = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;

  return filteredDocumentTypes.value.slice(start, start + perPage.value);
});

async function fetchData() {
  loading.value = true;

  try {
    const { data } = await customerDocumentTypeApi.getAll({ as_list: true });

    allDocumentTypes.value = Array.isArray(data) ? data : [];
    currentPage.value = 1;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data jenis dokumen customer");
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
  selectedDocumentType.value = null;
  formModal.value = true;
}

function openEdit(target: CustomerDocumentTypeRow) {
  formMode.value = "edit";
  selectedDocumentType.value = target;
  formModal.value = true;
}

function handleFormSuccess(data: CustomerDocumentTypeRow, mode: "create" | "edit") {
  syncDocumentType(data, mode);
  formModal.value = false;
}

function syncDocumentType(data: CustomerDocumentTypeRow, mode: "create" | "edit") {
  if (mode === "create") {
    allDocumentTypes.value.unshift(data);
    return;
  }

  const index = allDocumentTypes.value.findIndex((item) => item.id === data.id);

  if (index !== -1) {
    allDocumentTypes.value[index] = data;
  }
}

function confirmDelete(id: number) {
  deleteTarget.value = id;
  deleteModal.value = true;
}

function closeDeleteModal() {
  deleteModal.value = false;
  deleteTarget.value = null;
}

async function submitDelete() {
  if (!deleteTarget.value) return;

  deleteLoading.value = true;

  try {
    await customerDocumentTypeApi.destroy(deleteTarget.value);

    allDocumentTypes.value = allDocumentTypes.value.filter((item) => item.id !== deleteTarget.value);

    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value;
    }

    closeDeleteModal();
    success("Berhasil", "Jenis dokumen customer berhasil dihapus.");
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteLoading.value = false;
  }
}
</script>
