<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import { twMerge } from "@/utils/tw-merge";

import {
  dismissNotification,
  notifications,
  pauseNotification,
  resumeNotification,
  type NotificationItem,
  type NotificationType,
} from "./notificationStore";

const ICON_BY_TYPE: Record<NotificationType, Icon> = {
  success: "CheckCircle",
  error: "XCircle",
  warning: "AlertTriangle",
  info: "Info",
};

const ELEVATED_ICON_BADGE: Record<NotificationType, string> = {
  success: "bg-success-subtle text-success-text ring-1 ring-success-border/70",
  error: "bg-danger-subtle text-danger-text ring-1 ring-danger-border/70",
  warning: "bg-warning-subtle text-warning-text ring-1 ring-warning-border/70",
  info: "bg-primary-subtle text-primary-text ring-1 ring-primary-border/70",
};

const TINTED_ICON_BADGE: Record<NotificationType, string> = {
  success: "bg-surface/85 text-success-text ring-1 ring-success-border/70",
  error: "bg-surface/85 text-danger-text ring-1 ring-danger-border/70",
  warning: "bg-surface/85 text-warning-text ring-1 ring-warning-border/70",
  info: "bg-surface/85 text-primary-text ring-1 ring-primary-border/70",
};

const ACCENT_BORDER: Record<NotificationType, string> = {
  success: "border-l-4 border-l-success",
  error: "border-l-4 border-l-danger",
  warning: "border-l-4 border-l-warning",
  info: "border-l-4 border-l-primary",
};

const TINTED_CONTAINER: Record<NotificationType, string> = {
  success: "bg-success-subtle border-success-border text-ink shadow-md",
  error: "bg-danger-subtle border-danger-border text-ink shadow-md",
  warning: "bg-warning-subtle border-warning-border text-ink shadow-md",
  info: "bg-primary-subtle border-primary-border text-ink shadow-md",
};

const SOLID_CONTAINER: Record<NotificationType, string> = {
  success: "bg-success border-success text-ink-on-solid shadow-lg",
  error: "bg-danger border-danger text-ink-on-solid shadow-lg",
  warning: "bg-warning border-warning text-ink-on-warning shadow-lg",
  info: "bg-primary border-primary text-ink-on-solid shadow-lg",
};

const PROGRESS_COLOR: Record<NotificationType, string> = {
  success: "bg-success",
  error: "bg-danger",
  warning: "bg-warning",
  info: "bg-primary",
};

function isSolidWarning(toast: NotificationItem): boolean {
  return toast.variant === "solid" && toast.type === "warning";
}

function containerClass(toast: NotificationItem): string {
  return twMerge(
    "pointer-events-auto relative overflow-hidden flex items-start gap-3.5 w-full sm:w-auto sm:min-w-[340px] max-w-[420px] px-4 py-3.5 rounded-xl border",
    toast.variant === "elevated" && "bg-raised text-ink border-line-strong/80 shadow-lg",
    toast.variant === "accent" && ["bg-raised text-ink border-line shadow-lg", ACCENT_BORDER[toast.type]],
    toast.variant === "tinted" && TINTED_CONTAINER[toast.type],
    toast.variant === "solid" && SOLID_CONTAINER[toast.type],
  );
}

function iconBadgeClass(toast: NotificationItem): string {
  if (isSolidWarning(toast)) return "bg-ink-on-warning/15 text-ink-on-warning";
  if (toast.variant === "solid") return "bg-ink-on-solid/15 text-ink-on-solid";
  if (toast.variant === "tinted") return TINTED_ICON_BADGE[toast.type];

  return ELEVATED_ICON_BADGE[toast.type];
}

function titleClass(toast: NotificationItem): string {
  return twMerge(
    "text-body-strong",
    isSolidWarning(toast) && "!text-ink-on-warning",
    toast.variant === "solid" && !isSolidWarning(toast) && "!text-ink-on-solid",
  );
}

function messageClass(toast: NotificationItem): string {
  return twMerge(
    "text-body mt-0.5 whitespace-pre-line break-words",
    isSolidWarning(toast)
      ? "!text-ink-on-warning/85"
      : toast.variant === "solid"
        ? "!text-ink-on-solid/85"
        : "!text-ink-secondary",
  );
}

function closeButtonClass(toast: NotificationItem): string {
  return twMerge(
    "inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-colors duration-motion-fast ease-motion-out motion-reduce:transition-none",
    isSolidWarning(toast)
      ? "text-ink-on-warning/75 hover:bg-ink-on-warning/15 hover:text-ink-on-warning"
      : toast.variant === "solid"
        ? "text-ink-on-solid/75 hover:bg-ink-on-solid/15 hover:text-ink-on-solid"
        : "text-ink-tertiary hover:bg-muted hover:text-ink",
  );
}

