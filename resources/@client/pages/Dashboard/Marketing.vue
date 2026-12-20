<template>
  <div class="flex flex-col gap-5 intro-y">
    <PageHeader
      variant="index"
      :title="pageTitle"
      description="Pantau penawaran, realisasi PO, dan customer Anda hari ini"
    >
      <template #action>
        <Button
          type="button"
          variant="outline-secondary"
          class="inline-flex items-center gap-2 max-md:min-h-11"
          @click="goToRoute('customers-create')"
        >
          <Lucide icon="UserPlus" class="h-4 w-4" aria-hidden="true" />
          Tambah Customer
        </Button>

        <Button
          type="button"
          variant="primary"
          class="inline-flex items-center gap-2 max-md:min-h-11"
          @click="goToRoute('quotations.create')"
        >
          <Lucide icon="FilePlus" class="h-4 w-4" aria-hidden="true" />
          Tambah Penawaran
        </Button>
      </template>
    </PageHeader>

    <SummaryStrip v-if="showStrip" :items="stripItems" :loading="summary === null && loading" :loading-cells="4" />

    <div
      v-if="loadError && !loading && !summary"
      class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-danger-border bg-danger-subtle p-4"
    >
      <div class="flex min-w-0 items-center gap-3">
        <Lucide icon="AlertCircle" class="h-5 w-5 shrink-0 text-danger-text" aria-hidden="true" />
        <span class="text-body !text-danger-text">{{ loadError }}</span>
      </div>

      <Button type="button" variant="outline-danger" size="sm" class="max-md:min-h-11" @click="fetchSummary">
        Muat ulang
      </Button>
    </div>

    <div v-else-if="loading && !summary" class="flex flex-col gap-5">
      <div class="h-56 animate-pulse rounded-lg border border-line bg-surface"></div>
      <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="h-48 animate-pulse rounded-lg border border-line bg-surface lg:col-span-5"></div>
        <div class="h-48 animate-pulse rounded-lg border border-line bg-surface lg:col-span-7"></div>
      </div>
    </div>

    <template v-else-if="summary">
      <MarketingActionItemsCard v-if="actionItems.length > 0" :items="actionItems" />

      <QuotationPipelineCard :quotations="summary.quotations" />

      <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
        <CardSection title="Customer saya" class="lg:col-span-5">
          <template #action>
            <RouterLink
              :to="{ name: 'customers-list' }"
              class="inline-flex items-center gap-1 text-caption font-semibold text-primary-text hover:underline underline-offset-2 max-md:min-h-11"
            >
              Lihat semua
              <Lucide icon="ArrowRight" class="h-3.5 w-3.5" aria-hidden="true" />
            </RouterLink>
          </template>

          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div class="flex items-baseline gap-2">
              <span class="num-display">{{ formatNumber(summary.customers.total) }}</span>
              <span class="text-caption">total customer</span>
            </div>

            <Badge variant="soft-primary" size="sm">{{ verifiedCustomerPercent }}% terverifikasi</Badge>
          </div>

          <StackedBar class="mt-3" size="md" :total="summary.customers.total" :segments="customerBarSegments" />

          <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-md border border-line bg-subtle p-3">
              <div class="text-caption">Terverifikasi</div>
              <div class="num-lg mt-1 !text-success-text">{{ formatNumber(summary.customers.verified) }}</div>
            </div>

            <div class="rounded-md border border-line bg-subtle p-3">
              <div class="text-caption">Belum terverifikasi</div>
              <div class="num-lg mt-1 !text-warning-text">{{ formatNumber(summary.customers.unverified) }}</div>
            </div>
          </div>
        </CardSection>

        <CardSection v-model:open="isActivityOpen" title="Aktivitas terbaru" collapsible flush class="lg:col-span-7">
          <template #action>
            <Badge v-if="recentActivities.length > 0" variant="soft-dark" size="sm">
              {{ recentActivities.length }}
            </Badge>
          </template>

          <div v-if="!recentActivities.length" class="px-4 py-6 text-center text-caption">
            Belum ada aktivitas terbaru.
          </div>

          <div v-else class="divide-y divide-line">
            <RouterLink
              v-for="activity in recentActivityItems"
              :key="activity.key"
              :to="activity.to"
              class="flex min-h-row-lg items-center gap-3 px-4 py-3 transition hover:bg-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus/40"
            >
              <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                :class="activity.iconClass"
                aria-hidden="true"
              >
                <Lucide :icon="activity.icon" class="h-4 w-4" />
              </span>

              <div class="min-w-0 flex-1">
                <div class="line-clamp-2 text-body">
                  {{ activity.prefix
                  }}<span class="text-body-strong" :class="activity.isMono ? 'font-mono' : ''">{{
                    activity.subject
                  }}</span
                  >{{ activity.suffix }}
                </div>
                <div class="text-caption mt-0.5">{{ activity.timeText }}</div>
              </div>

              <Lucide icon="ChevronRight" class="h-4 w-4 shrink-0 text-ink-tertiary" aria-hidden="true" />
            </RouterLink>
          </div>
        </CardSection>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { RouterLink, useRouter, type RouteLocationRaw } from "vue-router";

