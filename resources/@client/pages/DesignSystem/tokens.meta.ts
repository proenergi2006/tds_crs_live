export type ColorMode = "terang" | "gelap";
export type ContrastThreshold = "text" | "ui";

export const CONTRAST_MIN: Record<ContrastThreshold, number> = { text: 4.5, ui: 3 };

export interface ContrastPairMeta {
  against: string;
  threshold: ContrastThreshold;
  exception?: { modes: ColorMode[]; reason: string };
}

export interface ColorTokenMeta {
  name: string;
  cssVar: string;
  usage: string;
  alphaVar?: string;
  pairs?: ContrastPairMeta[];
}

export interface ColorGroupMeta {
  id: string;
  title: string;
  description: string;
  modeDependent: boolean;
  tokens: ColorTokenMeta[];
}

export interface ShapeTokenMeta {
  name: string;
  cssVar: string;
  usage: string;
}

export interface ShapeGroupMeta {
  id: string;
  title: string;
  description: string;
  tokens: ShapeTokenMeta[];
}

const grounds = ["canvas", "surface", "raised", "subtle"];

const overGrounds = (threshold: ContrastThreshold): ContrastPairMeta[] =>
  grounds.map((ground) => ({ against: `--c-${ground}`, threshold }));

const over = (cssVar: string, threshold: ContrastThreshold = "text"): ContrastPairMeta => ({
  against: cssVar,
  threshold,
});

const tertiaryOnMuted: ContrastPairMeta = {
  against: "--c-muted",
  threshold: "text",
  exception: {
    modes: ["terang"],
    reason:
      "Di atas bg-muted terang sedikit di bawah 4,5:1 secara sengaja; caption di atas chip memakai text-ink-secondary.",
  },
};

const statusTokens = (key: string, label: string, onSolid: string): ColorTokenMeta[] => [
  {
    name: `bg-${key}`,
    cssVar: `--color-${key}`,
    usage: `Tombol dan penanda penuh ${label}; teks di atasnya ${onSolid}.`,
  },
  {
    name: `text-${key}-text`,
    cssVar: `--c-${key}-text`,
    usage: `Teks dan ikon ${label} di atas permukaan.`,
    pairs: [...overGrounds("text"), over(`--c-${key}-subtle`)],
  },
  { name: `bg-${key}-subtle`, cssVar: `--c-${key}-subtle`, usage: `Latar badge dan alert ${label}.` },
  { name: `border-${key}-border`, cssVar: `--c-${key}-border`, usage: `Garis alert ${label}.` },
];

const statusGroup = (key: string, title: string, label: string, onSolid = "text-ink-on-solid"): ColorGroupMeta => ({
  id: `status-${key}`,
  title: `Status: ${title}`,
  description: "Solid, teks, latar, garis. Status selalu disertai teks, bukan warna saja.",
  modeDependent: true,
  tokens: statusTokens(key, label, onSolid),
});

export const grayRampGroup: ColorGroupMeta = {
  id: "ramp-gray",
  title: "Ramp netral (gray)",
  description: "Sumber nilai netral hijau-abu. Komponen memakai token peran, bukan ramp ini langsung.",
  modeDependent: false,
  tokens: [
    { name: "gray-0", cssVar: "--gray-0", usage: "Putih; surface dan raised terang, teks di atas solid." },
    { name: "gray-25", cssVar: "--gray-25", usage: "Cadangan tepi paling terang; belum dipakai token peran." },
    { name: "gray-50", cssVar: "--gray-50", usage: "Canvas dan subtle terang; ink gelap." },
    { name: "gray-100", cssVar: "--gray-100", usage: "Muted terang." },
    { name: "gray-200", cssVar: "--gray-200", usage: "Line terang." },
    { name: "gray-300", cssVar: "--gray-300", usage: "Line-strong terang; ink-secondary gelap." },
    { name: "gray-400", cssVar: "--gray-400", usage: "Line-input dan ink-disabled terang; ink-tertiary gelap." },
    { name: "gray-500", cssVar: "--gray-500", usage: "Ink-tertiary terang; line-input gelap." },
    { name: "gray-600", cssVar: "--gray-600", usage: "Ink-secondary terang; ink-disabled gelap." },
    { name: "gray-700", cssVar: "--gray-700", usage: "Line-strong gelap." },
    { name: "gray-800", cssVar: "--gray-800", usage: "Muted dan line gelap." },
    { name: "gray-850", cssVar: "--gray-850", usage: "Raised dan subtle gelap." },
    { name: "gray-900", cssVar: "--gray-900", usage: "Ink dan inverse terang; surface gelap." },
    { name: "gray-950", cssVar: "--gray-950", usage: "Canvas gelap; teks di atas inverse dan warning." },
  ],
};

