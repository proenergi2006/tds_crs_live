<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <PageHeader variant="index" title="Application Logs" description="Log terbaru dari aplikasi">
        <template #action>
          <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            <Combobox
              :model-value="selectedFile"
              :options="logFileOptions"
              placeholder="Cari file log..."
              size="sm"
              :clearable="false"
              class="w-full sm:min-w-[16rem]"
              @update:model-value="(val) => (selectedFile = String(val ?? ''))"
            />
            <Button
              variant="outline-secondary"
              class="inline-flex items-center gap-2"
              :disabled="loading"
              @click="fetchData"
            >
              <Lucide icon="RefreshCw" class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
              Refresh
            </Button>
          </div>
        </template>
      </PageHeader>

      <div>
        <DataTable
          v-model:search="searchQuery"
          v-model:per-page="perPage"
          :loading="loading"
          :empty="paginatedLogs.length === 0"
          :colspan="5"
          numbered
          :show-footer="true"
          :show-toolbar="true"
          :total="totalRecords"
          :current-page="currentPage"
          :total-pages="totalPages"
          search-placeholder="Cari pesan atau keyword..."
          loading-text="Memuat log aplikasi..."
          empty-description="Tidak ada log yang sesuai dengan filter."
          @page-change="goToPage"
        >
          <template #tabs>
            <DataTableTabs v-model="filterLevel" :tabs="levelTabs" />
          </template>

          <template #head>
            <Table.Th class="w-44">Waktu</Table.Th>
            <Table.Th class="w-36">Level</Table.Th>
            <Table.Th class="w-24">Env</Table.Th>
            <Table.Th>Pesan</Table.Th>
          </template>

          <template #body>
            <template v-for="(log, idx) in paginatedLogs" :key="log.id">
              <Table.Tr
                class="transition hover:bg-subtle"
                :class="log.trace ? 'cursor-pointer' : ''"
                @click="log.trace ? openTraceModal(log) : undefined"
              >
                <DataTableNumberCell :index="idx" />
                <Table.Td class="text-caption whitespace-nowrap">
                  {{ log.timestamp ?? "-" }}
                </Table.Td>
                <Table.Td>
                  <Badge size="sm" :variant="levelBadgeVariant(log.level)" class="uppercase">
                    {{ log.level ?? "-" }}
                  </Badge>
                </Table.Td>
                <Table.Td class="text-caption">
                  {{ log.environment ?? "-" }}
                </Table.Td>
                <Table.Td>
                  <div class="flex items-start justify-between gap-2">
                    <span class="text-body line-clamp-2 min-w-0" :title="log.message || '-'">{{
                      log.message || "-"
                    }}</span>
                    <Lucide v-if="log.trace" icon="FileSearch" class="mt-0.5 h-4 w-4 shrink-0 text-ink-tertiary" />
                  </div>
                </Table.Td>
              </Table.Tr>
            </template>
          </template>

          <template #cards>
            <DataCard
              v-for="log in paginatedLogs"
              :key="log.id"
              :subtitle="log.timestamp ?? '-'"
              :fields="logFields(log)"
            >
              <template #status>
                <Badge size="sm" :variant="levelBadgeVariant(log.level)" class="uppercase">
                  {{ log.level ?? "-" }}
                </Badge>
              </template>

              <p class="line-clamp-3 break-words text-body" :title="log.message || '-'">{{ log.message || "-" }}</p>

              <template v-if="log.trace" #actions>
                <Button variant="outline-secondary" class="inline-flex items-center gap-2" @click="openTraceModal(log)">
                  <Lucide icon="FileSearch" class="h-4 w-4" />
                  Stacktrace
                </Button>
              </template>
            </DataCard>
          </template>
        </DataTable>
      </div>
    </div>

    <Dialog :open="traceModalOpen" size="xl" @close="closeTraceModal">
      <Dialog.Panel>
        <div class="p-4 sm:p-6">
          <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
            <div class="min-w-0">
              <h3 class="text-section-title">Stacktrace</h3>
              <p class="text-caption mt-1">
                {{ activeTraceLog?.timestamp ?? "-" }}
                <span class="mx-1">&middot;</span>
                {{ activeTraceLog?.level ?? "-" }}
              </p>
              <p class="text-body mt-2 break-words">{{ activeTraceLog?.message }}</p>
            </div>
          </div>

          <div class="relative mt-4 overflow-x-auto">
            <pre
              class="max-h-[60vh] overflow-auto whitespace-pre-wrap break-all rounded-md bg-subtle px-4 py-3 text-caption leading-relaxed text-ink-secondary"
              >{{ activeTraceLog?.trace }}</pre>
          </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-line px-4 py-4 sm:px-6">
          <Button variant="outline-secondary" @click="closeTraceModal">Tutup</Button>
        </div>
      </Dialog.Panel>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from "vue";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import { Dialog } from "@/components/Base/Headless";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import DataTableTabs from "@/components/SystemDesign/Data/DataTableTabs.vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";

