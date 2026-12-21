<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <div v-if="loading && !invoice" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-secondary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat invoice...</span>
      </div>

      <template v-else-if="invoice">
        <PageHeader variant="plain" :title="invoice.number" :description="headerDescription">
          <template #title-suffix>
            <InvoiceStatusBadge :row="invoice" size="md" />
          </template>

          <template #action>
            <Button variant="outline-secondary" class="inline-flex items-center gap-2" @click="goBack">
              <Lucide icon="ArrowLeft" class="w-4 h-4" />
              Kembali
            </Button>
            <Button
              v-if="invoice.abilities.download_pdf && invoice.group"
              variant="outline-secondary"
              class="inline-flex items-center gap-2"
              :disabled="pdf.downloading.value"
              @click="pdf.downloadGroupPdf(invoice.group.id, invoice.group.number)"
            >
              <Lucide icon="FileDown" class="w-4 h-4" />
              Unduh PDF kelompok
            </Button>
            <Button
              v-if="invoice.abilities.download_pdf"
              variant="primary"
              class="inline-flex items-center gap-2"
              :disabled="pdf.downloading.value"
              @click="pdf.downloadInvoicePdf(invoice.id, invoice.number)"
            >
              <Lucide icon="Download" class="w-4 h-4" />
              Unduh PDF
            </Button>
          </template>
        </PageHeader>

        <Alert v-if="invoice.cancellation" variant="soft-danger" class="flex items-start gap-2.5">
          <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
          <div>
            <strong class="font-semibold">Invoice dibatalkan.</strong>
            {{ invoice.cancellation.reason }}
            <span class="text-caption">
              ({{ invoice.cancellation.cancelled_by.name }}, {{ formatDateTime(invoice.cancellation.cancelled_at) }})
            </span>
          </div>
        </Alert>

        <SidebarLayout width="narrow" sidebar-first-on-mobile sidebar-label="Status dan riwayat" :sticky="false">
          <template #default>
            <div class="bg-muted/80 p-3 sm:p-6 lg:p-8 border border-line rounded-xl">
              <InvoicePaperSheet :invoice="invoice" :accounts="brandBankAccounts" />
            </div>
          </template>

          <template #sidebar>
            <div class="flex flex-col gap-4">
              <ActionCard
                variant="soft-secondary"
                icon="Receipt"
                overline="Sisa tagihan"
                :title="formatCurrency(invoice.outstanding)"
                :description="outstandingCaption"
              >
                <Button
                  v-if="invoice.abilities.pay"
                  variant="primary"
                  class="inline-flex justify-center items-center gap-2 w-full"
                  @click="paymentDialog.isOpen.value = true"
                >
                  <Lucide icon="Wallet" class="w-4 h-4" />
                  Bayar
                </Button>

                <template v-if="showCancelAction">
                  <Button
                    variant="outline-danger"
                    class="inline-flex justify-center items-center gap-2 w-full"
                    :disabled="!invoice.abilities.cancel"
                    @click="openCancelDialog"
                  >
                    <Lucide icon="Ban" class="w-4 h-4" />
                    Batalkan invoice
                  </Button>

                  <div v-if="!invoice.abilities.cancel" class="text-caption">
                    Batalkan pembayaran lebih dulu.
                  </div>
                </template>
              </ActionCard>

              <CardSection title="Pembayaran & Riwayat">
                <template #action>
                  <span v-if="activePayment" class="text-caption">Lunas</span>
                </template>

                <div class="flex flex-col divide-y divide-line">
                  <div
                    v-for="payment in invoice.payments"
                    :key="payment.id"
                    class="flex items-start gap-3 py-3 first:pt-0"
                    :class="payment.status === 'cancelled' ? 'opacity-60' : ''"
                  >
                    <span
                      class="flex justify-center items-center bg-subtle mt-0.5 border border-line rounded-full w-7 h-7 shrink-0"
                    >
                      <Lucide
                        :icon="payment.status === 'active' ? 'CheckCircle2' : 'RotateCcw'"
                        class="w-3.5 h-3.5"
                        :class="payment.status === 'active' ? 'text-success-text' : 'text-ink-tertiary'"
                      />
                    </span>

                    <div class="flex-1 min-w-0">
                      <div class="flex justify-between items-center gap-2">
                        <span class="num-sm font-medium">{{ formatCurrency(payment.amount) }}</span>
                        <Badge size="sm" :variant="payment.status === 'active' ? 'soft-success' : 'soft-secondary'">
                          {{ payment.status === "active" ? "Aktif" : "Dibatalkan" }}
                        </Badge>
                      </div>

                      <div class="mt-0.5 text-caption">
                        Dibayar {{ formatDate(payment.paid_at) }} · {{ payment.bank_account.label }}
                      </div>
                      <div v-if="payment.bank_reference" class="text-caption">
                        Ref <span class="font-mono">{{ payment.bank_reference }}</span>
                      </div>
                      <div v-if="payment.notes" class="text-caption">{{ payment.notes }}</div>
                      <div v-if="payment.via_group" class="text-caption">
                        Via kelompok {{ payment.via_group.number }}
                      </div>
                      <div class="text-caption">
                        Dicatat {{ payment.creator.name }}, {{ formatDateTime(payment.created_at) }}
                      </div>

                      <div v-if="payment.status === 'cancelled'" class="mt-0.5 text-caption !text-ink-secondary">
                        Dibatalkan oleh {{ payment.cancelled_by?.name ?? "-" }},
                        {{ formatDateTime(payment.cancelled_at) }}. Alasan: {{ payment.cancel_reason }}
                      </div>

                      <div class="flex flex-wrap gap-2 mt-2">
                        <Button
                          v-if="payment.has_proof"
                          variant="outline-secondary"
                          size="sm"
                          class="inline-flex items-center gap-1.5"
                          @click="openProof(payment)"
                        >
                          <Lucide icon="Paperclip" class="w-3.5 h-3.5" />
                          Bukti transfer
                        </Button>
                        <Button
                          v-if="payment.status === 'active' && invoice.abilities.cancel_payment"
                          variant="outline-danger"
                          size="sm"
                          class="inline-flex items-center gap-1.5"
                          @click="openCancelPaymentDialog(payment)"
                        >
                          <Lucide icon="Ban" class="w-3.5 h-3.5" />
                          Batalkan pembayaran
                        </Button>
                      </div>
                    </div>
                  </div>

                  <div v-if="invoice.payments.length === 0" class="py-3 first:pt-0 text-body text-ink-secondary">
                    Belum ada pembayaran untuk invoice ini.
                  </div>

                  <div v-if="invoice.cancellation" class="flex items-start gap-3 py-3">
                    <span
                      class="flex justify-center items-center bg-danger-subtle mt-0.5 border border-danger-border rounded-full w-7 h-7 shrink-0"
                    >
                      <Lucide icon="Ban" class="w-3.5 h-3.5 text-danger-text" />
                    </span>

                    <div class="min-w-0">
                      <div class="text-body-strong">Dibatalkan oleh {{ invoice.cancellation.cancelled_by.name }}</div>
                      <div class="text-caption">{{ formatDateTime(invoice.cancellation.cancelled_at) }}</div>
                    </div>
                  </div>

                  <div class="flex items-start gap-3 pt-3">
                    <span
                      class="flex justify-center items-center bg-subtle mt-0.5 border border-line rounded-full w-7 h-7 shrink-0"
                    >
                      <Lucide icon="FileText" class="w-3.5 h-3.5 text-ink-tertiary" />
                    </span>

                    <div class="min-w-0">
                      <div class="text-body-strong">Diterbitkan oleh {{ invoice.creator.name }}</div>
                      <div class="text-caption">{{ formatDateTime(invoice.created_at) }}</div>
                    </div>
                  </div>
                </div>

                <template v-if="invoice.settled_amount > 0" #footer>
                  <div class="flex justify-between items-center gap-3">
                    <span class="text-caption">Terbayar</span>
                    <span class="num-sm font-semibold">{{ formatCurrency(invoice.settled_amount) }}</span>
                  </div>
                </template>
              </CardSection>

              <CardSection v-if="invoice.group_summary" title="Kelompok">
                <template #action>
                  <RouterLink
                    :to="{ name: 'invoice-groups.show', params: { id: invoice.group_summary.id } }"
                    class="text-caption !text-primary-text hover:underline"
                  >
                    Buka
                  </RouterLink>
                </template>

                <div class="flex flex-col gap-2">
                  <div class="font-mono text-body-strong">{{ invoice.group_summary.number }}</div>
                  <div class="flex justify-between gap-3">
                    <span class="text-caption">Jumlah invoice</span>
                    <span class="num-sm">{{ invoice.group_summary.member_count }}</span>
                  </div>
                  <div class="flex justify-between gap-3">
                    <span class="text-caption">Total kelompok</span>
                    <span class="num-sm">{{ formatCurrency(invoice.group_summary.total) }}</span>
                  </div>
                  <div class="flex justify-between gap-3">
                    <span class="text-caption">Sisa kelompok</span>
                    <span class="num-sm font-semibold">{{ formatCurrency(invoice.group_summary.outstanding) }}</span>
                  </div>
                </div>
              </CardSection>

              <CardSection :title="invoice.customer.name">
                <template #action>
                  <span class="font-mono text-caption">{{ invoice.customer.code }}</span>
                </template>

                <RouterLink
                  :to="{ name: 'invoices.index', query: { customer_id: invoice.customer.id } }"
                  class="inline-flex items-center gap-1.5 text-caption !text-primary-text hover:underline"
                >
                  Lihat semua invoice customer
                  <Lucide icon="ArrowRight" class="w-3.5 h-3.5" />
                </RouterLink>
              </CardSection>
            </div>
          </template>
        </SidebarLayout>
      </template>
    </div>

    <PayInvoiceModal
      v-if="invoice"
      :open="paymentDialog.isOpen.value"
      mode="invoice"
      :target-id="invoice.id"
      :target-number="invoice.number"
      :amount="invoice.total"
      @close="paymentDialog.isOpen.value = false"
      @paid="handlePaid"
    />

    <ReasonConfirmDialog
      v-if="invoice"
      :open="cancelDialog.isOpen.value"
      :title="`Batalkan ${invoice.number}?`"
      :description="`${invoice.delivery_order.number} akan kembali ke antrian Siap Ditagih. Nomor ini tetap tercatat sebagai batal dan tidak dipakai ulang.`"
      confirm-text="Batalkan invoice"
      reason-label="Alasan pembatalan"
      :loading="cancelDialog.isLoading.value"
      :error="cancelDialog.error.value"
      @close="closeCancelDialog"
      @confirm="submitCancel"
    />

    <ReasonConfirmDialog
      :open="cancelPaymentDialog.isOpen.value"
      title="Batalkan pembayaran?"
      description="Invoice kembali Belum Dibayar. Pembayaran yang dibatalkan tetap tercatat di riwayat."
      confirm-text="Batalkan pembayaran"
      reason-label="Alasan pembatalan"
      :loading="cancelPaymentDialog.isLoading.value"
      :error="cancelPaymentDialog.error.value"
      @close="closeCancelPaymentDialog"
      @confirm="submitCancelPayment"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { formatCurrency, formatDate, formatDateTime } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { openPrivateFile } from "@/utils/privateFile";
