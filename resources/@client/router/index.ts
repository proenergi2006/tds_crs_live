import { createRouter, createWebHistory, type RouteRecordRaw } from "vue-router";
import { useAuthStore } from "@/stores/auth";

import { DELIVERY_SCHEDULE_PERMISSION_GROUPS, hasEveryPermissionGroup } from "@/utils/delivery-schedule-access";
import { quotationPermissionsForAllBrands, poCustomerViewPermissions } from "@/utils/quotation-brand";
import { startRouteLoading, stopRouteLoading } from "@/utils/routeLoading";

declare module "vue-router" {
  interface RouteMeta {
    title?: string;
    breadcrumbTitle?: string;
    permission?: string | string[];
    anyPermission?: string[];
    permissionGroups?: string[][];
    guestOnly?: boolean;
    devOnly?: boolean;
  }
}

const poCustomerRoutePermissions = poCustomerViewPermissions();
const deliveryPlanViewPermissions = ["logistik.delivery-plan.view"];

const poSupplierViewPermissions = ["po-supplier.manage", "po-supplier.approve"];
const masterDataViewPermissions = ["master-data.view", "master-data.manage"];

const legacyQuotationRedirects: RouteRecordRaw[] = [
  { path: "/penawarans", redirect: { name: "quotations.index" } },
  { path: "/penawarans/create", redirect: { name: "quotations.create" } },
  { path: "/penawarans/verifikasi", redirect: { name: "verification.quotations.index" } },
  {
    path: "/penawarans/verifikasi/:role(bm|om|ceo)/:id",
    redirect: (to) => ({ name: "verification.quotations.show", params: { id: to.params.id }, query: to.query }),
  },
  { path: "/penawarans/:id", redirect: { name: "quotations.show" } },
  { path: "/penawarans/:id/edit", redirect: { name: "quotations.edit" } },
  { path: "/verifikasi-penawaran/:token", redirect: { name: "quotations.public-verify" } },
];

const legacyCustomerVerificationRedirects: RouteRecordRaw[] = [
  { path: "/admin/review-data-customer", redirect: { name: "verification.customers.index" } },
  {
    path: "/admin/review-data-customer/:id",
    redirect: (to) => ({ name: "verification.customers.show", params: { id: to.params.id }, query: to.query }),
  },
];

const legacyDeliveryPlanRedirects: RouteRecordRaw[] = [
  { path: "/logistics/delivery-plans", redirect: { name: "delivery-plans.index" } },
  { path: "/logistics/delivery-plans/:id", redirect: { name: "delivery-plans.show" } },
];

const legacyEnglishPathRedirects: RouteRecordRaw[] = [
  { path: "/cabang", redirect: { name: "branches.index" } },
  { path: "/satuan", redirect: { name: "units.index" } },
  { path: "/ukuran", redirect: { name: "sizes.index" } },
  { path: "/produks-list", redirect: { name: "products.index" } },
  { path: "/jenis-produks", redirect: { name: "product-types.index" } },
  { path: "/logistik/lcrs", redirect: { name: "verification.lcr.index" } },
  {
    path: "/logistik/lcrs/:id",
    redirect: (to) => ({ name: "verification.lcr.show", params: { id: to.params.id }, query: to.query }),
  },
  { path: "/role-overview", redirect: { name: "roles.index" } },
  { path: "/permission-overview", redirect: { name: "permissions.index" } },
  { path: "/master-address", redirect: { name: "addresses.index" } },
];

