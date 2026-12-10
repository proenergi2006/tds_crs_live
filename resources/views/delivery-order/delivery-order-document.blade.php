<!DOCTYPE html>
<html lang="en">
@php
  $heading = 'Delivery & Receipt Note';
  $title = count($pages) === 1 ? $heading . ' ' . $pages[0]['document']['number'] : $heading;
  $qty = fn ($n) => number_format((float) $n, 2);
  $or = fn ($value) => filled($value) ? $value : '-';
  $missingAddress = 'Alamat supplier belum diisi';
@endphp
<head>
  <meta charset="UTF-8">
  <title>{{ $title }}</title>
  <style>
    @page{
      margin: 10mm 12mm 19mm 12mm;
    }

    *{ box-sizing:border-box; padding:0 }
    body, div, p, table, hr{ margin:0 }
    body{ font-family: DejaVu Sans, Arial, sans-serif; font-size:9.5pt; color:#1d2420; line-height:1 }
    table{ width:100%; border-collapse:collapse }

    .page-next{ page-break-before:always }

    .header{ border-bottom:2px solid #1d2420 }
    .title{ height:44px; vertical-align:bottom; padding-bottom:8px; text-align:center; font-size:15pt; font-weight:bold; letter-spacing:.9pt; color:#1f4d33 }

    .meta{ margin-top:10px }
    .meta td{ background:#eceeed; padding:7px 10px; font-size:9pt }

    .t-right{ text-align:right }

    .parties{ margin-top:12px; table-layout:fixed }
    .party{ vertical-align:top }
    .gap{ padding-right:16px }
    .sec{ font-size:8pt; font-weight:bold; letter-spacing:.6pt; color:#4d6158; margin-bottom:6px }
    .sec-next{ margin-top:8px }
    .kv td{ font-size:9pt; line-height:1.15; vertical-align:top; padding:0 0 2px 0 }
    .kv .key{ white-space:nowrap; color:#5a6b63 }
    .kv .key-write{ vertical-align:bottom }
    .kv .danger{ color:#b91c1c }
    .write-field{ height:24px; border-bottom:1px solid #555 }

    .band{ margin-top:12px }
    .band td{ background:#e8eae9; color:#1d2420; padding:6px 10px; font-size:9pt; font-weight:bold; letter-spacing:.35pt; vertical-align:middle }
    .band .hint{ font-weight:normal; letter-spacing:0; font-size:7.5pt; color:#4a5550; text-align:right }

    .grid th{ background:#f1f4f2; color:#3d4a44; font-size:8pt; text-align:left; padding:4px 6px; border:1px solid #d6ddd9 }
    .grid td{ padding:5px 8px; border:1px solid #d6ddd9; vertical-align:top; font-size:9pt }
    .grid .t-right{ text-align:right }
    .grid .fill{ height:14px }
    .grid .size{ color:#6b7a73 }
    .fields{ margin-top:-1px }
    .fields .lbl{ width:24%; color:#3d4a44; background:#fafbfa }
    .fields .note{ height:28px }

    .clause{ font-size:7.8pt; font-style:italic; color:#4a5550; line-height:1.15; margin-top:10px; padding:8px 10px; background:#f6f7f6 }

    .sign{ margin-top:10px; table-layout:fixed }
    .sign th, .sign td{ width:33.33%; border:1px solid #d6ddd9; text-align:center; font-size:9pt }
    .sign th{ background:#f1f4f2; font-size:8pt; padding:5px }
    .sign .space{ height:50px; border-bottom:0 }
    .sign .name{ padding:4px; height:14px; border-top:0; border-bottom:0 }
    .sign .caption{ padding:4px; color:#5a6b63; font-size:8pt; border-top:0 }

    .footer{
      position: absolute;
      left: 0;
      right: 0;
      bottom: -13mm;
      text-align: center;
      font-size: 7.5pt;
    }
  </style>
</head>
<body>
@foreach($pages as $page)
@php
  ['document' => $document, 'brand' => $brand] = $page;
  ['transport' => $transport, 'origin' => $origin, 'ship_to' => $shipTo, 'product' => $product] = $document;

  $columns = [
    [
      'width' => '48%', 'keyWidth' => '82pt', 'gap' => true,
      'sections' => [
        'ORIGIN' => [
          ['Loading point', $origin['loading_point'] ?: $missingAddress],
        ],
        'TRANSPORT' => [
          ['Transporter', $transport['transporter']],
          ['Mode', $transport['mode']],
          ['Plate / Vessel', $transport['unit']],
          ['Driver / Captain', $transport['driver']],
        ],
      ],
    ],
    [
      'width' => '52%', 'keyWidth' => '66pt', 'gap' => false,
      'sections' => [
        'SHIP TO' => [
          ['Consignee', $or($shipTo['consignee'])],
          ['Address', $or($shipTo['address'])],
          ['Customer PO', $or($shipTo['customer_po_number'])],
          ['PIC', $or($shipTo['pic'])],
        ],
      ],
    ],
  ];
@endphp
<div @class(['page-next' => ! $loop->first])>
  <div class="footer">
    <hr style="border:none; border-top:1px solid #000;">
    <div><strong>{{ $brand->companyName() }}</strong> · {{ $brand->footerAddress() }}</div>
    <div>Tel. {{ $brand->phone() }} · Fax {{ $brand->fax() }} · {{ $brand->website() }}</div>
  </div>

  <table class="header">
    <tr>
      <td class="title">DELIVERY &amp; RECEIPT NOTE</td>
    </tr>
  </table>

  <table class="meta">
    <tr>
      <td>No. DO : <strong>{{ $document['number'] }}</strong></td>
      <td class="t-right">No. SJ : <strong>{{ $or($document['delivery_note_number']) }}</strong></td>
    </tr>
  </table>

  <table class="parties">
    <tr>
      @foreach($columns as $column)
        <td @class(['party', 'gap' => $column['gap']]) style="width:{{ $column['width'] }}">
          @foreach($column['sections'] as $section => $rows)
            <div @class(['sec', 'sec-next' => ! $loop->first])>{{ $section }}</div>
            <table class="kv">
              @foreach($rows as [$label, $value])
                <tr>
                  <td @class(['key', 'key-write' => blank($value)]) style="width:{{ $column['keyWidth'] }}">{{ $label }}</td>
                  @if(blank($value))
                    <td><div class="write-field">&nbsp;</div></td>
                  @elseif($value === $missingAddress)
                    <td class="danger"><strong>{{ $value }}</strong></td>
                  @else
                    <td>{{ $value }}</td>
                  @endif
                </tr>
              @endforeach
            </table>
          @endforeach
        </td>
      @endforeach
    </tr>
  </table>

  <table class="band">
    <tr>
      <td>A. LOADING</td>
      <td class="hint">Filled in at loading point</td>
    </tr>
  </table>
  <table class="grid">
    <tr>
      <th style="width:5%">No</th>
      <th style="width:51%">Product</th>
      <th class="t-right" style="width:22%">Planned volume (m³)</th>
      <th class="t-right" style="width:22%">Loaded volume (m³)</th>
    </tr>
    <tr>
      <td>1</td>
      <td>{{ $or($product['name']) }}@if(filled($product['size'])) <span class="size">· {{ $product['size'] }}</span>@endif</td>
      <td class="t-right">{{ $qty($document['planned_volume']) }}</td>
      <td class="t-right fill">@if($document['loaded_volume'] !== null){{ $qty($document['loaded_volume']) }}@endif</td>
    </tr>
  </table>
  <table class="grid fields">
    <tr>
      <td class="lbl">Loading date &amp; time</td>
      <td class="fill"></td>
    </tr>
    <tr>
      <td class="lbl">Departed date &amp; time</td>
      <td class="fill">{{ $document['dispatched_at'] }}</td>
    </tr>
    <tr>
      <td class="lbl">Loading note</td>
      <td class="note"></td>
    </tr>
  </table>

  <table class="band">
    <tr>
      <td>B. UNLOADING</td>
      <td class="hint">Filled in by consignee</td>
    </tr>
  </table>
  <table class="grid">
    <tr>
      <th style="width:5%">No</th>
      <th style="width:51%">Product</th>
      <th class="t-right" style="width:22%">Received volume (m³)</th>
      <th class="t-right" style="width:22%">Volume loss (m³)</th>
    </tr>
    <tr>
      <td>1</td>
      <td>{{ $or($product['name']) }}@if(filled($product['size'])) <span class="size">· {{ $product['size'] }}</span>@endif</td>
      <td class="fill"></td>
      <td></td>
    </tr>
  </table>
  <table class="grid fields">
    <tr>
      <td class="lbl">Received date &amp; time</td>
      <td class="fill"></td>
    </tr>
    <tr>
      <td class="lbl">Unloading note</td>
      <td class="note"></td>
    </tr>
  </table>

  <div class="clause">
    According to the joint measurement, the consignee agrees that the material complies with the specifications stated in the Purchase Order. This note serves as the basis for payment. All findings herein are final and conclusive; no claims will be accepted unless agreed upon in writing by both parties.
  </div>

  <table class="sign">
    <tr>
      <th>Prepared by</th>
      <th>Delivered by</th>
      <th>Received by</th>
    </tr>
    <tr>
      <td class="space"></td>
      <td class="space"></td>
      <td class="space"></td>
    </tr>
    <tr>
      <td class="name">{{ $preparedBy }}</td>
      <td class="name">{{ $transport['driver'] }}</td>
      <td class="name">&nbsp;</td>
    </tr>
    <tr>
      <td class="caption">{{ $brand->companyName() }}</td>
      <td class="caption">Driver / Captain</td>
      <td class="caption">{{ $or($shipTo['consignee']) }}</td>
    </tr>
  </table>
</div>
@endforeach

</body>
</html>
