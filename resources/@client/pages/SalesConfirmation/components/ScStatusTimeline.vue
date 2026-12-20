<template>
  <CardSection title="Status Sales Confirmation">
    <Stepper :steps="stepItems" direction="vertical" />
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";

import { toStepperItems, type TimelineStep } from "../workflow";

const props = defineProps<{ steps: TimelineStep[] }>();

const stepItems = computed<StepItem[]>(() => toStepperItems(props.steps));
</script>
