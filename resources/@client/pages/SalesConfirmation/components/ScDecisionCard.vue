<template>
  <ActionCard
    class="print-hide"
    variant="soft-primary"
    icon="UserCheck"
    overline="Perlu tindakan Anda"
    :title="cardTitle"
    :description="cardDescription"
  >
    <template #default>
      <div class="flex gap-2 w-full">
        <Button
          type="button"
          variant="outline-danger"
          class="flex-1 justify-center max-lg:min-h-11"
          :disabled="submitting"
          @click="openDialog('reject')"
        >
          Tolak
        </Button>
        <Button
          type="button"
          variant="primary"
          class="flex-1 justify-center max-lg:min-h-11"
          :disabled="submitting"
          @click="openDialog('approve')"
        >
          Setuju
        </Button>
      </div>
    </template>

    <template v-if="stepProgress || showHistoryButton" #secondary>
      <span v-if="stepProgress" class="text-caption">
        Langkah {{ stepProgress.current }} dari {{ stepProgress.total }}
      </span>
      <Button
        v-if="showHistoryButton"
        variant="outline-secondary"
        class="inline-flex items-center gap-1.5 min-h-11"
        aria-haspopup="dialog"
        @click="emit('open-history')"
      >
        Riwayat
        <Lucide icon="ChevronUp" class="w-4 h-4" />
      </Button>
    </template>
  </ActionCard>

  <ConfirmDialog
    :open="dialogKind !== null"
    :title="dialogTitle"
    :description="dialogOutcome"
    :confirm-text="dialogKind === 'reject' ? 'Ya, tolak' : 'Ya, setujui'"
    :icon="dialogKind === 'reject' ? 'X' : 'Check'"
    :icon-class="dialogKind === 'reject' ? 'bg-danger-subtle text-danger-text' : 'bg-primary-subtle text-primary-text'"
    :variant="dialogKind === 'reject' ? 'danger' : 'primary'"
    :loading="submitting"
    :confirm-disabled="confirmDisabled"
    @close="closeDialog"
    @confirm="confirm"
  >
    <div class="flex justify-between items-center mb-1">
      <FormLabel htmlFor="sc-decision-note">
        Catatan keputusan
        <RequiredAsterisk v-if="dialogKind === 'reject'" />
      </FormLabel>
      <span v-if="dialogKind === 'approve'" class="text-caption">Opsional</span>
    </div>
    <FormTextarea
      id="sc-decision-note"
      v-model="note"
      :rows="4"
      :disabled="submitting"
      :placeholder="
        dialogKind === 'reject'
          ? 'Apa yang perlu diperbaiki Admin Finance'
          : 'Catatan untuk Admin Finance dan approver berikutnya'
      "
    />
    <p v-if="noteErrorText" class="mt-1 text-caption !text-danger-text">{{ noteErrorText }}</p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";

import Button from "@/components/Base/Button";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import ActionCard from "@/components/SystemDesign/Page/ActionCard.vue";

import { decisionOutcome, type StepProgress } from "../workflow";

type DecisionKind = "approve" | "reject";

const props = defineProps<{
  stepName?: string | null;
  nextStepName: string | null;
  submitting: boolean;
  noteError?: string | null;
  stepProgress?: StepProgress | null;
  showHistoryButton?: boolean;
}>();

const emit = defineEmits<{
  (e: "submit", payload: { decision: DecisionKind; note: string }): void;
  (e: "clear-note-error"): void;
  (e: "open-history"): void;
}>();

const dialogKind = ref<DecisionKind | null>(null);
const note = ref("");

const cardTitle = computed<string>(() => {
  const name = props.stepName?.trim();
  if (!name || name === "Persetujuan") return "Persetujuan";
  return `Persetujuan ${name}`;
});

const approveOutcome = computed<string>(() => decisionOutcome("approve", props.nextStepName));

const cardDescription = computed<string>(
  () => `Setuju: ${approveOutcome.value} Tolak: kembali ke Admin Finance; catatan wajib.`,
);

const dialogOutcome = computed<string>(() =>
  dialogKind.value ? decisionOutcome(dialogKind.value, props.nextStepName) : "",
);

const dialogTitle = computed<string>(() =>
  dialogKind.value === "reject" ? "Tolak Sales Confirmation ini?" : "Setujui Sales Confirmation ini?",
);

const confirmDisabled = computed<boolean>(() => dialogKind.value === "reject" && note.value.trim() === "");

const noteErrorText = computed<string | null>(
  () =>
    props.noteError ??
    (dialogKind.value === "reject" && note.value.trim() === "" ? "Catatan wajib diisi saat menolak." : null),
);

watch(
  () => props.submitting,
  (now, before) => {
    if (before && !now && !props.noteError) dialogKind.value = null;
  },
);

watch(note, () => {
  if (props.noteError) emit("clear-note-error");
});

function openDialog(kind: DecisionKind): void {
  note.value = "";
  dialogKind.value = kind;
  emit("clear-note-error");
}

function closeDialog(): void {
  if (props.submitting) return;
  dialogKind.value = null;
  emit("clear-note-error");
}

function confirm(): void {
  if (!dialogKind.value || confirmDisabled.value) return;
  emit("submit", { decision: dialogKind.value, note: note.value });
}
</script>
