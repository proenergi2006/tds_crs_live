<!DOCTYPE html>
<html lang="id">
@php
  $t = [
    'title'       => 'Surat Jalan',
    'doNumber'    => 'Nomor Surat Jalan',
    'departedAt'  => 'Tanggal Berangkat',
    'sender'      => 'Pengirim',
    'transporter' => 'Transportir',
    'delivery'    => 'Pengiriman',
    'receiver'    => 'Tujuan',
    'order'       => 'Sales Order',
    'customerPo'  => 'PO pelanggan',
    'customer'    => 'Customer',
    'sequence'    => 'Pengiriman Ke',
    'unit'        => 'Unit',
    'driver'      => 'Sopir',
    'phone'       => 'Tel.',
    'colNo'       => 'No',
    'colProduct'  => 'Produk',
    'colSize'     => 'Ukuran',
    'colVolume'   => 'Volume Muat (m³)',
    'signSender'  => 'Pengirim',
    'signDriver'  => 'Sopir',
    'signReceiver'=> 'Penerima',
    'receiptTitle'  => 'Diisi Penerima',
    'receiptVolume' => 'Volume diterima (m³)',
    'receiptTime'   => 'Tanggal & jam terima',
    'receiptName'   => 'Nama penerima',
    'receiptNotes'  => 'Catatan',
  ];

  $qty   = fn ($n) => number_format((float) $n, 2, ',', '.');
  $title = count($pages) === 1 ? $t['title'] . ' ' . $pages[0]['document']['number'] : $t['title'];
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

    .page-next{ page-break-before:always }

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

    .parties{ width:100%; border-collapse:collapse; margin-bottom:8px }
    .parties td{ vertical-align:top; padding-right:10px }
    .party-label{ font-size:9px; font-weight:700; color:#64748b; letter-spacing:.06em; margin-bottom:2px }
    .party-name{ font-weight:700 }

    .mini-kv{ width:100%; border-collapse:collapse }
    .mini-kv td{ padding:2px 4px 2px 0; vertical-align:top; font-size:10px; text-align:left }
    .mini-kv .lbl{ color:#555 }
    .mini-kv .colon{ width:8px }

    .items{ width:100%; border-collapse:collapse; margin:6px 0 4px }
    .items th{ background:#2a6a3c; color:#ffffff; border:1px solid #2a6a3c; padding:4px 5px; font-size:9px; text-align:center }
    .items td{ border:1px solid #cfd8dc; padding:4px 5px; vertical-align:top; font-size:10px }
    .items .num{ text-align:right; white-space:nowrap }

    .field-label{ color:#555; margin-top:3px }
    .write-field{ height:26px; border-bottom:1px solid #555 }
    .write-line{ display:inline-block; width:140px; height:15px; border-bottom:1px solid #555 }

    .receipt{ width:100%; border-collapse:collapse; margin-top:14px }
    .receipt th{ border:1px solid #cfd8dc; background:#eceff1; padding:4px 6px; font-size:9px; text-align:left }
    .receipt td{ border:1px solid #cfd8dc; padding:0 6px; height:26px; vertical-align:middle; font-size:10px }
    .receipt .lbl{ width:34% }
    .receipt .notes-space{ height:52px }

    .signatures{ width:100%; border-collapse:collapse; margin-top:24px }
    .signatures td{ width:33.33%; text-align:center; vertical-align:top; font-size:10px }
    .sign-space{ height:60px }
    .sign-line{ border-top:1px solid #222; margin:0 18px; padding-top:2px }

    .footer{
      position: absolute;
      left: 19mm;
      right: 19mm;
      bottom: -22mm;
      text-align: center;
      font-size: 9px;
    }
  </style>
</head>
<body>
@foreach($pages as $page)
@php
  ['document' => $document, 'brand' => $brand, 'logoLeft' => $logoLeft, 'logoRight' => $logoRight] = $page;
  $number = $document['number'];
@endphp
<div @class(['page-next' => ! $loop->first])>
  <div class="footer">
    <hr style="border:none; border-top:1px solid #000;">
    <div><strong>{{ $brand->companyName() }}</strong> · {{ $brand->footerAddress() }}</div>
    <div>{{ $t['phone'] }} {{ $brand->phone() }} · Fax {{ $brand->fax() }} · {{ $brand->website() }}</div>
  </div>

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
        <td style="width:60%">{{ $t['doNumber'] }} : <strong>{{ $number }}</strong></td>
        <td class="refright" style="width:40%">
          {{ $t['departedAt'] }} :
          @if(filled($document['dispatched_at']))
            <strong>{{ $document['dispatched_at'] }}</strong>
          @else
            <span class="write-line">&nbsp;</span>
          @endif
        </td>
      </tr>
    </table>

    <table class="parties">
      <tr>
        <td style="width:26%">
          <div class="party-label">{{ mb_strtoupper($t['sender']) }}</div>
          <div class="party-name">{{ mb_strtoupper($brand->companyName()) }}</div>
          @if(filled($document['origin']['name']))
            <div>{{ $document['origin']['name'] }}</div>
          @endif
        </td>
        <td style="width:34%">
          <div class="party-label">{{ mb_strtoupper($t['transporter']) }}</div>
          <div class="party-name">{{ mb_strtoupper((string) $document['transporter']['company_name']) }}</div>
          <div class="field-label">{{ $t['unit'] }}</div>
          @if(filled($document['unit']['label']))
            <div>{{ $document['unit']['label'] }}</div>
          @else
            <div class="write-field">&nbsp;</div>
          @endif
          <div class="field-label">{{ $t['driver'] }}</div>
          @if(filled($document['driver']['name']))
            <div>{{ $document['driver']['name'] }}</div>
          @else
            <div class="write-field">&nbsp;</div>
          @endif
        </td>
        <td style="width:40%">
          <div class="party-label">{{ mb_strtoupper($t['delivery']) }}</div>
          <table class="mini-kv">
            <tr>
              <td class="lbl">{{ $t['customer'] }}</td>
              <td class="colon">:</td>
              <td>{{ $document['customer']['company_name'] }}</td>
            </tr>
            <tr>
              <td class="lbl">{{ $t['receiver'] }}</td>
              <td class="colon">:</td>
              <td>{{ $document['destination']['site_name'] }}@if(filled($document['destination']['address'])), {{ $document['destination']['address'] }}@endif</td>
            </tr>
            <tr>
              <td class="lbl">{{ $t['order'] }}</td>
              <td class="colon">:</td>
              <td>{{ $document['sales_order']['number'] }}@if(filled($document['sales_order']['customer_po_number'])) / {{ $t['customerPo'] }} {{ $document['sales_order']['customer_po_number'] }}@endif</td>
            </tr>
            <tr>
              <td class="lbl">{{ $t['sequence'] }}</td>
              <td class="colon">:</td>
              <td>{{ $document['trip_no'] }}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <table class="items">
      <thead>
        <tr>
          <th style="width:8%">{{ $t['colNo'] }}</th>
          <th style="width:42%">{{ $t['colProduct'] }}</th>
          <th style="width:25%">{{ $t['colSize'] }}</th>
          <th style="width:25%">{{ $t['colVolume'] }}</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="t-center">1</td>
          <td>{{ $document['product']['name'] ?? '-' }}</td>
          <td>{{ $document['product']['size'] ?? '-' }}</td>
          <td class="num">{{ $qty($document['volume']) }}</td>
        </tr>
      </tbody>
    </table>

    <table class="receipt">
      <tr>
        <th colspan="2">{{ mb_strtoupper($t['receiptTitle']) }}</th>
      </tr>
      <tr>
        <td class="lbl">{{ $t['receiptVolume'] }}</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td class="lbl">{{ $t['receiptTime'] }}</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td class="lbl">{{ $t['receiptName'] }}</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td class="lbl">{{ $t['receiptNotes'] }}</td>
        <td class="notes-space">&nbsp;</td>
      </tr>
    </table>

    <table class="signatures">
      <tr>
        <td>
          <div>{{ $t['signSender'] }}</div>
          <div class="sign-space"></div>
          <div class="sign-line">&nbsp;</div>
        </td>
        <td>
          <div>{{ $t['signDriver'] }}</div>
          <div class="sign-space"></div>
          <div class="sign-line">
            @if(filled($document['driver']['name']))
              {{ $document['driver']['name'] }}
            @else
              &nbsp;
            @endif
          </div>
        </td>
        <td>
          <div>{{ $t['signReceiver'] }}</div>
          <div class="sign-space"></div>
          <div class="sign-line">&nbsp;</div>
        </td>
      </tr>
    </table>

  </div>
</div>
@endforeach

</body>
</html>