import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide, { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import StackedBar from "@/components/SystemDesign/Data/StackedBar.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { formatNumber } from "@/utils/format";
import type { MarketingActivity, MarketingDashboardSummary } from "@/types";
import { QUOTATION_STATUS, quotationStatusLabel } from "../Quotation/status";
import MarketingActionItemsCard from "./components/MarketingActionItemsCard.vue";
import QuotationPipelineCard from "./components/QuotationPipelineCard.vue";
import { formatRelativeTime } from "./relativeTime";

interface ActivityPresentation {
  icon: Icon;
  iconClass: string;
  prefix: string;
  subject: string;
  isMono: boolean;
  suffix: string;
}

const MARKETING_SUMMARY_ENDPOINT = "/api/dashboard/marketing-summary";
const MAX_RECENT_ACTIVITIES = 5;

const router = useRouter();
const auth = useAuthStore();
const { error: notifyError } = useNotification();
const { isPhone } = useViewport();

const summary = ref<MarketingDashboardSummary | null>(null);
const loading = ref(false);
const loadError = ref<string | null>(null);
const isActivityOpen = ref(!isPhone.value);

const userName = computed(() => auth.user?.name?.trim() || "Marketing");

const greeting = computed(() => {
  const hour = new Date().getHours();
  if (hour < 11) return "Selamat pagi";
  if (hour < 15) return "Selamat siang";
  if (hour < 18) return "Selamat sore";
  return "Selamat malam";
});

const pageTitle = computed(() => `${greeting.value}, ${userName.value}`);

const stripItems = computed<SummaryStripItem[]>(() => {
  if (!summary.value) return [];

  const { quotations, customers } = summary.value;
  const needsActionCount = quotations.my_draft_active + quotations.my_rejected;

  return [
    {
      key: "needs-action",
      label: "Perlu tindakan",
      value: needsActionCount,
      tone: "warning",
      segments: [
        { label: "draft perlu diajukan", value: quotations.my_draft_active, tone: "warning" },
        { label: "ditolak perlu revisi", value: quotations.my_rejected, tone: "danger" },
      ],
      visible: needsActionCount > 0,
    },
    {
      key: "expiring-soon",
      label: `Kedaluwarsa ≤ ${quotations.expiring_soon_days} hari`,
      value: quotations.expiring_soon,
      tone: "danger",
      caption: `dari ${formatNumber(quotations.ready_for_po_customer)} siap jadi PO`,
      visible: quotations.expiring_soon > 0,
    },
    {
      key: "ready-for-po",
      label: "Siap jadi PO",
      value: quotations.ready_for_po_customer,
      tone: "primary",
      caption: "penawaran",
      to: { name: "po-customers.create" },
      visible: quotations.ready_for_po_customer > 0,
    },
    {
      key: "unverified-customers",
      label: "Belum terverifikasi",
      value: customers.unverified,
      tone: "neutral",
      caption: `dari ${formatNumber(customers.total)} customer Anda`,
      visible: customers.unverified > 0,
    },
  ];
});

const showStrip = computed(
  () => (summary.value === null && loading.value) || stripItems.value.some((item) => item.visible !== false),
);

const verifiedCustomerPercent = computed(() => {
  const customers = summary.value?.customers;
  if (!customers || customers.total <= 0) return 0;
  return Math.min(Math.round((customers.verified / customers.total) * 100), 100);
});

const customerBarSegments = computed(() => {
  const customers = summary.value?.customers;
  if (!customers) return [];
  return [
    { id: "verified", value: customers.verified, class: "bg-primary" },
    { id: "unverified", value: customers.unverified, class: "bg-warning" },
  ];
});

const actionItems = computed(() => summary.value?.action_items ?? []);

const recentActivities = computed(() => (summary.value?.recent_activities ?? []).slice(0, MAX_RECENT_ACTIVITIES));

const recentActivityItems = computed(() =>
  recentActivities.value.map((activity, index) => ({
    key: `${activity.type}-${activity.subject_type}-${activity.subject_id}-${activity.occurred_at}-${index}`,
    to: activityRoute(activity),
    timeText: formatRelativeTime(activity.occurred_at),
    ...describeActivity(activity),
  })),
);

watch(isPhone, (phone) => {
  isActivityOpen.value = !phone;
});

onMounted(() => {
  fetchSummary();
});

async function fetchSummary() {
  loading.value = true;
  loadError.value = null;
  try {
    const { data } = await axios.get<MarketingDashboardSummary>(MARKETING_SUMMARY_ENDPOINT);
    summary.value = data;
  } catch (err: any) {
    const message = err?.response?.data?.message ?? "Gagal memuat ringkasan dashboard.";
    loadError.value = message;
    notifyError("Gagal", message);
  } finally {
    loading.value = false;
  }
}

function goToRoute(routeName: string) {
  router.push({ name: routeName });
}

function activityRoute(activity: MarketingActivity): RouteLocationRaw {
  if (activity.subject_type === "customer") {
    return { name: "customer-detail", params: { id: activity.subject_id } };
  }
  return { name: "quotations.show", params: { id: activity.subject_id } };
}

function describeActivity(activity: MarketingActivity): ActivityPresentation {
  const subject =
    activity.subject_label ||
    (activity.subject_type === "customer" ? `Customer #${activity.subject_id}` : `#${activity.subject_id}`);

  if (activity.type === "customer_created") {
    return {
      icon: "UserPlus",
      iconClass: "bg-primary-subtle text-primary-text",
      prefix: "Customer ",
      subject,
      isMono: false,
      suffix: " ditambahkan",
    };
  }

  if (activity.type === "penawaran_created") {
    return {
      icon: "FilePlus",
      iconClass: "bg-success-subtle text-success-text",
      prefix: "Penawaran ",
      subject,
      isMono: true,
      suffix: " dibuat",
    };
  }

  if (activity.type === "penawaran_status_changed") {
    return { ...describeQuotationStatus(activity.status), prefix: "Penawaran ", subject, isMono: true };
  }

  return {
    icon: "History",
    iconClass: "bg-muted text-ink-secondary",
    prefix: "",
    subject,
    isMono: activity.subject_type === "quotation",
    suffix: " diperbarui",
  };
}

function describeQuotationStatus(status: string | null): Pick<ActivityPresentation, "icon" | "iconClass" | "suffix"> {
  switch (status) {
    case QUOTATION_STATUS.Approved:
      return {
        icon: "BadgeCheck",
        iconClass: "bg-success-subtle text-success-text",
        suffix: ` ${quotationStatusLabel(QUOTATION_STATUS.Approved).toLowerCase()}`,
      };
    case QUOTATION_STATUS.Rejected:
      return {
        icon: "XCircle",
        iconClass: "bg-danger-subtle text-danger-text",
        suffix: ` ${quotationStatusLabel(QUOTATION_STATUS.Rejected).toLowerCase()}`,
      };
    case QUOTATION_STATUS.WaitingVerification:
      return {
        icon: "Clock",
        iconClass: "bg-warning-subtle text-warning-text",
        suffix: ` diajukan untuk ${quotationStatusLabel(QUOTATION_STATUS.WaitingVerification).toLowerCase()}`,
      };
    case QUOTATION_STATUS.Draft:
      return {
        icon: "RotateCcw",
        iconClass: "bg-muted text-ink-secondary",
        suffix: ` dikembalikan ke ${quotationStatusLabel(QUOTATION_STATUS.Draft).toLowerCase()}`,
      };
    default: {
      const label = quotationStatusLabel(status);
      return {
        icon: "History",
        iconClass: "bg-muted text-ink-secondary",
        suffix: label !== "-" ? ` berstatus ${label.toLowerCase()}` : " diperbarui",
      };
    }
  }
}
</script>
