import type { StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import type {
  DeliveryPlanVolumeReturn,
  PoCustomerDeliveryPlan,
  PoCustomerDetail,
  PoCustomerItem,
  PoCustomerItemProgressView,
  PoCustomerProgressDelivery,
  PoCustomerProgressItem,
  PoCustomerProgressStep,
  PoCustomerScStepState,
  PoCustomerScStepView,
  PoCustomerShipmentBreakdown,
  ProgressBarSegment,
  SalesConfirmationApprovalStep,
} from "@/types";
import { formatDateTime, formatNumber, formatVolume, toDateKey, todayDateKey } from "@/utils/format";

export const DELIVERY_TOLERANCE = 0.005;

const MS_PER_DAY = 86400000;

export function buildShipmentBreakdown(delivery: PoCustomerProgressDelivery): PoCustomerShipmentBreakdown {
  const target = delivery.ordered - delivery.closed;
  const rawUnplanned = Math.max(target - delivery.planned, 0);
  const candidates: ProgressBarSegment[] = [
    { id: "delivered", value: delivery.delivered, class: "bg-primary" },
    { id: "in_transit", value: delivery.in_transit, class: "bg-primary/60" },
    { id: "not_departed", value: delivery.not_departed, class: "bg-primary/30" },
    { id: "undelivered", value: delivery.undelivered, class: "bg-warning" },
  ];

  return {
    target,
    delivered: delivery.delivered,
    inTransit: delivery.in_transit,
    inTransitOrders: delivery.in_transit_orders_count,
    notDeparted: delivery.not_departed,
    unplanned: rawUnplanned <= DELIVERY_TOLERANCE ? 0 : rawUnplanned,
    undelivered: delivery.undelivered,
    closed: delivery.closed,
    nextPlannedDate: delivery.next_planned_date,
    segments: candidates.filter((segment) => segment.value > DELIVERY_TOLERANCE),
  };
}

export function buildItemProgress(
  item: PoCustomerItem,
  progressItems: PoCustomerProgressItem[],
): PoCustomerItemProgressView | null {
  const progress = item.delivery_progress;
  if (!progress) return null;

  const total = progress.ordered - progress.closed;
  const rawDelivered = progressItems.find((entry) => entry.po_customer_item_id === item.id)?.delivered ?? 0;
  const delivered = Math.min(Math.max(rawDelivered, 0), total);
  const plannedOnly = Math.max(Math.min(progress.planned, total) - delivered, 0);

  return {
    total,
    delivered,
    plannedOnly,
    remaining: progress.remaining_to_plan,
    over: progress.planned - total,
    closed: progress.closed,
    segments: [
      { id: "delivered", label: "terkirim", value: delivered, tone: "primary" },
      { id: "planned", label: "direncanakan", value: plannedOnly, tone: "primary-soft" },
    ],
  };
}

export function planLateDays(plan: PoCustomerDeliveryPlan, today: string = todayDateKey()): number | null {
  const plannedKey = toDateKey(plan.planned_date);
  if (plan.status === "completed" || plan.status === "returned") return null;
  if ((plan.trip_progress?.dispatched ?? 0) !== 0) return null;
  if (!plannedKey || !(plannedKey < today)) return null;

  return Math.round((Date.parse(`${today}T00:00:00`) - Date.parse(`${plannedKey}T00:00:00`)) / MS_PER_DAY);
}

function isScApproved(poCustomer: PoCustomerDetail): boolean {
  return poCustomer.status_key === "approved" || poCustomer.status_key === "closed";
}

function buildCreatedStep(poCustomer: PoCustomerDetail): PoCustomerScStepView {
  const createdAt = formatDateTime(poCustomer.created_at);
  const line = `Dibuat oleh ${poCustomer.creator?.name ?? "-"}`;

  return { key: "created", title: "Dibuat", state: "done", lines: [createdAt ? `${line} · ${createdAt}` : line] };
}

function buildSubmittedStep(poCustomer: PoCustomerDetail): PoCustomerScStepView {
  const title = "Diajukan";

  if (poCustomer.status_key === "draft") {
    return { key: "submitted", title, state: "current", lines: ["Belum diajukan"] };
  }

  if (poCustomer.status_key === "blocked") {
    return { key: "submitted", title, state: "blocked", lines: ["Limit kredit tidak mencukupi"] };
  }

  return {
    key: "submitted",
    title,
    state: "done",
    lines: [
      poCustomer.payment_type === "CREDIT"
        ? "Diajukan, limit kredit mencukupi"
        : "Diajukan, tanpa pemeriksaan limit kredit",
    ],
  };
}

function buildAdminVerificationStep(
  poCustomer: PoCustomerDetail,
  submittedState: PoCustomerScStepState,
): PoCustomerScStepView {
  const key = "admin_verification";
  const title = "Verifikasi Admin Finance";
  const confirmation = poCustomer.sales_confirmation;
  const doneLine = "Diverifikasi AF";

  if (isScApproved(poCustomer)) {
    return { key, title, state: "done", lines: [doneLine] };
  }

  if (submittedState !== "done") {
    return { key, title, state: "todo", lines: ["Belum diproses"] };
  }

  if (poCustomer.progress_step === "rejected") {
    return { key, title, state: "current", lines: ["Ditolak Branch Manager, menunggu Admin Finance"] };
  }

  if (confirmation?.admin_submitted_at) {
    return { key, title, state: "done", lines: [doneLine] };
  }

  return { key, title, state: "current", lines: ["Menunggu Admin Finance"] };
}

function describeApprovalStep(step: SalesConfirmationApprovalStep): string {
  if (step.status === "approved") {
    const actor = step.actor_name ? `${step.actor_name} menyetujui` : "Menyetujui";
    const actedAt = formatDateTime(step.acted_at);
    return actedAt ? `${actor} · ${actedAt}` : actor;
  }

  if (step.status === "rejected") {
    const base = `Ditolak oleh ${step.actor_name ?? "-"}`;
    return step.decision_note ? `${base} · Alasan: ${step.decision_note}` : base;
  }

  return `Menunggu ${step.step_name ?? "-"}`;
}

function buildBranchManagerStep(poCustomer: PoCustomerDetail, adminState: PoCustomerScStepState): PoCustomerScStepView {
  const key = "bm_verification";
  const title = "Verifikasi Branch Manager";
  const approved = isScApproved(poCustomer);
  const steps = (poCustomer.sales_confirmation?.approval_steps ?? []).filter(
    (step) => step.status !== null && step.status !== "cancelled",
  );

  if (approved) {
    return { key, title, state: "done", lines: steps.length ? steps.map(describeApprovalStep) : ["Disetujui"] };
  }

  if (steps.some((step) => step.status === "rejected")) {
    return { key, title, state: "rejected", lines: steps.map(describeApprovalStep) };
  }

  if (adminState !== "done" || steps.length === 0) {
    return { key, title, state: "todo", lines: ["Belum diproses"] };
  }

  const hasPending = steps.some((step) => step.status === "pending");

  return { key, title, state: hasPending ? "current" : "done", lines: steps.map(describeApprovalStep) };
}

function buildApprovedStep(poCustomer: PoCustomerDetail): PoCustomerScStepView {
  const title = "Selesai";

  if (poCustomer.status_key === "closed") {
    return { key: "approved", title, state: "done", lines: ["PO sudah ditutup"] };
  }

  if (poCustomer.status_key === "approved") {
    const breakdown = buildShipmentBreakdown(poCustomer.progress.delivery);

    if (breakdown.target > DELIVERY_TOLERANCE && breakdown.delivered >= breakdown.target - DELIVERY_TOLERANCE) {
      return { key: "approved", title, state: "done", lines: ["Pengiriman lengkap"] };
    }

    if (breakdown.unplanned > 0) {
      return { key: "approved", title, state: "current", lines: ["Disetujui, siap direncanakan pengiriman"] };
    }

    return { key: "approved", title, state: "current", lines: ["Pengiriman berjalan"] };
  }

  return { key: "approved", title, state: "todo", lines: ["Belum selesai"] };
}

export interface PoCustomerStepProgress {
  current: number;
  total: number;
}

export function scStepProgress(steps: PoCustomerScStepView[]): PoCustomerStepProgress | null {
  if (steps.length === 0) return null;

  const activeIndex = steps.findIndex((step) => step.state === "current");
  const blockedIndex = steps.findIndex((step) => step.state === "blocked" || step.state === "rejected");
  const index = activeIndex >= 0 ? activeIndex : blockedIndex >= 0 ? blockedIndex : steps.length - 1;

  return { current: index + 1, total: steps.length };
}

export function poLifecycleStepProgress(steps: PoCustomerProgressStep[]): PoCustomerStepProgress | null {
  if (steps.length === 0) return null;

  const currentIndex = steps.findIndex((step) => step.state === "current");
  if (currentIndex >= 0) return { current: currentIndex + 1, total: steps.length };
  if (steps.every((step) => step.state === "done")) return { current: steps.length, total: steps.length };

  return null;
}

export function toScStepperItems(steps: PoCustomerScStepView[]): StepItem[] {
  return steps.map((step) => {
    const description = step.lines.filter(Boolean).join(" · ") || undefined;

    if (step.state === "done") return { title: step.title, description, status: "completed" };
    if (step.state === "current") return { title: step.title, description, status: "active" };
    if (step.state === "blocked") {
      return { title: step.title, description, status: "rejected", icon: "AlertTriangle" };
    }
    if (step.state === "rejected") return { title: step.title, description, status: "rejected" };

    return { title: step.title, description, status: "pending" };
  });
}

export function buildScSteps(poCustomer: PoCustomerDetail): PoCustomerScStepView[] {
  const created = buildCreatedStep(poCustomer);
  const submitted = buildSubmittedStep(poCustomer);
  const adminVerification = buildAdminVerificationStep(poCustomer, submitted.state);
  const branchManager = buildBranchManagerStep(poCustomer, adminVerification.state);

  return [created, submitted, adminVerification, branchManager, buildApprovedStep(poCustomer)];
}

function formatEventDay(value: string): string {
  return new Date(value).toLocaleDateString("id-ID", { day: "2-digit", month: "short" });
}

export function requestedPlanVolume(plan: PoCustomerDeliveryPlan): number | null {
  if (plan.volume_returns.length === 0) return null;

  const cents = plan.volume_returns.reduce(
    (sum, entry) => sum + Math.round(entry.total_volume * 100),
    Math.round(plan.total_volume * 100),
  );

  return cents / 100;
}

export function buildVolumeReturnLine(entry: DeliveryPlanVolumeReturn): string {
  return [`${formatVolume(entry.total_volume)} dikembalikan`, entry.reason_label, formatEventDay(entry.event_at)]
    .filter(Boolean)
    .join(" · ");
}

export function buildAllocationRejectionLine(plan: PoCustomerDeliveryPlan): string | null {
  const rejection = plan.allocation_request.last_rejection;

  return rejection ? `Dikembalikan Procurement · ${formatEventDay(rejection.at)}` : null;
}

export interface PlanStatusPart {
  who?: "logistics" | "procurement";
  text: string;
}

export function buildPlanStatusParts(plan: PoCustomerDeliveryPlan): PlanStatusPart[] {
  const progress = plan.trip_progress;
  const trips = progress?.trips ?? 0;

  const parts: PlanStatusPart[] = [];

  switch (plan.status) {
    case "waiting_split": {
      if (plan.allocation_request.last_rejection) {
        parts.push({ who: "logistics", text: "Logistik" }, { text: ", menindaklanjuti pengembalian Procurement" });
        break;
      }

      const awaitingSubmission = plan.trip_split.is_complete;
      parts.push(
        { who: "logistics", text: "Logistik" },
        { text: awaitingSubmission ? ", sudah dibagi, belum diajukan" : ", split DO" },
      );
      if (!awaitingSubmission && progress && progress.split_volume > 0) {
        parts.push({
          text: ` · ${formatNumber(progress.split_volume)} dari ${formatVolume(plan.total_volume)} sudah dibagi`,
        });
      }
      break;
    }
    case "waiting_allocation":
      parts.push({ who: "procurement", text: "Procurement" }, { text: ", alokasi stok" });
      break;
    case "waiting_transport": {
      parts.push({ who: "logistics", text: "Logistik" }, { text: ", menyiapkan PO transport" });
      if (progress) {
        const withoutPo = progress.trips - progress.with_issued_po - progress.with_draft_po;
        const details: string[] = [];
        if (progress.with_draft_po > 0) details.push(`${progress.with_draft_po} PO draf belum terbit`);
        if (withoutPo > 0) {
          details.push(
            progress.with_draft_po > 0
              ? `${withoutPo} DO belum ada PO`
              : `${withoutPo} dari ${progress.trips} DO belum ada PO`,
          );
        }
        if (details.length > 0) parts.push({ text: ` · ${details.join(", ")}` });
      }
      break;
    }
    case "ready":
      parts.push({ text: progress ? `Siap berangkat · ${trips} DO` : "Siap berangkat" });
      break;
    case "in_delivery":
      parts.push({
        text: progress
          ? `Dalam pengiriman · ${progress.dispatched} dari ${trips} DO berangkat, ${progress.delivered} terkirim`
          : "Dalam pengiriman",
      });
      break;
    case "completed":
      parts.push({ text: progress ? `Selesai · ${trips} DO terkirim` : "Selesai" });
      break;
    case "returned":
      parts.push({ text: "Tidak ada pengiriman" });
      break;
    default:
      parts.push({ text: plan.status_label });
  }

  return parts;
}