import { createResourceApi, http } from "@/utils/resourceApi";
import InvoicePaperSheet from "./components/InvoicePaperSheet.vue";
import PayInvoiceModal from "./components/PayInvoiceModal.vue";
import ReasonConfirmDialog from "./components/ReasonConfirmDialog.vue";
import InvoiceStatusBadge from "./components/InvoiceStatusBadge.vue";
import { useInvoicePdf } from "./components/useInvoicePdf";
import type { CompanyBankAccount, InvoiceDetail, InvoiceGroupDetail, InvoicePaymentRow } from "./types";

const route = useRoute();
const router = useRouter();
const { success, error: notifyError } = useNotification();
const invoiceApi = createResourceApi("/invoices");
const pdf = useInvoicePdf();

const invoice = ref<InvoiceDetail | null>(null);
const bankAccounts = ref<CompanyBankAccount[]>([]);
const loading = ref(true);
const paymentDialog = { isOpen: ref(false) };
const cancelDialog = { isOpen: ref(false), isLoading: ref(false), error: ref("") };
const cancelPaymentDialog = {
  isOpen: ref(false),
  isLoading: ref(false),
  error: ref(""),
  target: ref<InvoicePaymentRow | null>(null),
};

const invoiceId = computed(() => Number(route.params.id));
const activePayment = computed(() => invoice.value?.payments.find((payment) => payment.status === "active") ?? null);
const showCancelAction = computed(
  () => invoice.value?.status === "issued" && (invoice.value.abilities.cancel || activePayment.value !== null),
);
const brandBankAccounts = computed(() =>
  invoice.value ? bankAccounts.value.filter((account) => account.brand === invoice.value?.brand) : [],
);

