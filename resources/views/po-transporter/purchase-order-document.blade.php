<!DOCTYPE html>
<html lang="en">
@php
  $t = [
    'title'      => 'Transporter Purchase Order',
    'poNumber'   => 'PO Number',
    'issuedAt'   => 'Issued At',
    'draftNo'    => 'Draft',
    'buyer'      => 'Order By',
    'transporter'=> 'Order To',
    'delivery'   => 'Delivery',
    'mode'       => 'Mode',
    'plan'       => 'Delivery Plan',
    'planDate'   => 'Planned Date',
    'phone'      => 'Tel.',
    'colRoute'   => 'Origin - Destination',
    'colOrder'   => 'DO No.',
    'colQty'     => 'Qty',
    'colRate'    => 'Rate',
    'colSubtotal'=> 'Subtotal',
    'origin'     => 'Origin',
    'destination'=> 'Destination',
    'noLines'    => 'No Delivery Orders',
    'totalVolume'=> 'Total Volume',
    'subtotal'   => 'Sub Total',
    'tax'        => 'VAT',
    'grand'      => 'Total',
    'notes'      => 'Notes',
    'words'      => 'In Words',
  ];

  $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, '.', ',');
  $qty    = fn ($n) => number_format((float) $n, 2, '.', ',');
  $lines  = $document['lines'];
  $lcr    = $document['lcr'];
  $number = $document['number'] ?? $t['draftNo'];
  $ppnPct = rtrim(rtrim(number_format((float) $document['ppn_rate'] * 100, 2, '.', ''), '0'), '.');
  $typeLabel   = ['TRUCK' => 'Truck', 'VESSEL' => 'Vessel'][strtoupper((string) $document['transport_type'])] ?? (string) $document['transport_type'];
  $totalVolume = collect($lines)->sum(fn ($line) => (float) $line['volume']);
  $destination = collect([
      $document['customer']['company_name'] ?? null,
      $lcr['site_name'] ?? null,
      $lcr['address'] ?? null,
  ])->filter()->values();
  $groups = collect($lines)
      ->flatMap(fn ($line) => collect($line['trips'])->map(fn ($trip) => [
          'origin'   => filled($trip['supplier'] ?? null) ? $trip['supplier'] : '-',
          'origin_address' => $trip['supplier_address'] ?? null,
          'number'   => $trip['number'] ?? ('#' . $trip['trip_no']),
          'volume'   => (float) $trip['planned_volume'],
          'rate'     => (float) $line['rate'],
          'subtotal' => round((float) $line['rate'] * (float) $trip['planned_volume']),
      ]))
      ->groupBy('origin')
      ->map(fn ($rows, $origin) => [
          'origin'         => $origin,
          'origin_address' => $rows->pluck('origin_address')->first(fn ($address) => filled($address)),
          'rows'           => $rows->values()->all(),
      ])
      ->values();
