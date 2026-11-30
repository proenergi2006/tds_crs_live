import type { NavSection } from "@/stores/menu";
import { quotationPermissionsForAllBrands } from "@/utils/quotation-brand";

export const verificationSection: NavSection = {
  key: "verification",
  title: "Verification",
  icon: "BadgeCheck",
  items: [
    {
      icon: "PackagePlus",
      pageName: "verification.po-suppliers.index",
      title: "Supplier PO",
      permission: "po-supplier.approve",
      badgeKey: "po_supplier",
    },
    {
      icon: "Tags",
      pageName: "product-prices",
      title: "Price Period",
      activePageNames: [
        "product-prices-create",
        "product-prices-edit",
      ],
      permission: "price-period.view",
      roles: [2],
      badgeKey: "price_period",
    },
    {
      icon: "Contact",
      pageName: "verification.customers.index",
      title: "Customer",
      permission: "verification.customer",
      activePageNames: ["verification.customers.show"],
      badgeKey: "customer_verification",
    },
    {
      icon: "MapPin",
      pageName: "verification.lcr.index",
      title: "LCR",
      permission: "logistik.lcr.verify",
      badgeKey: "lcr",
    },
    {
      icon: "FileText",
      pageName: "verification.quotations.index",
      title: "Quotation",
      permission: quotationPermissionsForAllBrands("verify"),
      activePageNames: ["verification.quotations.show"],
      badgeKey: "penawaran",
    },
    {
      icon: "ClipboardCheck",
      pageName: "sales-confirmations",
      title: "Sales Confirmation",
      activePageNames: ["sales-confirmations-detail"],
      permission: [
        "sales-confirmation.manage",
        "sales-confirmation.view",
        "sales-confirmation.approve",
      ],
      badgeKey: "sales_confirmation",
    },
    {
      icon: "Archive",
      pageName: "verification.po-customer-closures.index",
      title: "PO Customer Closure",
      permission: "po-customer-closure.approve",
      badgeKey: "po_customer_closure",
    },
  ],
};
