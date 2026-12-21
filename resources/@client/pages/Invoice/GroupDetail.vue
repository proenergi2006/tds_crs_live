<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <div v-if="loading && !group" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat kelompok invoice...</span>
      </div>

      <template v-else-if="group">
        <PageHeader variant="plain" :title="group.number" :description="headerDescription">
          <template #title-suffix>
            <Badge variant="soft-primary">Kelompok · {{ activeMemberCount }} invoice</Badge>
          </template>

          <template #action>
            <Button variant="outline-secondary" class="inline-flex items-center gap-2" @click="goBack">
              <Lucide icon="ArrowLeft" class="w-4 h-4" />
              Kembali
            </Button>
            <Button
              v-if="group.abilities.pay_all"
              variant="primary"
              class="inline-flex items-center gap-2"
              @click="paymentDialog.isOpen.value = true"
            >
              <Lucide icon="Wallet" class="w-4 h-4" />
              Bayar semua
            </Button>
            <Button
              v-if="group.abilities.download_pdf"
              :variant="group.abilities.pay_all ? 'outline-secondary' : 'primary'"
              class="inline-flex items-center gap-2"
              :disabled="pdf.downloading.value"
              @click="pdf.downloadGroupPdf(group.id, group.number)"
            >
              <Lucide icon="Download" class="w-4 h-4" />
              Unduh PDF kelompok
            </Button>
          </template>
        </PageHeader>

        <SummaryStrip :items="stripItems" />

        <CardSection title="Anggota" flush>
          <SimpleTable min-width="62rem" class="!border-0 !rounded-none">
            <template #head>
              <tr>
                <th class="text-left">No. Invoice</th>
                <th class="text-left">DO / SJ</th>
                <th class="text-right">Volume</th>
                <th class="text-right">Total</th>
                <th class="text-right">Sisa</th>
                <th class="text-left">Jatuh tempo</th>
                <th class="text-left">Status</th>
                <th class="text-center">Aksi</th>
              </tr>
            </template>

            <tr
              v-for="member in group.members"
              :key="member.id"
              :class="member.status === 'cancelled' ? 'opacity-60' : ''"
            >
              <td>
                <RouterLink
                  :to="{ name: 'invoices.show', params: { id: member.id } }"
                  class="font-mono text-body-strong hover:underline"
                >
                  {{ member.number }}
                </RouterLink>
              </td>
              <td>
                <div class="font-mono text-caption">{{ member.delivery_order.number }}</div>
                <div class="font-mono text-caption">{{ member.delivery_order.delivery_note_number ?? "-" }}</div>
              </td>
              <td class="num-sm text-right">{{ formatNumber(member.volume) }}</td>
              <td class="num-sm text-right">{{ formatNumber(member.total) }}</td>
              <td class="num-sm text-right">{{ formatNumber(member.outstanding) }}</td>
              <td><InvoiceDueDate :row="member" /></td>
              <td><InvoiceStatusBadge :row="member" /></td>
              <td class="text-center">
                <RowActions :primary="primaryAction(member)" :actions="menuActions(member)" compact />
              </td>
            </tr>
          </SimpleTable>
        </CardSection>
      </template>
    </div>

    <PayInvoiceModal
      v-if="group"
      :open="paymentDialog.isOpen.value"
      mode="group"
      :target-id="group.id"
      :target-number="group.number"
      :amount="payableTotal"
      :member-count="payableMembers.length"
      @close="paymentDialog.isOpen.value = false"
      @paid="handlePaid"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import RowActions, { type RowAction, type RowPrimaryAction } from "@/components/SystemDesign/Data/RowActions.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SummaryStrip, { type SummaryStripItem } from "@/components/SystemDesign/Page/SummaryStrip.vue";
import { formatCurrency, formatDate, formatNumber, formatPercentRate } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { createResourceApi } from "@/utils/resourceApi";
import InvoiceDueDate from "./components/InvoiceDueDate.vue";
import InvoiceStatusBadge from "./components/InvoiceStatusBadge.vue";
import PayInvoiceModal from "./components/PayInvoiceModal.vue";
import { useInvoicePdf } from "./components/useInvoicePdf";
import type { InvoiceDetail, InvoiceGroupDetail, InvoiceListItem } from "./types";

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const groupApi = createResourceApi("/invoice-groups");
const pdf = useInvoicePdf();

const group = ref<InvoiceGroupDetail | null>(null);
const loading = ref(true);
const paymentDialog = { isOpen: ref(false) };

const activeMemberCount = computed(
  () => group.value?.members.filter((member) => member.status === "issued").length ?? 0,
);
const payableMembers = computed(
  () => group.value?.members.filter((member) => member.status === "issued" && member.payment_status === "unpaid") ?? [],
);
const payableTotal = computed(() => payableMembers.value.reduce((sum, member) => sum + member.total, 0));
const groupId = computed(() => Number(route.params.id));

const headerDescription = computed(() => {
  if (!group.value) return "";

  const { customer, po_customer: poCustomer, invoice_date: invoiceDate } = group.value;

  return `${customer.name} · PO customer ${poCustomer.customer_po_number ?? "-"} · Tgl invoice ${formatDate(invoiceDate)}`;
});

const stripItems = computed<SummaryStripItem[]>(() => {
  const data = group.value;
  if (!data) return [];

  const ppnRate = data.members[0]?.ppn_rate;

  return [
    { key: "dpp", label: "DPP", value: formatCurrency(data.totals.dpp), tone: "neutral" },
    {
      key: "ppn",
      label: ppnRate === undefined ? "PPN" : `PPN ${formatPercentRate(ppnRate)}`,
      value: formatCurrency(data.totals.ppn),
      tone: "neutral",
    },
    { key: "total", label: "Total kelompok", value: formatCurrency(data.totals.total), tone: "primary" },
    {
      key: "outstanding",
      label: "Sisa tagihan",
      value: formatCurrency(data.outstanding),
      tone: "neutral",
      caption: `terbayar ${formatCurrency(data.settled_amount)}`,
    },
  ];
});

watch(
  () => route.fullPath,
  () => {
    if (route.params.id === undefined) return;
    if (Number.isInteger(groupId.value) && groupId.value > 0) fetchGroup();
    else redirectToErrorPage(router, 404);
  },
  { immediate: true },
);

async function fetchGroup() {
  loading.value = true;

  try {
    const response = await groupApi.getById(groupId.value);

    group.value = response.data.data;
  } catch (e: any) {
    if (!redirectToErrorPage(router, e.response?.status)) {
      notifyError("Gagal", actionErrorMessage(e, "Gagal memuat kelompok invoice."));
    }
  } finally {
    loading.value = false;
  }
}

function handlePaid(updated: InvoiceDetail | InvoiceGroupDetail) {
  group.value = updated as InvoiceGroupDetail;
  paymentDialog.isOpen.value = false;
  success("Berhasil", "Pembayaran semua anggota tersimpan.");
}

function goBack() {
  router.push({ name: "invoices.index" });
}

function primaryAction(member: InvoiceListItem): RowPrimaryAction {
  return { label: "Detail", icon: "Eye", to: { name: "invoices.show", params: { id: member.id } } };
}

function menuActions(member: InvoiceListItem): RowAction[] {
  return [
    {
      key: "pdf",
      label: "Unduh PDF",
      icon: "Download",
      onClick: () => pdf.downloadInvoicePdf(member.id, member.number),
    },
  ];
}
</script>
