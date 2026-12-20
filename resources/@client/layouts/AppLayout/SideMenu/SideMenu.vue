<template>
  <div
    :class="[
      'app-layout print-shell mobile-shell p-2 max-md:p-0 h-screen max-md:h-[100dvh] overflow-hidden',
      mobileNav.menuOpen && 'mobile-shell--open',
      'before:content-[\'\'] before:bg-gradient-to-b before:from-primary/85 before:to-primary dark:before:from-subtle dark:before:to-subtle before:fixed before:inset-0 before:z-[-1]',
    ]"
  >
    <MobileMenu v-if="isPhone" :key="identitySwitch.sessionVersion" />
    <div
      class="mobile-shell__content print-shell__content relative z-[1] flex h-full"
      :class="mobileNav.menuOpen && 'max-md:rounded-xl'"
    >
      <nav
        :inert="isShellBlocked"
        :aria-hidden="isShellBlocked ? 'true' : undefined"
        :key="identitySwitch.sessionVersion"
        data-login-panel="sidebar"
        data-identity-nav
        :class="[
          'side-nav print-hide hidden md:flex flex-col h-full',
          isSidebarCollapsed ? 'side-nav--collapsed' : '',
          isSettled ? 'side-nav--settled' : '',
          skipsSidebarIntro || hasRebuiltShell ? 'side-nav--no-intro' : '',
        ]"
      >
        <div class="side-nav__brand intro-x" :class="isSidebarCollapsed ? 'pl-3' : 'px-5'">
          <RouterLink :to="{ name: 'dashboard-overview-1' }" class="flex items-center gap-3 min-w-0">
            <div
              class="side-nav__brand-tile shrink-0"
              :class="showsTdsMark && 'side-nav__brand-tile--light'"
              :data-login-logo="showsTdsMark ? '' : undefined"
            >
              <img
                v-if="isAgenRole"
                data-login-logo
                alt="Application Logo"
                class="w-8 h-8 object-contain"
                :src="agenLogoUrl"
              />
              <BrandMark v-else-if="showsTdsMark" class="w-8 h-8" />
            </div>
            <Transition name="side-nav-fade">
              <div
                v-if="!isSidebarCollapsed"
                data-login-brand-text
                class="side-nav__brand-text hidden xl:flex flex-col min-w-0 leading-tight"
              >
                <span class="font-semibold truncate text-ink-on-solid">
                  {{ appName }}
                </span>
                <span class="truncate side-nav__brand-subtitle">Crushed Stone</span>
              </div>
            </Transition>
          </RouterLink>
        </div>
        <div class="side-nav__brand-divider" :class="isSidebarCollapsed && 'side-nav__brand-divider--collapsed'"></div>
        <div class="side-nav__body flex-1 w-full overflow-y-auto pt-6 pb-16">
          <Transition name="side-nav-fade">
            <SideNavExpanded
              v-if="!isSidebarCollapsed"
              :sections="sections"
              :open-items="openItems"
              :settled="isSettled"
              @toggle-item="onToggleItem"
            />
            <SideNavRail v-else :sections="sections" :settled="isSettled" />
          </Transition>
        </div>
      </nav>
      <div v-if="isDesktop" class="print-hide relative z-[52] w-0 shrink-0">
        <button
          type="button"
          class="absolute -left-3.5 top-[22px] flex h-7 w-7 items-center justify-center rounded-full border border-line bg-surface text-ink-secondary shadow-sm transition hover:bg-muted hover:text-ink"
          :aria-label="isSidebarCollapsed ? 'Perluas menu' : 'Ciutkan menu'"
          :aria-expanded="!isSidebarCollapsed"
          @click="toggleSidebarCollapse"
        >
          <Lucide :icon="isSidebarCollapsed ? 'ChevronRight' : 'ChevronLeft'" class="h-4 w-4" />
        </button>
      </div>
      <div
        class="print-shell__main before:block flex flex-col flex-1 bg-canvas rounded-xl max-md:rounded-none before:w-full min-w-0 max-w-full md:max-w-auto before:h-px overflow-hidden before:content-['']"
        :inert="isShellBlocked"
        :aria-hidden="isShellBlocked ? 'true' : undefined"
        :class="['relative', mobileNav.menuOpen && 'max-md:!rounded-xl']"
      >
        <div data-login-content class="print-hide z-[51]" :class="hasRebuiltShell && 'identity-rebuilt'">
          <TopBar :key="identitySwitch.sessionVersion" />
        </div>
        <div
          ref="contentScrollRef"
          data-login-content
          data-identity-content
          class="print-shell__scroll isolate flex-1 overflow-y-auto content-area-scroll"
          :class="isPhone && mobileNav.barVisible && 'pb-[calc(5.5rem+env(safe-area-inset-bottom))]'"
        >
          <RouterView v-if="!identitySwitch.isContentDetached" v-slot="{ Component, route: currentRoute }">
            <Transition name="page-route" mode="out-in" @before-enter="onPageBeforeEnter" @after-enter="measureScroll">
              <div v-if="Component" :key="currentRoute.path" class="page-route-stage">
                <component :is="Component" />
              </div>
            </Transition>
          </RouterView>
        </div>
        <div
          aria-hidden="true"
          class="print-hide pointer-events-none absolute inset-x-0 z-[30] h-[2.5%] min-h-6 bg-canvas/50 backdrop-blur-[12px] transition-opacity duration-300 [-webkit-mask-image:linear-gradient(to_bottom,black,rgba(0,0,0,.85)_18%,rgba(0,0,0,.55)_42%,rgba(0,0,0,.25)_68%,rgba(0,0,0,.08)_88%,transparent)] [mask-image:linear-gradient(to_bottom,black,rgba(0,0,0,.85)_18%,rgba(0,0,0,.55)_42%,rgba(0,0,0,.25)_68%,rgba(0,0,0,.08)_88%,transparent)]"
          :class="canScrollUp ? 'opacity-100' : 'opacity-0'"
          :style="{ top: `${contentTopOffset}px` }"
        ></div>
        <div
          aria-hidden="true"
          class="print-hide pointer-events-none absolute inset-x-0 bottom-0 z-[30] h-[5%] bg-canvas/50 backdrop-blur-[12px] transition-opacity duration-300 [-webkit-mask-image:linear-gradient(to_top,black,rgba(0,0,0,.85)_18%,rgba(0,0,0,.55)_42%,rgba(0,0,0,.25)_68%,rgba(0,0,0,.08)_88%,transparent)] [mask-image:linear-gradient(to_top,black,rgba(0,0,0,.85)_18%,rgba(0,0,0,.55)_42%,rgba(0,0,0,.25)_68%,rgba(0,0,0,.08)_88%,transparent)]"
          :class="canScrollMore ? 'opacity-100' : 'opacity-0'"
        ></div>
        <div
          aria-hidden="true"
          class="print-hide pointer-events-none absolute right-1 top-0 z-[31] w-1.5 rounded-full bg-ink-tertiary/50 transition-opacity duration-300"
          :class="isScrollActive && thumb.height > 0 ? 'opacity-100' : 'opacity-0'"
          :style="{ height: `${thumb.height}px`, transform: `translateY(${thumb.top}px)` }"
        ></div>
        <ImpersonationFrame v-if="showsImpersonationMode" class="print-hide" />
      </div>
      <div
        class="print-hide mobile-shell__glass absolute inset-0 z-[60] rounded-xl border border-line-strong bg-canvas/50 backdrop-blur-[10px] md:hidden"
        aria-hidden="true"
        @click="mobileNav.closeMenu()"
      ></div>
    </div>
    <template v-if="isPhone">
      <BottomBar />
      <NotificationSheet />
    </template>
  </div>
