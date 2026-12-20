<template>
  <CardSection title="Pengajuan Penutupan">
    <div class="space-y-4">
      <div>
        <Badge variant="soft-pending">{{ statusText }}</Badge>
      </div>

      <dl class="gap-x-4 gap-y-2 grid grid-cols-[auto_1fr]">
        <dt class="text-caption">Alasan</dt>
        <dd class="text-body whitespace-pre-line">{{ closure.reason }}</dd>

        <dt class="text-caption">PO revisi</dt>
        <dd class="text-body">
          <span class="font-mono">{{ closure.revised_customer_po_number ?? "-" }}</span>
          <a
            v-if="closure.revised_customer_po_file_path"
            class="text-primary-text hover:underline"
            target="_blank"
            :href="`/storage/${closure.revised_customer_po_file_path}`"
          >
            {{ closure.revised_customer_po_file_name ?? "Lihat file" }}
          </a>
        </dd>

        <dt class="text-caption">Diajukan</dt>
        <dd class="text-body">{{ closure.creator?.name ?? "-" }} · {{ formatDateTime(closure.created_at) ?? "-" }}</dd>
      </dl>

      <Stepper :steps="steps" direction="horizontal" size="sm" :show-status-badge="false" />

      <div v-if="closure.can_decide" class="space-y-3 pt-4 border-line border-t">
        <div class="flex gap-2">
          <Button
            type="button"
            class="flex-1 justify-center items-center gap-2"
            :variant="decision === 'approve' ? 'primary' : 'outline-secondary'"
            :disabled="submitting"
            @click="decision = 'approve'"
          >
            Setujui
          </Button>
          <Button
            type="button"
            class="flex-1 justify-center items-center gap-2"
            :variant="decision === 'reject' ? 'danger' : 'outline-secondary'"
            :disabled="submitting"
            @click="decision = 'reject'"
          >
            Tolak
          </Button>
        </div>

        <div>
          <div class="flex justify-between items-center mb-1">
            <FormLabel for="closure-decision-note">Catatan</FormLabel>
            <span class="text-caption" :class="decision === 'reject' ? '!text-warning-text' : ''">
              {{ decision === "reject" ? "Wajib untuk Tolak" : "Opsional" }}
            </span>
          </div>
          <FormTextarea
            id="closure-decision-note"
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
          :variant="decision === 'approve' ? 'primary' : 'danger'"
          :disabled="submitDisabled"
          @click="openConfirm"
        >
          <Lucide icon="Send" class="w-4 h-4" />
          Kirim keputusan
        </Button>
      </div>
    </div>

    <ConfirmDialog
      :open="confirmOpen"
      :title="
        decision === 'approve' ? 'Setujui penutupan sisa PO Customer ini?' : 'Tolak penutupan sisa PO Customer ini?'
      "
      :description="
        decision === 'approve'
          ? 'Sisa volume per item dihitung ulang dan ditutup saat Anda menyetujui.'
          : 'Pengajuan ditolak beserta catatan Anda.'
      "
      :confirm-text="decision === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak'"
      :icon="decision === 'approve' ? 'Check' : 'X'"
      :icon-class="decision === 'approve' ? 'bg-primary-subtle text-primary-text' : 'bg-danger-subtle text-danger-text'"
      :variant="decision === 'approve' ? 'primary' : 'danger'"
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
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { formatDateTime } from "@/utils/format";
import { FORBIDDEN_ACTION_MESSAGE, actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, PoCustomerClosure, SalesConfirmationApprovalStep } from "@/types";

const props = defineProps<{ closure: PoCustomerClosure }>();

const emit = defineEmits<{ (e: "decided"): void }>();

const { success, error: notifyError } = useNotification();
const approvalBadge = useApprovalBadgeStore();

const decision = ref<"approve" | "reject">("approve");
const note = ref("");
const noteError = ref("");
const confirmOpen = ref(false);
const submitting = ref(false);

const activeStep = computed<SalesConfirmationApprovalStep | null>(
  () => props.closure.approval_steps.find((step) => step.status === "pending") ?? null,
);

const statusText = computed<string>(() =>
  activeStep.value ? `Menunggu ${activeStep.value.step_name ?? "persetujuan"}` : props.closure.status_label,
);

const steps = computed<StepItem[]>(() =>
  props.closure.approval_steps.map((step): StepItem => {
    const base = {
      title: step.step_name || `Step ${step.step_order}`,
      description: [step.actor_name, step.decision_note].filter(Boolean).join(" · ") || undefined,
      timestamp: step.acted_at ? formatDateTime(step.acted_at) : undefined,
    };

    if (step.status === "approved") return { ...base, status: "completed" };
    if (step.status === "rejected") return { ...base, status: "rejected" };
    if (step.step_order === activeStep.value?.step_order) return { ...base, status: "active" };
    return { ...base, status: "pending" };
  }),
);

const submitDisabled = computed<boolean>(
  () => submitting.value || (decision.value === "reject" && note.value.trim() === ""),
);

function openConfirm(): void {
  if (decision.value === "reject" && note.value.trim() === "") {
    noteError.value = "Catatan wajib diisi untuk keputusan Tolak.";
    return;
  }

  noteError.value = "";
  confirmOpen.value = true;
}

async function submitDecision(): Promise<void> {
  submitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(`/api/po-customer-closures/${props.closure.id}/decision`, {
      decision: decision.value,
      note: note.value,
    });
    success("Berhasil", data.message || "Keputusan berhasil disimpan.");
    decision.value = "approve";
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
      notifyError("Gagal", actionErrorMessage(e, "Pengajuan sudah diputuskan."));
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
