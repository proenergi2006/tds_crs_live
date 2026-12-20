import type { Component } from "vue";
import Alert from "./sections/Base/Alert.vue";
import Breadcrumb from "./sections/Base/Breadcrumb.vue";
import Button from "./sections/Base/Button.vue";
import Chart from "./sections/Base/Chart.vue";
import Form from "./sections/Base/Form.vue";
import HeadlessDialog from "./sections/Base/HeadlessDialog.vue";
import HeadlessMenu from "./sections/Base/HeadlessMenu.vue";
import HeadlessPopover from "./sections/Base/HeadlessPopover.vue";
import HeadlessSlideover from "./sections/Base/HeadlessSlideover.vue";
import HeadlessTab from "./sections/Base/HeadlessTab.vue";
import LoadingIcon from "./sections/Base/LoadingIcon.vue";
import Pagination from "./sections/Base/Pagination.vue";
import Table from "./sections/Base/Table.vue";
import Tippy from "./sections/Base/Tippy.vue";
import TomSelect from "./sections/Base/TomSelect.vue";
import ActionMenuSection from "./sections/Data/ActionMenu.vue";
import BadgeSection from "./sections/Data/Badge.vue";
import DataTableSortThSection from "./sections/Data/DataTableSortTh.vue";
import DataTableTabsSection from "./sections/Data/DataTableTabs.vue";
import DateBlockSection from "./sections/Data/DateBlock.vue";
import DetailListSection from "./sections/Data/DetailList.vue";
import FieldGridSection from "./sections/Data/FieldGrid.vue";
import InfoTipSection from "./sections/Data/InfoTip.vue";
import RowActionsSection from "./sections/Data/RowActions.vue";
import SegmentedProgressSection from "./sections/Data/SegmentedProgress.vue";
import SimpleTableSection from "./sections/Data/SimpleTable.vue";
import StackedBarSection from "./sections/Data/StackedBar.vue";
import StepperSection from "./sections/Data/Stepper.vue";
import AccountMenuSection from "./sections/Feedback/AccountMenu.vue";
import AccountSettingsModalSection from "./sections/Feedback/AccountSettingsModal.vue";
import ConfirmDialogSection from "./sections/Feedback/ConfirmDialog.vue";
import DeleteRecordDialogSection from "./sections/Feedback/DeleteRecordDialog.vue";
import DocumentDownloadModalSection from "./sections/Feedback/DocumentDownloadModal.vue";
import FormModalSection from "./sections/Feedback/FormModal.vue";
import FormWizardModalSection from "./sections/Feedback/FormWizardModal.vue";
import NotificationSection from "./sections/Feedback/Notification.vue";
import ComboboxSection from "./sections/Form/Combobox.vue";
import DateFieldSection from "./sections/Form/DateField.vue";
import DateRangeFieldSection from "./sections/Form/DateRangeField.vue";
import DateRangeInlineSection from "./sections/Form/DateRangeInline.vue";
import DocumentFieldSection from "./sections/Form/DocumentField.vue";
import DocumentNumberFieldSection from "./sections/Form/DocumentNumberField.vue";
import FileUploadFieldSection from "./sections/Form/FileUploadField.vue";
import ImageUploadFieldSection from "./sections/Form/ImageUploadField.vue";
import ListboxSection from "./sections/Form/Listbox.vue";
import NumberFieldSection from "./sections/Form/NumberField.vue";
import RadioCardSection from "./sections/Form/RadioCard.vue";
import RequiredAsteriskSection from "./sections/Form/RequiredAsterisk.vue";
import RichTextFieldSection from "./sections/Form/RichTextField.vue";
import SearchBoxSection from "./sections/Form/SearchBox.vue";
import TimeFieldSection from "./sections/Form/TimeField.vue";
import Colors from "./sections/Foundations/Colors.vue";
import CssUtilities from "./sections/Foundations/CssUtilities.vue";
import LucideIcons from "./sections/Foundations/LucideIcons.vue";
import MonoFont from "./sections/Foundations/MonoFont.vue";
import Shapes from "./sections/Foundations/Shapes.vue";
import Typography from "./sections/Foundations/Typography.vue";
import ActionCardSection from "./sections/Page/ActionCard.vue";
import CardSectionSection from "./sections/Page/CardSection.vue";
import CardVariantsSection from "./sections/Page/CardVariants.vue";
import DataTableSection from "./sections/Page/DataTable.vue";
import ErrorStateSection from "./sections/Page/ErrorState.vue";
import FormPageSection from "./sections/Page/FormPage.vue";
import InfoGridSection from "./sections/Page/InfoGrid.vue";
import PageHeaderSection from "./sections/Page/PageHeader.vue";
import SidebarLayoutSection from "./sections/Page/SidebarLayout.vue";
import SummaryStripSection from "./sections/Page/SummaryStrip.vue";