@endphp
<head>
  <meta charset="UTF-8">
  <title>{{ $t['title'] }} {{ $number }}</title>
  <style>
    @page{
      margin: 10mm 0 28mm 0;
    }

    *{ box-sizing:border-box; padding:0 }
    body, div, p, table, hr{ margin:0 }
    body{ font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size:10px; color:#222; line-height:1.45 }

    .content{ width:82%; margin:0 auto }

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
    .items .route{ background:#f7f9fa }
    .items .route-name{ font-weight:700 }
    .items .route-arrow{ color:#64748b; margin:2px 0; line-height:1 }
    .items .spec{ font-size:9px; color:#555 }

    .row-nt{ width:100%; border-collapse:collapse; table-layout:fixed; margin:8px 0 6px }
    .row-nt td{ vertical-align:top }
    .row-nt .words-cell{ width:58%; vertical-align:bottom }
    .row-nt .totals-cell{ width:42% }

    .totals{ width:100%; border-collapse:collapse; table-layout:fixed }
    .totals td{ padding:4px 5px; font-size:10px; border:1px solid #cfd8dc }
    .totals .lbl{ width:28.57%; text-align:left }
    .totals .val{ width:71.43%; text-align:right; white-space:nowrap }
    .totals .grand td{ font-weight:700; background:#2a6a3c; color:#ffffff; border-color:#2a6a3c }

    .words-box{ border-left:3px solid #022c22; margin-right:14px; padding:2px 0 2px 8px; line-height:1.45 }
    .words-box + .words-box{ margin-top:6px }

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
      color: #eceff1;
      transform: rotate(-35deg);
      z-index: -1;
    }
  </style>
</head>
<body>
<div class="footer">
  <hr style="border:none; border-top:1px solid #000;">
  <div><strong>{{ $brand->companyName() }}</strong> · {{ $brand->footerAddress() }}</div>
  <div>{{ $t['phone'] }} {{ $brand->phone() }} · Fax {{ $brand->fax() }} · {{ $brand->website() }}</div>
</div>
@if(filled($stamp))
  <div class="watermark">{{ $stamp }}</div>
@endif

<div class="content">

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
          <div class="form-title">{{ mb_strtoupper($t['title']) }}</div>
        </td>
      </tr>
    </table>
  </div>

  <table class="refrow">
    <tr>
      <td style="width:60%">{{ $t['poNumber'] }} : <strong>{{ $number }}</strong></td>
      <td class="refright" style="width:40%">
        @if(filled($document['issued_at']))
          {{ $t['issuedAt'] }} : <strong>{{ $document['issued_at'] }}</strong>
        @endif
      </td>
    </tr>
  </table>

  <table class="parties">
    <tr>
      <td class="party">
        <div class="party-label">{{ mb_strtoupper($t['buyer']) }}</div>
        <div class="party-name">{{ mb_strtoupper($brand->companyName()) }}</div>
        <div>{{ $brand->footerAddress() }}</div>
        <div>{{ $brand->footerAddressArea() }}</div>
      </td>
      <td class="party">
        <div class="party-label">{{ mb_strtoupper($t['transporter']) }}</div>
        <div class="party-name">{{ mb_strtoupper((string) $document['transporter']['company_name']) }}</div>
        @if(filled($document['transporter']['address']))
          <div>{{ $document['transporter']['address'] }}</div>
        @endif
        @if(filled($document['transporter']['phone']))
          <div>{{ $t['phone'] }} {{ $document['transporter']['phone'] }}</div>
        @endif
      </td>
      <td class="party party-last">
        <div class="party-label">{{ mb_strtoupper($t['delivery']) }}</div>
        <table class="mini-kv">
          <tr>
            <td class="lbl">{{ $t['mode'] }}</td>
            <td class="colon">:</td>
            <td>{{ $typeLabel }}</td>
          </tr>
          <tr>
            <td class="lbl">{{ $t['plan'] }}</td>
            <td class="colon">:</td>
            <td>{{ $document['delivery_plan']['number'] }}</td>
          </tr>
          <tr>
            <td class="lbl">{{ $t['planDate'] }}</td>
            <td class="colon">:</td>
            <td>{{ filled($document['delivery_plan']['planned_date']) ? \Carbon\Carbon::parse($document['delivery_plan']['planned_date'])->format('d M Y') : '-' }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="items">
    <thead>
      <tr>
        <th style="width:34%">{{ $t['colRoute'] }}</th>
        <th style="width:24%">{{ $t['colOrder'] }}</th>
        <th style="width:12%">{{ $t['colQty'] }}</th>
        <th style="width:14%">{{ $t['colRate'] }}</th>
        <th style="width:16%">{{ $t['colSubtotal'] }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse($groups as $group)
        @foreach($group['rows'] as $row)
          <tr>
            @if($loop->first)
              <td rowspan="{{ count($group['rows']) }}" class="route">
                <div class="spec">{{ $t['origin'] }}</div>
                <div class="route-name">{{ $group['origin'] }}</div>
                @if(filled($group['origin_address']))
                  <div class="spec">{{ $group['origin_address'] }}</div>
                @endif
                <div class="route-arrow">&#8595;</div>
                <div class="spec">{{ $t['destination'] }}</div>
                @foreach($destination as $part)
                  <div @if($loop->first) class="route-name" @else class="spec" @endif>{{ $part }}</div>
                @endforeach
                @if($destination->isEmpty())
                  <div class="route-name">-</div>
                @endif
              </td>
            @endif
            <td>{{ $row['number'] }}</td>
            <td class="num">{{ $qty($row['volume']) }}</td>
            <td class="num">{{ $rupiah($row['rate']) }}</td>
            <td class="num">{{ $rupiah($row['subtotal']) }}</td>
          </tr>
        @endforeach
      @empty
        <tr><td colspan="5" class="t-center">{{ $t['noLines'] }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <table class="row-nt">
    <tr>
      <td class="words-cell">
        @if(filled($document['notes']))
          <div class="words-box"><strong>{{ $t['notes'] }}:</strong><br>{{ $document['notes'] }}</div>
        @endif
        @if(filled($amountInWords))
          <div class="words-box"><strong>{{ $t['words'] }}:</strong><br><em>{{ $amountInWords }}</em></div>
        @endif
      </td>
      <td class="totals-cell">
        <table class="totals">
          <tr><td class="lbl">{{ $t['totalVolume'] }}</td><td class="val">{{ $qty($totalVolume) }}</td></tr>
          <tr><td class="lbl">{{ $t['subtotal'] }}</td><td class="val">{{ $rupiah($document['subtotal']) }}</td></tr>
          @if ($showPpn ?? true)
          <tr><td class="lbl">{{ $t['tax'] }} {{ $ppnPct }}%</td><td class="val">{{ $rupiah($document['ppn_amount']) }}</td></tr>
          @endif
          <tr class="grand"><td class="lbl">{{ $t['grand'] }}</td><td class="val">{{ $rupiah($document['total']) }}</td></tr>
        </table>
      </td>
    </tr>
  </table>

</div>

</body>
</html>