export const brandRampGroup: ColorGroupMeta = {
  id: "ramp-brand",
  title: "Ramp merek (brand)",
  description: "Emerald Tailwind. Sumber nilai aksi; komponen memakai token aksi.",
  modeDependent: false,
  tokens: [
    { name: "brand-50", cssVar: "--brand-50", usage: "Primary-subtle terang." },
    { name: "brand-100", cssVar: "--brand-100", usage: "Cadangan; belum dipakai token peran." },
    { name: "brand-200", cssVar: "--brand-200", usage: "Primary-border terang." },
    { name: "brand-300", cssVar: "--brand-300", usage: "Primary-text gelap." },
    { name: "brand-400", cssVar: "--brand-400", usage: "Focus gelap." },
    { name: "brand-500", cssVar: "--brand-500", usage: "Cadangan; terlalu terang untuk cincin fokus di atas surface." },
    { name: "brand-600", cssVar: "--brand-600", usage: "Focus terang." },
    { name: "brand-700", cssVar: "--brand-700", usage: "Primary-text terang; primary-hover gelap." },
    { name: "brand-800", cssVar: "--brand-800", usage: "Primary gelap dan primary-border gelap." },
    { name: "brand-900", cssVar: "--brand-900", usage: "Primary terang." },
    { name: "brand-950", cssVar: "--brand-950", usage: "Primary-hover terang; primary-subtle gelap." },
  ],
};

export const roleColorGroups: ColorGroupMeta[] = [
  {
    id: "backgrounds",
    title: "Latar",
    description: "Permukaan bertingkat dari halaman sampai lapisan melayang.",
    modeDependent: true,
    tokens: [
      { name: "bg-canvas", cssVar: "--c-canvas", usage: "Latar halaman." },
      { name: "bg-surface", cssVar: "--c-surface", usage: "Kartu, tabel, dan form." },
      { name: "bg-raised", cssVar: "--c-raised", usage: "Dropdown dan modal." },
      { name: "bg-subtle", cssVar: "--c-subtle", usage: "Header tabel, hover baris, dan field read-only." },
      { name: "bg-muted", cssVar: "--c-muted", usage: "Terpilih netral dan chip." },
      { name: "bg-inverse", cssVar: "--c-inverse", usage: "Tooltip dan toast netral." },
      {
        name: "bg-overlay",
        cssVar: "--c-overlay",
        alphaVar: "--overlay-alpha",
        usage: "Scrim di belakang modal dan slideover; ditampilkan dengan alfanya.",
      },
    ],
  },
  {
    id: "lines",
    title: "Garis",
    description: "Pemisah, tepi kartu, dan batas kontrol input.",
    modeDependent: true,
    tokens: [
      { name: "border-line", cssVar: "--c-line", usage: "Pemisah dan tepi kartu." },
      { name: "border-line-strong", cssVar: "--c-line-strong", usage: "Pemisah tegas, mis. bawah header tabel." },
      {
        name: "border-line-input",
        cssVar: "--c-line-input",
        usage: "Batas kontrol input; diuji di atas surface dan raised.",
        pairs: [over("--c-surface", "ui"), over("--c-raised", "ui")],
      },
    ],
  },
  {
    id: "ink",
    title: "Teks",
    description: "Warna teks menurut peran; diuji di atas permukaan tempat teks itu dipakai.",
    modeDependent: true,
    tokens: [
      {
        name: "text-ink",
        cssVar: "--c-ink",
        usage: "Teks utama.",
        pairs: [...overGrounds("text"), over("--c-muted"), over("--c-primary-subtle")],
      },
      {
        name: "text-ink-secondary",
        cssVar: "--c-ink-secondary",
        usage: "Label dan deskripsi.",
        pairs: [...overGrounds("text"), over("--c-muted")],
      },
      {
        name: "text-ink-tertiary",
        cssVar: "--c-ink-tertiary",
        usage: "Caption dan metadata.",
        pairs: [...overGrounds("text"), tertiaryOnMuted],
      },
      { name: "text-ink-disabled", cssVar: "--c-ink-disabled", usage: "Hanya kontrol nonaktif; tidak diuji kontras." },
      {
        name: "text-ink-inverse",
        cssVar: "--c-ink-inverse",
        usage: "Teks di atas bg-inverse.",
        pairs: [over("--c-inverse")],
      },
      {
        name: "text-ink-on-solid",
        cssVar: "--c-ink-on-solid",
        usage: "Teks di atas warna solid primary, success, info, danger, dan pending.",
        pairs: [
          over("--color-primary"),
          over("--c-primary-hover"),
          over("--color-success"),
          over("--color-info"),
          over("--color-danger"),
          over("--color-pending"),
        ],
      },
      {
        name: "text-ink-on-warning",
        cssVar: "--c-ink-on-warning",
        usage: "Teks di atas warning solid.",
        pairs: [over("--color-warning")],
      },
    ],
  },
  {
    id: "actions",
    title: "Aksi",
    description: "Warna merek untuk tombol, tautan, terpilih, dan fokus.",
    modeDependent: true,
    tokens: [
      {
        name: "bg-primary",
        cssVar: "--color-primary",
        usage: "Tombol dan elemen aktif utama sebagai latar; teks di atasnya text-ink-on-solid.",
      },
      { name: "bg-primary-hover", cssVar: "--c-primary-hover", usage: "Hover tombol primary." },
      { name: "bg-primary-subtle", cssVar: "--c-primary-subtle", usage: "Latar terpilih hijau." },
      { name: "border-primary-border", cssVar: "--c-primary-border", usage: "Garis terpilih hijau." },
      {
        name: "text-primary-text",
        cssVar: "--c-primary-text",
        usage: "Tautan serta teks dan ikon aksi di atas permukaan.",
        pairs: [...overGrounds("text"), over("--c-primary-subtle")],
      },
      {
        name: "ring-focus",
        cssVar: "--c-focus",
        usage: "Cincin fokus kontrol; syarat 3:1 di atas permukaan.",
        pairs: overGrounds("ui"),
      },
    ],
  },
  statusGroup("success", "Sukses", "sukses"),
  statusGroup("info", "Info", "info"),
  statusGroup("warning", "Peringatan", "peringatan", "text-ink-on-warning"),
  statusGroup("danger", "Bahaya", "bahaya"),
  statusGroup("pending", "Menunggu", "menunggu"),
];

