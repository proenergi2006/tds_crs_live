<!DOCTYPE html>
<html lang="en">
@php
  $t = [
    'title'      => 'Purchase Order',
    'poNumber'   => 'PO Number',
    'poDate'     => 'PO Date',
    'buyer'      => 'Buyer',
    'supplier'   => 'Supplier',
    'terminal'   => 'Terminal',
    'orderTerms' => 'Order Terms',
    'terms'      => 'Terms',
    'delivery'   => 'Delivery Date',
    'taxable'    => 'Supplier is taxable',
    'yes'        => 'Yes',
    'colNo'      => 'No',
    'colItem'    => 'Item',
    'colQty'     => 'Quantity',
    'colPrice'   => 'Unit Price',
    'colTotal'   => 'Total Price',
    'colTaxCode' => 'Tax Code',
    'colTax'     => 'Tax Amount',
    'noItems'    => 'No items',
    'subtotal'   => 'Sub Total',
    'tax'        => 'Tax',
    'grand'      => 'Total Order',
    'words'      => 'In words',
    'approvedBy' => 'Approved by,',
    'ceoTitle'   => 'Chief Executive Officer',
    'acceptedBy' => 'Accepted by,',
    'supplierRole' => 'Director / Authorized Representative',
    'date'       => 'Date',
    'termsTitle' => 'Purchase Terms & Conditions:',
    'phone'      => 'Tel.',
    'eApproved'  => 'Electronically approved via system',
  ];

  $hasTerms   = filled($termsHtml) || count($termsLines) > 0;
  $rupiah     = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
  $items        = $po->items;
  $supplierName = $po->supplier?->name;
  $paymentTerm  = \App\Enums\PoSupplierPaymentTerm::tryFrom((string) $po->payment_term)?->label() ?? $po->payment_term;
  $termsLabel   = filled($paymentTerm) && $po->payment_term_days > 0 ? $paymentTerm . ' ' . $po->payment_term_days : $paymentTerm;
