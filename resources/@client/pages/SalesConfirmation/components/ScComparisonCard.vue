<template>
  <CardSection title="Perbandingan Quotation & PO Customer" flush>
    <template #meta>
      <div class="text-caption">
        <span class="font-mono">{{ detail.quotation?.nomor_penawaran || "-" }}</span>
        <template v-if="detail.quotation?.marketing_name"> · {{ detail.quotation.marketing_name }}</template>
        <template v-if="priceValidity !== '-'"> · Berlaku {{ priceValidity }}</template>
      </div>
    </template>

    <template v-if="quotationHref || poCustomerHref" #action>
      <div class="hidden sm:flex flex-wrap items-center gap-2">
        <Button
          v-if="quotationHref"
          as="a"
          variant="outline-secondary"
          size="sm"
          :href="quotationHref"
          target="_blank"
          rel="noopener"
          class="gap-1.5 shadow-none max-lg:min-h-11"
        >
          Buka Quotation
          <Lucide icon="ExternalLink" class="w-3.5 h-3.5" />
        </Button>
        <Button
          v-if="poCustomerHref"
          as="a"
          variant="outline-secondary"
          size="sm"
          :href="poCustomerHref"
          target="_blank"
          rel="noopener"
          class="gap-1.5 shadow-none max-lg:min-h-11"
        >
          Lihat PO Customer
          <Lucide icon="ExternalLink" class="w-3.5 h-3.5" />
        </Button>
      </div>
    </template>

    <div class="space-y-4 p-4">
      <div v-if="quotationHref || poCustomerHref" class="flex sm:hidden flex-wrap items-center gap-2">
        <Button
          v-if="quotationHref"
          as="a"
          variant="outline-secondary"
          size="sm"
          :href="quotationHref"
          target="_blank"
          rel="noopener"
          class="gap-1.5 shadow-none max-lg:min-h-11"
        >
          Buka Quotation
          <Lucide icon="ExternalLink" class="w-3.5 h-3.5" />
        </Button>
        <Button
          v-if="poCustomerHref"
          as="a"
          variant="outline-secondary"
          size="sm"
          :href="poCustomerHref"
          target="_blank"
          rel="noopener"
          class="gap-1.5 shadow-none max-lg:min-h-11"
        >
          Lihat PO Customer
          <Lucide icon="ExternalLink" class="w-3.5 h-3.5" />
        </Button>
      </div>

      <div class="gap-4 grid grid-cols-1 lg:grid-cols-2">
        <div class="space-y-1.5 min-w-0">
          <div class="text-overline">Quotation</div>
          <DetailList :items="quotationDetailItems" label-width="116px" :collapse-empty="false">
            <template #value-payment>
              {{ quotationPaymentText }}
              <span v-if="quotationPaymentRaw" class="text-caption">({{ quotationPaymentRaw }})</span>
            </template>
            <template #value-location="{ item }">
              <span class="whitespace-pre-line">{{ item.value ?? "-" }}</span>
            </template>
          </DetailList>
        </div>

        <div class="space-y-1.5 min-w-0">
          <div class="text-overline">PO Customer</div>
          <DetailList :items="poCustomerDetailItems" label-width="116px" :collapse-empty="false">
            <template #value-payment>
              <span v-if="comparison.paymentDiffers" class="inline-flex flex-wrap items-center gap-1.5">
                <span class="!text-warning-text">{{ poPaymentText }}</span>
                <Badge variant="soft-warning" size="sm">≠ Quotation</Badge>
              </span>
              <template v-else>{{ poPaymentText }}</template>
            </template>
          </DetailList>
        </div>
      </div>

      <ScItemsTable :rows="comparison.rows" />

      <div>
        <span class="block mb-1.5 text-form-label">File PO customer</span>
        <ScFileRow
          v-if="poFileUrl"
          :name="poFileName"
          :url="poFileUrl"
          :download-name="detail.po_customer.customer_po_file_name"
        />
        <div v-else class="p-3 border border-line-strong border-dashed rounded-lg text-body text-center">
          Tidak ada lampiran
        </div>
      </div>

      <details v-if="quotationApprovals.length" class="group border border-line rounded-lg">
        <summary class="flex justify-between items-center gap-2 px-3 py-2 text-body-strong cursor-pointer list-none">
          <span class="flex items-center gap-1.5">
            <Lucide icon="ChevronRight" class="w-4 h-4 text-ink-tertiary group-open:rotate-90 transition-transform" />
            Persetujuan Quotation
          </span>
          <span class="text-caption">{{ quotationApprovalsSummary }}</span>
        </summary>

        <ul class="space-y-1.5 px-3 pb-3">
          <li
            v-for="step in quotationApprovals"
            :key="step.label"
            class="flex items-start gap-2 p-2 border rounded-lg"
            :class="step.status === 'approved' ? 'border-success-border bg-success-subtle/70' : 'border-line bg-subtle'"
          >
            <Lucide
              :icon="step.status === 'approved' ? 'CheckCircle2' : step.status === 'rejected' ? 'XCircle' : 'Clock'"
              class="mt-0.5 w-4 h-4 shrink-0"
              :class="
                step.status === 'approved'
                  ? 'text-success-text'
                  : step.status === 'rejected'
                    ? 'text-danger-text'
                    : 'text-ink-tertiary'
              "
            />
            <div class="min-w-0">
              <div class="text-body-strong">{{ step.label }}</div>
              <div class="text-caption">{{ step.text }}</div>
            </div>
          </li>
        </ul>
      </details>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDate, formatDateTime } from "@/utils/format";
