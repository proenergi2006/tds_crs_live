<template>
  <CardSection title="Riwayat Penutupan">
    <ul class="divide-y divide-line">
      <li v-for="closure in closures" :key="closure.id" class="space-y-2 py-3 first:pt-0 last:pb-0">
        <div class="flex justify-between items-center gap-3">
          <Badge :variant="statusVariant(closure.status)">{{ closure.status_label }}</Badge>
          <span class="text-caption">{{ formatDateTime(closure.created_at) ?? "-" }}</span>
        </div>

        <p class="text-body whitespace-pre-line">{{ closure.reason }}</p>

        <div v-if="closure.revised_customer_po_number || closure.revised_customer_po_file_path" class="text-caption">
          PO revisi: <span class="font-mono">{{ closure.revised_customer_po_number ?? "-" }}</span>
          <a
            v-if="closure.revised_customer_po_file_path"
            class="text-primary-text hover:underline"
            target="_blank"
            :href="`/storage/${closure.revised_customer_po_file_path}`"
          >
            {{ closure.revised_customer_po_file_name ?? "Lihat file" }}
          </a>
        </div>

        <div class="text-caption">Diajukan {{ closure.creator?.name ?? "-" }}</div>

        <template v-if="deciderStep(closure)">
          <div class="text-caption">
            Diputuskan {{ deciderStep(closure)?.actor_name ?? "-" }} ·
            {{ formatDateTime(deciderStep(closure)?.acted_at) ?? "-" }}
          </div>
          <div v-if="deciderStep(closure)?.decision_note" class="bg-subtle px-3 py-2 rounded-lg text-body">
            Catatan: {{ deciderStep(closure)?.decision_note }}
          </div>
        </template>
      </li>
    </ul>
  </CardSection>
</template>

<script setup lang="ts">
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDateTime } from "@/utils/format";
import type { PoCustomerClosure, PoCustomerClosureStatus, SalesConfirmationApprovalStep } from "@/types";

defineProps<{ closures: PoCustomerClosure[] }>();

function deciderStep(closure: PoCustomerClosure): SalesConfirmationApprovalStep | null {
  const decided = closure.approval_steps.filter((step) => step.status === "approved" || step.status === "rejected");
  return decided.length ? decided[decided.length - 1] : null;
}

function statusVariant(status: PoCustomerClosureStatus): "soft-success" | "soft-danger" | "soft-pending" {
  if (status === "approved") return "soft-success";
  if (status === "rejected") return "soft-danger";
  return "soft-pending";
}
</script>
