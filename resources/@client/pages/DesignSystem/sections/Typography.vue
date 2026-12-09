<template>
  <ShowcaseSection id="typography" title="Typography"
    description="16 gaya typography — 11 gaya teks (heading/overline/label, body text, dan tautan inline) + 5 gaya numerik (tabular-nums). Nama class semantik, bukan berbasis ukuran — pilih berdasarkan peran teksnya, bukan besar-kecilnya.">
    <div>
      <p class="mb-3 text-overline">Text Styles</p>
      <div class="space-y-3.5">
        <div v-for="s in textStyles" :key="s.class"
          class="items-start gap-x-4 gap-y-1 grid grid-cols-1 lg:grid-cols-[150px_1fr_260px] pb-3.5 last:pb-0 border-slate-100 last:border-0 border-b">
          <div class="flex items-center gap-1.5">
            <code class="num-micro !text-slate-500">.{{ s.class }}</code>
            <span v-if="s.emphasis" class="text-caption !text-slate-400">(emphasis)</span>
          </div>

          <p :class="s.class" class="!m-0">{{ s.sample }}</p>

          <div>
            <p class="text-caption !text-slate-400">{{ meta(s) }}{{ s.transform ? ` · ${s.transform}` : "" }}</p>
            <p class="mt-0.5 text-caption !text-slate-500">{{ s.usage }}</p>
          </div>
        </div>
      </div>
    </div>

    <div>
      <p class="mb-1 text-overline">Monospace — pengubah font</p>
      <p class="mb-3 text-caption !text-slate-400">Tambahkan <code>font-mono</code> (Courier Prime) di samping class
        teks yang sudah ada untuk nomor dokumen dan data teknis. Ukuran, bobot, dan warna tetap dari class teksnya.
        Courier Prime hanya punya bobot 400 dan 700: 500 tampil 400, 600 tampil 700.</p>
      <div class="space-y-1">
        <div v-for="c in monoSamples" :key="c" class="items-baseline gap-4 grid grid-cols-1 sm:grid-cols-[220px_1fr]">
          <code class="num-micro !text-slate-500">.{{ c }} .font-mono</code>
          <p :class="c" class="!m-0 font-mono">DP/TDS/2026/12/0011 · 0O 1lI</p>
        </div>
      </div>
    </div>

    <div>
      <p class="mb-3 text-overline">Numeric Styles</p>
      <p class="mb-3 text-caption !text-slate-400">Semua gaya numerik pakai Sora dengan
        tabular-nums — lebar tiap digit sama, jadi angka di baris berbeda tetap sejajar
        per kolom.</p>

      <div class="inline-block mb-5 p-3 border border-slate-200 rounded-lg">
        <p class="mb-1 text-caption">Tes tabular: kedua baris harus sama lebar.</p>
        <p class="!m-0 num-lg"><span class="bg-primary/10">1111111111</span></p>
        <p class="!m-0 num-lg"><span class="bg-primary/10">8888888888</span></p>
      </div>

      <div class="gap-x-6 gap-y-5 grid grid-cols-2 sm:grid-cols-5">
        <div v-for="n in numericStyles" :key="n.class">
          <p :class="n.class" class="!m-0">1.234</p>
          <p :class="n.class" class="!m-0">12.345</p>
          <code class="block mt-1.5 num-micro !text-slate-500">.{{ n.class }}</code>
          <p class="mt-0.5 text-caption !text-slate-400">{{ meta(n) }}</p>
          <p class="mt-0.5 text-caption !text-slate-500">{{ n.usage }}</p>
        </div>
      </div>
    </div>

    <div>
      <p class="mb-1 text-overline">Hierarki Bobot di Tabel — Pratinjau Opsi</p>
      <p class="mb-4 text-caption !text-slate-400">Sampel dari Index Penawaran dan Index PO Customer, memakai class asli.
        Varian "Sekarang" adalah kondisi sebelum perubahan; varian lain adalah opsi yang dibandingkan. Opsi A + B + C
        sudah diterapkan ke kedua halaman itu (2026-11-17), memakai <code class="num-micro">text-body-medium</code>
        (500, slate-900) sebagai tingkat tengah.</p>

      <p class="mb-2 text-card-title">Penawaran</p>
      <div class="space-y-5 mb-8">
        <div v-for="v in quotationVariants" :key="v.key">
          <div class="flex flex-wrap items-baseline gap-x-3 mb-1.5">
            <span class="text-body-strong">{{ v.title }}</span>
            <span class="text-caption !text-slate-500">{{ v.note }}</span>
          </div>
          <div class="border border-slate-200 rounded-lg overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse">
              <thead class="bg-slate-50 text-left text-form-label">
                <tr>
                  <th class="px-4 py-2 border-b border-slate-200 w-12 text-center">No</th>
                  <th class="px-4 py-2 border-b border-slate-200">Nomor Penawaran</th>
                  <th class="px-4 py-2 border-b border-slate-200">Customer</th>
                  <th class="px-4 py-2 border-b border-slate-200">Titik Serah Terima</th>
                  <th class="px-4 py-2 border-b border-slate-200">Marketing</th>
                  <th class="px-4 py-2 border-b border-slate-200">Tanggal</th>
                  <th class="px-4 py-2 border-b border-slate-200 text-center">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(r, i) in quotationRows" :key="r.nomor" class="align-top">
                  <td class="px-4 py-2 border-b border-slate-100 text-center">{{ i + 1 }}.</td>
                  <td class="px-4 py-2 border-b border-slate-100 whitespace-nowrap" :class="v.id">{{ r.nomor }}</td>
                  <td class="px-4 py-2 border-b border-slate-100" :class="v.cell"><span class="line-clamp-2">{{ r.customer }}</span></td>
                  <td class="px-4 py-2 border-b border-slate-100" :class="v.cell"><span class="line-clamp-2">{{ r.titik }}</span></td>
                  <td class="px-4 py-2 border-b border-slate-100" :class="v.cell"><span class="line-clamp-2">{{ r.marketing }}</span></td>
                  <td class="px-4 py-2 border-b border-slate-100 whitespace-nowrap">
                    <div class="text-caption !text-slate-500">Dibuat: {{ r.dibuat }}</div>
                    <div class="text-caption !text-slate-500">Berlaku hingga: 30 November 2026</div>
                  </td>
                  <td class="px-4 py-2 border-b border-slate-100 text-center">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-form-label" :class="badge(r.tone)">{{ r.status }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <p class="mb-2 text-card-title">PO Customer</p>
      <div class="space-y-5">
        <div v-for="v in poVariants" :key="v.key">
          <div class="flex flex-wrap items-baseline gap-x-3 mb-1.5">
            <span class="text-body-strong">{{ v.title }}</span>
            <span class="text-caption !text-slate-500">{{ v.note }}</span>
          </div>
          <div class="border border-slate-200 rounded-lg overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse">
              <thead class="bg-slate-50 text-left text-form-label">
                <tr>
                  <th class="px-4 py-2 border-b border-slate-200 w-12 text-center">No</th>
                  <th class="px-4 py-2 border-b border-slate-200">Nomor PO</th>
                  <th class="px-4 py-2 border-b border-slate-200">Customer</th>
                  <th class="px-4 py-2 border-b border-slate-200">Est. Kirim</th>
                  <th class="px-4 py-2 border-b border-slate-200 text-right">Nilai</th>
                  <th class="px-4 py-2 border-b border-slate-200">Status</th>
                  <th class="px-4 py-2 border-b border-slate-200">Volume</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(r, i) in poRows" :key="r.po" class="align-top">
                  <td class="px-4 py-2 border-b border-slate-100 text-center">{{ i + 1 }}.</td>
                  <td class="px-4 py-2 border-b border-slate-100"><div :class="v.po">{{ r.po }}</div></td>
                  <td class="px-4 py-2 border-b border-slate-100">
                    <div :class="v.cust">{{ r.customer }}</div>
                    <div class="text-caption !text-slate-500">{{ r.quotation }}</div>
                  </td>
                  <td class="px-4 py-2 border-b border-slate-100 whitespace-nowrap">
                    <div :class="v.est">{{ r.est }}</div>
                    <div v-if="r.late" class="text-caption !text-rose-600">{{ r.late }}</div>
                  </td>
                  <td class="px-4 py-2 border-b border-slate-100 text-right whitespace-nowrap">
                    <div class="font-semibold num-sm">{{ r.nilai }}</div>
                    <div class="text-caption !text-slate-500">Credit</div>
                  </td>
                  <td class="px-4 py-2 border-b border-slate-100">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-form-label" :class="badge(r.tone)">{{ r.status }}</span>
                  </td>
                  <td class="px-4 py-2 border-b border-slate-100 whitespace-nowrap">
                    <div :class="v.volWrap">Total: <span :class="v.volVal">{{ r.volume }}</span></div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>

