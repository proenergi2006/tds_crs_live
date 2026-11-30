import type { NavSection } from "@/stores/menu";

export const procurementSection: NavSection = {
  key: "procurement",
  title: "Procurement",
  icon: "Receipt",
  items: [
    {
      icon: "PackagePlus",
      pageName: "po-suppliers.index",
      title: "Supplier PO",
      activePageNames: ["po-suppliers.create", "po-suppliers.edit", "po-suppliers.show"],
      permission: ["po-supplier.manage", "po-supplier.approve"],
    },
    {
      icon: "PackageCheck",
      pageName: "goods-receipts.index",
      title: "Goods Receipt",
      activePageNames: ["goods-receipts.show"],
      permission: "good-receipt.manage",
    },
    {
      icon: "Boxes",
      pageName: "stock-allocations.index",
      title: "Stock Allocation",
      activePageNames: ["stock-allocations.show"],
      permission: "stock-allocation.view",
      badgeKey: "stock_allocation",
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
      excludeRoles: [2],
    },
  ],
};
