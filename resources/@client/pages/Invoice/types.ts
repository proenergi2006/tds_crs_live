import type { components, paths } from "@/types/generated/invoice";

export type BillableDeliveryOrder = components["schemas"]["BillableDeliveryOrder"];
export type IssueInvoicesRequest = components["schemas"]["IssueInvoicesRequest"];
export type InvoicePreview = components["schemas"]["InvoicePreview"];
export type IssueMode = IssueInvoicesRequest["mode"];

export type BillingQueueSummary = NonNullable<
  paths["/api/billing-queue"]["get"]["responses"][200]["content"]["application/json"]["meta"]
>["summary"];

export type IssuedInvoices = paths["/api/invoices"]["post"]["responses"][201]["content"]["application/json"]["data"];

export interface BillingGroup {
  key: string;
  customer: BillableDeliveryOrder["customer"];
  poCustomer: BillableDeliveryOrder["po_customer"];
  rows: BillableDeliveryOrder[];
}

export type InvoiceListItem = components["schemas"]["InvoiceListItem"];
export type InvoiceIndexSummary = components["schemas"]["InvoiceIndexSummary"];

export type InvoiceDetail = components["schemas"]["InvoiceDetail"];
export type InvoiceGroupDetail = components["schemas"]["InvoiceGroupDetail"];
export type InvoicePaymentRow = components["schemas"]["InvoicePaymentRow"];
export type CompanyBankAccount = components["schemas"]["CompanyBankAccount"];

export const REASON_MIN_LENGTH = 5;
export const REASON_MAX_LENGTH = 1000;
