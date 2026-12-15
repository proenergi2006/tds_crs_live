<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Master Produk" description="Kelola data produk">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <DataTable
        min-width="1080px"
        numbered
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="produks.length === 0"
        :colspan="canManage ? 7 : 6"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        :active-filter-count="activeFilterCount"
        search-placeholder="Cari produk..."
        loading-text="Memuat data produk..."
        empty-description="Belum ada produk untuk ditampilkan."
        @page-change="goToPage"
      >
        <template #filters>
          <div class="space-y-4 p-1">
            <div>
              <div class="px-3 pt-1 pb-2 text-overline">Jenis</div>

              <FormSelect v-model="filterJenis">
                <option value="">Semua Jenis</option>
                <option v-for="jenis in jenisOptions" :key="jenis.id" :value="jenis.id">
                  {{ jenis.name }}
                </option>
              </FormSelect>
            </div>

            <div>
              <div class="px-3 pb-2 text-overline">Ukuran</div>

              <FormSelect v-model="filterUkuran">
                <option value="">Semua Ukuran</option>
                <option v-for="ukuran in ukuranOptions" :key="ukuran.id" :value="ukuran.id">
                  {{ ukuran.name }}
                </option>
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
                Clear Filter
              </Button>
            </div>
          </div>
        </template>

        <template #head>
          <Table.Th class="w-56">Nama Produk</Table.Th>
          <Table.Th class="w-40">Merk Dagang</Table.Th>
          <Table.Th>Ukuran</Table.Th>
          <Table.Th class="w-36">Jenis</Table.Th>
          <Table.Th class="w-32 text-center">Status</Table.Th>
          <Table.Th v-if="canManage" class="w-36 text-center">Aksi</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(item, idx) in produks" :key="item.id_produk" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />
            <Table.Td>
              <span class="block text-body-strong line-clamp-2" :title="item.nama_produk">{{ item.nama_produk }}</span>
              <p v-if="item.deskripsi" class="text-body line-clamp-2" :title="item.deskripsi">{{ item.deskripsi }}</p>
            </Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="item.merk_dagang || '-'">{{ item.merk_dagang || "-" }}</span>
            </Table.Td>
            <Table.Td>
              {{ item.ukuran?.nama_ukuran || "-" }}
            </Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="item.jenis?.nama || '-'">{{ item.jenis?.nama || "-" }}</span>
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
                    onClick: () => confirmDelete(item.id_produk),
                  },
                ]"
              />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="item in produks"
            :key="item.id_produk"
            :title="item.nama_produk"
            :fields="produkFields(item)"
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
                    onClick: () => confirmDelete(item.id_produk),
                  },
                ]"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>

      <FormModal
        :open="formModal"
        :mode="formMode"
        :item="selectedProduk"
        @close="formModal = false"
        @success="handleFormSuccess"
      />

      <DeleteRecordDialog
        :open="deleteModal"
        title="Hapus Produk"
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
import { FormSelect } from "@/components/Base/Form";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import FormModal from "./Form.vue";

import { createResourceApi } from "@/utils/resourceApi.js";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";

const produkApi = createResourceApi("/produks");
const auth = useAuthStore();
const { success, error } = useNotification();

const allProduks = ref<any[]>([]);

const searchQuery = ref("");
const filterJenis = ref("");
const filterUkuran = ref("");
const perPage = ref(10);
const currentPage = ref(1);
const loading = ref(false);

const formModal = ref(false);
const formMode = ref<"create" | "edit">("create");
const selectedProduk = ref<any | null>(null);

const deleteModal = ref(false);
const deleteLoading = ref(false);
const deleteTarget = ref<number | null>(null);

const canManage = computed(() => auth.can("master-data.manage"));

onMounted(() => {
  fetchData();
});

watch([searchQuery, filterJenis, filterUkuran], debounce(resetToFirstPage, 300));
watch(perPage, resetToFirstPage);

const jenisOptions = computed(() => {
  const options = new Map<string, string>();

  allProduks.value.forEach((item) => {
    const id = item.jenis?.id_jenis;
    const name = item.jenis?.nama;

    if (id && name) {
      options.set(String(id), name);
    }
  });

  return Array.from(options.entries()).map(([id, name]) => ({ id, name }));
});

const ukuranOptions = computed(() => {
  const options = new Map<string, string>();

  allProduks.value.forEach((item) => {
    const id = item.ukuran?.id_ukuran;
    const name = item.ukuran?.nama_ukuran;
    const satuan = item.ukuran?.satuan?.nama_satuan;

    if (id && name) {
      options.set(String(id), satuan ? `${name} ${satuan}` : name);
    }
  });

  return Array.from(options.entries()).map(([id, name]) => ({ id, name }));
});

const activeFilterCount = computed(() => {
  return [filterJenis.value, filterUkuran.value].filter(Boolean).length;
});

const filteredProduks = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  return allProduks.value.filter((item) => {
    const matchesJenis = !filterJenis.value || String(item.jenis?.id_jenis || "") === filterJenis.value;

    const matchesUkuran = !filterUkuran.value || String(item.ukuran?.id_ukuran || "") === filterUkuran.value;

    const matchesSearch =
      !query ||
      [
        item.nama_produk,
        item.merk_dagang,
        item.deskripsi,
        item.ukuran?.nama_ukuran,
        item.ukuran?.satuan?.nama_satuan,
        item.jenis?.nama,
        item.is_active ? "active" : "inactive",
      ].some((value) =>
        String(value || "")
          .toLowerCase()
          .includes(query),
      );

    return matchesJenis && matchesUkuran && matchesSearch;
  });
});

const totalRecords = computed(() => filteredProduks.value.length);

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(totalRecords.value / perPage.value));
});

const produks = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;

  return filteredProduks.value.slice(start, start + perPage.value);
});

async function fetchData() {
  loading.value = true;

  try {
    const { data } = await produkApi.getAll({ as_list: true });

    allProduks.value = Array.isArray(data) ? data : [];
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

function statusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? "soft-success" : "soft-secondary";
}

function produkFields(item: any): DataCardField[] {
  const fields: DataCardField[] = [
    { label: "Merk dagang", value: item.merk_dagang || "-" },
    { label: "Ukuran", value: item.ukuran?.nama_ukuran || "-" },
    { label: "Jenis", value: item.jenis?.nama || "-" },
  ];

  if (item.deskripsi) fields.push({ label: "Deskripsi", value: item.deskripsi, wide: true });

  return fields;
}

function resetFilters() {
  filterJenis.value = "";
  filterUkuran.value = "";
}

function openCreate() {
  formMode.value = "create";
  selectedProduk.value = null;
  formModal.value = true;
}

function openEdit(target: any) {
  formMode.value = "edit";
  selectedProduk.value = target;
  formModal.value = true;
}

function handleFormSuccess(data: any, mode: "create" | "edit") {
  syncProduk(data, mode);
  formModal.value = false;
}

function syncProduk(data: any, mode: "create" | "edit") {
  if (mode === "create") {
    allProduks.value.unshift(data);
    return;
  }

  const index = allProduks.value.findIndex((item) => item.id_produk === data.id_produk);

  if (index !== -1) {
    allProduks.value[index] = data;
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
    await produkApi.destroy(deleteTarget.value);

    allProduks.value = allProduks.value.filter((item) => item.id_produk !== deleteTarget.value);

    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value;
    }

    deleteModal.value = false;
    success("Berhasil", "Produk berhasil dihapus.");
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteLoading.value = false;
    deleteTarget.value = null;
  }
}
</script>
