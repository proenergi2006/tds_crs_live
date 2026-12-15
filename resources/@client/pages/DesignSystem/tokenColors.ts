import { CONTRAST_MIN } from "./tokens.meta";
import type { ColorGroupMeta, ColorMode, ColorTokenMeta, ContrastPairMeta } from "./tokens.meta";

export type Rgb = [number, number, number];
export type TokenScope = Record<string, string>;
export type PairStatus = "ok" | "fail" | "exception";

export interface PairResult {
  againstName: string;
  min: number;
  ratio: number | null;
  status: PairStatus;
  reason?: string;
}

export interface ModeView {
  rgb: Rgb | null;
  hex: string;
  alpha: string | null;
  pairs: PairResult[];
}

export interface TokenView {
  token: ColorTokenMeta;
  terang: ModeView;
  gelap: ModeView;
}

export interface ContrastSummary {
  total: number;
  ok: number;
  exception: number;
  fail: number;
}

export function parseRgb(raw: string | undefined): Rgb | null {
  if (!raw) return null;

  const channels = raw.trim().split(/\s+/).map(Number);
  const isTriplet = channels.length === 3 && channels.every((channel) => Number.isFinite(channel));

  return isTriplet ? [channels[0], channels[1], channels[2]] : null;
}

export function toHex(rgb: Rgb): string {
  return `#${rgb.map((channel) => channel.toString(16).padStart(2, "0")).join("")}`;
}

function linearize(channel: number): number {
  const unit = channel / 255;
  return unit <= 0.03928 ? unit / 12.92 : Math.pow((unit + 0.055) / 1.055, 2.4);
}

export function relativeLuminance([red, green, blue]: Rgb): number {
  return 0.2126 * linearize(red) + 0.7152 * linearize(green) + 0.0722 * linearize(blue);
}

export function contrastRatio(first: Rgb, second: Rgb): number {
  const [lighter, darker] = [relativeLuminance(first), relativeLuminance(second)].sort((a, b) => b - a);
  return (lighter + 0.05) / (darker + 0.05);
}

export function formatRatio(ratio: number): string {
  return ratio.toFixed(2).replace(".", ",");
}

export function tokenDisplayName(cssVar: string): string {
  return cssVar.replace(/^--(?:c|color)-/, "");
}

export function collectScopeNames(groups: ColorGroupMeta[]): string[] {
  const names = new Set<string>();

  for (const group of groups) {
    for (const token of group.tokens) {
      names.add(token.cssVar);
      if (token.alphaVar) names.add(token.alphaVar);
      token.pairs?.forEach((pair) => names.add(pair.against));
    }
  }

  return [...names];
}

function readWithProbe(mode: ColorMode, names: string[]): TokenScope {
  const probe = document.createElement("div");
  probe.className = mode === "gelap" ? "dark" : "";
  probe.style.cssText = "position:absolute;visibility:hidden;pointer-events:none";
  document.body.appendChild(probe);

  const style = getComputedStyle(probe);
  const scope = Object.fromEntries(names.map((name) => [name, style.getPropertyValue(name).trim()]));

  probe.remove();
  return scope;
}

function collectRootDeclarations(): TokenScope {
  const declarations: TokenScope = {};

  const visit = (rules: CSSRuleList) => {
    for (const rule of Array.from(rules)) {
      if (rule instanceof CSSStyleRule && rule.selectorText === ":root") {
        for (const property of Array.from(rule.style)) {
          if (property.startsWith("--")) declarations[property] = rule.style.getPropertyValue(property).trim();
        }
      } else if ("cssRules" in rule) {
        visit((rule as CSSGroupingRule).cssRules);
      }
    }
  };

  for (const sheet of Array.from(document.styleSheets)) {
    try {
      visit(sheet.cssRules);
    } catch {
      continue;
    }
  }

  return declarations;
}

function resolveVariable(name: string, declarations: TokenScope, depth = 0): string {
  const value = declarations[name] ?? "";
  const reference = value.match(/^var\((--[\w-]+)\)$/);

  return reference && depth < 8 ? resolveVariable(reference[1], declarations, depth + 1) : value;
}

function readLightFromStyleSheets(names: string[]): TokenScope {
  const declarations = collectRootDeclarations();
  return Object.fromEntries(names.map((name) => [name, resolveVariable(name, declarations)]));
}

export function readColorScope(mode: ColorMode, names: string[]): TokenScope {
  const lightWhilePageIsDark = mode === "terang" && document.documentElement.classList.contains("dark");

  return lightWhilePageIsDark ? readLightFromStyleSheets(names) : readWithProbe(mode, names);
}

export function evaluatePair(
  token: ColorTokenMeta,
  pair: ContrastPairMeta,
  scope: TokenScope,
  mode: ColorMode,
): PairResult {
  const foreground = parseRgb(scope[token.cssVar]);
  const background = parseRgb(scope[pair.against]);
  const min = CONTRAST_MIN[pair.threshold];
  const againstName = tokenDisplayName(pair.against);

  if (!foreground || !background) return { againstName, min, ratio: null, status: "fail" };

  const ratio = contrastRatio(foreground, background);
  if (ratio >= min) return { againstName, min, ratio, status: "ok" };

  const exception = pair.exception?.modes.includes(mode) ? pair.exception : undefined;
  return exception
    ? { againstName, min, ratio, status: "exception", reason: exception.reason }
    : { againstName, min, ratio, status: "fail" };
}

function buildModeView(token: ColorTokenMeta, scope: TokenScope, mode: ColorMode): ModeView {
  const rgb = parseRgb(scope[token.cssVar]);
  const alpha = token.alphaVar ? scope[token.alphaVar] || null : null;
  const pairs = (token.pairs ?? []).map((pair) => evaluatePair(token, pair, scope, mode));

  return { rgb, hex: rgb ? toHex(rgb) : "-", alpha, pairs };
}

export function buildTokenViews(tokens: ColorTokenMeta[], scopes: Record<ColorMode, TokenScope>): TokenView[] {
  return tokens.map((token) => ({
    token,
    terang: buildModeView(token, scopes.terang, "terang"),
    gelap: buildModeView(token, scopes.gelap, "gelap"),
  }));
}

export function summarizePairs(views: TokenView[]): Record<ColorMode, ContrastSummary> {
  const summary = (mode: ColorMode): ContrastSummary => {
    const results = views.flatMap((view) => view[mode].pairs);

    return {
      total: results.length,
      ok: results.filter((result) => result.status === "ok").length,
      exception: results.filter((result) => result.status === "exception").length,
      fail: results.filter((result) => result.status === "fail").length,
    };
  };

  return { terang: summary("terang"), gelap: summary("gelap") };
}

export function readCssValue(cssVar: string): string {
  return getComputedStyle(document.documentElement).getPropertyValue(cssVar).trim();
}
