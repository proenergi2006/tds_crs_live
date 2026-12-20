<script setup lang="ts">
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import { computed, ref, onMounted, type Component } from "vue";
import axios from "axios";
import Lucide, { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import Button from "@/components/Base/Button";
import { Tab } from "@/components/Base/Headless";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import Marketing from "@/pages/Dashboard/Marketing.vue";
import Ceo from "@/pages/Dashboard/Ceo.vue";
import Om from "@/pages/Dashboard/Om.vue";

const router = useRouter();
const auth = useAuthStore();

const loading = ref(false);

const summary = ref({
  totalQuotations: 0,
  draftQuotations: 0,
  pendingQuotations: 0,
  approvedQuotations: 0,
});

const currentUser = computed(() => auth.user || {});
const isAgenRole = computed(() => currentUser.value?.brand === "proenergi");
const isAdministrator = computed(() => auth.hasRole(1));
const isMarketingRole = computed(
  () => currentUser.value?.roles?.some((r) => [4, 12].includes(r.id)) ?? false,
);

const adminQuickLinks: {
  routeName: string;
  icon: Icon;
  label: string;
  description: string;
}[] = [
  {
    routeName: "users",
    icon: "Users",
    label: "Pengguna",
    description: "Kelola user, role, dan cabang.",
  },
  {
    routeName: "roles.index",
    icon: "ShieldCheck",
    label: "Role",
    description: "Atur role dan permission per role.",
  },
  {
    routeName: "permissions.index",
    icon: "Key",
    label: "Permission",
    description: "Kelola daftar permission sistem.",
  },
  {
    routeName: "approval-templates",
    icon: "ListChecks",
    label: "Approval Template",
    description: "Konfigurasi alur approval per modul.",
  },
  {
    routeName: "monitoring-app-logs",
    icon: "FileSearch",
    label: "Application Logs",
    description: "Pantau log aplikasi untuk troubleshooting.",
  },
];

const availableDashboardTabs = computed<
  { key: "ceo" | "om"; label: string; component: Component }[]
>(() => {
  const tabs: { key: "ceo" | "om"; label: string; component: Component }[] = [];
  if (auth.can("dashboard.view-ceo")) {
    tabs.push({ key: "ceo", label: "CEO", component: Ceo });
  }
  if (auth.can("dashboard.view-om")) {
    tabs.push({ key: "om", label: "Operation Manager", component: Om });
  }
  return tabs;
});

const defaultTabIndex = computed<number>(() =>
  Math.max(
    0,
    availableDashboardTabs.value.findIndex(
      (t) =>
        t.key ===
        (currentUser.value?.primary_role?.id === 2
          ? "ceo"
          : currentUser.value?.primary_role?.id === 10
            ? "om"
            : null),
    ),
  ),
);

const displayName = computed(() => currentUser.value?.name || "User");

const roleLabel = computed(() => {
  return isAgenRole.value ? "Agent Tri Daya Selaras" : "Internal User";
});

const welcomeTitle = computed(() => {
  return isAgenRole.value ? "Selamat Datang, Agent TDS" : "Dashboard Utama";
});

const welcomeSubtitle = computed(() => {
  return isAgenRole.value
    ? "Kelola penawaran, pantau status approval, dan jalankan aktivitas operasional agent dengan lebih cepat."
    : "Pantau aktivitas sistem dan data operasional dari dashboard utama.";
});

async function fetchSummary() {
  if (!isAgenRole.value) return;

  loading.value = true;
  try {
    const { data } = await axios.get("/api/dashboard/agent-summary");
    summary.value = {
      totalQuotations: Number(data.total_penawaran || 0),
      draftQuotations: Number(data.draft_penawaran || 0),
      pendingQuotations: Number(data.pending_penawaran || 0),
      approvedQuotations: Number(data.approved_penawaran || 0),
    };
  } catch (error) {
    console.error("Gagal memuat dashboard agent", error);
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  if (!auth.user) {
    try {
      await auth.fetchUser();
    } catch (e) {
      console.error(e);
    }
  }

  await fetchSummary();
});
</script>

<template>
  <div class="page-content-wrapper">
    <div class="intro-y flex flex-col gap-4">
      <template v-if="isAdministrator">
        <div class="box rounded-2xl p-6 shadow-sm">
          <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-subtle text-primary-text">
              <Lucide icon="ShieldCheck" class="h-6 w-6" />
            </div>
            <div>
              <h2 class="text-2xl font-semibold">Dashboard Administrator</h2>
              <p class="mt-1 text-ink-secondary">
                Halo {{ displayName }}, kelola akses dan konfigurasi sistem dari sini.
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-12 gap-6">
          <div
            v-for="item in adminQuickLinks"
            :key="item.routeName"
            class="col-span-12 sm:col-span-6 xl:col-span-4"
          >
            <button
              type="button"
              class="box flex w-full items-center gap-4 rounded-2xl p-5 text-left shadow-sm transition-colors hover:border-primary-border"
              @click="router.push({ name: item.routeName })"
            >
              <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-subtle text-primary-text">
                <Lucide :icon="item.icon" class="h-6 w-6" />
              </div>
              <div>
                <div class="font-medium text-ink">{{ item.label }}</div>
                <p class="mt-1 text-sm text-ink-secondary">{{ item.description }}</p>
              </div>
            </button>
          </div>
        </div>
      </template>

      <template v-else-if="isMarketingRole">
        <Marketing />
      </template>

      <template v-else-if="availableDashboardTabs.length === 1">
        <component :is="availableDashboardTabs[0].component" />
      </template>

      <template v-else-if="availableDashboardTabs.length > 1">
        <Tab.Group :default-index="defaultTabIndex">
          <Tab.List variant="link-tabs" class="gap-1 border-b border-line">
            <Tab v-for="t in availableDashboardTabs" :key="t.key" :full-width="false" v-slot="{ selected }">
              <Tab.Button class="flex items-center gap-2 px-4 py-2.5 text-sm" :class="selected
                ? 'text-primary-text border-b-primary font-medium'
                : 'text-ink-secondary border-b-transparent hover:text-ink hover:border-b-line-strong'">
                <span>{{ t.label }}</span>
              </Tab.Button>
            </Tab>
          </Tab.List>

          <Tab.Panels class="mt-4">
            <Tab.Panel v-for="t in availableDashboardTabs" :key="t.key">
              <component :is="t.component" />
            </Tab.Panel>
          </Tab.Panels>
        </Tab.Group>
      </template>

      <template v-else-if="isAgenRole">
        <div
          class="relative overflow-hidden rounded-3xl bg-primary px-8 py-8 text-ink-on-solid shadow-lg">
          <div class="absolute -top-12 -right-10 h-40 w-40 rounded-full bg-ink-on-solid/10 blur-3xl"></div>
          <div class="absolute -bottom-10 left-10 h-32 w-32 rounded-full bg-ink-on-solid/10 blur-3xl"></div>

          <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-3xl">
              <div
                class="mb-3 inline-flex items-center gap-2 rounded-full bg-ink-on-solid/15 px-4 py-1 text-sm font-medium backdrop-blur-sm">
                <Lucide icon="BadgeCheck" class="h-4 w-4" />
                <span>{{ roleLabel }}</span>
              </div>

              <h1 class="text-3xl font-bold leading-tight lg:text-4xl">
                {{ welcomeTitle }}
              </h1>

              <p class="mt-3 max-w-2xl text-base text-ink-on-solid/90 lg:text-lg">
                Halo, <span class="font-semibold">{{ displayName }}</span>. {{ welcomeSubtitle }}
              </p>

              <div class="mt-5 flex flex-wrap gap-3">
                <Button variant="secondary" class="border-0 bg-surface text-ink shadow hover:bg-subtle"
                  @click="router.push({ name: 'quotations.index' })">
                  <Lucide icon="FileText" class="mr-2 h-4 w-4" />
                  Penawaran Agent
                </Button>

                <Button variant="outline-secondary"
                  class="border border-ink-on-solid/40 bg-ink-on-solid/10 text-ink-on-solid hover:bg-ink-on-solid/20"
                  @click="router.push({ name: 'customers-list' })">
                  <Lucide icon="Users" class="mr-2 h-4 w-4" />
                  Customer Proenergi
                </Button>
              </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:min-w-[420px]">
              <div class="rounded-2xl border border-ink-on-solid/15 bg-ink-on-solid/10 p-4 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-ink-on-solid/80">Status</span>
                  <Lucide icon="Activity" class="h-5 w-5 text-ink-on-solid/80" />
                </div>
                <div class="mt-3 text-xl font-bold">Aktif</div>
                <div class="mt-1 text-xs text-ink-on-solid/75">
                  Sistem agent siap digunakan
                </div>
              </div>

              <div class="rounded-2xl border border-ink-on-solid/15 bg-ink-on-solid/10 p-4 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-ink-on-solid/80">Portal</span>
                  <Lucide icon="LayoutDashboard" class="h-5 w-5 text-ink-on-solid/80" />
                </div>
                <div class="mt-3 text-xl font-bold">Agent TDS</div>
                <div class="mt-1 text-xs text-ink-on-solid/75">
                  Dashboard khusus agent
                </div>
              </div>

              <div class="rounded-2xl border border-ink-on-solid/15 bg-ink-on-solid/10 p-4 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-ink-on-solid/80">Brand</span>
                  <Lucide icon="Sparkles" class="h-5 w-5 text-ink-on-solid/80" />
                </div>
                <div class="mt-3 text-xl font-bold">Tri Daya Selaras</div>
                <div class="mt-1 text-xs text-ink-on-solid/75">
                  Operasional agent
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-12 gap-6">
          <div class="col-span-12 sm:col-span-6 xl:col-span-3">
            <div class="box rounded-2xl p-5 shadow-sm">
              <div class="flex items-center justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-subtle text-primary-text">
                  <Lucide icon="FileSpreadsheet" class="h-6 w-6" />
                </div>
                <span class="rounded-full bg-primary-subtle px-2 py-1 text-xs text-primary-text">
                  Total
                </span>
              </div>
              <div class="mt-4 text-sm text-ink-secondary">Total Penawaran</div>
              <div class="mt-1 text-2xl font-bold">
                {{ summary.totalQuotations.toLocaleString("id-ID") }}
              </div>
              <div class="mt-1 text-xs text-ink-tertiary">
                Semua data penawaran agent
              </div>
            </div>
          </div>

          <div class="col-span-12 sm:col-span-6 xl:col-span-3">
            <div class="box rounded-2xl p-5 shadow-sm">
              <div class="flex items-center justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-warning-subtle text-warning-text">
                  <Lucide icon="FileEdit" class="h-6 w-6" />
                </div>
                <span class="rounded-full bg-warning-subtle px-2 py-1 text-xs text-warning-text">
                  Draft
                </span>
              </div>
              <div class="mt-4 text-sm text-ink-secondary">Draft</div>
              <div class="mt-1 text-2xl font-bold">
                {{ summary.draftQuotations.toLocaleString("id-ID") }}
              </div>
              <div class="mt-1 text-xs text-ink-tertiary">
                Penawaran belum diajukan
              </div>
            </div>
          </div>

          <div class="col-span-12 sm:col-span-6 xl:col-span-3">
            <div class="box rounded-2xl p-5 shadow-sm">
              <div class="flex items-center justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-warning-subtle text-warning-text">
                  <Lucide icon="Clock3" class="h-6 w-6" />
                </div>
                <Badge variant="soft-warning" size="sm">Pending</Badge>
              </div>
              <div class="mt-4 text-sm text-ink-secondary">Menunggu Approval</div>
              <div class="mt-1 text-2xl font-bold">
                {{ summary.pendingQuotations.toLocaleString("id-ID") }}
              </div>
              <div class="mt-1 text-xs text-ink-tertiary">
                Perlu tindak lanjut approval
              </div>
            </div>
          </div>

          <div class="col-span-12 sm:col-span-6 xl:col-span-3">
            <div class="box rounded-2xl p-5 shadow-sm">
              <div class="flex items-center justify-between">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-success-subtle text-success-text">
                  <Lucide icon="BadgeCheck" class="h-6 w-6" />
                </div>
                <span class="rounded-full bg-success-subtle px-2 py-1 text-xs text-success-text">
                  Approved
                </span>
              </div>
              <div class="mt-4 text-sm text-ink-secondary">Disetujui</div>
              <div class="mt-1 text-2xl font-bold">
                {{ summary.approvedQuotations.toLocaleString("id-ID") }}
              </div>
              <div class="mt-1 text-xs text-ink-tertiary">
                Penawaran yang sudah lolos
              </div>
            </div>
          </div>
        </div>

        <div class="box rounded-2xl p-6 shadow-sm">
          <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-subtle text-primary-text">
              <Lucide icon="Megaphone" class="h-6 w-6" />
            </div>
            <div>
              <h2 class="text-lg font-semibold">
                Informasi Dashboard Agent TDS
              </h2>
              <p class="text-sm text-ink-secondary">
                Dashboard ini khusus untuk agent Tri Daya Selaras agar
                monitoring penawaran lebih mudah.
              </p>
            </div>
          </div>

          <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-line bg-subtle p-4">
              <div class="font-medium text-ink">Akses Cepat</div>
              <p class="mt-2 text-sm text-ink-secondary">
                Langsung menuju customer, penawaran, dan proses kerja agent.
              </p>
            </div>

            <div class="rounded-xl border border-line bg-subtle p-4">
              <div class="font-medium text-ink">
                Monitoring Approval
              </div>
              <p class="mt-2 text-sm text-ink-secondary">
                Pantau draft, pending, dan approved dari satu halaman.
              </p>
            </div>

            <div class="rounded-xl border border-line bg-subtle p-4">
              <div class="font-medium text-ink">
                Dashboard Representatif
              </div>
              <p class="mt-2 text-sm text-ink-secondary">
                Tampilan telah disesuaikan untuk branding Agent Tri Daya
                Selaras.
              </p>
            </div>
          </div>
        </div>
      </template>

      <template v-else>
        <div class="box rounded-2xl p-8 shadow-sm">
          <div class="flex items-center gap-3">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-subtle text-primary-text">
              <Lucide icon="LayoutDashboard" class="h-7 w-7" />
            </div>
            <div>
              <h2 class="text-2xl font-semibold">{{ welcomeTitle }}</h2>
              <p class="mt-1 text-ink-secondary">
                Halo {{ displayName }}, {{ welcomeSubtitle }}
              </p>
            </div>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>
