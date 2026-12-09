<template>
  <div
    :class="[
      'mobile-menu group top-0 inset-x-0 fixed bg-theme-1/90 z-[60] border-b border-white/[0.08] dark:bg-darkmode-800/90 md:hidden',
      'before:content-[\'\'] before:w-full before:h-screen before:z-10 before:fixed before:inset-x-0 before:bg-black/90 before:transition-opacity before:duration-200 before:ease-in-out',
      'before:invisible before:opacity-0',
      '[&.mobile-menu--active]:before:visible [&.mobile-menu--active]:before:opacity-100',
      activeMobileMenu && 'mobile-menu--active',
    ]"
  >
    <div data-login-panel="topbar" class="h-[70px] px-3 sm:px-8 flex items-center">
      <a href="" class="flex items-center gap-3 mr-auto min-w-0">
        <div
          :class="[
            'flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-[13px]',
            showsTdsMark ? 'bg-white' : 'bg-white/10 shadow-[inset_0_0_0_1px_rgba(255,255,255,0.18)]',
          ]"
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
        <div data-login-brand-text class="flex min-w-0 flex-col leading-tight">
          <span
            class="font-semibold truncate"
            :class="isAgenRole
              ? 'bg-gradient-to-r from-yellow-300 via-orange-400 to-red-500 bg-clip-text text-transparent'
              : 'text-white'"
          >
            {{ appName }}
          </span>
          <span class="mt-0.5 truncate text-[10px] font-medium uppercase tracking-[0.14em] text-white/50">
            Crushed Stone
          </span>
        </div>
      </a>
      <a href="#" @click="(e) => e.preventDefault()">
        <Lucide
          icon="BarChart2"
          class="w-8 h-8 text-white transform -rotate-90"
          @click="
            () => {
              setActiveMobileMenu(!activeMobileMenu);
            }
          "
        />
      </a>
    </div>
    <div
      class="fixed z-20 h-screen h-[100dvh] top-0 left-0 w-[270px] -ml-[100%] bg-primary transition-all duration-300 ease-in-out dark:bg-darkmode-800 flex flex-col group-[.mobile-menu--active]:ml-0"
    >
      <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain [scrollbar-color:rgb(255_255_255/0.25)_transparent] [scrollbar-width:thin]">
      <a
        href="#"
        @click="(e) => e.preventDefault()"
        :class="[
          'fixed top-0 right-0 mt-4 mr-4 transition-opacity duration-200 ease-in-out',
          'invisible opacity-0',
          'group-[.mobile-menu--active]:visible group-[.mobile-menu--active]:opacity-100',
        ]"
      >
        <Lucide
          icon="XCircle"
          class="w-8 h-8 text-white transform -rotate-90"
          @click="
            () => {
              setActiveMobileMenu(!activeMobileMenu);
            }
          "
        />
      </a>
      <ul class="py-2">
        <template v-for="menu in formattedMenu">
          <li v-if="menu == 'divider'" class="my-6 menu__divider"></li>
          <li v-else>
            <a
              :href="
                menu.subMenu 
                  ? '#' 
                  : ((pageName: string | undefined) => {
                      try {
                        return router.resolve({
                          name: pageName,
                        }).fullPath;
                      } catch (err) {
                        return '';
                      }
                    })(menu.pageName)
              "
              @click="
                (event) => {
                  event.preventDefault();
                  linkTo(menu, router, setActiveMobileMenu);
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
                <div
                  v-if="menu.subMenu"
                  :class="[
                    'menu__sub-icon',
                    menu.activeDropdown && 'transform rotate-180',
                  ]"
                >
                  <Lucide icon="ChevronDown" />
                </div>
              </div>
            </a>
            <Transition @enter="enter" @leave="leave">
              <ul
                v-if="menu.subMenu && menu.activeDropdown"
                :class="{ 'menu__sub-open': menu.activeDropdown }"
              >
                <li
                  v-for="(subMenu, subMenuKey) in menu.subMenu"
                  :key="subMenuKey"
                >
                  <a
                    :href="
                      subMenu.subMenu 
                        ? '#' 
                        : ((pageName: string | undefined) => {
                            try {
                              return router.resolve({
                                name: pageName,
                              }).fullPath;
                            } catch (err) {
                              return '';
                            }
                          })(subMenu.pageName)
                    "
                    @click="
                      (event) => {
                        event.preventDefault();
                        linkTo(subMenu, router, setActiveMobileMenu);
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
                        :class="[
                          'menu__sub-icon',
                          subMenu.activeDropdown && 'transform rotate-180',
                        ]"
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
                      <li
                        v-for="(lastSubMenu, lastSubMenuKey) in subMenu.subMenu"
                        :key="lastSubMenuKey"
                      >
                        <a
                          :href="
                            lastSubMenu.subMenu 
                              ? '#' 
                              : ((pageName: string | undefined) => {
                                  try {
                                    return router.resolve({
                                      name: pageName,
                                    }).fullPath;
                                  } catch (err) {
                                    return '';
                                  }
                                })(lastSubMenu.pageName)
                          "
                          @click="
                            (event) => {
                              event.preventDefault();
                              linkTo(lastSubMenu, router, setActiveMobileMenu);
                              setFormattedMenu([...formattedMenu]);
                            }
                          "
                          :class="[
                            lastSubMenu.active ? 'menu menu--active' : 'menu',
                          ]"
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
      <div class="shrink-0 border-t border-white/[0.08] px-6 py-4">
        <div class="min-w-0">
          <div class="text-sm font-medium text-white leading-tight truncate">
            {{ userName }}
          </div>
          <div class="text-xs text-white/70 leading-tight mt-0.5 truncate">
            {{ userEmail }}
          </div>
        </div>
        <div
          v-if="isImpersonating"
          class="mt-3 rounded-md bg-amber-400/20 px-3 py-2 text-amber-100"
        >
          <div class="flex items-start gap-2 text-xs">
            <Lucide icon="UserCog" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>Impersonate oleh <strong class="text-white">{{ adminName }}</strong></span>
          </div>
          <div class="mt-1 text-xs text-amber-200/80">
            Berakhir dalam {{ remainingLabel }}
          </div>
          <button
            type="button"
            :disabled="leaveLoading"
            @click="leaveImpersonation"
            class="mt-2 flex w-full items-center justify-center rounded-md bg-amber-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-60"
          >
            <Lucide icon="Undo2" class="w-4 h-4 mr-2" />
            Kembali ke Admin
          </button>
        </div>
        <button
          type="button"
          @click="openSettings"
          class="mt-3 flex w-full items-center justify-center rounded-md bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20"
        >
          <Lucide icon="Settings" class="w-4 h-4 mr-2" />
          Settings
        </button>
        <button
          type="button"
          @click="onLogout"
          class="mt-2 flex w-full items-center justify-center rounded-md bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20"
        >
          <Lucide icon="ToggleRight" class="w-4 h-4 mr-2" />
          Logout
        </button>
      </div>
    </div>
  </div>

  <AccountSettingsModal :open="showSettingsModal" @close="showSettingsModal = false" />