interface LogEntry {
  id: string;
  timestamp: string | null;
  environment: string | null;
  level: string | null;
  message: string;
  trace: string;
  raw: string;
}

interface LogFile {
  filename: string;
  size: number;
  modified_at: string;
}

const { error } = useNotification();

const allLogs = ref<LogEntry[]>([]);
const searchQuery = ref("");
const filterLevel = ref("");
const perPage = ref(25);
const currentPage = ref(1);
const loading = ref(false);

const logFiles = ref<LogFile[]>([]);
const selectedFile = ref("");
const logFileOptions = computed<SelectOption[]>(() =>
  logFiles.value.map((file) => ({ value: file.filename, label: file.filename })),
);

const traceModalOpen = ref(false);
const activeTraceLog = ref<LogEntry | null>(null);

const levelOptions = computed(() => {
  const seen = new Set<string>();
  allLogs.value.forEach((log) => {
    if (log.level) seen.add(log.level);
  });
  return Array.from(seen).sort();
});

const levelTabs = computed(() => [
  { value: "", label: "Semua" },
  ...levelOptions.value.map((level) => ({ value: level, label: level })),
]);

const filteredLogs = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();
  return allLogs.value.filter((log) => {
    const matchesLevel = !filterLevel.value || log.level === filterLevel.value;
    const matchesSearch = !query || log.message.toLowerCase().includes(query) || log.raw.toLowerCase().includes(query);
    return matchesLevel && matchesSearch;
  });
});

const totalRecords = computed(() => filteredLogs.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / perPage.value)));

const paginatedLogs = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return filteredLogs.value.slice(start, start + perPage.value);
});

let isInitialLoad = true;

onMounted(async () => {
  await fetchFileList();
  await fetchData();
  isInitialLoad = false;
});
watch(searchQuery, debounce(resetToFirstPage, 300));
watch([filterLevel, perPage], resetToFirstPage);
watch(selectedFile, () => {
  if (isInitialLoad) return;
  resetToFirstPage();
  fetchData();
});

async function fetchFileList() {
  try {
    const { data } = await axios.get("/api/logs/files");
    logFiles.value = Array.isArray(data.data) ? data.data : [];
    if (!selectedFile.value) {
      selectedFile.value = logFiles.value[0]?.filename ?? "";
    }
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat daftar file log");
  }
}

async function fetchData() {
  loading.value = true;

  try {
    const { data } = await axios.get("/api/logs", { params: { file: selectedFile.value } });
    allLogs.value = Array.isArray(data.data) ? [...data.data].reverse() : [];
    if (!levelOptions.value.includes(filterLevel.value)) filterLevel.value = "";
    currentPage.value = 1;
  } catch (e: any) {
    error("Gagal", e.response?.data?.message ?? "Gagal memuat log aplikasi");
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

function openTraceModal(log: LogEntry) {
  activeTraceLog.value = log;
  traceModalOpen.value = true;
}

function closeTraceModal() {
  traceModalOpen.value = false;
}

function levelBadgeVariant(level: string | null): BadgeVariant {
  switch (level) {
    case "EMERGENCY":
    case "ALERT":
    case "CRITICAL":
    case "ERROR":
      return "soft-danger";
    case "WARNING":
      return "soft-warning";
    case "NOTICE":
    case "INFO":
      return "soft-info";
    default:
      return "soft-secondary";
  }
}

function logFields(log: LogEntry): DataCardField[] {
  return [{ label: "Env", value: log.environment ?? "-" }];
}
</script>
