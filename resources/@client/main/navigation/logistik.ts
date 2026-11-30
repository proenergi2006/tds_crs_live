import type { NavSection } from "@/stores/menu";
import { DELIVERY_SCHEDULE_PERMISSION_GROUPS } from "@/utils/delivery-schedule-access";

export const logistikSection: NavSection = {
  key: "logistik",
  title: "Logistics",
  icon: "Truck",
  items: [
    {
      icon: "Route",
      pageName: "delivery-plans.index",
      title: "Delivery Plan",
      activePageNames: ["delivery-plans.show"],
      permission: "logistik.delivery-plan.view",
    },
    {
      icon: "ClipboardList",
      pageName: "po-transporters.index",
      title: "PO Transporter",
      activePageNames: ["po-transporters.show", "po-transporters.create", "po-transporters.edit"],
      permission: "po-transporter.view",
      badgeKey: "po_transporter",
    },
    {
      icon: "Truck",
      pageName: "delivery-schedules.index",
      title: "Delivery Schedule",
      permissionGroups: DELIVERY_SCHEDULE_PERMISSION_GROUPS,
    },
    {
      icon: "Percent",
      pageName: "transport-margins",
      title: "Transport Margin",
      permission: "product-price.manage-transport-margin",
      badgeKey: "transport_margin",
    },
  ],
};