import type { SalesConfirmationDetail } from "@/types";

import { formatPayment, type Comparison } from "../comparison";
import ScFileRow from "./ScFileRow.vue";
import ScItemsTable from "./ScItemsTable.vue";

const props = defineProps<{
  detail: SalesConfirmationDetail;
  comparison: Comparison;
  quotationHref: string | null;
  poCustomerHref: string | null;
}>();

const MONTH_SHORT = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Ags", "Sep", "Okt", "Nov", "Des"];

const priceValidity = computed<string>(() => {
  const quotation = props.detail.quotation;
  if (!quotation?.masa_berlaku || !quotation?.sampai_dengan) return "-";

  const from = new Date(quotation.masa_berlaku);
  const to = new Date(quotation.sampai_dengan);
  const part = (date: Date, withYear: boolean) =>
    `${String(date.getDate()).padStart(2, "0")} ${MONTH_SHORT[date.getMonth()]}${withYear ? ` ${date.getFullYear()}` : ""}`;

  return `${part(from, from.getFullYear() !== to.getFullYear())} - ${part(to, true)}`;
});

const deliveryLabel = computed<string>(() => {
  const quotation = props.detail.quotation;
  const type = String(quotation?.type_pengiriman ?? "")
    .trim()
    .toLowerCase();
  const typeLabel = type.charAt(0).toUpperCase() + type.slice(1);
  return [typeLabel, String(quotation?.metode ?? "").trim()].filter(Boolean).join(" · ") || "-";
});

const rawQuotationPayment = computed<string>(() => {
  const quotation = props.detail.quotation;
  const type = String(quotation?.tipe_pembayaran ?? "").trim();
  if (!type) return "";
  return Number(quotation?.repayment_hari) > 0 && type.toUpperCase() === "CUSTOM"
    ? `${type} ${quotation?.repayment_hari} hari`
    : type;
});

const quotationPaymentText = computed<string>(() => {
  const payment = props.comparison.quotationPayment;
  return payment ? formatPayment(payment) : rawQuotationPayment.value || "-";
});

const quotationPaymentRaw = computed<string>(() =>
  props.comparison.quotationPayment && rawQuotationPayment.value !== quotationPaymentText.value
    ? rawQuotationPayment.value
    : "",
);

const poPaymentText = computed<string>(() => {
  const payment = props.comparison.poPayment;
  if (payment) return formatPayment(payment);
  return props.detail.po_customer.payment_type_label ?? props.detail.po_customer.payment_type ?? "-";
});

const quotationDetailItems = computed(() => {
  const quotation = props.detail.quotation;
  return [
    { key: "payment", label: "Pembayaran", value: quotationPaymentText.value },
    { label: "Pengiriman", value: deliveryLabel.value },
    { key: "location", label: "Lokasi", value: quotation?.lokasi_pengiriman || "-" },
  ];
});

const poCustomerDetailItems = computed(() => {
  const order = props.detail.po_customer;
  const poDateParts = [
    formatDate(order.customer_po_date),
    order.estimated_delivery_date ? `Estimasi kirim ${formatDate(order.estimated_delivery_date)}` : null,
  ].filter(Boolean);

  return [
    { key: "payment", label: "Pembayaran", value: poPaymentText.value },
    { label: "Tanggal PO", value: poDateParts.join(" · ") || "-" },
    {
      label: "Dibuat oleh",
      value: [order.creator?.name, formatDateTime(order.created_at)].filter(Boolean).join(" · ") || "-",
    },
  ];
});

const quotationApprovals = computed<Array<{ label: string; text: string; status: string }>>(() =>
  (props.detail.quotation?.approvals ?? []).map((step) => {
    const label = step.step_name || `Langkah ${step.step_order}`;
    if (step.status === "approved") {
      const date = formatDate(step.acted_at);
      return { label, text: step.actor_name ? `${step.actor_name} · ${date}` : date, status: step.status };
    }
    if (step.status === "rejected") return { label, text: "Ditolak", status: step.status };
    return { label, text: "Menunggu", status: step.status };
  }),
);

const quotationApprovalsSummary = computed<string>(() => {
  const steps = quotationApprovals.value;
  if (steps.some((step) => step.status === "rejected")) return "Ditolak";
  const approvedCount = steps.filter((step) => step.status === "approved").length;
  if (approvedCount === steps.length) return `Disetujui (${steps.length} langkah)`;
  return `${approvedCount} dari ${steps.length} langkah`;
});

const poFileUrl = computed<string | null>(() => {
  const path = props.detail.po_customer.customer_po_file_path;
  return path ? `/storage/${path}` : null;
});

const poFileName = computed<string>(
  () => props.detail.po_customer.customer_po_file_name || props.detail.po_customer.customer_po_file_path || "",
);
</script>
