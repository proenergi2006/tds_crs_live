<template>
  <ConfirmDialog :open="open" title="Buka Supplier PO untuk revisi?"
    description="Supplier PO kembali ke Draft dengan nomor yang sama. Persetujuan dibatalkan dan perlu diajukan ulang."
    confirm-text="Ya, buka revisi" icon="Undo2" icon-class="bg-warning/10 text-warning" variant="warning"
    :loading="isSubmitting" :confirm-disabled="!trimmedReason" @close="close" @confirm="submitReopen">
    <FormLabel for="po-supplier-reopen-reason">Alasan
      <RequiredAsterisk />
    </FormLabel>
    <FormTextarea id="po-supplier-reopen-reason" v-model="reason" placeholder="Masukkan alasan revisi..." :rows="3"
      :maxlength="REASON_MAX_LENGTH" />
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import axios from "axios";

import { FormLabel, FormTextarea } from "@/components/Base/Form";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, PoSupplierDetail } from "@/types";

const props = defineProps<{
  open: boolean;
  poSupplierId: number | null;
}>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "changed"): void;
}>();

const { success, error: notifyError } = useNotification();
const approvalBadge = useApprovalBadgeStore();

const REASON_MAX_LENGTH = 1000;

const reason = ref("");
const isSubmitting = ref(false);

const trimmedReason = computed<string>(() => reason.value.trim());

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) reason.value = "";
  },
);

async function submitReopen(): Promise<void> {
  if (props.poSupplierId === null || !trimmedReason.value) return;

  isSubmitting.value = true;
  try {
    const { data } = await axios.patch<ApiResponse<PoSupplierDetail>>(
      `/api/po-suppliers/${props.poSupplierId}/reopen`,
      { reason: trimmedReason.value },
    );
    success("Berhasil", data.message || "Supplier PO dikembalikan ke Draft.");
    void approvalBadge.fetch();
    emit("close");
    emit("changed");
  } catch (e: any) {
    const reasonError = e.response?.data?.errors?.reason?.[0];
    notifyError("Gagal", reasonError ?? actionErrorMessage(e, "Gagal membuka revisi Supplier PO."));
    if (e.response?.status === 409) {
      emit("close");
      emit("changed");
    }
  } finally {
    isSubmitting.value = false;
  }
}

function close(): void {
  if (isSubmitting.value) return;
  emit("close");
}
</script>
