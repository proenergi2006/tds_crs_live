<template>
  <div v-if="isPhone" data-phone-topbar
    class="relative z-[51] flex h-14 items-center gap-1 border-b border-slate-200/70 bg-transparent px-3 dark:bg-darkmode-700 md:hidden">
    <button v-if="showBack" type="button"
      class="-ml-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-ink-secondary hover:bg-muted"
      aria-label="Kembali" @click="goBack">
      <Lucide icon="ChevronLeft" class="h-5 w-5" />
    </button>
    <nav aria-label="Breadcrumb" class="min-w-0 flex-1">
      <ol class="flex items-center gap-1 text-sm text-ink-tertiary">
        <li v-if="phoneCrumbsTrimmed" class="shrink-0" aria-hidden="true">…<span class="mx-1">/</span></li>
        <li v-for="(item, index) in phoneCrumbs" :key="`${item.title}-${index}`" class="flex min-w-0 items-center"
          :class="item.active ? 'text-ink-secondary' : 'shrink-0'">
          <span v-if="index > 0" class="mx-1 shrink-0" aria-hidden="true">/</span>
          <span class="truncate" :aria-current="item.active ? 'page' : undefined">{{ item.title }}</span>
        </li>
      </ol>
    </nav>

    <div class="ml-auto flex shrink-0 items-center gap-1">
      <NotificationBell />

      <button type="button"
        class="flex h-9 w-9 items-center justify-center rounded-full text-ink-secondary transition hover:bg-muted hover:text-ink"
        :aria-label="darkModeStore.darkModeValue ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
        @click="toggleDarkMode($event.currentTarget as HTMLElement)">
        <Lucide :icon="darkModeStore.darkModeValue ? 'Sun' : 'Moon'" class="h-5 w-5" />
      </button>

      <AccountMenu :show-user-info="false" />
    </div>
  </div>

  <div v-else
    class="relative z-[51] hidden md:flex h-[73px] items-center border-b border-slate-200/70 bg-transparent dark:bg-darkmode-700 md:px-6">
    <button type="button"
      class="mr-3 hidden h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-700 xl:flex"
      :aria-label="isSidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'" @click="emit('toggle-sidebar-collapse')">
      <Lucide :icon="isSidebarCollapsed ? 'PanelRightOpen' : 'PanelLeftClose'" class="h-5 w-5" />
    </button>

    <Breadcrumb class="hidden mr-auto -intro-x sm:flex">
      <Breadcrumb.Link v-for="(item, index) in breadcrumbs" :key="`${item.title}-${index}`" :to="item.to"
        :active="item.active" :disabled="item.disabled">
        {{ item.title }}
      </Breadcrumb.Link>
    </Breadcrumb>

    <div class="ml-auto flex items-center gap-3">
      <NotificationBell />

      <button type="button"
        class="flex h-9 w-9 items-center justify-center rounded-full text-ink-secondary transition hover:bg-muted hover:text-ink"
        :aria-label="darkModeStore.darkModeValue ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
        :title="darkModeStore.darkModeValue ? 'Mode terang' : 'Mode gelap'" @click="toggleDarkMode($event.currentTarget as HTMLElement)">
        <Lucide :icon="darkModeStore.darkModeValue ? 'Sun' : 'Moon'" class="h-5 w-5" />
      </button>

      <!-- Divider Vertikal -->
      <div class="hidden h-8 w-px bg-slate-200 dark:bg-darkmode-400 sm:block" />

      <AccountMenu />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import Lucide from "@/components/Base/Lucide";
import Breadcrumb from "@/components/Base/Breadcrumb";
import AccountMenu from "@/components/SystemDesign/AccountMenu.vue";
import NotificationBell from "@/components/SystemDesign/NotificationBell.vue";
import { type Menu as MenuItem } from "@/stores/menu";
import { useAuthStore } from '@/stores/auth'
import { useDarkModeStore } from '@/stores/dark-mode'
import { useThemeTransition } from '@/composables/useThemeTransition'
import { useRoute, useRouter } from 'vue-router'
import { useViewport } from '@/composables/useViewport'
import { useMenuStore } from '@/stores/menu'