export const colorGroups: ColorGroupMeta[] = [grayRampGroup, brandRampGroup, ...roleColorGroups];

export const shapeGroups: ShapeGroupMeta[] = [
  {
    id: "radius",
    title: "Radius",
    description: "Lima langkah; kelas rounded-* Tailwind dipetakan ke token ini.",
    tokens: [
      { name: "rounded-sm", cssVar: "--radius-sm", usage: "Chip kecil." },
      { name: "rounded-md", cssVar: "--radius-md", usage: "Kontrol dan tombol." },
      { name: "rounded-lg", cssVar: "--radius-lg", usage: "Kartu (.box)." },
      { name: "rounded-xl", cssVar: "--radius-xl", usage: "Modal dan tabel berbingkai." },
      { name: "rounded-full", cssVar: "--radius-full", usage: "Pil dan avatar." },
    ],
  },
  {
    id: "shadow",
    title: "Bayangan",
    description: "Nilai berganti menurut mode.",
    tokens: [
      { name: "shadow-xs", cssVar: "--shadow-xs", usage: "Tombol." },
      { name: "shadow-sm", cssVar: "--shadow-sm", usage: "Kartu." },
      { name: "shadow-md", cssVar: "--shadow-md", usage: "Dropdown dan popover." },
      { name: "shadow-lg", cssVar: "--shadow-lg", usage: "Modal." },
      { name: "shadow-focus", cssVar: "--shadow-focus", usage: "Cincin fokus kontrol." },
    ],
  },
  {
    id: "control",
    title: "Tinggi kontrol",
    description: "Tinggi tombol dan field.",
    tokens: [
      { name: "h-control-sm", cssVar: "--control-sm", usage: "Kontrol kecil." },
      { name: "h-control-md", cssVar: "--control-md", usage: "Kontrol standar." },
      { name: "h-control-lg", cssVar: "--control-lg", usage: "Kontrol besar." },
    ],
  },
  {
    id: "icon",
    title: "Ukuran ikon",
    description: "Sisi ikon.",
    tokens: [
      { name: "size-icon-xs", cssVar: "--icon-xs", usage: "Ikon penanda di samping teks caption." },
      { name: "size-icon-sm", cssVar: "--icon-sm", usage: "Ikon di tombol aksi." },
      { name: "size-icon-md", cssVar: "--icon-md", usage: "Ikon di header." },
      { name: "size-icon-lg", cssVar: "--icon-lg", usage: "Ikon penekanan." },
      { name: "size-icon-xl", cssVar: "--icon-xl", usage: "Ikon empty state dan konfirmasi." },
    ],
  },
  {
    id: "row",
    title: "Tinggi baris",
    description: "Tinggi baris tabel dan daftar.",
    tokens: [
      { name: "h-row-md", cssVar: "--row-md", usage: "Baris padat." },
      { name: "h-row-lg", cssVar: "--row-lg", usage: "Baris lega." },
    ],
  },
  {
    id: "z-index",
    title: "Lapisan (z-index)",
    description: "Urutan lapisan dari bawah ke atas.",
    tokens: [
      { name: "z-sticky", cssVar: "--z-sticky", usage: "Header tabel lengket." },
      { name: "z-header", cssVar: "--z-header", usage: "Bar atas." },
      { name: "z-dropdown", cssVar: "--z-dropdown", usage: "Menu dan popover." },
      { name: "z-overlay", cssVar: "--z-overlay", usage: "Scrim." },
      { name: "z-modal", cssVar: "--z-modal", usage: "Dialog." },
      { name: "z-toast", cssVar: "--z-toast", usage: "Notifikasi." },
    ],
  },
];