</template>

<script setup lang="ts">
import { watch, ref, computed, onMounted, onUnmounted } from "vue";
import { useRoute } from "vue-router";
import "@/assets/css/layouts/app-layout/base-side-nav.css";
import "@/assets/css/layouts/app-layout/side-nav.css";
import agenLogoUrl from "@/assets/images/logo-proenergi.png";
import TopBar from "../TopBar";
import Lucide from "@/components/Base/Lucide";
import MobileMenu, { BottomBar, NotificationSheet } from "@/components/MobileMenu";
import "@/assets/css/components/mobile-nav.css";
import { useViewport } from "@/composables/useViewport";
import { useMobileNavStore } from "@/stores/mobileNav";
import BrandMark from "@/components/Brand/BrandMark.vue";
import ImpersonationFrame from "@/components/Impersonation/ImpersonationFrame.vue";
import { useMenuStore } from "@/stores/menu";
import { useAuthStore } from "@/stores/auth";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { useIdentitySwitchStore } from "@/stores/identitySwitch";
import { useLoginTransitionStore } from "@/stores/loginTransition";
import SideNavExpanded from "./SideNavExpanded.vue";
import SideNavRail from "./SideNavRail.vue";
import { resolveActivePath, toggleKey, unionKeys } from "./side-menu";

const route = useRoute();
const menuStore = useMenuStore();
const authStore = useAuthStore();
const badgeStore = useApprovalBadgeStore();
const loginTransition = useLoginTransitionStore();
const identitySwitch = useIdentitySwitchStore();
const skipsSidebarIntro = loginTransition.isActive;
const mobileNav = useMobileNavStore();
const isShellBlocked = computed(() => mobileNav.menuOpen || mobileNav.notificationsOpen);
const { isPhone, isDesktop } = useViewport();

const userCollapsedPref = ref(localStorage.getItem("rubick-sidebar-collapsed") === "true");

const openItems = ref<Set<string>>(new Set());
const isSettled = ref(skipsSidebarIntro);
const hasRebuiltShell = ref(false);

