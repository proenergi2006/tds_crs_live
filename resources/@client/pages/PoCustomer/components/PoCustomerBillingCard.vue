<template>
  <CardSection title="Tagihan">
    <template v-if="canViewInvoice" #action>
      <RouterLink :to="{ name: 'invoices.index', query: { customer_id: customerId } }" class="text-caption text-link">
        Lihat di Invoice
      </RouterLink>
    </template>

    <div class="flex flex-col gap-4">
      <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="min-w-0">
          <dt class="text-overline">Terkirim</dt>
          <dd class="mt-1 num-md">{{ formatVolume(billing.delivered_volume) }}</dd>
        </div>
        <div class="min-w-0">
          <dt class="text-overline">Ditagih</dt>
          <dd class="mt-1 num-md">{{ formatVolume(billing.billed_volume) }}</dd>
          <dd v-if="billing.unbilled_volume > 0" class="text-caption">
            {{ formatVolume(billing.unbilled_volume) }} belum
          </dd>
        </div>
        <div class="min-w-0">
          <dt class="text-overline">Nilai ditagih</dt>
          <dd class="mt-1 num-md">{{ formatCurrency(billing.billed_total) }}</dd>
        </div>
        <div class="min-w-0">
          <dt class="text-overline">Sisa tagihan</dt>
          <dd class="mt-1 num-md">{{ formatCurrency(billing.outstanding_total) }}</dd>
        </div>
      </dl>

      <SimpleTable v-if="billing.invoices.length > 0" min-width="40rem">
        <template #head>
          <tr>
            <th scope="col" class="text-left">Invoice</th>
            <th scope="col" class="text-left">DO</th>
            <th scope="col" class="text-left">Jatuh tempo</th>
            <th scope="col" class="text-right">Total</th>
            <th scope="col" class="text-right">Sisa</th>
            <th scope="col" class="text-left">Status</th>
          </tr>
        </template>

        <tr v-for="invoice in billing.invoices" :key="invoice.id">
          <td class="font-mono whitespace-nowrap">
            <RouterLink
              v-if="canViewInvoice"
              :to="{ name: 'invoices.show', params: { id: invoice.id } }"
              class="text-link"
            >
              {{ invoice.number }}
            </RouterLink>
            <span v-else>{{ invoice.number }}</span>
          </td>
          <td class="font-mono text-caption whitespace-nowrap">{{ invoice.delivery_order_number }}</td>
          <td class="whitespace-nowrap">{{ formatDate(invoice.due_date) }}</td>
          <td class="num-sm text-right">{{ formatNumber(invoice.total) }}</td>
          <td class="num-sm text-right">{{ formatNumber(invoice.outstanding) }}</td>
          <td>
            <InvoiceStatusBadge
              :row="{ status: 'issued', payment_status: invoice.payment_status, is_overdue: invoice.is_overdue }"
            />
          </td>
        </tr>
      </SimpleTable>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { RouterLink } from "vue-router";

import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import InvoiceStatusBadge from "@/pages/Invoice/components/InvoiceStatusBadge.vue";
import { useAuthStore } from "@/stores/auth";
import { formatCurrency, formatDate, formatNumber, formatVolume } from "@/utils/format";
import type { components } from "@/types/generated/invoice-touchpoints";

defineProps<{ billing: components["schemas"]["PoCustomerBilling"]; customerId: number }>();

const auth = useAuthStore();

const canViewInvoice = computed(() => auth.can("invoice.view"));
</script>
