import type { NavSection } from "@/stores/menu";

export const masterDataSection: NavSection = {
  key: "master-data",
  title: "Master Data",
  icon: "Database",
  items: [
    {
      icon: "Anchor",
      pageName: "terminals-list",
      title: "Terminal",
      permission: "master-data.view",
    },
    {
      icon: "Package",
      pageName: "products.index",
      title: "Product",
      permission: "master-data.view",
      children: [
        {
          icon: "Scale",
          pageName: "units.index",
          title: "Unit",
          permission: "master-data.view",
        },
        {
          icon: "Ruler",
          pageName: "sizes.index",
          title: "Size",
          permission: "master-data.view",
        },
        {
          icon: "Shapes",
          pageName: "product-types.index",
          title: "Product Type",
          permission: "master-data.view",
        },
      ],
    },
    {
      icon: "Store",
      title: "Procurement",
      children: [
        {
          icon: "Store",
          pageName: "suppliers.index",
          title: "Supplier",
          permission: ["master-data.view", "master-data.manage"],
        },
      ],
    },
    {
      icon: "Truck",
      title: "Logistics",
      children: [
        { icon: "Building", pageName: "transporters-list", title: "Transporter", permission: "logistik.master.manage" },
        { icon: "Truck", pageName: "trucks-list", title: "Truck", permission: "logistik.master.manage" },
        { icon: "Ship", pageName: "vessels-list", title: "Vessel", permission: "logistik.master.manage" },
        { icon: "HardHat", pageName: "personnels-list", title: "Personnel", permission: "logistik.master.manage" },
        { icon: "Map", pageName: "transport-areas-list", title: "Transport Area", permission: "logistik.master.manage" },
        { icon: "Container", pageName: "volumes-list", title: "Volume", permission: "logistik.master.manage" },
        { icon: "Coins", pageName: "transport-tariffs-list", title: "Transport Tariff", permission: ["logistik.master.manage", "logistik.transport-tariff.view"] },
      ],
    },
    {
      icon: "Building2",
      pageName: "branches.index",
      title: "Branch",
      permission: "master-data.cabang.manage",
    },
    {
      icon: "Globe",
      pageName: "addresses.index",
      title: "Address",
      permission: "master-data.address.view",
    },
    {
      icon: "FolderOpen",
      pageName: "customer-document-types",
      title: "Customer Document Type",
      permission: "master-data.customer-document-type.manage",
    },
  ],
};