const isSidebarCollapsed = computed(() => !isDesktop.value || userCollapsedPref.value);

const sections = computed(() => menuStore.sections);

const routeName = computed(() => String(route.name ?? ""));

const user = computed(() => authStore.user);

const showsImpersonationMode = computed(() => authStore.isImpersonating && !identitySwitch.isContentDetached);

const isAgenRole = computed(() => {
  return user.value?.brand === "proenergi";
});

const showsTdsMark = computed(() => Boolean(user.value) && !isAgenRole.value);

const appName = computed(() => {
  return isAgenRole.value ? "Agen TDS" : "Tri Daya Selaras";
});

const contentScrollRef = ref<HTMLElement | null>(null);
let scrollTimer: ReturnType<typeof setTimeout> | null = null;
let settleTimer: ReturnType<typeof setTimeout> | null = null;

const canScrollMore = ref(false);
const canScrollUp = ref(false);
const contentTopOffset = ref(0);
const isScrollActive = ref(false);
const thumb = ref({ top: 0, height: 0 });

const MIN_THUMB_PX = 32;
const TRACK_INSET_PX = 4;

const measureScroll = () => {
  const el = contentScrollRef.value;
  if (!el) return;

  const { scrollTop, scrollHeight, clientHeight, offsetTop } = el;
  const overflow = scrollHeight - clientHeight;

  canScrollMore.value = overflow > 2 && scrollTop < overflow - 2;
  canScrollUp.value = overflow > 2 && scrollTop > 2;
  contentTopOffset.value = offsetTop;

  if (overflow <= 2) {
    thumb.value = { top: 0, height: 0 };
    return;
  }

  const track = clientHeight - TRACK_INSET_PX * 2;
  const height = Math.max(MIN_THUMB_PX, (clientHeight / scrollHeight) * track);
  const top = offsetTop + TRACK_INSET_PX + (scrollTop / overflow) * (track - height);

  thumb.value = { top, height };
};

const onContentScroll = () => {
  measureScroll();
  isScrollActive.value = true;
  if (scrollTimer) clearTimeout(scrollTimer);
  scrollTimer = setTimeout(() => {
    isScrollActive.value = false;
  }, 900);
};

let resizeObserver: ResizeObserver | null = null;
let mutationObserver: MutationObserver | null = null;

const observeContent = () => {
  const el = contentScrollRef.value;
  if (!el || !resizeObserver) return;

  resizeObserver.disconnect();
  resizeObserver.observe(el);
  Array.from(el.children).forEach((child) => resizeObserver?.observe(child));
  measureScroll();
};

const toggleSidebarCollapse = () => {
  userCollapsedPref.value = !userCollapsedPref.value;
  localStorage.setItem("rubick-sidebar-collapsed", String(userCollapsedPref.value));
};

const expandActivePath = () => {
  const path = resolveActivePath(sections.value, routeName.value);

  if (!path) return;

  openItems.value = unionKeys(openItems.value, [path.itemKey]);
};

const onToggleItem = (itemKey: string) => {
  openItems.value = toggleKey(openItems.value, itemKey);
};

const onPageBeforeEnter = () => {
  if (contentScrollRef.value) {
    contentScrollRef.value.scrollTop = 0;
  }
  measureScroll();
};

watch([routeName, sections], expandActivePath, { immediate: true });

watch([isSidebarCollapsed, () => route.fullPath], () => {
  isSettled.value = true;
});

watch(isPhone, (phone) => {
  if (!phone) {
    mobileNav.closeMenu();
    mobileNav.closeNotifications();
  }
});

watch(
  () => identitySwitch.isSwitching,
  (isSwitching) => {
    if (isSwitching) isSettled.value = true;
  },
);

watch(
  () => identitySwitch.sessionVersion,
  () => {
    hasRebuiltShell.value = true;
    openItems.value = new Set();
    expandActivePath();
    if (contentScrollRef.value) contentScrollRef.value.scrollTop = 0;
  },
);

onMounted(() => {
  badgeStore.fetch();
  badgeStore.startPolling();

  if (!isSettled.value) {
    settleTimer = setTimeout(() => {
      isSettled.value = true;
    }, 1800);
  }

  contentScrollRef.value?.addEventListener("scroll", onContentScroll, { passive: true });

  if (contentScrollRef.value) {
    resizeObserver = new ResizeObserver(measureScroll);
    mutationObserver = new MutationObserver(observeContent);
    mutationObserver.observe(contentScrollRef.value, { childList: true });
    observeContent();
  }
});

onUnmounted(() => {
  badgeStore.stopPolling();
  contentScrollRef.value?.removeEventListener("scroll", onContentScroll);
  resizeObserver?.disconnect();
  mutationObserver?.disconnect();
  if (scrollTimer) clearTimeout(scrollTimer);
  if (settleTimer) clearTimeout(settleTimer);
});
</script>
