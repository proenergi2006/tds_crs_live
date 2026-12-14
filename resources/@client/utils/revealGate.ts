import type { AxiosInstance } from "axios";

const MAX_HOLD_MS = 3000;

let gate: Promise<void> | null = null;
let openGate: (() => void) | null = null;
let timer: ReturnType<typeof setTimeout> | undefined;

export const beginRevealGate = () => {
  if (gate) return;

  gate = new Promise<void>((resolve) => {
    openGate = resolve;
  });
  timer = setTimeout(endRevealGate, MAX_HOLD_MS);
};

export const endRevealGate = () => {
  clearTimeout(timer);

  const release = openGate;
  gate = null;
  openGate = null;
  release?.();
};

// Request tetap berangkat; hanya pemrosesan response yang ditunda selama gelombang honeycomb berjalan.
export const installRevealGate = (instance: AxiosInstance) => {
  instance.interceptors.response.use((response) => (gate ? gate.then(() => response) : response));
};
