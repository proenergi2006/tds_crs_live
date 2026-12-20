import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import type { CustomerDetailTabKey, CustomerTabStatus, CustomerVerificationState } from "@/types";

export type CustomerVerificationBadgeKey = "unverified" | "in_review" | "rejected" | "verified" | "verified_due";

export interface CustomerTabDefinition {
  key: CustomerDetailTabKey;
  label: string;
  shortLabel: string;
  statusKey: keyof CustomerTabStatus | null;
}

export const CUSTOMER_VERIFICATION_LABELS: Record<CustomerVerificationBadgeKey, string> = {
  unverified: "Belum diajukan",
  in_review: "Menunggu review",
  rejected: "Ditolak",
  verified: "Terverifikasi",
  verified_due: "Perlu verifikasi ulang",
};

export const CUSTOMER_VERIFICATION_VARIANTS: Record<CustomerVerificationBadgeKey, BadgeVariant> = {
  unverified: "soft-secondary",
  in_review: "soft-pending",
  rejected: "soft-danger",
  verified: "soft-success",
  verified_due: "soft-warning",
};

export const CUSTOMER_TAB_DEFINITIONS: readonly CustomerTabDefinition[] = [
  { key: "overview", label: "Ringkasan", shortLabel: "Ringkasan", statusKey: null },
  { key: "data", label: "Data Customer", shortLabel: "Data", statusKey: "data_customer" },
  { key: "review", label: "Review Sales", shortLabel: "Review", statusKey: "review" },
  { key: "credit", label: "Kredit & TOP", shortLabel: "Kredit", statusKey: "credit" },
  { key: "lcr", label: "LCR", shortLabel: "LCR", statusKey: "lcr" },
];

export const CUSTOMER_STATUS_TABS = CUSTOMER_TAB_DEFINITIONS.filter(
  (tab): tab is CustomerTabDefinition & { statusKey: keyof CustomerTabStatus } => tab.statusKey !== null,
);

export const CUSTOMER_STATUS_GROUP_LABELS: Record<keyof CustomerTabStatus, string> = {
  data_customer: "Data Customer",
  review: "Review Sales",
  credit: "Kredit & TOP",
  lcr: "LCR",
};

export function resolveCustomerVerificationBadgeKey(
  status?: CustomerVerificationState | null,
  needsReverification?: boolean,
): CustomerVerificationBadgeKey {
  if (status === "in_review") return "in_review";
  if (status === "rejected") return "rejected";
  if (needsReverification) return "verified_due";
  if (status === "approved") return "verified";

  return "unverified";
}

export function customerVerificationBadgeLabel(key: string | null | undefined, fallback = "Belum diajukan"): string {
  if (key && key in CUSTOMER_VERIFICATION_LABELS) {
    return CUSTOMER_VERIFICATION_LABELS[key as CustomerVerificationBadgeKey];
  }

  return fallback;
}

export function customerVerificationBadgeVariant(key: string | null | undefined): BadgeVariant {
  if (key && key in CUSTOMER_VERIFICATION_VARIANTS) {
    return CUSTOMER_VERIFICATION_VARIANTS[key as CustomerVerificationBadgeKey];
  }

  return "soft-secondary";
}