const headerDescription = computed(() => {
  if (!invoice.value) return "";

  const { customer, po_customer: poCustomer, invoice_date: invoiceDate, creator } = invoice.value;

  return `${customer.name} · PO customer ${poCustomer.customer_po_number ?? "-"} · Diterbitkan ${formatDate(invoiceDate)} oleh ${creator.name}`;
});

const outstandingCaption = computed(() => {
  if (!invoice.value) return "";

  const base = `dari ${formatCurrency(invoice.value.total)}`;

  if (invoice.value.status === "cancelled") return `${base} · dibatalkan`;
  if (invoice.value.payment_status === "paid") return `${base} · lunas`;
  if (invoice.value.is_overdue) return `${base} · terlambat ${invoice.value.days_overdue} hari`;

  return `${base} · jatuh tempo ${formatDate(invoice.value.due_date)}`;
});

watch(
  () => route.fullPath,
  () => {
    if (route.params.id === undefined) return;
    if (Number.isInteger(invoiceId.value) && invoiceId.value > 0) fetchInvoice();
    else redirectToErrorPage(router, 404);
  },
  { immediate: true },
);

async function fetchInvoice() {
  loading.value = true;

  try {
    const [invoiceResponse, accountsResponse] = await Promise.all([
      invoiceApi.getById(invoiceId.value),
      bankAccounts.value.length === 0 ? http.get("/company-bank-accounts").catch(() => null) : Promise.resolve(null),
    ]);

    invoice.value = invoiceResponse.data.data;

    if (accountsResponse?.data?.data) {
      bankAccounts.value = accountsResponse.data.data;
    }
  } catch (e: any) {
    if (!redirectToErrorPage(router, e.response?.status)) {
      notifyError("Gagal", actionErrorMessage(e, "Gagal memuat invoice."));
    }
  } finally {
    loading.value = false;
  }
}