<script setup lang="ts">
import ShowcaseSection from "../components/ShowcaseSection.vue";

interface TextStyle {
  class: string;
  sample: string;
  family: string;
  size: string;
  weight: number;
  lineHeight: number;
  tracking?: string;
  transform?: string;
  usage: string;
  emphasis?: boolean;
}

const textStyles: TextStyle[] = [
  { class: "text-screen-title", sample: "JUDUL HALAMAN UTAMA APLIKASI", family: "Sora", size: "30px", weight: 700, lineHeight: 1.2, usage: "Judul halaman utama" },
  { class: "text-section-title", sample: "JUDUL SEKSI ATAU MODAL UTAMA", family: "Sora", size: "20px", weight: 700, lineHeight: 1.25, usage: "Judul seksi / modal" },
  { class: "text-card-title", sample: "JUDUL KARTU ATAU SUB-GRUP", family: "Sora", size: "16px", weight: 600, lineHeight: 1.3, usage: "Judul kartu / sub-grup" },
  { class: "text-overline", sample: "OVERLINE KATEGORI KONTEKSTUAL", family: "Sora", size: "11px", weight: 700, lineHeight: 1.4, tracking: "0.08em", transform: "uppercase", usage: "Overline kontekstual / judul sub-grup di dalam card" },
  { class: "text-form-label", sample: "LABEL INPUT FORM / TABEL HEADER", family: "Sora", size: "12px", weight: 600, lineHeight: 1.4, tracking: "0.05em", transform: "uppercase", usage: "Label input form / header tabel" },
  { class: "text-body-lg", sample: "Paragraf pengantar atau teks sambutan yang sedikit lebih besar dari isi standar.", family: "Sora", size: "16px", weight: 400, lineHeight: 1.6, usage: "Paragraf pengantar di bawah judul" },
  { class: "text-body", sample: "Teks isi standar untuk paragraf, deskripsi, dan sel sel di dalam tabel aplikasi.", family: "Sora", size: "14px", weight: 400, lineHeight: 1.5, usage: "Paragraf default / isi sel tabel" },
  { class: "text-body-medium", sample: "Teks isi tingkat tengah untuk identitas baris tabel, seperti nomor dokumen atau nama customer.", family: "Sora", size: "14px", weight: 500, lineHeight: 1.5, usage: "Identitas utama baris tabel (nomor dokumen, nama customer). Tingkat antara body dan body-strong", emphasis: true },
  { class: "text-body-strong", sample: "Teks isi yang ditebalkan untuk penekanan inline di dalam paragraf.", family: "Sora", size: "14px", weight: 600, lineHeight: 1.5, usage: "Penekanan inline (bukan heading tersendiri)", emphasis: true },
  { class: "text-link", sample: "Tautan inline di dalam kalimat atau pesan, mewarisi warna dan ukuran dari konteksnya.", family: "Sora", size: "mewarisi", weight: 600, lineHeight: 1.5, usage: "Tombol/tautan inline berupa teks bergaris bawah (mis. 'lihat duplikat'). Tidak mengatur warna & ukuran", emphasis: true },
  { class: "text-caption", sample: "Helper text, pesan error pada form, atau metadata tanggal dan waktu.", family: "Sora", size: "12px", weight: 400, lineHeight: 1.4, usage: "Helper text / pesan error / metadata" },
];