withDefaults(defineProps<{
  isSidebarCollapsed?: boolean
}>(), {
  isSidebarCollapsed: false,
})

const emit = defineEmits<{
  (event: 'toggle-sidebar-collapse'): void
}>()

const searchDropdown = ref(false);
const showSearchDropdown = () => {
  searchDropdown.value = true;
};
const hideSearchDropdown = () => {
  searchDropdown.value = false;
};

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const menuStore = useMenuStore()
const darkModeStore = useDarkModeStore()

const themeTransition = useThemeTransition()
const { isPhone } = useViewport()

function toggleDarkMode(origin: HTMLElement) {
  themeTransition.toggle(origin)
}

// brand proenergi dari backend (UserAuthResource.brand), bukan replikasi bucket role manual
const isAgenRole = computed(() => {
  return auth.user?.brand === 'proenergi'
})

const brandName = computed(() => {
  return isAgenRole.value ? 'Agen Tri Daya Selaras' : 'Tri Daya Selaras'
})

type BreadcrumbItem = {
  title: string;
  to: string | { name: string };
  active?: boolean;
  disabled?: boolean;
}

function isMenuActiveForRoute(item: MenuItem, routeName: string) {
  return item.pageName === routeName || !!item.activePageNames?.includes(routeName)
}

function findMenuChain(menu: Array<MenuItem | 'divider'>, routeName: string): MenuItem[] {
  for (const item of menu) {
    if (item === 'divider') continue

    if (isMenuActiveForRoute(item, routeName)) {
      return [item]
    }

    if (item.subMenu) {
      const childChain = findMenuChain(item.subMenu, routeName)

      if (childChain.length > 0) {
        return [item, ...childChain]
      }
    }
  }

  return []
}

function resolveMenuTo(item: MenuItem) {
  if (item.pageName && router.hasRoute(item.pageName)) {
    return { name: item.pageName }
  }

  return route.fullPath
}

function getInternalRouteTitle() {
  if (typeof route.meta.breadcrumbTitle === 'string') {
    return route.meta.breadcrumbTitle
  }

  const segments = route.path.replace(/\/+$/, '').split('/').filter(Boolean)
  const lastSegment = segments[segments.length - 1]

  if (lastSegment === 'create') return 'Tambah'
  if (lastSegment === 'edit') return 'Edit'
  if (route.params.id !== undefined) return 'Detail'

  if (typeof route.meta.title === 'string') {
    return route.meta.title
  }

  return ''
}

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
  const routeName = String(route.name || '')
  const chain = findMenuChain(menuStore.menu, routeName)
  const destination = chain[chain.length - 1]
  const items: BreadcrumbItem[] = []

  if (destination) {
    items.push({
      title: destination.title,
      to: resolveMenuTo(destination),
    })
  }

  const routeMatchesMenu = destination?.pageName === routeName
  const internalRouteTitle = getInternalRouteTitle()

  if (!routeMatchesMenu && internalRouteTitle) {
    items.push({
      title: internalRouteTitle,
      to: route.fullPath,
    })
  }

  if (items.length === 0) {
    items.push({
      title: brandName.value,
      to: route.fullPath,
    })
  }

  return items.map((item, index) => ({
    ...item,
    active: index === items.length - 1,
  }))
})

const phoneCrumbs = computed(() => breadcrumbs.value.slice(-2))
const phoneCrumbsTrimmed = computed(() => breadcrumbs.value.length > 2)
const showBack = computed(() => breadcrumbs.value.length > 1)

// Kembali ke halaman sebelumnya di dalam aplikasi; tanpa riwayat, naik ke induk dari rantai breadcrumb.
function goBack() {
  const hasHistory = typeof router.options.history.state.back === 'string'

  if (hasHistory) {
    router.back()
    return
  }

  const parent = breadcrumbs.value[breadcrumbs.value.length - 2]
  router.push(parent ? parent.to : { name: 'dashboard-overview-1' })
}
</script>
