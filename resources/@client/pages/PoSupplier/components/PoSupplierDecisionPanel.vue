<template>
  <CardSection title="Keputusan">
    <div class="space-y-4">
      <div class="space-y-1 bg-subtle p-3 rounded-lg">
        <div class="text-form-label">Catatan untuk approver</div>
        <p v-if="notes" class="text-body whitespace-pre-line">{{ notes }}</p>
        <p v-else class="text-caption">Tidak ada catatan.</p>
      </div>

      <div class="gap-2 grid grid-cols-2">
        <RadioCard
          :model-value="decision ?? ''"
          value="approve"
          title="Approve"
          :disabled="submitting"
          @update:model-value="selectDecision"
        />
        <RadioCard
          :model-value="decision ?? ''"
          value="reject"
          title="Reject"
          :disabled="submitting"
          @update:model-value="selectDecision"
        />
      </div>

      <p v-if="consequenceText" class="text-caption">{{ consequenceText }}</p>

      <div>
        <FormLabel for="po-supplier-decision-note">
          Catatan
          <RequiredAsterisk v-if="decision === 'reject'" />
        </FormLabel>
        <FormTextarea
          id="po-supplier-decision-note"
          v-model="note"
          :rows="3"
          placeholder="Catatan keputusan"
          :disabled="submitting"
        />
        <small v-if="noteError" class="block input-error-text">{{ noteError }}</small>
      </div>

      <Button
        type="button"
        class="inline-flex justify-center items-center gap-2 w-full"
        :variant="decision === 'reject' ? 'danger' : 'primary'"
        :disabled="submitDisabled"
        @click="openConfirm"
      >
        <Lucide icon="Send" class="w-4 h-4" />
        {{ submitLabel }}
      </Button>
    </div>

    <ConfirmDialog
      :open="confirmOpen"
      :title="decision === 'reject' ? 'Reject Supplier PO ini?' : 'Approve Supplier PO ini?'"
      :description="consequenceText"
      :confirm-text="decision === 'reject' ? 'Ya, Reject' : 'Ya, Approve'"
      :icon="decision === 'reject' ? 'X' : 'Check'"
      :icon-class="decision === 'reject' ? 'bg-danger/10 text-danger' : 'bg-primary/10 text-primary'"
      :variant="decision === 'reject' ? 'danger' : 'primary'"
      :loading="submitting"
      @close="confirmOpen = false"
      @confirm="submitDecision"
    />
  </CardSection>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import axios from "axios";

import Button from "@/components/Base/Button";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import RadioCard from "@/components/SystemDesign/Form/RadioCard.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { FORBIDDEN_ACTION_MESSAGE, actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse } from "@/types";

type Decision = "approve" | "reject";

const props = defineProps<{ poSupplierId: number; notes?: string | null }>();

const emit = defineEmits<{ (e: "decided"): void }>();

const { success, error: notifyError } = useNotification();
const approvalBadge = useApprovalBadgeStore();

const decision = ref<Decision | null>(null);
const note = ref("");
const noteError = ref("");
const confirmOpen = ref(false);
const submitting = ref(false);

const consequenceText = computed<string>(() => {
  if (decision.value === "approve") return "PO terbit dan Goods Receipt bisa dicatat.";
  if (decision.value === "reject") return "PO kembali ke pembuat untuk diperbaiki dan diajukan ulang.";
  return "";
});

const submitLabel = computed<string>(() =>
  decision.value === "reject" ? "Reject Supplier PO" : "Approve Supplier PO",
);

const submitDisabled = computed<boolean>(
  () => submitting.value || decision.value === null || (decision.value === "reject" && note.value.trim() === ""),
);

function selectDecision(value: string): void {
  decision.value = value as Decision;
  noteError.value = "";
}

function openConfirm(): void {
  if (decision.value === "reject" && note.value.trim() === "") {
    noteError.value = "Catatan wajib diisi untuk keputusan Reject.";
    return;
  }

  noteError.value = "";
  confirmOpen.value = true;
}

async function submitDecision(): Promise<void> {
  submitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(
      `/api/po-supplier-verifications/${props.poSupplierId}/decision`,
      { decision: decision.value, note: note.value.trim() },
    );
    success("Berhasil", data.message || "Keputusan berhasil disimpan.");
    decision.value = null;
    note.value = "";
    void approvalBadge.fetch();
    emit("decided");
  } catch (e: any) {
    const status = e.response?.status;

    if (status === 422) {
      noteError.value =
        e.response?.data?.errors?.note?.[0] ?? e.response?.data?.message ?? "Data yang dikirim tidak valid.";
    } else if (status === 403) {
      notifyError("Gagal", FORBIDDEN_ACTION_MESSAGE);
      emit("decided");
    } else if (status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Supplier PO sudah diputuskan."));
      emit("decided");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menyimpan keputusan."));
    }
  } finally {
    submitting.value = false;
    confirmOpen.value = false;
  }
}
</script>
