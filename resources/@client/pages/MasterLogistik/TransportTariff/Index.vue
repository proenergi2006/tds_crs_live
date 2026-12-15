<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="index" title="Transport Tariff" description="Kelola data tarif angkutan kapal dan truck">
        <template v-if="canManage" #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Tambah Data Baru
          </Button>
        </template>
      </PageHeader>

      <div>
        <DataTable min-width="1600px" v-model:search="table.searchQuery.value" :loading="table.loading.value"
          :empty="filteredRows.length === 0" :colspan="columnCount" :show-footer="true" :paginated="false"
          :show-toolbar="true" :total="filteredRows.length" :active-filter-count="activeFilterCount"
          search-placeholder="Cari transport tariff..." loading-text="Memuat data transport tariff..."
          empty-description="Belum ada transport tariff untuk ditampilkan.">
          <template #filters="{ close }">
            <div class="space-y-4 p-1">
              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Jenis Angkutan</div>
                <FormSelect v-model="filters.transportType.value">
                  <option value="">Semua</option>
                  <option value="VESSEL">Kapal</option>
                  <option value="TRUCK">Truck</option>
                </FormSelect>
              </div>

              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Transporter</div>
                <TomSelect :model-value="filters.transporterId.value"
                  @update:model-value="(val) => { setFilterTransporter(val as string); close() }"
                  :options="{ placeholder: 'Cari transporter...', dropdownParent: 'body' }" class="w-full !box">
                  <option value="">Semua Transporter</option>
                  <option v-for="t in transporterOptions" :key="t.id" :value="t.id">{{ t.name }}</option>
                </TomSelect>
              </div>

              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Transport Area</div>
                <TomSelect :model-value="filters.transportAreaId.value"
                  @update:model-value="(val) => { setFilterTransportArea(val as string); close() }"
                  :options="{ placeholder: 'Cari transport area...', dropdownParent: 'body' }" class="w-full !box">
                  <option value="">Semua Area</option>
                  <option v-for="w in transportAreaOptions" :key="w.id" :value="w.id">{{ w.name }}</option>
                </TomSelect>
              </div>

              <div>
                <div class="px-3 pt-1 pb-2 text-overline">Status</div>
                <FormSelect v-model="filters.isActive.value">
                  <option value="">Semua</option>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </FormSelect>
              </div>

              <div class="pt-3 border-line border-t">
                <Button type="button" variant="outline-secondary" class="w-full" :disabled="activeFilterCount === 0"
                  @click="resetFilters">
                  Clear Filter
                </Button>
              </div>
            </div>
          </template>

          <template #head>
            <Table.Th>Transporter</Table.Th>
            <Table.Th class="w-28 text-center">Jenis</Table.Th>
            <Table.Th class="w-72">Transport Area</Table.Th>
            <Table.Th class="w-28">Volume</Table.Th>
            <Table.Th class="w-40 text-right">COGS/m³</Table.Th>
            <Table.Th class="w-40 text-right">Margin/m³</Table.Th>
            <Table.Th class="w-40 text-right">Harga Jual/m³</Table.Th>
            <Table.Th class="w-28 text-center">Status</Table.Th>
            <Table.Th v-if="canManage" class="w-36 text-center right-0 z-10 sticky bg-subtle table-frozen-edge">Aksi
            </Table.Th>
          </template>

          <template #body>
            <template v-for="group in groupedRows" :key="group.key">
              <Table.Tr v-for="(item, idx) in group.items" :key="item.id" class="group hover:bg-subtle transition">
                <Table.Td v-if="idx === 0" :rowspan="group.items.length" class="bg-surface align-top">
                  <span class="line-clamp-2" :title="group.name">{{ group.name }}</span>
                </Table.Td>
                <Table.Td class="text-center">
                  <Badge v-if="item.transport_type" size="sm"
                    :variant="item.transport_type.value === 'VESSEL' ? 'soft-info' : 'soft-primary'">{{
                      item.transport_type.label }}</Badge>
                  <span v-else>-</span>
                </Table.Td>
                <Table.Td><span class="line-clamp-2" :title="item.transport_area?.name ?? ''">{{
                  item.transport_area?.name ?? "-" }}</span></Table.Td>
                <Table.Td>{{ item.volume ? formatNumber(item.volume.volume) : "-" }}</Table.Td>
                <Table.Td class="text-right num-sm">{{ formatCurrency(item.rate) }}</Table.Td>
                <Table.Td class="text-right num-sm">{{ item.margin === null ? "-" : formatCurrency(item.margin) }}
                </Table.Td>
                <Table.Td class="text-right num-sm">
                  <Badge v-if="item.price === null" size="sm" variant="soft-warning">Belum siap dijual</Badge>
                  <template v-else>{{ formatCurrency(item.price) }}</template>
                </Table.Td>
                <Table.Td class="text-center">
                  <Badge size="sm" :variant="item.is_active ? 'soft-success' : 'soft-secondary'">
                    {{ item.is_active ? "Active" : "Inactive" }}
                  </Badge>
                </Table.Td>
                <Table.Td v-if="canManage"
                  class="text-center right-0 z-10 sticky bg-surface table-frozen-edge">
                  <RowActions :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                    :actions="[{ key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, onClick: () => confirmDelete(item.id) }]" />
                </Table.Td>
              </Table.Tr>
            </template>
          </template>

          <template #cards>
            <template v-for="group in groupedRows" :key="group.key">
              <DataCard v-for="item in group.items" :key="item.id" :title="group.name"
                :subtitle="item.transport_area?.name ?? '-'" :fields="tariffFields(item)">
                <template #status>
                  <Badge size="sm" :variant="item.is_active ? 'soft-success' : 'soft-secondary'">
                    {{ item.is_active ? "Active" : "Inactive" }}
                  </Badge>
                </template>

                <div v-if="item.transport_type || item.price === null" class="flex flex-wrap gap-2">
                  <Badge v-if="item.transport_type" size="sm"
                    :variant="item.transport_type.value === 'VESSEL' ? 'soft-info' : 'soft-primary'">{{
                      item.transport_type.label }}</Badge>
                  <Badge v-if="item.price === null" size="sm" variant="soft-warning">Belum siap dijual</Badge>
                </div>

                <template v-if="canManage" #actions>
                  <RowActions :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(item) }"
                    :actions="[{ key: 'delete', label: 'Hapus', icon: 'Trash2', danger: true, onClick: () => confirmDelete(item.id) }]" />
                </template>
              </DataCard>
            </template>
          </template>
        </DataTable>
      </div>

      <TransportTariffFormModal v-if="canManage" :open="formModal.isOpen.value" :mode="formModal.mode.value"
        :item="formModal.selectedItem.value" @close="formModal.isOpen.value = false" @success="handleFormSuccess" />

      <DeleteRecordDialog v-if="canManage" :open="deleteDialog.isOpen.value" title="Hapus Transport Tariff"
        :loading="deleteDialog.isLoading.value" @close="deleteDialog.isOpen.value = false" @confirm="submitDelete" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import TomSelect from "@/components/Base/TomSelect";
