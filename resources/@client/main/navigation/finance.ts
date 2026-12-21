import type { NavSection } from "@/stores/menu";

export const financeSection: NavSection = {
  key: "finance",
  title: "Finance",
  icon: "Wallet",
  items: [
    {
      icon: "ClipboardCheck",
      pageName: "billing-queue.index",
      title: "Siap Ditagih",
      activePageNames: [],
      permission: "invoice.manage",
    },
    {
      icon: "Receipt",
      pageName: "invoices.index",
      title: "Invoice",
      activePageNames: ["invoices.show", "invoice-groups.show"],
      permission: "invoice.view",
    },
  ],
};
