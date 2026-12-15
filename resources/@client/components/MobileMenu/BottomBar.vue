<script setup lang="ts">
import { computed } from "vue";
import { useRoute } from "vue-router";
import Lucide from "@/components/Base/Lucide";
import { useMobileNavStore } from "@/stores/mobileNav";
import { useSystemNotificationStore } from "@/stores/systemNotification";

const route = useRoute();
const nav = useMobileNavStore();
const notifications = useSystemNotificationStore();

const isDashboard = computed(() => String(route.name ?? "").startsWith("dashboard"));
const badgeLabel = computed(() => (notifications.unreadCount > 9 ? "9+" : String(notifications.unreadCount)));

const itemClass = (active: boolean) =>
  active ? "bg-surface text-primary-text" : "text-ink-on-solid hover:bg-ink-on-solid/10";
</script>

<template>
  <Transition name="bottom-bar">
    <nav
      v-if="nav.barVisible"
      aria-label="Navigasi utama"
      :class="nav.notificationsOpen ? 'z-[55]' : 'z-overlay'"
      class="bottom-bar pointer-events-none fixed inset-x-0 bottom-0 flex items-center gap-3 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] md:hidden"
    >
      <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-[calc(5.25rem+env(safe-area-inset-bottom))] bg-canvas/60 backdrop-blur-[12px] transition-opacity duration-300 [-webkit-mask-image:linear-gradient(to_top,black_45%,rgba(0,0,0,.6)_70%,rgba(0,0,0,.2)_90%,transparent)] [mask-image:linear-gradient(to_top,black_45%,rgba(0,0,0,.6)_70%,rgba(0,0,0,.2)_90%,transparent)]"
        :class="nav.menuOpen && 'opacity-0'"
      ></div>
      <div
        class="bottom-bar__pill pointer-events-auto flex h-14 flex-1 items-center gap-1 rounded-full border border-line-strong bg-primary p-1.5 shadow-md"
        :class="nav.menuOpen && 'bottom-bar__pill--hidden'"
        :inert="nav.menuOpen"
      >
        <RouterLink
          :to="{ name: 'dashboard-overview-1' }"
          class="flex h-full flex-1 items-center justify-center gap-2 rounded-full text-sm font-medium transition-colors"
          :class="itemClass(isDashboard && !nav.notificationsOpen)"
          :aria-current="isDashboard ? 'page' : undefined"
          @click="nav.closeNotifications()"
        >
          <Lucide icon="LayoutDashboard" class="h-5 w-5" />
          Dashboard
        </RouterLink>

        <button
          type="button"
          class="relative flex h-full flex-1 items-center justify-center gap-2 rounded-full text-sm font-medium transition-colors"
          :class="itemClass(nav.notificationsOpen)"
          data-mobile-notifications-button
          :aria-expanded="nav.notificationsOpen"
          :aria-label="notifications.unreadCount ? `Notifikasi, ${notifications.unreadCount} belum dibaca` : 'Notifikasi'"
          @click="nav.toggleNotifications()"
        >
          <Lucide icon="Bell" class="h-5 w-5" />
          Notifikasi
          <span
            v-if="notifications.unreadCount"
            class="flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-semibold leading-none text-ink-on-solid"
          >
            {{ badgeLabel }}
          </span>
        </button>
      </div>

      <button
        type="button"
        class="bottom-bar__menu pointer-events-auto ml-auto flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-line-strong bg-primary-hover text-ink-on-solid shadow-md"
        :aria-label="nav.menuOpen ? 'Tutup menu' : 'Buka menu'"
        :aria-expanded="nav.menuOpen"
        data-mobile-menu-button
        @click="nav.toggleMenu()"
      >
        <Lucide :icon="nav.menuOpen ? 'X' : 'Menu'" class="h-6 w-6" />
      </button>
    </nav>
  </Transition>
</template>
