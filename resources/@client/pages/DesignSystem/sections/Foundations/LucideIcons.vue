<script setup lang="ts">
import Lucide, { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const usedIcons: Icon[] = [
  "AlertTriangle",
  "Loader2",
  "Plus",
  "Info",
  "ArrowLeft",
  "Trash2",
  "Save",
  "Check",
  "RefreshCw",
  "Undo2",
  "ChevronDown",
  "Send",
  "Inbox",
  "FileText",
  "ChevronRight",
  "ExternalLink",
  "Eye",
  "Printer",
  "PlusCircle",
  "AlertCircle",
  "XCircle",
  "Truck",
  "BadgeCheck",
  "UserCog",
  "ShieldCheck",
  "Search",
  "Paperclip",
  "MapPin",
  "Loader",
  "Download",
  "ChevronLeft",
  "CheckCircle2",
  "CalendarDays",
  "ArrowRight",
  "Upload",
  "StickyNote",
  "Lock",
  "Edit",
  "Copy",
  "ClipboardCheck",
  "Boxes",
  "ToggleRight",
  "Ship",
  "Settings",
  "Pencil",
  "MousePointerSquare",
  "MoreVertical",
  "MessageSquare",
  "Link",
  "LayoutDashboard",
  "FileSearch",
  "FilePlus2",
  "FileCheck",
  "CalendarRange",
  "Banknote",
  "Ban",
  "Wallet",
  "Users",
  "Unlink",
  "TrendingUp",
  "Tag",
  "Sparkles",
  "SlidersHorizontal",
  "ShoppingCart",
  "SearchX",
  "RotateCcw",
  "Phone",
  "Megaphone",
  "Map",
  "Mail",
  "Layers",
  "Home",
  "HelpCircle",
  "FolderOpen",
  "FileWarning",
  "FileSpreadsheet",
  "FileEdit",
  "FileDown",
  "FileClock",
  "File",
  "Equal",
  "Edit3",
  "Container",
  "Clock3",
  "Clock",
  "CheckCircle",
  "CalendarClock",
  "Calculator",
  "BarChart3",
  "BarChart2",
  "ArrowUpRight",
  "ArrowUp",
  "ArrowRightLeft",
  "ArrowDown",
  "Anchor",
  "Activity",
];

const sizeExamples = [
  { label: "h-4 w-4", cls: "h-4 w-4", hint: "Tombol aksi" },
  { label: "h-5 w-5", cls: "h-5 w-5", hint: "Header" },
  { label: "h-7 w-7", cls: "h-7 w-7", hint: "Empty state" },
  { label: "h-8 w-8", cls: "h-8 w-8", hint: "Konfirmasi" },
];
</script>

<template>
  <ShowcaseSection id="lucide-icons" title="Ikon Lucide" source="components/Base/Lucide/Lucide.vue" :usage="162">
    <div class="space-y-6">
      <div>
        <h3 class="mb-2 text-form-label">Ukuran</h3>
        <div class="flex flex-wrap items-end gap-6">
          <div v-for="size in sizeExamples" :key="size.label" class="flex flex-col items-center gap-1">
            <Lucide icon="Package" :class="size.cls" />
            <span class="font-mono text-caption">{{ size.label }}</span>
            <span class="text-caption">{{ size.hint }}</span>
          </div>
        </div>
      </div>

      <div>
        <h3 class="mb-1 text-form-label">Ikon yang dipakai aplikasi ({{ usedIcons.length }})</h3>
        <p class="mb-3 text-caption">
          Diambil dari atribut icon bertulisan literal di seluruh halaman dan komponen; ikon dari nilai dinamis tidak
          terhitung. Urut dari yang paling sering dipakai.
        </p>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
          <div
            v-for="icon in usedIcons"
            :key="icon"
            class="flex items-center gap-2 rounded-md border border-slate-200 px-2 py-1.5 dark:border-darkmode-400"
          >
            <Lucide :icon="icon" class="h-4 w-4 shrink-0 text-slate-600 dark:text-slate-300" />
            <span class="truncate font-mono text-caption">{{ icon }}</span>
          </div>
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>
