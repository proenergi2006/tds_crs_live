<template>
  <ConfirmDialog
    :open="open"
    :title="title"
    :description="description"
    :confirm-text="confirmText"
    icon="Ban"
    icon-class="bg-danger-subtle text-danger-text"
    variant="danger"
    :loading="loading"
    :confirm-disabled="!isReasonValid"
    @close="emit('close')"
    @confirm="emit('confirm', reason.trim())"
  >
    <div
      v-if="error"
      class="bg-danger-subtle mb-4 px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text"
    >
      {{ error }}
    </div>

    <FormLabel>
      {{ reasonLabel }}
      <RequiredAsterisk />
    </FormLabel>
    <FormTextarea v-model="reason" placeholder="Masukkan alasan..." :rows="3" :maxlength="REASON_MAX_LENGTH" />
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";

import { FormLabel, FormTextarea } from "@/components/Base/Form";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { REASON_MAX_LENGTH, REASON_MIN_LENGTH } from "../types";

const props = withDefaults(
  defineProps<{
    open: boolean;
    title: string;
    description: string;
    confirmText: string;
    reasonLabel?: string;
    loading?: boolean;
    error?: string;
  }>(),
  { reasonLabel: "Alasan", loading: false, error: "" },
);

const emit = defineEmits<{ (e: "close"): void; (e: "confirm", reason: string): void }>();

const reason = ref("");

const isReasonValid = computed(() => reason.value.trim().length >= REASON_MIN_LENGTH);

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) reason.value = "";
  },
);
</script>
