<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="plain" :title="PAGE_TITLE" description="Penerimaan volume dari PO Supplier.">
        <template #action>
          <div class="flex items-center gap-2">
            <Badge v-if="!loading && goodsReceipt" :variant="isCancelled ? 'soft-danger' : 'soft-success'">
              {{ goodsReceipt.status_label }}
            </Badge>
            <Button variant="white" @click="goBackToIndex">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu
              v-if="!loading && goodsReceipt"
              variant="labeled"
              button-variant="white"
              title="Aksi"
              :actions="actions"
            />
          </div>
        </template>
      </PageHeader>

      <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[320px] text-ink-tertiary">
        <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
        <span class="text-body">Memuat data Goods Receipt...</span>
      </div>

      <div v-else-if="!goodsReceipt" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Goods Receipt tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke daftar Goods Receipt.</p>
      </div>

      <template v-else>
        <SidebarLayout width="narrow" sidebar-label="Supplier PO dan dokumen">
          <CardSection title="Goods Receipt">
            <DetailList :items="detailItems" :collapse-empty="false" />
          </CardSection>

          <CardSection title="Item">
            <SimpleTable min-width="360px">
              <template #head>
                <tr>
                  <th class="text-left">Produk</th>
                  <th class="text-right">Volume diakui</th>
                </tr>
              </template>

              <tr v-for="item in goodsReceipt.items" :key="item.id">
                <td>
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="text-body-strong">{{ item.product?.name || "-" }}</span>
                    <Badge v-if="item.product_differs_from_po" variant="soft-pending">Beda dari PO</Badge>
                  </div>
                  <div v-if="item.product?.size" class="text-caption">{{ item.product.size }}</div>
                </td>
                <td class="num-sm text-right whitespace-nowrap">
                  {{ formatNumber(item.received_volume) }} {{ VOLUME_UNIT }}
                </td>
              </tr>

              <tr v-if="!goodsReceipt.items.length">
                <td colspan="2" class="!py-6 text-body text-center">Belum ada item.</td>
              </tr>

              <template v-if="goodsReceipt.items.length" #foot>
                <tr>
                  <td class="text-body-strong text-right">Total volume diakui</td>
                  <td class="num-md text-right whitespace-nowrap">{{ totalVolumeLabel }}</td>
                </tr>
              </template>
            </SimpleTable>
          </CardSection>

          <CardSection v-if="isCancelled" title="Pembatalan">
            <div class="space-y-2">
              <div class="text-body-strong">
                {{
                  [goodsReceipt.canceller?.name ?? "-", formatDateTime(goodsReceipt.cancelled_at)]
                    .filter(Boolean)
                    .join(" · ")
                }}
              </div>
              <div class="bg-subtle px-3 py-2 border border-line rounded-lg text-body whitespace-pre-line">
                {{ goodsReceipt.cancel_reason || "-" }}
              </div>
            </div>
          </CardSection>

          <template #sidebar>
            <CardSection title="Supplier PO">
              <template v-if="goodsReceipt.po_supplier">
                <RouterLink
                  :to="{ name: 'po-suppliers.show', params: { id: goodsReceipt.po_supplier.id } }"
                  class="text-body-strong text-primary"
                  :class="{ 'font-mono': goodsReceipt.po_supplier.number }"
                >
                  {{ poSupplierNumberLabel(goodsReceipt.po_supplier.number) }}
                </RouterLink>
                <div class="text-caption">{{ goodsReceipt.po_supplier.supplier?.name || "-" }}</div>
                <div v-if="goodsReceipt.po_supplier.terminal" class="text-caption">
                  {{ goodsReceipt.po_supplier.terminal.nama_terminal }}
                </div>
              </template>
              <div v-else class="text-body">-</div>
            </CardSection>

            <CardSection title="Dokumen GR">
              <Button
                v-if="goodsReceipt.file"
                variant="outline-primary"
                class="inline-flex items-center gap-2 w-full"
                @click="openDocument"
              >
                <Lucide icon="ExternalLink" class="w-4 h-4" />
                Buka dokumen
              </Button>
              <div v-else class="text-body">Tidak ada dokumen</div>
            </CardSection>
          </template>
        </SidebarLayout>

        <CancelGoodsReceiptModal
          :open="cancelModal.isOpen.value"
          :goods-receipt-id="goodsReceiptId"
          @close="cancelModal.isOpen.value = false"
          @saved="load"
        />
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { poSupplierNumberLabel } from "@/pages/PoSupplier/status";
import { formatDate, formatDateTime, formatNumber, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { openPrivateFile } from "@/utils/privateFile";
import type { ApiResponse, GoodsReceiptDetail } from "@/types";
import CancelGoodsReceiptModal from "./components/CancelGoodsReceiptModal.vue";

const route = useRoute();
const router = useRouter();
const { error: notifyError } = useNotification();

const PAGE_TITLE = "Detail Goods Receipt";

const goodsReceiptId = Number(route.params.id);

const goodsReceipt = ref<GoodsReceiptDetail | null>(null);
const loading = ref(true);

const cancelModal = { isOpen: ref(false) };

const actions = computed<RowAction[]>(() => [
  {
    key: "cancel",
    label: "Batal GR",
    icon: "XCircle",
    danger: true,
    visible: goodsReceipt.value?.can_cancel === true,
    onClick: () => (cancelModal.isOpen.value = true),
  },
]);

const isCancelled = computed<boolean>(() => goodsReceipt.value?.status === "cancelled");

const totalVolumeLabel = computed<string>(
  () => `${formatNumber(goodsReceipt.value?.total_volume ?? 0)} ${VOLUME_UNIT}`,
);

const detailItems = computed(() => {
  const receipt = goodsReceipt.value;
  if (!receipt) return [];

  return [
    { key: "number", label: "Nomor GR", value: receipt.number, mono: true },
    { key: "received_at", label: "Tgl terima", value: formatDate(receipt.received_at) },
    { key: "received_by", label: "Diterima oleh", value: receipt.received_by_name },
    {
      key: "creator",
      label: "Dibuat oleh",
      value: [receipt.creator?.name, formatDateTime(receipt.created_at)].filter(Boolean).join(" · "),
    },
  ];
});

onMounted(load);

async function load(): Promise<void> {
  if (!Number.isInteger(goodsReceiptId) || goodsReceiptId <= 0) {
    goodsReceipt.value = null;
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  loading.value = true;
  try {
    const { data } = await axios.get<ApiResponse<GoodsReceiptDetail>>(`/api/goods-receipts/${goodsReceiptId}`);
    goodsReceipt.value = data.data;
  } catch (e: any) {
    goodsReceipt.value = null;
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat Goods Receipt."));
  } finally {
    loading.value = false;
  }
}

function openDocument(): void {
  const file = goodsReceipt.value?.file;
  if (!file) return;
  void openPrivateFile(file.url);
}

function goBackToIndex(): void {
  router.push({ name: "goods-receipts.index" });
}
</script>