@endphp
<head>
  <meta charset="UTF-8">
  <title>{{ $t['title'] }} {{ $documentNumber }}</title>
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
    .items .spec{ font-size:9px; color:#555 }

    .row-nt{ width:100%; border-collapse:collapse; margin:8px 0 6px }
    .row-nt td{ vertical-align:top }

    .totals{ width:100%; border-collapse:collapse; table-layout:fixed }
    .totals td{ padding:4px 5px; font-size:10px; border:1px solid #cfd8dc }
    .totals .lbl{ width:41.86%; text-align:left }
    .totals .val{ width:58.14%; text-align:right; white-space:nowrap }
    .totals .grand td{ font-weight:700; background:#2a6a3c; color:#ffffff; border-color:#2a6a3c }

    .row-nt td.words-cell{ vertical-align:bottom; padding:0 14px 0 0 }
    .words-box{ border-left:3px solid #022c22; padding:2px 0 2px 8px; line-height:1.45 }

    .sigrow{ width:100%; border-collapse:collapse; margin-top:16px }
    .sigrow td{ vertical-align:top; padding-right:10px }
    .sigrow td:last-child{ padding-right:0 }
    .sig-name{ font-weight:700; text-decoration:underline }
    .qr{ width:17mm; height:17mm; margin-top:1mm }
    .signspace{ height:16mm }
    .small{ font-size:9px }


    .footer{
      position: fixed;
      left: 19mm;
      right: 19mm;
      bottom: -22mm;
      text-align: center;
      font-size: 9px;
    }
    .terms-head{ font-weight:700; font-size:10px; margin:12px 0 0; padding-bottom:2px; border-bottom:1px solid #cfd8dc }
    .terms{ margin-top:1.5mm; text-align:justify; line-height:1.45; font-size:10px }
    .terms-line{ margin-bottom:1mm; text-align:justify; display:block }
    .terms p{ margin:0 0 1mm }
    .terms ul, .terms ol{ margin:0 0 1mm; padding-left:6mm }
    .terms li{ margin-bottom:0.5mm }
    .e-approved{ font-size:9px; color:#64748b; font-style:italic }
    .watermark{
      position: fixed;
      top: 70mm;
      left: 10mm;
      width: 100%;
      text-align: center;
      font-size: 110px;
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
  <div>{{ $t['phone'] }} {{ $brand->phone() }} · Fax {{ $brand->fax() }} · <a href="https://{{ $brand->website() }}" target="_blank" rel="noopener noreferrer">{{ $brand->website() }}</a></div>
</div>
@unless($isApproved)
  <div class="watermark">DRAFT</div>
@endunless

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
      <td style="width:60%">{{ $t['poNumber'] }} : <strong>{{ $documentNumber }}</strong></td>
      <td class="refright" style="width:40%">
        @if(filled($poDate))
          {{ $t['poDate'] }} : <strong>{{ $poDate }}</strong>
        @endif
      </td>
    </tr>
  </table>

  <table class="parties">
    <tr>
      <td style="width:38%">
        <div class="party-label">{{ mb_strtoupper($t['buyer']) }}</div>
        <div class="party-name">{{ mb_strtoupper($brand->companyName()) }}</div>
        <div>{{ $brand->footerAddress() }}</div>
        <div>{{ $brand->footerAddressArea() }}</div>
      </td>
      <td style="width:34%">
        <div class="party-label">{{ mb_strtoupper($t['supplier']) }}</div>
        @if(filled($supplierName))
          <div class="party-name">{{ mb_strtoupper($supplierName) }}</div>
        @endif
        @if(filled($po->terminal?->nama_terminal))
          <div>{{ $t['terminal'] }} : {{ $po->terminal->nama_terminal }}</div>
        @endif
      </td>
      <td style="width:28%">
        <div class="party-label">{{ mb_strtoupper($t['orderTerms']) }}</div>
          <table class="mini-kv">
            @if(filled($termsLabel))
              <tr>
                <td class="lbl">{{ $t['terms'] }}</td>
                <td class="colon">:</td>
                <td>{{ $termsLabel }}</td>
              </tr>
            @endif
            <tr>
              <td class="lbl">{{ $t['delivery'] }}</td>
              <td class="colon">:</td>
              <td></td>
            </tr>
            <tr>
              <td class="lbl">{{ $t['taxable'] }}</td>
              <td class="colon">:</td>
              <td>{{ $t['yes'] }}</td>
            </tr>
          </table>
      </td>
    </tr>
  </table>

  <table class="items">
    <thead>
      <tr>
        <th style="width:5%">{{ $t['colNo'] }}</th>
        <th style="width:26%">{{ $t['colItem'] }}</th>
        <th style="width:11%">{{ $t['colQty'] }}</th>
        <th style="width:15%">{{ $t['colPrice'] }}</th>
        <th style="width:18%">{{ $t['colTotal'] }}</th>
        <th style="width:9%">{{ $t['colTaxCode'] }}</th>
        <th style="width:16%">{{ $t['colTax'] }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $it)
        @php
          $produk    = optional($it->product);
          $taxAmount = (float) ($it->tax_amount ?? 0);
          $subParts  = [];
          if (filled(optional($produk->jenis)->nama)) {
            $subParts[] = $produk->jenis->nama;
          }
          if (filled(optional($produk->ukuran)->nama_ukuran)) {
            $subParts[] = trim($produk->ukuran->nama_ukuran . ' ' . (optional($produk->ukuran->satuan)->nama_satuan ?? ''));
          }
        @endphp
        <tr>
          <td class="t-center">{{ $loop->iteration }}</td>
          <td>
            <strong>{{ $produk->nama_produk ?? '-' }}</strong>
            @if($subParts)
              <div class="spec">{{ implode(' · ', $subParts) }}</div>
            @endif
          </td>
          <td class="num">{{ number_format((float) $it->volume, 2, ',', '.') }}</td>
          <td class="num">{{ $rupiah($it->unit_price) }}</td>
          <td class="num">{{ $rupiah($it->amount) }}</td>
          <td class="t-center">{{ filled($it->tax_code) ? $it->tax_code : '-' }}</td>
          <td class="num">{{ $taxAmount > 0 ? $rupiah($taxAmount) : '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="t-center">{{ $t['noItems'] }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <table class="row-nt">
    <tr>
      <td class="words-cell" style="width:57%">
        @if(filled($amountInWords))
          <div class="words-box"><strong>{{ $t['words'] }}:</strong><br><em>{{ $amountInWords }}</em></div>
        @endif
      </td>
      <td style="width:43%">
        <table class="totals">
          <tr><td class="lbl">{{ $t['subtotal'] }}</td><td class="val">{{ $rupiah($po->subtotal) }}</td></tr>
          <tr><td class="lbl">{{ $t['tax'] }}</td><td class="val">{{ $rupiah($po->ppn_amount) }}</td></tr>
          <tr class="grand"><td class="lbl">{{ $t['grand'] }}</td><td class="val">{{ $rupiah($po->total) }}</td></tr>
        </table>
      </td>
    </tr>
  </table>

  @if($hasTerms)
    <div class="terms-head">{{ $t['termsTitle'] }}</div>
    <div class="terms">
      @if(filled($termsHtml))
        {!! $termsHtml !!}
      @else
        @foreach($termsLines as $line)
          <div class="terms-line">{{ $line }}</div>
        @endforeach
      @endif
    </div>
  @endif

  @include('po-supplier.partials.purchase-order-signature')

</div>

</body>
</html>