const routes = [
  {
    path: "/login",
    name: "login",
    meta: { title: "Login", guestOnly: true },
    component: () => import("@/pages/Auth/Login.vue"),
  },

  {
    path: "/two-factor",
    name: "two-factor",
    meta: { guestOnly: true },
    component: () => import("@/pages/TwoFactor.vue"),
  },

  { path: "/forgot-password", name: "forgot-password", component: () => import("@/pages/ForgotPassword.vue") },

  {
    path: "/customer-onboarding/:token",
    name: "customer-onboarding",
    component: () => import("@/pages/CustomerOnboarding/Index.vue"),
  },

  {
    path: "/verify-quotation/:token",
    name: "quotations.public-verify",
    component: () => import("@/pages/QuotationPublicVerification/Index.vue"),
  },

  {
    path: "/",
    component: () => import("@/layouts/AppLayout/AppLayout.vue"),
    children: [
      {
        path: "",
        name: "dashboard-overview-1",
        meta: { title: "Dashboard Overview" },
        component: () => import("@/pages/DashboardOverview1.vue"),
      },
      {
        path: "roles",
        name: "roles.index",
        component: () => import("@/pages/Role/Index.vue"),
        meta: { permission: "admin.users.manage" },
      },
      {
        path: "/permissions",
        name: "permissions.index",
        component: () => import("@/pages/Permission/Index.vue"),
        meta: { permission: "admin.users.manage" },
      },
      {
        path: "users",
        name: "users",
        component: () => import("@/pages/User/Index.vue"),
        meta: { permission: "admin.users.manage" },
      },
      {
        path: "branches",
        name: "branches.index",
        component: () => import("@/pages/MasterData/Cabang/Index.vue"),
        meta: { permission: "master-data.cabang.manage" },
      },
      {
        path: "units",
        name: "units.index",
        component: () => import("@/pages/MasterData/Satuan/Index.vue"),
        meta: { permission: "master-data.view" },
      },
      {
        path: "sizes",
        name: "sizes.index",
        component: () => import("@/pages/MasterData/Ukuran/Index.vue"),
        meta: { permission: "master-data.view" },
      },
      {
        path: "products",
        name: "products.index",
        component: () => import("@/pages/MasterData/Produk/Index.vue"),
        meta: { permission: "master-data.view" },
      },
      {
        path: "product-prices",
        name: "product-prices",
        component: () => import("@/pages/MasterData/ProductPrice/Index.vue"),
        meta: { permission: "price-period.view" },
      },
      {
        path: "transport-margins",
        name: "transport-margins",
        component: () => import("@/pages/MasterData/TransportMargin/Index.vue"),
        meta: { title: "Transport Margin", permission: "product-price.manage-transport-margin" },
      },
      {
        path: "product-prices/create",
        name: "product-prices-create",
        component: () => import("@/pages/MasterData/ProductPrice/Form.vue"),
        meta: { permission: "price-period.manage" },
      },
      {
        path: "product-prices/:id/edit",
        name: "product-prices-edit",
        component: () => import("@/pages/MasterData/ProductPrice/Form.vue"),
        meta: { permission: "price-period.manage" },
      },
      {
        path: "addresses",
        name: "addresses.index",
        component: () => import("@/pages/MasterAddress/Index.vue"),
        meta: { permission: "master-data.address.view" },
      },
      {
        path: "customers",
        name: "customers-list",
        component: () => import("@/pages/Customer/Index.vue"),
        meta: { permission: "customer.viewOwn" },
      },
      {
        path: "customers/create",
        name: "customers-create",
        component: () => import("@/pages/Customer/Form.vue"),
        meta: { permission: "customer.manage" },
      },
      {
        path: "customers/:id",
        name: "customer-detail",
        component: () => import("@/pages/Customer/Detail.vue"),
        props: true,
        meta: { permission: "customer.viewOwn" },
      },
      {
        path: "/suppliers",
        name: "suppliers.index",
        component: () => import("@/pages/MasterData/Supplier/Index.vue"),
        meta: { anyPermission: masterDataViewPermissions },
      },
      {
        path: "terminals",
        name: "terminals-list",
        component: () => import("@/pages/MasterData/Terminal/Index.vue"),
        meta: { permission: "master-data.view" },
      },
      {
        path: "approval-templates",
        name: "approval-templates",
        component: () => import("@/pages/MasterData/ApprovalTemplate/Index.vue"),
        meta: { permission: "approval-template.manage" },
      },
      {
        path: "approval-templates/create",
        name: "approval-templates-create",
        component: () => import("@/pages/MasterData/ApprovalTemplate/Form.vue"),
        meta: { permission: "approval-template.manage" },
      },
      {
        path: "approval-templates/:id/edit",
        name: "approval-templates-edit",
        component: () => import("@/pages/MasterData/ApprovalTemplate/Form.vue"),
        meta: { permission: "approval-template.manage" },
      },
      {
        path: "customer-document-types",
        name: "customer-document-types",
        component: () => import("@/pages/MasterData/CustomerDocumentType/Index.vue"),
        meta: { permission: "master-data.customer-document-type.manage" },
      },
      {
        path: "customer-migration",
        name: "customer-migration",
        component: () => import("@/pages/Admin/CustomerMigration/Index.vue"),
        meta: { permission: "admin.customer-migration.manage" },
      },

      {
        path: "/po-suppliers",
        name: "po-suppliers.index",
        component: () => import("@/pages/PoSupplier/Index.vue"),
        meta: { anyPermission: poSupplierViewPermissions },
      },
      {
        path: "/po-suppliers/create",
        name: "po-suppliers.create",
        component: () => import("@/pages/PoSupplier/Form.vue"),
        meta: { permission: "po-supplier.manage" },
      },
      {
        path: "/po-suppliers/:id",
        name: "po-suppliers.show",
        component: () => import("@/pages/PoSupplier/Detail.vue"),
        meta: { anyPermission: poSupplierViewPermissions },
      },
      {
        path: "/po-suppliers/:id/edit",
        name: "po-suppliers.edit",
        component: () => import("@/pages/PoSupplier/Form.vue"),
        meta: { permission: "po-supplier.manage" },
      },
      {
        path: "/goods-receipts",
        name: "goods-receipts.index",
        component: () => import("@/pages/GoodsReceipt/Index.vue"),
        meta: { permission: "good-receipt.manage" },
      },
      {
        path: "/goods-receipts/:id",
        name: "goods-receipts.show",
        component: () => import("@/pages/GoodsReceipt/Detail.vue"),
        meta: { permission: "good-receipt.manage" },
      },
      {
        path: "/verification/po-suppliers",
        name: "verification.po-suppliers.index",
        component: () => import("@/pages/Verification/PoSupplier/Index.vue"),
        meta: { permission: "po-supplier.approve" },
      },
      {
        path: "/inventory",
        name: "inventory.index",
        component: () => import("@/pages/Inventory/Index.vue"),
        meta: { permission: "inventory.view" },
      },
      {
        path: "/quotations",
        name: "quotations.index",
        component: () => import("@/pages/Quotation/Index.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("viewOwn") },
      },
      {
        path: "/quotations/create",
        name: "quotations.create",
        component: () => import("@/pages/Quotation/Form.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("manage") },
      },
      {
        path: "/quotations/:id/edit",
        name: "quotations.edit",
        component: () => import("@/pages/Quotation/Form.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("manage") },
      },
      {
        path: "/quotations/:id",
        name: "quotations.show",
        component: () => import("@/pages/Quotation/Detail.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("viewOwn") },
      },

      {
        path: "/product-types",
        name: "product-types.index",
        component: () => import("@/pages/MasterData/JenisProduk/Index.vue"),
        meta: { permission: "master-data.view" },
      },
      {
        path: "/transporters",
        name: "transporters-list",
        component: () => import("@/pages/MasterLogistik/Transporter/Index.vue"),
        meta: { permission: "logistik.master.manage" },
      },
      {
        path: "/personnels",
        name: "personnels-list",
        component: () => import("@/pages/MasterLogistik/Personnel/Index.vue"),
        meta: { permission: "logistik.master.manage" },
      },
      {
        path: "/vessels",
        name: "vessels-list",
        component: () => import("@/pages/MasterLogistik/Vessel/Index.vue"),
        meta: { permission: "logistik.master.manage" },
      },
      {
        path: "/trucks",
        name: "trucks-list",
        component: () => import("@/pages/MasterLogistik/Truck/Index.vue"),
        meta: { permission: "logistik.master.manage" },
      },
      {
        path: "/transport-areas",
        name: "transport-areas-list",
        component: () => import("@/pages/MasterLogistik/TransportArea/Index.vue"),
        meta: { permission: "logistik.master.manage" },
      },
      {
        path: "/volumes",
        name: "volumes-list",
        component: () => import("@/pages/MasterLogistik/Volume/Index.vue"),
        meta: { permission: "logistik.master.manage" },
      },
      {
        path: "/transport-tariffs",
        name: "transport-tariffs-list",
        component: () => import("@/pages/MasterLogistik/TransportTariff/Index.vue"),
        meta: { anyPermission: ["logistik.master.manage", "logistik.transport-tariff.view"] },
      },

      {
        path: "/verification/quotations",
        name: "verification.quotations.index",
        component: () => import("@/pages/Verification/Quotation/Index.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("verify") },
      },
      {
        path: "/verification/quotations/:id",
        name: "verification.quotations.show",
        component: () => import("@/pages/Verification/Quotation/Detail.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("verify") },
      },
      {
        path: "/verification/po-customer-closures",
        name: "verification.po-customer-closures.index",
        component: () => import("@/pages/Verification/PoCustomerClosure/Index.vue"),
        meta: { title: "PO Customer Closure", permission: "po-customer-closure.approve" },
      },

      {
        path: "/po-customers",
        name: "po-customers.index",
        component: () => import("@/pages/PoCustomer/Index.vue"),
        meta: { anyPermission: poCustomerRoutePermissions },
      },
      {
        path: "/po-customers/create",
        name: "po-customers.create",
        component: () => import("@/pages/PoCustomer/Form.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("manage") },
      },
      {
        path: "/po-customers/:id",
        name: "po-customers.show",
        component: () => import("@/pages/PoCustomer/Detail.vue"),
        meta: { anyPermission: poCustomerRoutePermissions },
      },
      {
        path: "/po-customers/:id/edit",
        name: "po-customers.edit",
        component: () => import("@/pages/PoCustomer/Form.vue"),
        meta: { anyPermission: quotationPermissionsForAllBrands("manage") },
      },
      {
        path: "/delivery-plans",
        name: "delivery-plans.index",
        component: () => import("@/pages/DeliveryPlan/Index.vue"),
        meta: { anyPermission: deliveryPlanViewPermissions },
      },
      {
        path: "/delivery-plans/:id",
        name: "delivery-plans.show",
        component: () => import("@/pages/DeliveryPlan/Detail.vue"),
        meta: { anyPermission: deliveryPlanViewPermissions },
      },
      {
        path: "/stock-allocations",
        name: "stock-allocations.index",
        component: () => import("@/pages/StockAllocation/Index.vue"),
        meta: { permission: "stock-allocation.view" },
      },
      {
        path: "/stock-allocations/:id",
        name: "stock-allocations.show",
        component: () => import("@/pages/StockAllocation/Detail.vue"),
        meta: { permission: "stock-allocation.view" },
      },
      {
        path: "/po-transporters",
        name: "po-transporters.index",
        component: () => import("@/pages/PoTransporter/Index.vue"),
        meta: { permission: "po-transporter.view" },
      },
      {
        path: "/delivery-schedules",
        name: "delivery-schedules.index",
        component: () => import("@/pages/DeliverySchedule/Index.vue"),
        meta: { permissionGroups: DELIVERY_SCHEDULE_PERMISSION_GROUPS },
      },
      {
        path: "/delivery-plans/:id/po-transporters/create",
        name: "po-transporters.create",
        component: () => import("@/pages/PoTransporter/Form.vue"),
        meta: { permission: "po-transporter.manage" },
      },
      {
        path: "/po-transporters/:id",
        name: "po-transporters.show",
        component: () => import("@/pages/PoTransporter/Detail.vue"),
        meta: { permission: "po-transporter.view" },
      },
      {
        path: "/po-transporters/:id/edit",
        name: "po-transporters.edit",
        component: () => import("@/pages/PoTransporter/Form.vue"),
        meta: { permission: "po-transporter.manage" },
      },

      {
        path: "/verification/lcr",
        name: "verification.lcr.index",
        component: () => import("@/pages/Verification/Lcr/Index.vue"),
        meta: { permission: "logistik.lcr.verify" },
      },
      {
        path: "/verification/lcr/:id",
        name: "verification.lcr.show",
        component: () => import("@/pages/Verification/Lcr/Detail.vue"),
        props: true,
        meta: { permission: "logistik.lcr.verify" },
      },
      {
        path: "/link-customers",
        name: "link-customers",
        component: () => import("@/pages/ListLinkCustomer.vue"),
        meta: { permission: "customer.manage" },
      },
      {
        path: "/verification/customers",
        name: "verification.customers.index",
        component: () => import("@/pages/Verification/Customer/Index.vue"),
        meta: { permission: "verification.customer" },
      },
      {
        path: "/verification/customers/:id",
        name: "verification.customers.show",
        component: () => import("@/pages/Verification/Customer/Detail.vue"),
        props: true,
        meta: { permission: "verification.customer" },
      },
      {
        path: "/sales-confirmations",
        name: "sales-confirmations",
        component: () => import("@/pages/SalesConfirmation/Index.vue"),
        meta: {
          anyPermission: [
            "sales-confirmation.manage",
            "sales-confirmation.view",
            "sales-confirmation.approve",
          ],
        },
      },
      {
        path: "/sales-confirmations/:id",
        name: "sales-confirmations-detail",
        component: () => import("@/pages/SalesConfirmation/Detail.vue"),
        meta: {
          anyPermission: [
            "sales-confirmation.manage",
            "sales-confirmation.view",
            "sales-confirmation.approve",
          ],
        },
      },
      {
        path: "/ar-agings",
        name: "ar-agings.index",
        component: () => import("@/pages/CustomerArAging/Index.vue"),
        meta: { permission: "ar-aging.manage", breadcrumbTitle: "AR Aging Customer" },
      },
      {
        path: "/billing-queue",
        name: "billing-queue.index",
        component: () => import("@/pages/Invoice/BillingQueue.vue"),
        meta: { permission: "invoice.manage", breadcrumbTitle: "Siap Ditagih" },
      },
      {
        path: "/invoices",
        name: "invoices.index",
        component: () => import("@/pages/Invoice/Index.vue"),
        meta: { permission: "invoice.view", breadcrumbTitle: "Invoice" },
      },
      {
        path: "/invoices/:id",
        name: "invoices.show",
        component: () => import("@/pages/Invoice/Detail.vue"),
        meta: { permission: "invoice.view" },
      },
      {
        path: "/invoice-groups/:id",
        name: "invoice-groups.show",
        component: () => import("@/pages/Invoice/GroupDetail.vue"),
        meta: { permission: "invoice.view" },
      },

      {
        path: "/monitoring/activity-logs",
        name: "monitoring-activity-logs",
        component: () => import("@/pages/Monitoring/ActivityLog/Index.vue"),
        meta: { title: "Activity Log", permission: "admin.activity-log.view" },
      },
      {
        path: "/monitoring/document-sequences",
        name: "monitoring-document-sequences",
        component: () => import("@/pages/Monitoring/DocumentSequence/Index.vue"),
        meta: { title: "Document Numbering", permission: "admin.document-sequence.view" },
      },
      {
        path: "/monitoring/app-logs",
        name: "monitoring-app-logs",
        component: () => import("@/pages/Monitoring/Logs/Index.vue"),
        meta: { title: "Application Logs", permission: "admin.monitoring.view" },
      },

      { path: "testing-page", name: "testing-page", component: () => import("@/pages/Testing/Index.vue") },

      {
        path: "/403",
        name: "forbidden",
        component: () => import("@/pages/Error/Forbidden.vue"),
        meta: { title: "Akses Ditolak" },
      },
      {
        path: "/:pathMatch(.*)*",
        name: "not-found",
        component: () => import("@/pages/Error/NotFound.vue"),
        meta: { title: "Halaman Tidak Ditemukan" },
      },
    ],
  },
  ...legacyQuotationRedirects,
  ...legacyCustomerVerificationRedirects,
  ...legacyDeliveryPlanRedirects,
  ...legacyEnglishPathRedirects,
];

if (import.meta.env.DEV) {
  routes.push({
    path: "/design-system",
    name: "design-system",
    component: () => import("@/pages/DesignSystem/Index.vue"),
    meta: { title: "Design System", devOnly: true },
  });
}

const router = createRouter({ history: createWebHistory(), routes });

let shouldShowRouteLoading = false;

function getRouteLoadingScope(path: string) {
  const segments = path.replace(/\/+$/, "").split("/").filter(Boolean);

  if (segments.length === 0) {
    return "/";
  }

  const lastSegment = segments[segments.length - 1];
  const previousSegment = segments[segments.length - 2];

  if (lastSegment === "create") {
    segments.pop();
  }

  if (lastSegment === "edit" && previousSegment) {
    segments.pop();
    segments.pop();
  }

  return `/${segments.join("/")}`;
}

router.beforeEach(async (to, from, next) => {
  shouldShowRouteLoading = !from.name || getRouteLoadingScope(to.path) !== getRouteLoadingScope(from.path);

  if (shouldShowRouteLoading) {
    startRouteLoading();
  }

  if (to.meta.devOnly) {
    stopRouteLoading(150);
    return next();
  }

  const token = localStorage.getItem("access_token");
  const auth = useAuthStore();

  if (token && !auth.user) {
    try {
      await auth.fetchUser();
    } catch {}
  }

  if (
    !token &&
    to.name !== "login" &&
    to.name !== "two-factor" &&
    to.name !== "customer-onboarding" &&
    to.name !== "quotations.public-verify" &&
    to.name !== "forgot-password"
  ) {
    stopRouteLoading(150);
    return next({ name: "login", query: { logged_out: "1" } });
  }

  if (
    !auth.user &&
    to.name !== "login" &&
    to.name !== "two-factor" &&
    to.name !== "customer-onboarding" &&
    to.name !== "quotations.public-verify" &&
    to.name !== "forgot-password" &&
    !auth.isForceLoggingOut
  ) {
    auth.clear();
    stopRouteLoading(150);
    return next({ name: "login", query: { logged_out: "1" } });
  }

  if (token && to.meta.guestOnly) {
    stopRouteLoading(150);
    return next({ name: "dashboard-overview-1" });
  }

  const requiredPermission = to.meta.permission;
  const required = Array.isArray(requiredPermission) ? requiredPermission : [requiredPermission];
  const anyPermission = to.meta.anyPermission;
  const permissionGroups = to.meta.permissionGroups;
  if (
    (requiredPermission && !required.every((p) => auth.can(p))) ||
    (anyPermission && !anyPermission.some((p) => auth.can(p))) ||
    (permissionGroups && !hasEveryPermissionGroup(permissionGroups, auth.can))
  ) {
    stopRouteLoading(150);
    return auth.user ? next({ name: "forbidden" }) : next(false);
  }

  next();
});

router.afterEach(() => {
  if (shouldShowRouteLoading) {
    stopRouteLoading(250);
  }

  shouldShowRouteLoading = false;
});

router.onError(() => {
  stopRouteLoading(150);
});

export default router;
