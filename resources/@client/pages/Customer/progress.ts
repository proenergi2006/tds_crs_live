import type { StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import { formatDateTime } from "@/utils/format";
import type { CustomerLatestVerification } from "@/types";

export interface CustomerStepProgress {
  current: number;
  total: number;
}

function actorLine(name?: string | null, at?: string | null): string {
  return [name, formatDateTime(at)].filter(Boolean).join(" · ") || "-";
}

export function buildCustomerVerificationSteps(customer: any): StepItem[] {
  if (!customer?.id_customer) return [];

  const v = (customer.latest_verification ?? null) as CustomerLatestVerification | null;
  const submitted = Boolean(v?.submitted_at);
  const decisionStatus: StepItem["status"] = !submitted
    ? "pending"
    : v?.status === "approved"
      ? "completed"
      : v?.status === "rejected"
        ? "rejected"
        : "active";

  let decisionDescription = "Menunggu review";
  if (!submitted) decisionDescription = "Belum diverifikasi";
  else if (v?.status === "approved" || v?.status === "rejected") {
    decisionDescription = actorLine(v.reviewed_by?.name, v.reviewed_at);
  }

  return [
    { title: "Dibuat", status: "completed", description: formatDateTime(customer.created_at) || "-" },
    {
      title: "Diajukan",
      status: submitted ? "completed" : "active",
      description: submitted ? actorLine(v?.submitted_by?.name, v?.submitted_at) : "Belum diajukan",
    },
    {
      title: "Diverifikasi",
      status: decisionStatus,
      description: decisionDescription,
      note: decisionStatus === "rejected" && v?.reject_note ? v.reject_note : undefined,
    },
  ];
}

export function customerStepProgress(steps: StepItem[]): CustomerStepProgress | null {
  if (steps.length === 0) return null;

  const activeIndex = steps.findIndex((step) => step.status === "active");
  const rejectedIndex = steps.findIndex((step) => step.status === "rejected");
  const index = activeIndex >= 0 ? activeIndex : rejectedIndex >= 0 ? rejectedIndex : steps.length - 1;

  return { current: index + 1, total: steps.length };
}
