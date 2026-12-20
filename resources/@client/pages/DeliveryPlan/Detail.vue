<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader variant="plain" :title="plan ? plan.number : PAGE_TITLE" :class="plan ? '[&_h2]:font-mono' : ''">
        <template v-if="plan" #title-suffix>
          <Badge size="sm" :variant="deliveryPlanStatusBadgeVariant(plan.status)">{{ plan.status_label }}</Badge>
        </template>
        <template #action>
          <div class="flex items-center gap-2 max-lg:[&_button]:!min-h-11 max-lg:[&_button]:!min-w-11">
            <Button variant="white" @click="goBack">
              <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
              Kembali
            </Button>
            <ActionMenu
              v-if="plan && hasMenu"
              variant="labeled"
              button-variant="white"
              title="Aksi"
              :actions="menuActions"
            />
          </div>
        </template>
      </PageHeader>

      <div v-if="loading" class="space-y-4 animate-pulse">
        <div class="bg-muted rounded-xl h-32"></div>
        <div class="bg-muted rounded-xl h-72"></div>
      </div>

      <div v-else-if="!plan" class="flex flex-col justify-center items-center gap-2 min-h-[320px] text-center">
        <div class="flex justify-center items-center bg-danger-subtle rounded-full w-14 h-14">
          <Lucide icon="AlertTriangle" class="w-7 h-7 text-danger-text" />
        </div>
        <h3 class="text-section-title">Delivery Plan tidak ditemukan</h3>
        <p class="text-body">Silakan kembali ke daftar Delivery Plan.</p>
      </div>

      <DeliveryOrdersPanel
        v-else
        ref="deliveryOrdersPanel"
        :delivery-plan-id="plan.id"
        :po-customer-linkable="canOpenPoCustomer"
        @dirty-change="deliveryOrdersDirty = $event"
        @changed="refreshAfterDeliveryOrdersChange"
      />
    </div>

    <DeleteRecordDialog
      :open="deleteDialog.isOpen.value"
      :title="`Hapus Delivery Plan ${plan?.number ?? ''}`"
      description="Delivery Plan beserta itemnya akan dihapus."
      :loading="deleteDialog.isLoading.value"
      @close="deleteDialog.isOpen.value = false"
      @confirm="submitDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { onBeforeRouteLeave, useRoute, useRouter } from "vue-router";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import ActionMenu from "@/components/SystemDesign/Data/ActionMenu.vue";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { poCustomerViewPermissions } from "@/utils/quotation-brand";
import type { ApiResponse, DeliveryPlanDetail } from "@/types";

import DeliveryOrdersPanel from "./components/DeliveryOrdersPanel.vue";
import { deliveryPlanStatusBadgeVariant } from "./status";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { success, error: notifyError } = useNotification();

const PAGE_TITLE = "Detail Delivery Plan";

const planId = Number(route.params.id);

const plan = ref<DeliveryPlanDetail | null>(null);
const loading = ref(true);
const deliveryOrdersDirty = ref(false);
const deliveryOrdersPanel = ref<InstanceType<typeof DeliveryOrdersPanel> | null>(null);

const deleteDialog = { isOpen: ref(false), isLoading: ref(false) };

const canUpdate = computed(() => plan.value?.abilities.update === true);
const canDelete = computed(() => plan.value?.abilities.delete === true);
const canReturnAll = computed(() => plan.value?.abilities.submit_allocation === true);
const canOpenPoCustomer = computed(() => poCustomerViewPermissions().some((permission) => auth.can(permission)));
const menuActions = computed<RowAction[]>(() => [
  {
    key: "edit-in-po-customer",
    label: "Ubah di PO Customer",
    icon: "PencilLine",
    visible: canUpdate.value,
    onClick: openInPoCustomer,
  },
  {
    key: "return-all",
    label: "Kembalikan seluruh volume",
    icon: "Undo2",
    danger: true,
    visible: canReturnAll.value,
    onClick: () => deliveryOrdersPanel.value?.openFullReturn(),
  },
  {
    key: "delete",
    label: "Hapus",
    icon: "Trash2",
    danger: true,
    visible: canDelete.value,
    onClick: () => (deleteDialog.isOpen.value = true),
  },
]);
const hasMenu = computed(() => canUpdate.value || canDelete.value || canReturnAll.value);

onMounted(load);

onBeforeRouteLeave(async () =>
  deliveryOrdersDirty.value ? ((await deliveryOrdersPanel.value?.confirmDiscard()) ?? true) : true,
);

async function load(options: { silent?: boolean } = {}): Promise<void> {
  if (!Number.isInteger(planId) || planId <= 0) {
    loading.value = false;
    redirectToErrorPage(router, 404);
    return;
  }

  if (!options.silent) loading.value = true;
  try {
    const { data } = await axios.get<ApiResponse<DeliveryPlanDetail>>(`/api/delivery-plans/${planId}`);
    plan.value = data.data;
  } catch (e: any) {
    if (!options.silent) plan.value = null;
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", actionErrorMessage(e, "Gagal memuat Delivery Plan."));
  } finally {
    if (!options.silent) loading.value = false;
  }
}

async function refreshAfterDeliveryOrdersChange(): Promise<void> {
  await load({ silent: true });
}

async function submitDelete(): Promise<void> {
  if (!plan.value) return;

  deleteDialog.isLoading.value = true;
  try {
    await axios.delete(`/api/delivery-plans/${plan.value.id}`);
    deleteDialog.isOpen.value = false;
    success("Berhasil", "Delivery Plan dihapus.");
    router.push({ name: "delivery-plans.index" });
  } catch (e: any) {
    deleteDialog.isOpen.value = false;
    const status = e.response?.status;
    if (status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Delivery Plan tidak dapat dihapus."));
      await load({ silent: true });
    } else if (status === 404) {
      notifyError("Gagal", actionErrorMessage(e, "Delivery Plan tidak ditemukan."));
      router.push({ name: "delivery-plans.index" });
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menghapus Delivery Plan."));
    }
  } finally {
    deleteDialog.isLoading.value = false;
  }
}

function goBack(): void {
  router.push({ name: "delivery-plans.index" });
}

function openInPoCustomer(): void {
  if (!plan.value) return;
  router.push({
    name: "po-customers.show",
    params: { id: plan.value.po_customer.id },
    hash: "#delivery-plan",
    state: { deliveryPlanId: plan.value.id },
  });
}
</script>
