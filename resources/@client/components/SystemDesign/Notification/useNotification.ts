import { pushNotification, type NotificationType, type NotificationVariant } from "./notificationStore";

export type NotificationOptions = {
  action?: { label: string; variant?: "primary" | "secondary"; onClick: () => void };
  items?: string[];
  sticky?: boolean;
  variant?: NotificationVariant;
};

export function useNotification() {
  function show(type: NotificationType, title: string, message?: string, options: NotificationOptions = {}) {
    pushNotification({
      type,
      variant: options.variant ?? "elevated",
      title,
      message: message ?? "",
      action: options.action
        ? {
            label: options.action.label,
            variant: options.action.variant ?? "secondary",
            onClick: options.action.onClick,
          }
        : null,
      items: options.items ?? [],
      sticky: options.sticky ?? false,
    });
  }

  return {
    success(title: string, message?: string, options?: NotificationOptions) {
      show("success", title, message, options);
    },

    error(title: string, message?: string, options?: NotificationOptions) {
      show("error", title, message, options);
    },

    warning(title: string, message?: string, options?: NotificationOptions) {
      show("warning", title, message, options);
    },

    info(title: string, message?: string, options?: NotificationOptions) {
      show("info", title, message, options);
    },
  };
}
