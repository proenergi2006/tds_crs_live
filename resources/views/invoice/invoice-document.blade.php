<!DOCTYPE html>
<html lang="id">
@php
  $money = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
  $amount = fn ($n) => number_format((float) $n, fmod((float) $n, 1) === 0.0 ? 0 : 2, ',', '.');
  $qty = fn ($n) => number_format((float) $n, 2, ',', '.');
  $or = fn ($value) => filled($value) ? $value : '-';
  $title = 'Invoice ' . $number;
@endphp
<head>
  <meta charset="UTF-8">
  <title>{{ $title }}</title>
  <style>
    @page{
      margin: 10mm 0 28mm 0;
    }

    *{ box-sizing:border-box; padding:0 }
    body, div, p, table, hr{ margin:0 }
    body{ font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size:10px; color:#222; line-height:1.45 }

    .content{ width:82%; margin:0 auto }
    .page-next{ page-break-before:always }

    .header{ width:100%; border-bottom:2px solid #0f172a; padding-bottom:6px; margin-bottom:8px }
    .header-table{ width:100%; border-collapse:collapse }
    .header-table td{ vertical-align:middle }
    .logo-pair{ width:auto; border-collapse:collapse }
    .logo-cell{ padding:0 4px 0 0; vertical-align:middle }
    .logo-cell img{ height:44px; width:auto }
    .form-title{ text-align:right; font-size:11pt; font-weight:bold; color:#022c22 }

    .t-right{ text-align:right }
    .t-center{ text-align:center }

    .refrow{ width:100%; border-collapse:collapse; margin-bottom:8px }
    .refrow td{ vertical-align:middle; font-size:10px; background:#eceff1; padding:6px 8px }
    .refright{ text-align:right }

    .parties{ width:100%; border-collapse:collapse; table-layout:fixed; margin-bottom:8px }
    .parties .party{ width:33.33%; vertical-align:top; padding-right:10px }
    .parties .party-last{ padding-right:0 }
    .party-label{ font-size:9px; font-weight:700; color:#64748b; letter-spacing:.06em; margin-bottom:2px }
    .party-name{ font-weight:700 }

    .mini-kv{ width:100%; border-collapse:collapse }
    .mini-kv td{ padding:2px 4px 2px 0; vertical-align:top; font-size:10px; text-align:left }
    .mini-kv .lbl{ color:#555; width:72px }
    .mini-kv .colon{ width:8px }

    .items{ width:100%; border-collapse:collapse; margin:6px 0 4px }
    .items th{ background:#2a6a3c; color:#ffffff; border:1px solid #2a6a3c; padding:4px 5px; font-size:9px; text-align:center }
    .items td{ border:1px solid #cfd8dc; padding:4px 5px; vertical-align:top; font-size:10px }
    .items tr{ page-break-inside:avoid }
    .items .num{ text-align:right; white-space:nowrap }
    .items .nw{ white-space:nowrap }
    .items .spec{ font-size:9px; color:#555 }
    .recap th, .recap td{ padding:4px 3px; font-size:8px }

    .row-nt{ width:100%; border-collapse:collapse; table-layout:fixed; margin:8px 0 6px }
    .row-nt td{ vertical-align:top }
    .row-nt .words-cell{ width:58%; vertical-align:bottom }
    .row-nt .totals-cell{ width:42% }

    .totals{ width:100%; border-collapse:collapse; table-layout:fixed }
    .totals td{ padding:4px 5px; font-size:10px; border:1px solid #cfd8dc }
    .totals .lbl{ width:34%; text-align:left }
    .totals .val{ width:66%; text-align:right; white-space:nowrap }
    .totals .grand td{ font-weight:700; background:#2a6a3c; color:#ffffff; border-color:#2a6a3c }

    .words-box{ border-left:3px solid #022c22; margin-right:14px; padding:2px 0 2px 8px; line-height:1.45 }
    .words-box + .words-box{ margin-top:6px }

    .pay{ width:100%; border-collapse:collapse; table-layout:fixed; margin-top:10px }
    .pay td{ vertical-align:top; font-size:10px }
    .sign{ text-align:center }
    .sign .space{ height:56px }
    .note{ margin-top:10px; font-size:9px; color:#555 }

    .footer{
      position: fixed;
      left: 19mm;
      right: 19mm;
      bottom: -22mm;
      text-align: center;
      font-size: 9px;
    }
    .watermark{
      position: fixed;
      top: 70mm;
      left: 10mm;
      width: 100%;
      text-align: center;
      font-size: 80px;
      font-weight: 700;
      color: #cfd8dc;
      transform: rotate(-35deg);
      z-index: -1;
    }
  </style>
</head>
<body>
<div class="footer">
  <hr style="border:none; border-top:1px solid #000;">
  <div><strong>{{ $brand->companyName() }}</strong> · {{ $brand->footerAddress() }}</div>
  <div>Tel. {{ $brand->phone() }} · Fax {{ $brand->fax() }} · {{ $brand->website() }}</div>
</div>
@if(filled($stamp))
  <div class="watermark">{{ $stamp }}</div>
@endif

@foreach($pages as $page)
@php
  $document = $page['document'];
  $isRecap = $page['type'] === 'recap';
  $billTo = $document['bill_to'];
  $totals = $isRecap ? $document['totals'] : ['volume' => $document['volume'], 'dpp' => $document['dpp'], 'ppn' => $document['ppn'], 'total' => $document['total']];
@endphp
<div @class(['content', 'page-next' => ! $loop->first])>

  <div class="header">
    <table class="header-table">
      <tr>
        <td>
          <table class="logo-pair">
            <tr>
              <td class="logo-cell">
                @if($logoLeft)
                  <img src="{{ $logoLeft }}" alt="Logo">
                @endif
              </td>
              <td class="logo-cell">
                @if($logoRight)
                  <img src="{{ $logoRight }}" alt="Logo">
                @endif
              </td>
            </tr>
          </table>
        </td>
        <td style="text-align:right">
          <div class="form-title">INVOICE @if($isRecap)· REKAP KELOMPOK @endif</div>
        </td>
      </tr>
    </table>
  </div>

  <table class="refrow">
    <tr>
      <td style="width:60%">{{ $isRecap ? 'No. Kelompok' : 'No. Invoice' }} : <strong>{{ $document['number'] }}</strong></td>
      <td class="refright" style="width:40%">Tanggal : <strong>{{ $document['invoice_date'] }}</strong></td>
    </tr>
  </table>

  <table class="parties">
    <tr>
      <td class="party">
        <div class="party-label">DITAGIHKAN KEPADA</div>
        <div class="party-name">{{ mb_strtoupper((string) $or($billTo['name'])) }}</div>
        @if(filled($billTo['npwp']))
          <div>NPWP {{ $billTo['npwp'] }}</div>
        @endif
        <div>{{ $or($billTo['address']) }}</div>
      </td>
      <td class="party">
        <div class="party-label">REFERENSI</div>
        <table class="mini-kv">
          <tr><td class="lbl">PO customer</td><td class="colon">:</td><td>{{ $or($document['customer_po_number']) }}</td></tr>
          @unless($isRecap)
            <tr><td class="lbl">Sales Order</td><td class="colon">:</td><td>{{ $or($document['sales_order_number']) }}</td></tr>
            <tr><td class="lbl">Termin</td><td class="colon">:</td><td>{{ $document['payment_term'] }}</td></tr>
          @endunless
        </table>
      </td>
      <td class="party party-last">
        <div class="party-label">JATUH TEMPO</div>
        <div class="party-name">{{ $or($document['due_date']) }}</div>
      </td>
    </tr>
  </table>

  @if($isRecap)
    <table class="items recap">
      <thead>
        <tr>
          <th style="width:4%">No.</th>
          <th style="width:23%">No. Invoice</th>
          <th style="width:23%">No. DO / Surat Jalan</th>
          <th style="width:11%">Tgl diterima</th>
          <th style="width:7%">Vol (m³)</th>
          <th style="width:11%">DPP</th>
          <th style="width:10%">PPN @if(filled($document['ppn_percent'])){{ $document['ppn_percent'] }}%@endif</th>
          <th style="width:11%">Total</th>
        </tr>
      </thead>
      <tbody>
        @forelse($document['members'] as $member)
          <tr>
            <td>{{ $loop->iteration }}</td>
            <td class="nw">{{ $member['number'] }}</td>
            <td class="nw">{{ $member['delivery_order_number'] }}@if(filled($member['delivery_note_number']))<br>{{ $member['delivery_note_number'] }}@endif</td>
            <td class="nw">{{ $or($member['received_at']) }}</td>
            <td class="num">{{ $qty($member['volume']) }}</td>
            <td class="num">{{ $amount($member['dpp']) }}</td>
            <td class="num">{{ $amount($member['ppn']) }}</td>
            <td class="num">{{ $amount($member['total']) }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="t-center">Tidak ada invoice aktif</td></tr>
        @endforelse
      </tbody>
    </table>
  @else
    <table class="items">
      <thead>
        <tr>
          <th style="width:26%">No. DO / Surat Jalan</th>
          <th style="width:14%">Tgl diterima</th>
          <th style="width:22%">Produk</th>
          <th style="width:12%">Volume (m³)</th>
          <th style="width:13%">Harga / m³</th>
          <th style="width:13%">Jumlah</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="nw">{{ $document['delivery_order_number'] }}@if(filled($document['delivery_note_number']))<br>{{ $document['delivery_note_number'] }}@endif</td>
          <td class="nw">{{ $or($document['received_at']) }}</td>
          <td>{{ $or($document['product']['name']) }}@if(filled($document['product']['size']))<div class="spec">{{ $document['product']['size'] }}</div>@endif</td>
          <td class="num">{{ $qty($document['volume']) }}</td>
          <td class="num">{{ $money($document['unit_price']) }}</td>
          <td class="num">{{ $money($document['dpp']) }}</td>
        </tr>
      </tbody>
    </table>
  @endif

  <table class="row-nt">
    <tr>
      <td class="words-cell">
        <div class="words-box"><strong>Terbilang:</strong><br><em>{{ $page['words'] }}</em></div>
      </td>
      <td class="totals-cell">
        <table class="totals">
          <tr><td class="lbl">Total Volume</td><td class="val">{{ $qty($totals['volume']) }}</td></tr>
          <tr><td class="lbl">DPP</td><td class="val">{{ $money($totals['dpp']) }}</td></tr>
          <tr><td class="lbl">PPN @if(filled($document['ppn_percent'])){{ $document['ppn_percent'] }}%@endif</td><td class="val">{{ $money($totals['ppn']) }}</td></tr>
          <tr class="grand"><td class="lbl">Total</td><td class="val">{{ $money($totals['total']) }}</td></tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="pay">
    <tr>
      <td style="width:60%">
        <div class="party-label">PEMBAYARAN KE</div>
        @forelse($accounts as $account)
          <div>{{ $account['bank'] }} · {{ $account['account_number'] }} · a.n. {{ $account['account_name'] }}</div>
        @empty
          <div>-</div>
        @endforelse
        <div class="spec">Cantumkan nomor {{ $isRecap ? 'kelompok atau nomor invoice' : 'invoice' }} pada berita transfer.</div>
      </td>
      <td class="sign">
        Hormat kami,
        <div class="space"></div>
        ( ................................ )<br>
        Admin Finance
      </td>
    </tr>
  </table>

  @if($isRecap)
    <div class="note">Rincian setiap invoice terlampir di halaman berikut.</div>
  @endif
</div>
@endforeach
</body>
</html>
