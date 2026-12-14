import { defineStore } from "pinia";

export type SystemNotificationTone = "info" | "success" | "warning" | "danger";

export interface SystemNotificationItem {
  id: string;
  title: string;
  message?: string;
  tone: SystemNotificationTone;
  createdAt: string;
  read: boolean;
}

export const useSystemNotificationStore = defineStore("systemNotification", {
  state: () => ({ items: [] as SystemNotificationItem[] }),

  getters: {
    unreadCount: (state): number => state.items.filter((item) => !item.read).length,
  },

  actions: {
    push(item: Omit<SystemNotificationItem, "read" | "createdAt"> & { createdAt?: string }) {
      this.items.unshift({ ...item, createdAt: item.createdAt ?? new Date().toISOString(), read: false });
    },

    markRead(id: string) {
      const item = this.items.find((entry) => entry.id === id);
      if (item) item.read = true;
    },

    markAllRead() {
      this.items.forEach((item) => (item.read = true));
    },

    clear() {
      this.items = [];
    },
  },
});
