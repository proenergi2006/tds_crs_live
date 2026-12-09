<template>
  <CardSection title="Referensi">
    <dl class="gap-x-5 gap-y-3 grid grid-cols-[repeat(auto-fit,minmax(11rem,1fr))]">
      <div class="min-w-0">
        <dt class="text-caption">Customer</dt>
        <dd class="text-body-strong break-words">{{ po.delivery_plan.customer?.company_name || "-" }}</dd>
      </div>

      <div class="min-w-0">
        <dt class="text-caption">PO customer</dt>
        <dd class="font-mono text-body-strong break-words">{{ po.delivery_plan.po_customer.customer_po_number }}</dd>
      </div>

      <div class="min-w-0">
        <dt class="text-caption">Delivery plan</dt>
        <dd class="flex items-center gap-1.5 font-mono text-body-strong break-words">
          {{ po.delivery_plan.number }}
          <RouterLink v-if="canOpenDeliveryPlan" :to="{ name: 'delivery-plans.show', params: { id: po.delivery_plan.id } }"
            class="!text-primary shrink-0" aria-label="Buka Delivery Plan" title="Buka Delivery Plan">
            <Lucide icon="ExternalLink" class="w-3.5 h-3.5" />
          </RouterLink>
        </dd>
      </div>
    </dl>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { RouterLink } from "vue-router";

import Lucide from "@/components/Base/Lucide";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useAuthStore } from "@/stores/auth";
import type { PoTransporterDetail } from "@/types";

defineProps<{
  po: PoTransporterDetail;
}>();

const auth = useAuthStore();

const canOpenDeliveryPlan = computed(() => auth.can("logistik.delivery-plan.view"));
</script>