export interface CatalogSection {
  id: string;
  label: string;
  group: string;
  source: string;
  usage?: number;
  component: Component;
}

export const catalogGroups = [
  "Fondasi",
  "Dasar (Base)",
  "Halaman",
  "Data",
  "Form",
  "Dialog & Feedback",
  "Tidak tersedia",
] as const;

export type CatalogGroup = (typeof catalogGroups)[number];

export const catalogSections: CatalogSection[] = [
  { id: "colors", label: "Warna", group: "Fondasi", source: "assets/css/tokens.css", component: Colors },
  { id: "shapes", label: "Bentuk", group: "Fondasi", source: "assets/css/tokens.css", component: Shapes },
  {
    id: "typography",
    label: "Tipografi",
    group: "Fondasi",
    source: "assets/css/components/base/_typography.css",
    component: Typography,
  },
  {
    id: "mono-font",
    label: "Font mono: JetBrains Mono vs Courier Prime",
    group: "Fondasi",
    source: "tailwind.config.js",
    component: MonoFont,
  },
  {
    id: "css-utilities",
    label: "Utilitas CSS",
    group: "Fondasi",
    source: "assets/css/components/base",
    component: CssUtilities,
  },
  {
    id: "lucide-icons",
    label: "Ikon Lucide",
    group: "Fondasi",
    source: "components/Base/Lucide/Lucide.vue",
    usage: 162,
    component: LucideIcons,
  },
  {
    id: "base-button",
    label: "Button",
    group: "Dasar (Base)",
    source: "components/Base/Button/Button.vue",
    usage: 115,
    component: Button,
  },
  {
    id: "base-form",
    label: "Form",
    group: "Dasar (Base)",
    source: "components/Base/Form",
    usage: 110,
    component: Form,
  },
  {
    id: "base-tom-select",
    label: "TomSelect",
    group: "Dasar (Base)",
    source: "components/Base/TomSelect/TomSelect.vue",
    usage: 25,
    component: TomSelect,
  },
  {
    id: "base-table",
    label: "Table",
    group: "Dasar (Base)",
    source: "components/Base/Table",
    usage: 50,
    component: Table,
  },
  {
    id: "base-alert",
    label: "Alert",
    group: "Dasar (Base)",
    source: "components/Base/Alert/Alert.vue",
    usage: 26,
    component: Alert,
  },
  {
    id: "headless-dialog",
    label: "Dialog",
    group: "Dasar (Base)",
    source: "components/Base/Headless/Dialog",
    usage: 15,
    component: HeadlessDialog,
  },
  {
    id: "headless-tab",
    label: "Tab",
    group: "Dasar (Base)",
    source: "components/Base/Headless/Tab",
    usage: 5,
    component: HeadlessTab,
  },
  {
    id: "headless-slideover",
    label: "Slideover",
    group: "Dasar (Base)",
    source: "components/Base/Headless/Slideover",
    usage: 4,
    component: HeadlessSlideover,
  },
  {
    id: "headless-menu",
    label: "Menu",
    group: "Dasar (Base)",
    source: "components/Base/Headless/Menu",
    usage: 3,
    component: HeadlessMenu,
  },
  {
    id: "headless-popover",
    label: "Popover",
    group: "Dasar (Base)",
    source: "components/Base/Headless/Popover",
    usage: 2,
    component: HeadlessPopover,
  },
  {
    id: "base-tippy",
    label: "Tippy dan TippyContent",
    group: "Dasar (Base)",
    source: "components/Base/Tippy",
    usage: 11,
    component: Tippy,
  },
  {
    id: "base-loading-icon",
    label: "LoadingIcon",
    group: "Dasar (Base)",
    source: "components/Base/LoadingIcon/LoadingIcon.vue",
    usage: 2,
    component: LoadingIcon,
  },
  {
    id: "base-pagination",
    label: "Pagination",
    group: "Dasar (Base)",
    source: "components/Base/Pagination",
    usage: 1,
    component: Pagination,
  },
  {
    id: "base-breadcrumb",
    label: "Breadcrumb",
    group: "Dasar (Base)",
    source: "components/Base/Breadcrumb",
    usage: 1,
    component: Breadcrumb,
  },
  {
    id: "base-chart",
    label: "Chart",
    group: "Dasar (Base)",
    source: "components/Base/Chart/Chart.vue",
    usage: 2,
    component: Chart,
  },
  {
    id: "page-header",
    label: "PageHeader",
    group: "Halaman",
    source: "components/SystemDesign/Page/PageHeader.vue",
    usage: 56,
    component: PageHeaderSection,
  },
  {
    id: "summary-strip",
    label: "SummaryStrip",
    group: "Halaman",
    source: "components/SystemDesign/Page/SummaryStrip.vue",
    usage: 5,
    component: SummaryStripSection,
  },
  {
    id: "card-section",
    label: "CardSection",
    group: "Halaman",
    source: "components/SystemDesign/Page/CardSection.vue",
    usage: 57,
    component: CardSectionSection,
  },
  {
    id: "card-variants",
    label: "cardVariants",
    group: "Halaman",
    source: "components/SystemDesign/Page/cardVariants.ts",
    usage: 4,
    component: CardVariantsSection,
  },
  {
    id: "action-card",
    label: "ActionCard",
    group: "Halaman",
    source: "components/SystemDesign/Page/ActionCard.vue",
    usage: 3,
    component: ActionCardSection,
  },
  {
    id: "sidebar-layout",
    label: "SidebarLayout",
    group: "Halaman",
    source: "components/SystemDesign/Page/SidebarLayout.vue",
    usage: 11,
    component: SidebarLayoutSection,
  },
  {
    id: "page-data-table",
    label: "DataTable",
    group: "Halaman",
    source: "components/SystemDesign/Data/DataTable.vue",
    usage: 44,
    component: DataTableSection,
  },
  {
    id: "page-form-page",
    label: "FormPage",
    group: "Halaman",
    source: "components/SystemDesign/Form/FormPage.vue",
    usage: 8,
    component: FormPageSection,
  },
  {
    id: "info-grid",
    label: "InfoGrid",
    group: "Halaman",
    source: "components/SystemDesign/Page/InfoGrid.vue",
    usage: 1,
    component: InfoGridSection,
  },
  {
    id: "error-state",
    label: "ErrorState",
    group: "Halaman",
    source: "components/SystemDesign/Page/ErrorState.vue",
    usage: 2,
    component: ErrorStateSection,
  },
  {
    id: "data-badge",
    label: "Badge",
    group: "Data",
    source: "components/SystemDesign/Data/Badge.vue",
    usage: 45,
    component: BadgeSection,
  },
  {
    id: "data-simple-table",
    label: "SimpleTable",
    group: "Data",
    source: "components/SystemDesign/Data/SimpleTable.vue",
    usage: 15,
    component: SimpleTableSection,
  },
  {
    id: "data-row-actions",
    label: "RowActions",
    group: "Data",
    source: "components/SystemDesign/Data/RowActions.vue",
    usage: 47,
    component: RowActionsSection,
  },
  {
    id: "data-action-menu",
    label: "ActionMenu",
    group: "Data",
    source: "components/SystemDesign/Data/ActionMenu.vue",
    usage: 9,
    component: ActionMenuSection,
  },
  {
    id: "data-detail-list",
    label: "DetailList",
    group: "Data",
    source: "components/SystemDesign/Data/DetailList.vue",
    usage: 8,
    component: DetailListSection,
  },
  {
    id: "data-field-grid",
    label: "FieldGrid",
    group: "Data",
    source: "components/SystemDesign/Data/FieldGrid.vue",
    usage: 2,
    component: FieldGridSection,
  },
  {
    id: "data-date-block",
    label: "DateBlock",
    group: "Data",
    source: "components/SystemDesign/Data/DateBlock.vue",
    usage: 2,
    component: DateBlockSection,
  },
  {
    id: "data-info-tip",
    label: "InfoTip",
    group: "Data",
    source: "components/SystemDesign/Data/InfoTip.vue",
    usage: 3,
    component: InfoTipSection,
  },
  {
    id: "data-stacked-bar",
    label: "StackedBar",
    group: "Data",
    source: "components/SystemDesign/Data/StackedBar.vue",
    usage: 2,
    component: StackedBarSection,
  },
  {
    id: "data-segmented-progress",
    label: "SegmentedProgress",
    group: "Data",
    source: "components/SystemDesign/Data/SegmentedProgress.vue",
    usage: 1,
    component: SegmentedProgressSection,
  },
  {
    id: "data-stepper",
    label: "Stepper",
    group: "Data",
    source: "components/SystemDesign/Stepper/Stepper.vue",
    usage: 13,
    component: StepperSection,
  },
  {
    id: "data-table-tabs",
    label: "DataTableTabs",
    group: "Data",
    source: "components/SystemDesign/Data/DataTableTabs.vue",
    usage: 13,
    component: DataTableTabsSection,
  },
  {
    id: "data-table-sort-th",
    label: "DataTableSortTh",
    group: "Data",
    source: "components/SystemDesign/Data/DataTableSortTh.vue",
    usage: 5,
    component: DataTableSortThSection,
  },
  {
    id: "form-number-field",
    label: "NumberField",
    group: "Form",
    source: "components/SystemDesign/Form/NumberField.vue",
    usage: 20,
    component: NumberFieldSection,
  },
  {
    id: "form-date-field",
    label: "DateField",
    group: "Form",
    source: "components/SystemDesign/Form/DateField.vue",
    usage: 11,
    component: DateFieldSection,
  },
  {
    id: "form-date-range-field",
    label: "DateRangeField",
    group: "Form",
    source: "components/SystemDesign/Form/DateRangeField.vue",
    usage: 4,
    component: DateRangeFieldSection,
  },
  {
    id: "form-date-range-inline",
    label: "DateRangeInline",
    group: "Form",
    source: "components/SystemDesign/Form/DateRangeInline.vue",
    usage: 3,
    component: DateRangeInlineSection,
  },
  {
    id: "form-time-field",
    label: "TimeField",
    group: "Form",
    source: "components/SystemDesign/Form/TimeField.vue",
    usage: 4,
    component: TimeFieldSection,
  },
  {
    id: "form-radio-card",
    label: "RadioCard",
    group: "Form",
    source: "components/SystemDesign/Form/RadioCard.vue",
    usage: 7,
    component: RadioCardSection,
  },
  {
    id: "form-required-asterisk",
    label: "RequiredAsterisk",
    group: "Form",
    source: "components/SystemDesign/Form/RequiredAsterisk.vue",
    usage: 47,
    component: RequiredAsteriskSection,
  },
  {
    id: "form-search-box",
    label: "SearchBox",
    group: "Form",
    source: "components/SystemDesign/Form/SearchBox.vue",
    usage: 1,
    component: SearchBoxSection,
  },
  {
    id: "form-file-upload-field",
    label: "FileUploadField",
    group: "Form",
    source: "components/SystemDesign/Form/FileUploadField.vue",
    usage: 14,
    component: FileUploadFieldSection,
  },
  {
    id: "form-image-upload-field",
    label: "ImageUploadField",
    group: "Form",
    source: "components/SystemDesign/Form/ImageUploadField.vue",
    usage: 1,
    component: ImageUploadFieldSection,
  },
  {
    id: "form-document-field",
    label: "DocumentField",
    group: "Form",
    source: "components/SystemDesign/Form/DocumentField.vue",
    usage: 1,
    component: DocumentFieldSection,
  },
  {
    id: "form-document-number-field",
    label: "DocumentNumberField",
    group: "Form",
    source: "components/SystemDesign/Form/DocumentNumberField.vue",
    usage: 2,
    component: DocumentNumberFieldSection,
  },
  {
    id: "form-rich-text-field",
    label: "RichTextField",
    group: "Form",
    source: "components/SystemDesign/Form/RichTextField.vue",
    usage: 2,
    component: RichTextFieldSection,
  },
  {
    id: "form-listbox",
    label: "Listbox",
    group: "Form",
    source: "components/SystemDesign/Form/Listbox.vue",
    usage: 0,
    component: ListboxSection,
  },
  {
    id: "form-combobox",
    label: "Combobox",
    group: "Form",
    source: "components/SystemDesign/Form/Combobox.vue",
    usage: 0,
    component: ComboboxSection,
  },
  {
    id: "dialog-confirm-dialog",
    label: "ConfirmDialog",
    group: "Dialog & Feedback",
    source: "components/SystemDesign/Dialog/ConfirmDialog.vue",
    usage: 33,
    component: ConfirmDialogSection,
  },
  {
    id: "dialog-delete-record-dialog",
    label: "DeleteRecordDialog",
    group: "Dialog & Feedback",
    source: "components/SystemDesign/Dialog/DeleteRecordDialog.vue",
    usage: 32,
    component: DeleteRecordDialogSection,
  },
  {
    id: "dialog-form-modal",
    label: "FormModal",
    group: "Dialog & Feedback",
    source: "components/SystemDesign/Form/FormModal.vue",
    usage: 36,
    component: FormModalSection,
  },
  {
    id: "dialog-form-wizard-modal",
    label: "FormWizardModal",
    group: "Dialog & Feedback",
    source: "components/SystemDesign/Form/FormWizardModal.vue",
    usage: 1,
    component: FormWizardModalSection,
  },
  {
    id: "dialog-document-download-modal",
    label: "DocumentDownloadModal",
    group: "Dialog & Feedback",
    source: "components/SystemDesign/Dialog/DocumentDownloadModal.vue",
    usage: 3,
    component: DocumentDownloadModalSection,
  },
  {
    id: "feedback-notification",
    label: "Notification",
    group: "Dialog & Feedback",
    source: "components/SystemDesign/Notification/useNotification.ts",
    usage: 96,
    component: NotificationSection,
  },
  {
    id: "unavailable-account-menu",
    label: "AccountMenu",
    group: "Tidak tersedia",
    source: "components/SystemDesign/AccountMenu.vue",
    usage: 1,
    component: AccountMenuSection,
  },
  {
    id: "unavailable-account-settings-modal",
    label: "AccountSettingsModal",
    group: "Tidak tersedia",
    source: "components/SystemDesign/Dialog/AccountSettingsModal.vue",
    usage: 2,
    component: AccountSettingsModalSection,
  },
];

export interface CatalogGroupEntry {
  group: string;
  sections: CatalogSection[];
}

export function sectionsByGroup(sections: CatalogSection[] = catalogSections): CatalogGroupEntry[] {
  return catalogGroups
    .map((group) => ({ group, sections: sections.filter((section) => section.group === group) }))
    .filter((entry) => entry.sections.length > 0);
}

export function filterSections(query: string, sections: CatalogSection[] = catalogSections): CatalogSection[] {
  const keyword = query.trim().toLowerCase();
  if (!keyword) return sections;

  return sections.filter(
    (section) => section.label.toLowerCase().includes(keyword) || section.source.toLowerCase().includes(keyword),
  );
}