interface NumericStyle {
  class: string;
  family: string;
  size: string;
  weight: number;
  lineHeight: number;
  tracking: string;
  usage: string;
}

const numericStyles: NumericStyle[] = [
  { class: "num-micro", family: "Sora", size: "12px", weight: 500, lineHeight: 1.3, tracking: "0.02em", usage: "Tabel padat, hitungan inline" },
  { class: "num-sm", family: "Sora", size: "15px", weight: 500, lineHeight: 1.3, tracking: "0.01em", usage: "Angka / nominal default" },
  { class: "num-md", family: "Sora", size: "18px", weight: 600, lineHeight: 1.3, tracking: "0", usage: "Nilai ditekankan (highlight card)" },
  { class: "num-lg", family: "Sora", size: "22px", weight: 700, lineHeight: 1.2, tracking: "-0.01em", usage: "Statistik / KPI" },
  { class: "num-display", family: "Sora", size: "36px", weight: 800, lineHeight: 1.1, tracking: "-0.02em", usage: "Metrik hero" },
];

const monoSamples = ["text-screen-title", "text-body-strong", "text-body-medium", "text-body", "text-caption"];

const quotationRows = [
  { nomor: "00096/TDS-PN/JKT/XI/26", customer: "PT Trubaindo coal mining", titik: "Jetty GPK - multi produk via kapal (1 trip)", marketing: "Rinal Lukita", dibuat: "17 November 2026", status: "APPROVED", tone: "ok" },
  { nomor: "00095/TDS-PN/JKT/XI/26", customer: "PT ESSAR CONSTRUCTIONS INDONESIA", titik: "Jetty MBL - batu single via kapal (1 trip)", marketing: "Rinal Lukita", dibuat: "17 November 2026", status: "APPROVED", tone: "ok" },
  { nomor: "00092/TDS-PN/JKT/XI/26", customer: "MULTI HARAPAN UTAMA", titik: "Jetty Anissa + Stockpile Simpang Sentuk (SST)", marketing: "Paulus Robert", dibuat: "11 November 2026", status: "DRAFT", tone: "neutral" },
  { nomor: "00090/TDS-PN/JKT/XI/26", customer: "PT SCG LIGHTWEIGHT CONCRETE INDONESIA", titik: "Pabrik PT SCG Lightweight Concrete Indonesia", marketing: "Anugrah Purba", dibuat: "06 November 2026", status: "DRAFT", tone: "neutral" },
];

