import type { NavSection } from "@/stores/menu";
import { PO_CUSTOMER_VIEW_ANY_PERMISSIONS, quotationPermissionsForAllBrands } from "@/utils/quotation-brand";

export const commercialSection: NavSection = {
  key: "commercial",
  title: "Commercial",
  icon: "Briefcase",
  items: [
    {
      icon: "Contact",
      pageName: "customers-list",
      title: "Customer",
      activePageNames: ["customer-detail", "customers-create"],
      permission: "customer.viewOwn",
    },
    {
      icon: "FileText",
      pageName: "quotations.index",
      title: "Quotation",
      activePageNames: [
        "quotations.create",
        "quotations.edit",
        "quotations.show",
      ],
      permission: quotationPermissionsForAllBrands("viewOwn"),
    },
    {
      icon: "ShoppingCart",
      pageName: "po-customers.index",
      title: "PO Customer",
      activePageNames: ["po-customers.show", "po-customers.edit", "po-customers.create"],
      permission: [
        ...PO_CUSTOMER_VIEW_ANY_PERMISSIONS,
        ...quotationPermissionsForAllBrands("manage"),
        "sales-confirmation.manage",
      ],
    },
    {
      icon: "CalendarClock",
      pageName: "ar-agings.index",
      title: "AR Aging Customer",
      activePageNames: [],
      permission: "ar-aging.manage",
    },
  ],
};