import { FormSelect } from "@/components/Base/Form";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import RowActions from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { createResourceApi } from "@/utils/resourceApi";
import { formatCurrency, formatNumber } from "@/utils/format";

import TransportTariffFormModal from "./Form.vue";
import type { TransportTariff, TransportType } from "./types";
import type { FormMode } from "../types";

const transportTariffApi = createResourceApi("/transport-tariffs");
const { success, error } = useNotification();
const auth = useAuthStore();
const canManage = computed(() => auth.can("logistik.master.manage"));

const table = {
  allRows: ref<TransportTariff[]>([]),
  searchQuery: ref(""),
  loading: ref(false),
};

const filters = {
  transportType: ref<"" | TransportType>(""),
  transporterId: ref(""),
  transportAreaId: ref(""),
  isActive: ref<"" | "active" | "inactive">(""),
};

const formModal = {
  isOpen: ref(false),
  mode: ref<FormMode>("create"),
  selectedItem: ref<TransportTariff | null>(null),
};

const deleteDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  targetId: ref<number | null>(null),
};

const transporterOptions = computed(() => {
  const options = new Map<string, string>();

  table.allRows.value.forEach((item) => {
    if (item.transporter) options.set(String(item.transporter.id), item.transporter.company_name);
  });

  return Array.from(options.entries()).map(([id, name]) => ({ id, name }));
});

