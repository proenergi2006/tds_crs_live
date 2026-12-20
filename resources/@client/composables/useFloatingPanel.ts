import { computed, type ComputedRef, type CSSProperties, type Ref } from "vue";
import { autoUpdate, flip, offset, shift, useFloating, type Placement } from "@floating-ui/vue";

const CROSS_AXIS_ORIGIN: Record<string, Record<string, string>> = {
  horizontal: { start: "top", end: "bottom", center: "center" },
  vertical: { start: "left", end: "right", center: "center" },
};

const FALLBACK_PANEL_SIZE_PX = 240;
const PANEL_GAP_PX = 4;

export function resolveFloatingTransformOrigin(placement: Placement): string {
  const [side, align = "center"] = placement.split("-");
  const isVerticalSide = side === "top" || side === "bottom";
  const cross = CROSS_AXIS_ORIGIN[isVerticalSide ? "vertical" : "horizontal"][align] ?? "center";

  if (side === "bottom") return `${cross} top`;
  if (side === "top") return `${cross} bottom`;
  if (side === "right") return `left ${cross}`;

  return `right ${cross}`;
}

function clamp(value: number, min: number, max: number): number {
  return Math.min(Math.max(value, min), Math.max(min, max));
}

/**
 * Anchors the unpositioned panel inside the current viewport near its trigger
 * before Floating UI resolves `computePosition()` asynchronously, so child
 * `scrollIntoView()` calls on mount never scroll the page to `(0, 0)`.
 */
function computeInitialAnchorStyles(
  triggerEl: HTMLElement,
  panelEl: HTMLElement | null,
  preferredPlacement: Placement,
): CSSProperties {
  const rect = triggerEl.getBoundingClientRect();
  const estWidth = panelEl?.offsetWidth || rect.width || FALLBACK_PANEL_SIZE_PX;
  const estHeight = panelEl?.offsetHeight || FALLBACK_PANEL_SIZE_PX;
  const side = preferredPlacement.split("-")[0];

  const offsetParent = panelEl?.offsetParent;
  const parentRect =
    offsetParent && offsetParent !== document.body && offsetParent !== document.documentElement
      ? offsetParent.getBoundingClientRect()
      : null;
  const baseTop = parentRect ? -parentRect.top : window.scrollY;
  const baseLeft = parentRect ? -parentRect.left : window.scrollX;

  const rawTop = side === "top" ? rect.top - estHeight - PANEL_GAP_PX : rect.bottom + PANEL_GAP_PX;
  const rawLeft =
    side === "right" ? rect.right + PANEL_GAP_PX : side === "left" ? rect.left - estWidth - PANEL_GAP_PX : rect.left;

  const top = clamp(rawTop + baseTop, baseTop, baseTop + window.innerHeight - estHeight);
  const left = clamp(rawLeft + baseLeft, baseLeft, baseLeft + window.innerWidth - estWidth);

  return { position: "absolute", left: `${Math.round(left)}px`, top: `${Math.round(top)}px` };
}

export function useFloatingPanel(
  triggerEl: Ref<HTMLElement | null>,
  panelEl: Ref<HTMLElement | null>,
  placement: ComputedRef<Placement> | Ref<Placement>,
) {
  const floating = useFloating(triggerEl, panelEl, {
    open: computed(() => panelEl.value !== null),
    placement,
    middleware: [offset(PANEL_GAP_PX), flip(), shift({ padding: 8 })],
    whileElementsMounted: autoUpdate,
    transform: false,
  });

  const floatingStyles = computed<CSSProperties>(() => {
    if (!floating.isPositioned.value && triggerEl.value && typeof window !== "undefined") {
      return computeInitialAnchorStyles(triggerEl.value, panelEl.value, placement.value);
    }

    return floating.floatingStyles.value;
  });

  const transformOrigin = computed(() => resolveFloatingTransformOrigin(floating.placement.value));

  return { ...floating, floatingStyles, transformOrigin };
}