const quotationVariants = [
  { key: "now", title: "Sekarang", note: "Sel polos mewarisi body: 400 · slate-600 di 3 kolom, caption 400 di Tanggal, hanya Nomor 600.", cell: "", id: "text-body-strong" },
  { key: "a", title: "Opsi A — Td default text-body", note: "Sel polos jadi 400 · slate-800. Nomor tetap 600.", cell: "text-body", id: "text-body-strong" },
  { key: "ab", title: "Opsi A + B — identitas 500", note: "Sel isi 400 · slate-800, Nomor 500 · slate-900 (tingkat tengah).", cell: "text-body", id: "text-body-medium" },
];

const poRows = [
  { po: "PO-2026-C29-04.017-152902", customer: "PT WAHANA PRIMA SEJATI", quotation: "00085/TDS-PN/JKT/XI/26", est: "9 Nov 2026", late: "lewat 8 hari", nilai: "Rp 930.1 juta", status: "DISETUJUI", tone: "ok", volume: "2.818 m³" },
  { po: "PO_ESSAR_323487532", customer: "PT ESSAR CONSTRUCTIONS INDONESIA", quotation: "00088/TDS-PN/JKT/XI/26", est: "17 Nov 2026", late: "", nilai: "Rp 1.2 miliar", status: "IN PROGRESS", tone: "warn", volume: "2.000 m³" },
  { po: "4023094219", customer: "PT SCG READYMIX INDONESIA", quotation: "00082/TDS-PN/JKT/XI/26", est: "3 Nov 2026", late: "lewat 14 hari", nilai: "Rp 211.6 juta", status: "DISETUJUI", tone: "ok", volume: "920 m³" },
];

const poVariants = [
  { key: "now", title: "Sekarang", note: "Nomor PO & Customer 600, tanggal 500, Nilai 600, volume 500 + angka 600 → 5 dari 7 kolom ≥500.", po: "text-body-strong", cust: "text-body-strong", est: "num-sm", volWrap: "num-sm", volVal: "text-body-strong" },
  { key: "c", title: "Opsi C — tanggal & volume jadi text-body", note: "Tanggal dan 'Total:' 400; penekanan ganda di volume dihapus. Nomor PO, Customer, Nilai tetap.", po: "text-body-strong", cust: "text-body-strong", est: "text-body", volWrap: "text-body", volVal: "" },
  { key: "cb", title: "Opsi C + B — identitas 500, hanya Nilai 600", note: "Nomor PO & Customer 500, tanggal & volume 400, satu-satunya 600 = Nilai.", po: "text-body-medium", cust: "text-body-medium", est: "text-body", volWrap: "text-body", volVal: "" },
];

function badge(tone: string): string {
  if (tone === "ok") return "bg-emerald-100 !text-emerald-700";
  if (tone === "warn") return "bg-amber-100 !text-amber-700";
  return "bg-slate-100 !text-slate-600";
}

function meta(s: TextStyle | NumericStyle): string {
  const parts = [s.family, s.size, String(s.weight), `line-height ${s.lineHeight}`];
  if (s.tracking) parts.push(`tracking ${s.tracking}`);
  return parts.join(" · ");
}
</script>