</template>

<script setup lang="ts">
import { watch, reactive, computed, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Lucide from "@/components/Base/Lucide";
import BrandMark from "@/components/Brand/BrandMark.vue";
import AccountSettingsModal from "@/components/SystemDesign/Dialog/AccountSettingsModal.vue";
import { useAccount } from "@/composables/useAccount";
import { useImpersonation } from "@/composables/useImpersonation";
import { useMenuStore } from "@/stores/menu";
import { useThemeStore } from "@/stores/theme";
import { useAuthStore } from "@/stores/auth";
import "@/assets/css/components/mobile-menu.css";
import agenLogoUrl from "@/assets/images/logo-proenergi.png";
import {
  type FormattedMenu,
  nestedMenu,
  linkTo,
  enter,
  leave,
} from "./mobile-menu";

const route = useRoute();
const router = useRouter();
let formattedMenu = reactive<Array<FormattedMenu | "divider">>([]);
const setFormattedMenu = (
  computedFormattedMenu: Array<FormattedMenu | "divider">
) => {
  Object.assign(formattedMenu, computedFormattedMenu);
};
const themeStore = useThemeStore();
const menuStore = useMenuStore();
const authStore = useAuthStore();
const menu = computed(() =>
  nestedMenu(menuStore.menu(themeStore.theme.layout), route)
);

const { userName, userEmail, onLogout } = useAccount();
const { isImpersonating, adminName, remainingLabel, leaveLoading, leaveImpersonation } = useImpersonation();

const isAgenRole = computed(() =>
  authStore.user?.brand === 'proenergi'
);
const showsTdsMark = computed(() => Boolean(authStore.user) && !isAgenRole.value);
const appName = computed(() =>
  isAgenRole.value ? "Agen TDS" : "Tri Daya Selaras"
);

const activeMobileMenu = ref(false);
const setActiveMobileMenu = (active: boolean) => {
  activeMobileMenu.value = active;
};

const showSettingsModal = ref(false);
const openSettings = () => {
  setActiveMobileMenu(false);
  showSettingsModal.value = true;
};

watch(menu, () => {
  setFormattedMenu(menu.value);
});

onMounted(() => {
  setFormattedMenu(menu.value);
});
</script>