function actionClass(toast: NotificationItem): string {
  if (isSolidWarning(toast)) return "text-body-strong underline underline-offset-2 !text-ink-on-warning";
  if (toast.variant === "solid") return "text-body-strong underline underline-offset-2 !text-ink-on-solid";

  return toast.action?.variant === "secondary"
    ? "text-body-strong !text-ink-tertiary hover:!text-ink"
    : "text-body-strong !text-primary-text hover:underline underline-offset-2";
}

function progressBarClass(toast: NotificationItem): string {
  if (isSolidWarning(toast)) return "bg-ink-on-warning/35";
  if (toast.variant === "solid") return "bg-ink-on-solid/40";

  return PROGRESS_COLOR[toast.type];
}

function handleAction(toast: NotificationItem) {
  toast.action?.onClick();
  dismissNotification(toast.id);
}

function onBeforeLeave(el: Element) {
  const htmlEl = el as HTMLElement;
  htmlEl.style.top = `${htmlEl.offsetTop}px`;
  htmlEl.style.left = `${htmlEl.offsetLeft}px`;
  htmlEl.style.width = `${htmlEl.offsetWidth}px`;
}
</script>

<template>
  <Teleport to="body">
    <div
      class="pointer-events-none fixed inset-x-0 top-4 z-[9999] flex flex-col items-end px-4 sm:left-auto sm:right-4 sm:px-0"
      aria-live="polite"
      aria-atomic="false"
    >
      <TransitionGroup
        name="toast-stack"
        tag="div"
        class="relative flex w-full max-w-[420px] flex-col items-end gap-2.5"
        @before-leave="onBeforeLeave"
      >
        <div
          v-for="toast in notifications"
          :key="toast.id"
          role="status"
          :class="containerClass(toast)"
          @mouseenter="pauseNotification(toast.id)"
          @mouseleave="resumeNotification(toast.id)"
        >
          <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="iconBadgeClass(toast)">
            <Lucide :icon="ICON_BY_TYPE[toast.type]" class="h-4 w-4" />
          </span>

          <div class="min-w-0 flex-1 pr-1">
            <div :class="titleClass(toast)">
              {{ toast.title }}
            </div>

            <div v-if="toast.message" :class="messageClass(toast)">
              {{ toast.message }}
            </div>

            <ul
              v-if="toast.items.length"
              class="mt-1.5 max-h-60 list-disc space-y-0.5 overflow-auto pl-4"
              :class="messageClass(toast)"
            >
              <li v-for="(item, i) in toast.items" :key="i" class="break-words">
                {{ item }}
              </li>
            </ul>

            <div v-if="toast.sticky" class="mt-3">
              <Button
                type="button"
                size="sm"
                :variant="toast.variant === 'solid' && !isSolidWarning(toast) ? 'outline-white' : 'outline-secondary'"
                @click="dismissNotification(toast.id)"
              >
                Tutup
              </Button>
            </div>

            <div v-if="toast.action" class="mt-2 flex">
              <button type="button" :class="actionClass(toast)" @click="handleAction(toast)">
                {{ toast.action.label }}
              </button>
            </div>
          </div>

          <button
            type="button"
            aria-label="Tutup notifikasi"
            :class="closeButtonClass(toast)"
            @click="dismissNotification(toast.id)"
          >
            <Lucide icon="X" class="h-4 w-4" />
          </button>

          <div v-if="!toast.sticky" class="absolute inset-x-0 bottom-0 h-0.5 overflow-hidden" aria-hidden="true">
            <div
              class="toast-progress-bar h-full w-full origin-left"
              :class="progressBarClass(toast)"
              :style="{
                animationDuration: `${toast.duration}ms`,
                animationPlayState: toast.paused ? 'paused' : 'running',
              }"
            />
          </div>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
.toast-stack-enter-active {
  transition:
    transform var(--motion-duration-moderate) var(--motion-ease-out),
    opacity var(--motion-duration-normal) var(--motion-ease-out);
}

.toast-stack-leave-active {
  position: absolute;
  pointer-events: none;
  transition:
    transform 180ms var(--motion-ease-in),
    opacity 160ms var(--motion-ease-in);
}

.toast-stack-move {
  transition: transform var(--motion-duration-moderate) var(--motion-ease-out);
}

.toast-stack-enter-from {
  opacity: 0;
  transform: translateY(-12px) scale(0.96);
}

.toast-stack-leave-to {
  opacity: 0;
  transform: translateX(20px) scale(0.95);
}

@keyframes toast-progress {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}

.toast-progress-bar {
  animation: toast-progress 3000ms linear forwards;
}

@media (prefers-reduced-motion: reduce) {
  .toast-stack-enter-active,
  .toast-stack-leave-active,
  .toast-stack-move {
    transition: none;
  }

  .toast-progress-bar {
    animation: none;
  }
}
</style>
