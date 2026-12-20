import { ref } from "vue";

export type NotificationType = "success" | "error" | "warning" | "info";
export type NotificationVariant = "elevated" | "accent" | "tinted" | "solid";

export type NotificationAction = { label: string; variant?: "primary" | "secondary"; onClick: () => void };

export type NotificationItem = {
  id: number;
  type: NotificationType;
  variant: NotificationVariant;
  title: string;
  message: string;
  action: NotificationAction | null;
  items: string[];
  sticky: boolean;
  duration: number;
  paused: boolean;
};

const DEFAULT_DURATION_MS = 3000;
const RESUME_MIN_MS = 600;
const MAX_TOASTS = 5;

type TimerState = { timerId: ReturnType<typeof setTimeout>; remaining: number; startedAt: number };

const timers = new Map<number, TimerState>();
let nextId = 0;

export const notifications = ref<NotificationItem[]>([]);

function clearTimer(id: number) {
  const state = timers.get(id);
  if (!state) return;

  clearTimeout(state.timerId);
  timers.delete(id);
}

function startTimer(id: number, duration: number) {
  clearTimer(id);

  const timerId = setTimeout(() => {
    dismissNotification(id);
  }, duration);

  timers.set(id, { timerId, remaining: duration, startedAt: Date.now() });
}

export function pushNotification(payload: {
  type: NotificationType;
  variant: NotificationVariant;
  title: string;
  message: string;
  action: NotificationAction | null;
  items: string[];
  sticky: boolean;
}) {
  const id = ++nextId;
  const duration = DEFAULT_DURATION_MS;

  notifications.value = [{ id, ...payload, duration, paused: false }, ...notifications.value];

  while (notifications.value.length > MAX_TOASTS) {
    const removed = notifications.value.pop();
    if (removed) clearTimer(removed.id);
  }

  if (!payload.sticky) {
    startTimer(id, duration);
  }
}

export function dismissNotification(id: number) {
  clearTimer(id);
  notifications.value = notifications.value.filter((item) => item.id !== id);
}

export function pauseNotification(id: number) {
  const item = notifications.value.find((entry) => entry.id === id);
  const state = timers.get(id);
  if (!item || item.sticky || !state) return;

  clearTimeout(state.timerId);
  const elapsed = Date.now() - state.startedAt;
  state.remaining = Math.max(RESUME_MIN_MS, state.remaining - elapsed);
  item.paused = true;
}

export function resumeNotification(id: number) {
  const item = notifications.value.find((entry) => entry.id === id);
  const state = timers.get(id);
  if (!item || item.sticky || !state || !item.paused) return;

  item.paused = false;
  startTimer(id, state.remaining);
}
