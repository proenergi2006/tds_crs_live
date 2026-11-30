<table class="sigrow">
  <tr>
    <td>
      {{ $t['approvedBy'] }}<br>
      <strong>{{ mb_strtoupper($brand->companyName()) }}</strong>
      @if($qrBase64)
        <div><img src="{{ $qrBase64 }}" class="qr" alt="QR"></div>
      @else
        <div class="signspace"></div>
      @endif
      <span class="sig-name">{{ $signatoryName }}</span><br>
      {{ $t['ceoTitle'] }}
      @if($qrBase64)
        <br><span class="e-approved">{{ $t['eApproved'] }}</span>
      @endif
    </td>
    <td style="width:1%; white-space:nowrap">
      {{ $t['acceptedBy'] }}<br>
      @if(filled($supplierName))
        <strong>{{ mb_strtoupper($supplierName) }}</strong>
      @endif
      <div class="signspace"></div>
      (______________________________)<br>
      {{ $t['supplierRole'] }}<br>
      {{ $t['date'] }} : ____ / ____ / ________
    </td>
  </tr>
</table>
