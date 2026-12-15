<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="Approval Template"
        description="Kelola urutan step & role approval yang dipakai alur verifikasi customer."
      >
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Template
          </Button>
        </template>
      </PageHeader>

      <DataTable
        min-width="840px"
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="templates.length === 0"
        :colspan="5"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        search-placeholder="Cari kode / nama template..."
        loading-text="Memuat data approval template..."
        empty-description="Belum ada approval template untuk ditampilkan."
        @page-change="goToPage"
      >
        <template #head>
          <Table.Th class="w-52">Kode</Table.Th>
          <Table.Th>Nama Template</Table.Th>
          <Table.Th class="w-36 text-center">Jumlah Step</Table.Th>
          <Table.Th class="w-36 text-center">Status</Table.Th>
          <Table.Th class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="item in templates" :key="item.id_template" class="hover:bg-subtle transition">
            <Table.Td class="text-body-strong font-mono">
              {{ item.code }}
            </Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="item.name">{{ item.name }}</span>
            </Table.Td>
            <Table.Td class="num-sm text-center">
              {{ item.steps_count }}
            </Table.Td>
            <Table.Td class="text-center">
              <Badge size="sm" :variant="statusBadgeVariant(item.is_active)">
                {{ item.is_active ? "Active" : "Inactive" }}
              </Badge>
            </Table.Td>
            <Table.Td class="text-center">
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                :actions="
                  canManage
                    ? [
                        {
                          key: 'delete',
                          label: 'Hapus',
                          icon: 'Trash2',
                          danger: true,
                          onClick: () => confirmDelete(item.id_template),
                        },
                      ]
                    : []
                "
              />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="item in templates"
            :key="item.id_template"
            :title="item.name"
            :subtitle="item.code"
            :fields="templateFields(item)"
          >
            <template #status>
              <Badge size="sm" :variant="statusBadgeVariant(item.is_active)">
                {{ item.is_active ? "Active" : "Inactive" }}
              </Badge>
            </template>

            <template #actions>
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                :actions="
                  canManage
                    ? [
                        {
                          key: 'delete',
                          label: 'Hapus',
                          icon: 'Trash2',
                          danger: true,
                          onClick: () => confirmDelete(item.id_template),
                        },
                      ]
                    : []
                "
              />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <DeleteRecordDialog
        :open="deleteModal"
        title="Hapus Approval Template"
        description="Template yang masih punya riwayat siklus persetujuan tidak akan bisa dihapus."
        :loading="deleteLoading"
        @close="deleteModal = false"
        @confirm="submitDelete"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { debounce } from "lodash";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";

import { createResourceApi } from "@/utils/resourceApi";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";

type ApprovalTemplateRow = { id_template: number; code: string; name: string; is_active: boolean; steps_count: number };

const approvalTemplateApi = createResourceApi("/approval-templates");
const { success, error } = useNotification();
const auth = useAuthStore();
const router = useRouter();

const allTemplates = ref<ApprovalTemplateRow[]>([]);
const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const loading = ref(false);

const deleteModal = ref(false);
const deleteLoading = ref(false);
const deleteTarget = ref<number | null>(null);

const canManage = computed(() => auth.can("approval-template.manage"));

onMounted(() => {
  fetchData();
});

watch(searchQuery, debounce(resetToFirstPage, 300));
watch(perPage, resetToFirstPage);

const filteredTemplates = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  if (!query) return allTemplates.value;

  return allTemplates.value.filter((item) => {
    return [item.code, item.name].some((value) =>
      String(value || "")
        .toLowerCase()
        .includes(query),
    );
  });
});

const totalRecords = computed(() => filteredTemplates.value.length);

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(totalRecords.value / perPage.value));
});

const templates = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;

  return filteredTemplates.value.slice(start, start + perPage.value);
});

function statusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? "soft-success" : "soft-secondary";
}

function templateFields(item: ApprovalTemplateRow): DataCardField[] {
  return [{ label: "Jumlah step", value: item.steps_count }];
}

async function fetchData() {
  loading.value = true;

  try {
    const { data } = await approvalTemplateApi.getAll({ as_list: true });

    allTemplates.value = Array.isArray(data) ? data : [];
    currentPage.value = 1;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data approval template");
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
  router.push({ name: "approval-templates-create" });
}

function openEdit(target: ApprovalTemplateRow) {
  router.push({ name: "approval-templates-edit", params: { id: target.id_template } });
}

function confirmDelete(id: number) {
  deleteTarget.value = id;
  deleteModal.value = true;
}

async function submitDelete() {
  if (!deleteTarget.value) return;

  deleteLoading.value = true;

  try {
    await approvalTemplateApi.destroy(deleteTarget.value);

    allTemplates.value = allTemplates.value.filter((item) => item.id_template !== deleteTarget.value);

    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value;
    }

    deleteModal.value = false;
    success("Berhasil", "Approval template berhasil dihapus.");
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteLoading.value = false;
    deleteTarget.value = null;
  }
}
</script>