function goBack() {
  router.push({ name: "invoices.index" });
}

function openProof(payment: InvoicePaymentRow) {
  openPrivateFile(`/api/invoice-payments/${payment.id}/proof`, "Menyiapkan bukti transfer...");
}

function handlePaid(updated: InvoiceDetail | InvoiceGroupDetail) {
  invoice.value = updated as InvoiceDetail;
  paymentDialog.isOpen.value = false;
  success("Berhasil", "Pembayaran tersimpan.");
}

function openCancelDialog() {
  cancelDialog.error.value = "";
  cancelDialog.isOpen.value = true;
}

function closeCancelDialog() {
  if (cancelDialog.isLoading.value) return;

  cancelDialog.isOpen.value = false;
}

async function submitCancel(reason: string) {
  if (!invoice.value) return;

  cancelDialog.isLoading.value = true;
  cancelDialog.error.value = "";

  try {
    const response = await http.post(`/invoices/${invoice.value.id}/cancel`, { reason });

    invoice.value = response.data.data;
    cancelDialog.isOpen.value = false;
    success("Berhasil", "Invoice dibatalkan.");
  } catch (e) {
    cancelDialog.error.value = actionErrorMessage(e, "Gagal membatalkan invoice.");
  } finally {
    cancelDialog.isLoading.value = false;
  }
}

function openCancelPaymentDialog(payment: InvoicePaymentRow) {
  cancelPaymentDialog.target.value = payment;
  cancelPaymentDialog.error.value = "";
  cancelPaymentDialog.isOpen.value = true;
}

function closeCancelPaymentDialog() {
  if (cancelPaymentDialog.isLoading.value) return;

  cancelPaymentDialog.isOpen.value = false;
}

async function submitCancelPayment(reason: string) {
  const target = cancelPaymentDialog.target.value;
  if (!target) return;

  cancelPaymentDialog.isLoading.value = true;
  cancelPaymentDialog.error.value = "";

  try {
    const response = await http.post(`/invoice-payments/${target.id}/cancel`, { reason });

    invoice.value = response.data.data;
    cancelPaymentDialog.isOpen.value = false;
    success("Berhasil", "Pembayaran dibatalkan.");
  } catch (e) {
    cancelPaymentDialog.error.value = actionErrorMessage(e, "Gagal membatalkan pembayaran.");
  } finally {
    cancelPaymentDialog.isLoading.value = false;
  }
}
</script>
