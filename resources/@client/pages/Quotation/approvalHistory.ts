import type { StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import { mapApprovalStep } from "@/utils/quotation-approval-steps";
import type { QuotationApprovalStep, QuotationDetail } from "@/types";
import { QUOTATION_STATUS } from "./status";

const VERIFICATION_TITLE = "Verifikasi";

const DRAFT_STEPS: StepItem[] = [
  { title: "Draft", status: "active" },
  { title: "Diajukan", status: "pending" },
  { title: VERIFICATION_TITLE, status: "pending" },
];

export interface QuotationStepProgress {
  current: number;
  total: number;
}

function currentPassSteps(quotation: QuotationDetail): QuotationApprovalStep[] {
  const steps = (quotation.approval_attempts ?? []).flatMap((attempt) => attempt.steps ?? []);
  const lastReturnIndex = steps.map((step) => step.approval_status).lastIndexOf("cancelled");

  return lastReturnIndex < 0 ? steps : [steps[0], ...steps.slice(lastReturnIndex + 1)];
}

function collapseVerification(steps: StepItem[]): StepItem[] {
  const verifications = steps.filter((step) => step.title === VERIFICATION_TITLE);

  if (verifications.length < 2) return steps;

  const representative =
    verifications.find((step) => step.status === "rejected") ??
    verifications.find((step) => step.status === "active") ??
    verifications.find((step) => step.status === "pending") ??
    verifications[verifications.length - 1];
  const firstIndex = steps.findIndex((step) => step.title === VERIFICATION_TITLE);

  return steps.filter((step, index) => step.title !== VERIFICATION_TITLE || index === firstIndex).map((step) =>
    step.title === VERIFICATION_TITLE ? representative : step,
  );
}

export function buildQuotationHistorySteps(quotation: QuotationDetail): StepItem[] {
  if (quotation.status === QUOTATION_STATUS.Draft) return DRAFT_STEPS.map((step) => ({ ...step }));

  return collapseVerification(currentPassSteps(quotation).map(mapApprovalStep));
}

export function quotationStepProgress(steps: StepItem[]): QuotationStepProgress | null {
  if (steps.length === 0) return null;

  const activeIndex = steps.findIndex((step) => step.status === "active");
  const rejectedIndex = steps.findIndex((step) => step.status === "rejected");
  const index = activeIndex >= 0 ? activeIndex : rejectedIndex >= 0 ? rejectedIndex : steps.length - 1;

  return { current: index + 1, total: steps.length };
}