const transportAreaOptions = computed(() => {
  const options = new Map<string, string>();

  table.allRows.value.forEach((item) => {
    if (item.transport_area) options.set(String(item.transport_area.id), item.transport_area.name);
  });

  return Array.from(options.entries()).map(([id, name]) => ({ id, name }));
});

const activeFilterCount = computed(() => {
  return [filters.transportType.value, filters.transporterId.value, filters.transportAreaId.value, filters.isActive.value].filter(
    Boolean,
  ).length;
});

const filteredRows = computed(() => {
  const query = table.searchQuery.value.trim().toLowerCase();

  return table.allRows.value.filter((item) => {
    const matchesType = !filters.transportType.value || item.transport_type?.value === filters.transportType.value;
    const matchesTransporter =
      !filters.transporterId.value || String(item.transporter?.id ?? "") === filters.transporterId.value;
    const matchesArea =
      !filters.transportAreaId.value || String(item.transport_area?.id ?? "") === filters.transportAreaId.value;
    const matchesStatus =
      !filters.isActive.value || (filters.isActive.value === "active" ? item.is_active : !item.is_active);
    const matchesSearch =
      !query ||
      [item.transporter?.company_name, item.transport_area?.name, item.volume?.volume].some((value) =>
        String(value ?? "").toLowerCase().includes(query),
      );

    return matchesType && matchesTransporter && matchesArea && matchesStatus && matchesSearch;
  });
});

const columnCount = computed(() => (canManage.value ? 9 : 8));

const groupedRows = computed(() => {
  const groups = new Map<string, { key: string; name: string; items: TransportTariff[] }>();

  filteredRows.value.forEach((item) => {
    const key = String(item.transporter?.id ?? "none");
    const group = groups.get(key) ?? {
      key,
      name: item.transporter?.company_name ?? "Tanpa Transporter",
      items: [],
    };

    group.items.push(item);
    groups.set(key, group);
  });

  return Array.from(groups.values())
    .sort((a, b) => a.name.localeCompare(b.name))
    .map((group) => ({
      ...group,
      items: [...group.items].sort((a, b) => (a.transport_area?.name ?? "").localeCompare(b.transport_area?.name ?? "")),
    }));
});

onMounted(() => {
  fetchData();
});

async function fetchData(): Promise<void> {
  table.loading.value = true;

  try {
    const { data }: { data: { data: TransportTariff[] } } = await transportTariffApi.getAll({ as_list: true });
    table.allRows.value = data.data;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat data transport tariff");
  } finally {
    table.loading.value = false;
  }
}

function setFilterTransporter(value: string) {
  filters.transporterId.value = value;
}

function setFilterTransportArea(value: string) {
  filters.transportAreaId.value = value;
}

function resetFilters() {
  filters.transportType.value = "";
  filters.transporterId.value = "";
  filters.transportAreaId.value = "";
  filters.isActive.value = "";
}

function openCreate() {
  formModal.mode.value = "create";
  formModal.selectedItem.value = null;
  formModal.isOpen.value = true;
}

function openEdit(item: TransportTariff) {
  formModal.mode.value = "edit";
  formModal.selectedItem.value = item;
  formModal.isOpen.value = true;
}

function handleFormSuccess(data: TransportTariff, mode: FormMode) {
  syncRow(data, mode);
  formModal.isOpen.value = false;
  fetchData();
}

function syncRow(data: TransportTariff, mode: FormMode) {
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
    await transportTariffApi.destroy(deleteDialog.targetId.value);

    table.allRows.value = table.allRows.value.filter((item) => item.id !== deleteDialog.targetId.value);

    deleteDialog.isOpen.value = false;
    success("Berhasil", "Transport Tariff berhasil dihapus.");
    fetchData();
  } catch (e: any) {
    error("Gagal menghapus", e.response?.data?.message ?? "Terjadi kesalahan saat menghapus data.");
  } finally {
    deleteDialog.isLoading.value = false;
    deleteDialog.targetId.value = null;
  }
}

function tariffFields(item: TransportTariff): DataCardField[] {
  return [
    { label: "Volume", value: item.volume ? formatNumber(item.volume.volume) : "-" },
    { label: "COGS/m³", value: formatCurrency(item.rate) },
    { label: "Margin/m³", value: item.margin === null ? "-" : formatCurrency(item.margin) },
    { label: "Harga jual/m³", value: item.price === null ? "-" : formatCurrency(item.price) },
  ];
}
</script>
