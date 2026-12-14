import { ref } from "vue";

export type NotificationAction = {
  id: string;
  label: string;
  variant?: "primary" | "secondary";
};

export const notificationRef = ref<{ showToast: () => void } | null>(null);

export const notificationPayload = ref({
  type: "success",
  title: "",
  message: "",
  action: null as NotificationAction | null,
  items: [] as string[],
  sticky: false,
});
