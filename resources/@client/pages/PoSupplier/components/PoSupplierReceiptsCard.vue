<template>
  <CardSection title="Goods Receipt">
    <template v-if="canRecord" #action>
      <Button
        type="button"
        variant="outline-secondary"
        class="inline-flex items-center gap-1.5"
        @click="emit('record')"
      >
        <Lucide icon="Plus" class="w-4 h-4" />
        Catat GR
      </Button>
    </template>

    <div v-if="loading" class="flex justify-center items-center gap-3 py-6 text-ink-tertiary">
      <Lucide icon="Loader2" class="w-5 h-5 animate-spin" />
      <span class="text-body">Memuat Goods Receipt...</span>
    </div>

    <SimpleTable v-else min-width="480px">
      <template #head>
        <tr>
          <th class="text-left">Nomor GR</th>
          <th class="text-left">Tgl terima</th>
          <th class="text-right">Item</th>
          <th class="text-center">Status</th>
        </tr>
      </template>

      <tr v-for="receipt in receipts" :key="receipt.id" :class="receipt.status === 'cancelled' ? 'opacity-60' : ''">
        <td>
          <RouterLink
            :to="{ name: 'goods-receipts.show', params: { id: receipt.id } }"
            class="text-body-strong font-mono text-primary hover:underline"
          >
            {{ receipt.number }}
          </RouterLink>
        </td>
        <td class="num-sm whitespace-nowrap">{{ formatDate(receipt.received_at) }}</td>
        <td class="num-sm text-right whitespace-nowrap">{{ receipt.items_count }} produk</td>
        <td class="text-center">
          <Badge :variant="receipt.status === 'cancelled' ? 'soft-danger' : 'soft-success'">
            {{ receipt.status_label }}
          </Badge>
        </td>
      </tr>

      <tr v-if="!receipts.length">
        <td colspan="4" class="!py-6 text-body text-center">Belum ada Goods Receipt untuk PO ini.</td>
      </tr>
    </SimpleTable>
  </CardSection>
</template>

<script setup lang="ts">
import { onMounted, ref } from "vue";
import { RouterLink } from "vue-router";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDate } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiPaginatedResponse, GoodsReceiptIndexRow } from "@/types";

const props = defineProps<{ poSupplierId: number; canRecord: boolean }>();

const emit = defineEmits<{ (e: "record"): void }>();

const { error: notifyError } = useNotification();

const receipts = ref<GoodsReceiptIndexRow[]>([]);
const loading = ref(true);

onMounted(fetchReceipts);

async function fetchReceipts(): Promise<void> {
  loading.value = true;
  try {
    const { data } = await axios.get<ApiPaginatedResponse<GoodsReceiptIndexRow>>("/api/goods-receipts", {
      params: { po_supplier_id: props.poSupplierId, include_cancelled: 1, per_page: 100 },
    });
    receipts.value = data.data ?? [];
  } catch (e: unknown) {
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat daftar Goods Receipt."));
  } finally {
    loading.value = false;
  }
}

defineExpose({ fetchReceipts });
</script>
