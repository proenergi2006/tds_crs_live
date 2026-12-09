<template>
  <tr class="!border-t-0">
    <td class="!py-0"></td>
    <td colspan="7" class="!py-0">
      <div :id="panelId" class="refund-collapse" :class="{ 'refund-collapse-open': open }" :inert="!open">
        <div class="min-h-0 overflow-hidden">
          <div class="pb-3 refund-collapse-panel">
            <div class="flex flex-wrap items-start gap-4 bg-slate-50 p-3 rounded-lg">
              <template v-if="editable">
                <NumberField class="w-48" format="currency" label="Refund" suffix="/ m³" :model-value="refund"
                  :error="refundError" @update:model-value="emit('update:refund', $event)" />
                <NumberField class="w-48" format="currency" label="Other cost" suffix="/ m³" :model-value="otherCost"
                  :error="otherCostError" @update:model-value="emit('update:otherCost', $event)" />
              </template>
              <template v-else>
                <div>
                  <div class="text-form-label">Refund</div>
                  <div class="mt-1 num-sm">{{ formatCurrency(refund) }} / m³</div>
                </div>
                <div>
                  <div class="text-form-label">Other cost</div>
                  <div class="mt-1 num-sm">{{ formatCurrency(otherCost) }} / m³</div>
                </div>
              </template>
              <div v-if="total > 0">
                <div class="text-form-label">Total refund</div>
                <div class="mt-1 num-sm">{{ formatCurrency(total) }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </td>
  </tr>
</template>

<script setup lang="ts">
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import { formatCurrency } from "@/utils/format";

defineProps<{
  panelId: string;
  open: boolean;
  editable: boolean;
  refund: number;
  otherCost: number;
  total: number;
  refundError: string;
  otherCostError: string;
}>();

const emit = defineEmits<{
  (e: "update:refund", value: number): void;
  (e: "update:otherCost", value: number): void;
}>();
</script>

<style scoped>
.refund-collapse {
  display: grid;
  grid-template-rows: 0fr;
  transition: grid-template-rows 250ms cubic-bezier(0.22, 1, 0.36, 1);
}

.refund-collapse-open {
  grid-template-rows: 1fr;
}

.refund-collapse-panel {
  opacity: 0;
  transition: opacity 250ms cubic-bezier(0.22, 1, 0.36, 1);
}

.refund-collapse-open .refund-collapse-panel {
  opacity: 1;
}

@media (prefers-reduced-motion: reduce) {
  .refund-collapse,
  .refund-collapse-panel {
    transition: none;
  }
}
</style>
