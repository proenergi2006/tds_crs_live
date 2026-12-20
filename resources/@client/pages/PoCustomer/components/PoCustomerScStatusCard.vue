<template>
  <CardSection title="Status Sales Confirmation">
    <Stepper :steps="stepItems" direction="vertical" size="md" />
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import type { PoCustomerDetail } from "@/types";

import { buildScSteps, toScStepperItems } from "../progress";

const props = defineProps<{ poCustomer: PoCustomerDetail }>();

const stepItems = computed<StepItem[]>(() => toScStepperItems(buildScSteps(props.poCustomer)));
</script>
