import { defineStore } from "pinia";
import { onBeforeUnmount, onMounted } from "vue";

export const useMobileNavStore = defineStore("mobileNav", {
  state: () => ({
    menuOpen: false,
    notificationsOpen: false,
    barHiders: 0,
  }),

  getters: {
    barVisible: (state): boolean => state.barHiders === 0,
  },

  actions: {
    openMenu() {
      this.notificationsOpen = false;
      this.menuOpen = true;
    },

    closeMenu() {
      this.menuOpen = false;
    },

    toggleMenu() {
      if (this.menuOpen) this.closeMenu();
      else this.openMenu();
    },

    toggleNotifications() {
      this.menuOpen = false;
      this.notificationsOpen = !this.notificationsOpen;
    },

    closeNotifications() {
      this.notificationsOpen = false;
    },
  },
});

// Halaman penuh layar (FormPage) menyembunyikan bottom bar selama terpasang.
export const useHideBottomBar = () => {
  const store = useMobileNavStore();

  onMounted(() => {
    store.barHiders += 1;
  });

  onBeforeUnmount(() => {
    store.barHiders -= 1;
  });
};
