<template>
  <article
    class="relative bg-surface shadow-md mx-auto p-6 sm:p-8 lg:p-10 border border-line rounded-lg max-w-[780px] md:aspect-[210/297] overflow-hidden text-ink"
  >
    <div
      v-if="invoice.status === 'cancelled'"
      aria-hidden="true"
      class="top-1/2 left-1/2 z-0 absolute font-extrabold text-danger-text/15 text-6xl sm:text-7xl tracking-[0.2em] -translate-x-1/2 -translate-y-1/2 -rotate-[28deg] pointer-events-none select-none"
    >
      BATAL
    </div>

    <div class="z-10 relative flex flex-col gap-5">
      <header class="flex flex-wrap justify-between items-center gap-4 pb-3 border-ink border-b-2">
        <div class="flex items-center gap-2.5">
          <img :src="brandLogoSrc" :alt="`Logo ${brandLabel}`" class="w-auto h-10 sm:h-11 object-contain" />
          <img :src="LOGO_CRS_SRC" alt="Logo Crushed Stone" class="w-auto h-10 sm:h-11 object-contain" />
        </div>

        <div class="text-right">
          <div class="font-extrabold text-primary-text text-xl sm:text-2xl tracking-widest">INVOICE</div>
        </div>
      </header>

      <div
        class="flex flex-wrap justify-between items-center gap-2 bg-subtle px-3.5 py-2 border border-line rounded-sm text-body"
      >
        <div>
          <span class="text-ink-secondary">No. Invoice : </span>
          <strong class="font-mono text-ink">{{ invoice.number }}</strong>
        </div>

        <div>
          <span class="text-ink-secondary">Tanggal : </span>
          <strong class="text-ink">{{ formatDate(invoice.invoice_date) }}</strong>
        </div>
      </div>

      <section
        class="gap-5 grid grid-cols-1 md:grid-cols-[minmax(0,1.15fr)_minmax(0,1.35fr)_minmax(0,0.8fr)] text-body"
      >
        <div class="space-y-1">
          <div class="text-overline !text-ink-tertiary">DITAGIHKAN KEPADA</div>
          <div class="font-bold text-ink uppercase">{{ invoice.bill_to.name }}</div>
          <div v-if="invoice.bill_to.npwp" class="text-caption !text-ink-secondary">
            NPWP {{ invoice.bill_to.npwp }}
          </div>
          <div v-if="invoice.bill_to.address" class="text-caption !text-ink-secondary whitespace-pre-line">
            {{ invoice.bill_to.address }}
          </div>
        </div>

        <div class="space-y-1">
          <div class="text-overline !text-ink-tertiary">REFERENSI</div>
          <dl class="gap-x-2 gap-y-1 grid grid-cols-[auto_auto_minmax(0,1fr)] items-baseline text-caption !text-ink">
            <dt class="text-ink-secondary whitespace-nowrap">PO customer</dt>
            <span class="text-ink-tertiary">:</span>
            <dd class="font-medium break-words">{{ invoice.po_customer.customer_po_number ?? "-" }}</dd>

            <dt class="text-ink-secondary whitespace-nowrap">Sales Order</dt>
            <span class="text-ink-tertiary">:</span>
            <dd class="font-mono font-medium whitespace-nowrap">{{ invoice.sales_order.number }}</dd>

            <dt class="text-ink-secondary whitespace-nowrap">Termin</dt>
            <span class="text-ink-tertiary">:</span>
            <dd class="font-medium whitespace-nowrap">{{ paymentTermLabel }}</dd>
          </dl>
        </div>

        <div class="space-y-1">
          <div class="text-overline !text-ink-tertiary">JATUH TEMPO</div>
          <div class="font-bold text-ink">{{ formatDate(invoice.due_date) }}</div>
          <div v-if="invoice.is_overdue" class="font-medium text-caption !text-danger-text">
            Terlambat {{ invoice.days_overdue }} hari
          </div>
        </div>
      </section>

      <section class="overflow-x-auto">
        <table class="border border-line w-full min-w-[540px] border-collapse text-body">
          <thead>
            <tr class="bg-primary text-ink-on-solid text-caption">
              <th class="px-3 py-2 border border-primary font-semibold text-left">No. DO / Surat Jalan</th>
              <th class="px-3 py-2 border border-primary font-semibold text-left">Tgl diterima</th>
              <th class="px-3 py-2 border border-primary font-semibold text-left">Produk</th>
              <th class="px-3 py-2 border border-primary font-semibold text-right">Volume (m³)</th>
              <th class="px-3 py-2 border border-primary font-semibold text-right">Harga / m³</th>
              <th class="px-3 py-2 border border-primary font-semibold text-right">Jumlah</th>
            </tr>
          </thead>

          <tbody>
            <tr>
              <td class="px-3 py-2.5 border border-line font-mono text-caption !text-ink align-top whitespace-nowrap">
                <div>{{ invoice.delivery_order.number }}</div>
                <div v-if="invoice.delivery_order.delivery_note_number" class="text-ink-secondary">
                  {{ invoice.delivery_order.delivery_note_number }}
                </div>
              </td>
              <td class="px-3 py-2.5 border border-line align-top whitespace-nowrap">
                {{ formatShortDate(invoice.received_at) }}
              </td>
              <td class="px-3 py-2.5 border border-line align-top">
                {{ invoice.product_name }}
              </td>
              <td class="px-3 py-2.5 border border-line num-sm text-right align-top whitespace-nowrap">
                {{ formatDecimal(invoice.volume) }}
              </td>
              <td class="px-3 py-2.5 border border-line num-sm text-right align-top whitespace-nowrap">
                {{ formatSheetCurrency(invoice.unit_price) }}
              </td>
              <td class="px-3 py-2.5 border border-line num-sm text-right align-top whitespace-nowrap">
                {{ formatSheetCurrency(invoice.dpp) }}
              </td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="items-start gap-5 grid grid-cols-1 md:grid-cols-12">
        <div class="md:col-span-6 pt-1">
          <div class="pl-3 border-ink border-l-[3px]">
            <div class="font-bold text-ink text-body">Terbilang:</div>
            <div class="mt-0.5 text-ink-secondary text-caption italic">{{ terbilangText }}</div>
          </div>
        </div>

        <div class="md:flex md:justify-end md:col-span-6">
          <table class="border border-line w-full md:max-w-[300px] border-collapse text-body">
            <tbody>
              <tr>
                <td class="px-3 py-1.5 border border-line text-ink-secondary">Total Volume</td>
                <td class="px-3 py-1.5 border border-line num-sm text-right whitespace-nowrap">
                  {{ formatDecimal(invoice.volume) }}
                </td>
              </tr>
              <tr>
                <td class="px-3 py-1.5 border border-line text-ink-secondary">DPP</td>
                <td class="px-3 py-1.5 border border-line num-sm text-right whitespace-nowrap">
                  {{ formatSheetCurrency(invoice.dpp) }}
                </td>
              </tr>
              <tr>
                <td class="px-3 py-1.5 border border-line text-ink-secondary">
                  PPN {{ formatPercentRate(invoice.ppn_rate) }}
                </td>
                <td class="px-3 py-1.5 border border-line num-sm text-right whitespace-nowrap">
                  {{ formatSheetCurrency(invoice.ppn) }}
                </td>
              </tr>
              <tr class="bg-primary font-bold text-ink-on-solid">
                <td class="px-3 py-2 border border-primary">Total</td>
                <td class="px-3 py-2 border border-primary num-md !text-ink-on-solid text-right whitespace-nowrap">
                  {{ formatSheetCurrency(invoice.total) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <footer class="items-end gap-6 grid grid-cols-1 md:grid-cols-12 pt-2 text-body">
        <div class="space-y-1 md:col-span-7">
          <div class="text-overline !text-ink-tertiary">PEMBAYARAN KE</div>
          <template v-if="accounts.length > 0">
            <div v-for="account in accounts" :key="account.code" class="text-caption !text-ink">
              {{ account.bank }} · {{ account.account_number }} · a.n. {{ account.account_name }}
            </div>
          </template>
          <div v-else class="text-caption !text-ink-secondary">-</div>
          <div class="pt-0.5 text-caption !text-ink-secondary">
            Cantumkan nomor {{ invoice.group ? "kelompok atau nomor invoice" : "invoice" }} pada berita transfer.
          </div>
        </div>

        <div class="md:col-span-5 text-caption !text-ink text-center">
          <div>Hormat kami,</div>
          <div class="h-14"></div>
          <div>( ................................ )</div>
          <div class="font-medium">Admin Finance</div>
        </div>
      </footer>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { formatDate, formatPercentRate, toDateKey } from "@/utils/format";
import { terbilangRupiah } from "./terbilang";
import type { CompanyBankAccount, InvoiceDetail } from "../types";

const LOGO_CRS_SRC = "/images/logo-crs.png";
const BRAND_LOGOS: Record<InvoiceDetail["brand"], { src: string; label: string }> = {
  tds: { src: "/images/logo-new.png", label: "TDS" },
  proenergi: { src: "/images/logo-proenergi.png", label: "Proenergi" },
};

const props = defineProps<{ invoice: InvoiceDetail; accounts: CompanyBankAccount[] }>();

const brandLogoSrc = computed(() => BRAND_LOGOS[props.invoice.brand].src);
const brandLabel = computed(() => BRAND_LOGOS[props.invoice.brand].label);

const paymentTermLabel = computed(() => {
  const { payment_type: paymentType, payment_term_days: days } = props.invoice.po_customer;

  return paymentType === "CREDIT" ? `Credit ${days ?? "-"} hari` : paymentType;
});

const terbilangText = computed(() => terbilangRupiah(props.invoice.total));

function formatShortDate(value?: string | null): string {
  const key = toDateKey(value);

  return key ? `${key.slice(8, 10)}-${key.slice(5, 7)}-${key.slice(0, 4)}` : "-";
}

function formatDecimal(value: number): string {
  return value.toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatSheetCurrency(value: number): string {
  const hasFraction = Math.abs(value % 1) > 0.001;
  const formatted = value.toLocaleString("id-ID", {
    minimumFractionDigits: hasFraction ? 2 : 0,
    maximumFractionDigits: 2,
  });

  return `Rp ${formatted}`;
}
</script>
