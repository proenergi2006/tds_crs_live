<template>
  <div
    ref="menuRef"
    class="mobile-menu mobile-shell__menu fixed inset-0 z-0 flex flex-col md:hidden"
    role="dialog"
    aria-label="Menu utama"
    :aria-hidden="!nav.menuOpen"
    tabindex="-1"
    :inert="!nav.menuOpen"
  >
    <div class="flex w-[calc(100vw-113px)] min-h-0 flex-1 flex-col pt-[env(safe-area-inset-top)]">
      <div class="shrink-0 px-6 pb-3 pt-6">
        <div class="flex items-center gap-3 min-w-0">
          <div
            :class="[
              'flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-xl',
              showsTdsMark ? 'bg-surface' : 'bg-ink-on-solid/10 shadow-[inset_0_0_0_1px_rgba(255,255,255,0.18)]',
            ]"
          >
            <img v-if="isAgenRole" alt="Application Logo" class="w-8 h-8 object-contain" :src="agenLogoUrl" />
            <BrandMark v-else-if="showsTdsMark" class="w-8 h-8" />
          </div>
          <div class="flex min-w-0 flex-col leading-tight">
            <span
              class="font-semibold truncate"
              :class="
                isAgenRole
                  ? 'bg-gradient-to-r from-yellow-300 via-orange-400 to-red-500 bg-clip-text text-transparent'
                  : 'text-ink-on-solid'
              "
            >
              {{ appName }}
            </span>
            <span class="mt-0.5 truncate text-overline font-medium tracking-[0.14em] text-ink-on-solid/50">
              Crushed Stone
            </span>
          </div>
        </div>
      </div>
      <div
        class="flex-1 min-h-0 overflow-y-auto overscroll-contain [scrollbar-color:rgb(var(--c-ink-on-solid)/0.25)_transparent] [scrollbar-width:thin]"
      >
        <ul class="py-2">
          <template v-for="(menu, index) in formattedMenu">
            <li v-if="menu == 'divider'" class="my-6 menu__divider"></li>
            <li v-else class="mobile-shell__menu-item" :style="{ '--stagger': Math.min(index, 10) }">
              <a
                :href="
                  menu.subMenu
                    ? '#'
                    : ((pageName: string | undefined) => {
                        try {
                          return router.resolve({ name: pageName }).fullPath;
                        } catch (err) {
                          return '';
                        }
                      })(menu.pageName)
                "
                @click="
                  (event) => {
                    event.preventDefault();
                    linkTo(menu, router, closeMenu);
                    setFormattedMenu([...formattedMenu]);
                  }
                "
                :class="[menu.active ? 'menu menu--active' : 'menu']"
              >
                <div class="menu__icon">
                  <Lucide :icon="menu.icon" />
                </div>
                <div class="menu__title">
                  {{ menu.title }}
                  <div v-if="menu.subMenu" :class="['menu__sub-icon', menu.activeDropdown && 'transform rotate-180']">
                    <Lucide icon="ChevronDown" />
                  </div>
                </div>
              </a>
              <Transition @enter="enter" @leave="leave">
                <ul v-if="menu.subMenu && menu.activeDropdown" :class="{ 'menu__sub-open': menu.activeDropdown }">
                  <li v-for="(subMenu, subMenuKey) in menu.subMenu" :key="subMenuKey">
                    <a
                      :href="
                        subMenu.subMenu
                          ? '#'
                          : ((pageName: string | undefined) => {
                              try {
                                return router.resolve({ name: pageName }).fullPath;
                              } catch (err) {
                                return '';
                              }
                            })(subMenu.pageName)
                      "
                      @click="
                        (event) => {
                          event.preventDefault();
                          linkTo(subMenu, router, closeMenu);
                          setFormattedMenu([...formattedMenu]);
                        }
                      "
                      :class="[subMenu.active ? 'menu menu--active' : 'menu']"
                    >
                      <div class="menu__icon">
                        <Lucide :icon="subMenu.icon" />
                      </div>
                      <div class="menu__title">
                        {{ subMenu.title }}
                        <div
                          v-if="subMenu.subMenu"
                          :class="['menu__sub-icon', subMenu.activeDropdown && 'transform rotate-180']"
                        >
                          <Lucide icon="ChevronDown" />
                        </div>
                      </div>
                    </a>
                    <Transition @enter="enter" @leave="leave">
                      <ul
                        v-if="subMenu.subMenu && subMenu.activeDropdown"
                        :class="{ 'menu__sub-open': subMenu.activeDropdown }"
                      >
                        <li v-for="(lastSubMenu, lastSubMenuKey) in subMenu.subMenu" :key="lastSubMenuKey">
                          <a
                            :href="
                              lastSubMenu.subMenu
                                ? '#'
                                : ((pageName: string | undefined) => {
                                    try {
                                      return router.resolve({ name: pageName }).fullPath;
                                    } catch (err) {
                                      return '';
                                    }
                                  })(lastSubMenu.pageName)
                            "
                            @click="
                              (event) => {
                                event.preventDefault();
                                linkTo(lastSubMenu, router, closeMenu);
                                setFormattedMenu([...formattedMenu]);
                              }
                            "
                            :class="[lastSubMenu.active ? 'menu menu--active' : 'menu']"
                          >
                            <div class="menu__icon">
                              <Lucide :icon="lastSubMenu.icon" />
                            </div>
                            <div class="menu__title">{{ lastSubMenu.title }}</div>
                          </a>
                        </li>
                      </ul>
                    </Transition>
                  </li>
                </ul>
              </Transition>
            </li>
          </template>
        </ul>
      </div>
      <div class="shrink-0 border-t border-ink-on-solid/[0.08] px-6 pt-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
        <div class="flex items-center gap-3">
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-ink-on-solid/15 text-sm font-semibold text-ink-on-solid"
            aria-hidden="true"
          >
            {{ initials }}
          </div>
          <div class="min-w-0 flex-1">
            <div class="text-sm font-medium text-ink-on-solid leading-tight truncate">{{ userName }}</div>
            <div class="text-xs text-ink-on-solid/70 leading-tight mt-0.5 truncate">{{ userEmail }}</div>
          </div>
          <button
            type="button"
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink-on-solid/10 text-ink-on-solid transition hover:bg-ink-on-solid/20"
            :aria-label="darkModeStore.darkModeValue ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
            @click="themeTransition.toggle($event.currentTarget as HTMLElement)"
          >
            <Lucide :icon="darkModeStore.darkModeValue ? 'Sun' : 'Moon'" class="h-5 w-5" />
          </button>
        </div>
        <div v-if="isImpersonating" class="mt-3 rounded-md bg-amber-400/20 px-3 py-2 text-amber-100">
          <div class="flex items-start gap-2 text-xs">
            <Lucide icon="UserCog" class="mt-0.5 h-4 w-4 shrink-0" />
            <span
              >Impersonate oleh <strong class="text-ink-on-solid">{{ adminName }}</strong></span
            >
          </div>
          <div class="mt-1 text-xs text-amber-200/80">Berakhir dalam {{ remainingLabel }}</div>
          <button
            type="button"
            :disabled="leaveLoading"
            @click="leaveImpersonation"
            class="mt-2 flex w-full items-center justify-center rounded-md bg-amber-500 px-4 py-2 text-sm font-medium text-ink-on-solid transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-60"
          >
            <Lucide icon="Undo2" class="w-4 h-4 mr-2" />
            Kembali ke Admin
          </button>
        </div>
        <div class="mt-3 flex gap-2">
          <button
            type="button"
            @click="openSettings"
            class="flex flex-1 items-center justify-center rounded-md bg-ink-on-solid/10 px-4 py-2 text-sm font-medium text-ink-on-solid transition hover:bg-ink-on-solid/20"
          >
            <Lucide icon="Settings" class="w-4 h-4 mr-2" />
            Settings
          </button>
          <button
            type="button"
            @click="onLogout"
            class="flex flex-1 items-center justify-center rounded-md bg-ink-on-solid/10 px-4 py-2 text-sm font-medium text-ink-on-solid transition hover:bg-ink-on-solid/20"
          >
            <Lucide icon="LogOut" class="w-4 h-4 mr-2" />
            Logout
          </button>
        </div>
      </div>
    </div>
  </div>

  <AccountSettingsModal :open="showSettingsModal" @close="showSettingsModal = false" />
</template>

<script setup lang="ts">
import { watch, reactive, computed, onMounted, onBeforeUnmount, ref, nextTick } from "vue";
import { useRoute, useRouter } from "vue-router";
import Lucide from "@/components/Base/Lucide";
import BrandMark from "@/components/Brand/BrandMark.vue";
import AccountSettingsModal from "@/components/SystemDesign/Dialog/AccountSettingsModal.vue";
import { useAccount } from "@/composables/useAccount";
import { useImpersonation } from "@/composables/useImpersonation";
import { useThemeTransition } from "@/composables/useThemeTransition";
import { useMenuStore } from "@/stores/menu";
import { useAuthStore } from "@/stores/auth";
import { useDarkModeStore } from "@/stores/dark-mode";
import { useMobileNavStore } from "@/stores/mobileNav";
import "@/assets/css/components/mobile-menu.css";
import agenLogoUrl from "@/assets/images/logo-proenergi.png";
import { type FormattedMenu, nestedMenu, linkTo, enter, leave } from "./mobile-menu";

const route = useRoute();
const router = useRouter();
let formattedMenu = reactive<Array<FormattedMenu | "divider">>([]);
const setFormattedMenu = (computedFormattedMenu: Array<FormattedMenu | "divider">) => {
  Object.assign(formattedMenu, computedFormattedMenu);
};
const menuStore = useMenuStore();
const authStore = useAuthStore();
const darkModeStore = useDarkModeStore();
const nav = useMobileNavStore();
const themeTransition = useThemeTransition();
const menu = computed(() => nestedMenu(menuStore.menu, route));

const { userName, userEmail, onLogout } = useAccount();
const { isImpersonating, adminName, remainingLabel, leaveLoading, leaveImpersonation } = useImpersonation();

const isAgenRole = computed(() => authStore.user?.brand === "proenergi");
const showsTdsMark = computed(() => Boolean(authStore.user) && !isAgenRole.value);
const appName = computed(() => (isAgenRole.value ? "Agen TDS" : "Tri Daya Selaras"));
const initials = computed(() =>
  String(userName.value ?? "")
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join(""),
);

const menuRef = ref<HTMLElement | null>(null);
const closeMenu = () => nav.closeMenu();

const showSettingsModal = ref(false);
const openSettings = () => {
  closeMenu();
  showSettingsModal.value = true;
};

const onKeydown = (event: KeyboardEvent) => {
  if (event.key === "Escape") closeMenu();
};

watch(
  () => nav.menuOpen,
  async (open) => {
    if (open) {
      window.addEventListener("keydown", onKeydown);
      await nextTick();
      menuRef.value?.focus({ preventScroll: true });
    } else {
      window.removeEventListener("keydown", onKeydown);
      document.querySelector<HTMLElement>("[data-mobile-menu-button]")?.focus({ preventScroll: true });
    }
  },
);

watch(() => route.fullPath, closeMenu);

watch(menu, () => {
  setFormattedMenu(menu.value);
});

onMounted(() => {
  setFormattedMenu(menu.value);
});

onBeforeUnmount(() => window.removeEventListener("keydown", onKeydown));
</script>
