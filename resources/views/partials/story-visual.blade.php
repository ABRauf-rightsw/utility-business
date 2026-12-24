@if($step===0)
<div class="panel visual-card glass stack-back">
<div class="vhead"><div><span class="eyebrow">Stock history</span><b>Rice · loose</b></div><x-status value="Tracked" tone="success"/></div>
<div class="count-big"><span data-count-from="1000" data-count-to="990">990</span> <small>kg available</small></div>
<div class="ledger-rows">
<div><b>Opening count</b><span class="plus">+1,000 kg</span><span>1,000 kg</span></div>
<div><b>INV-000001</b><span class="minus">−10 kg</span><span>990 kg</span></div>
</div>
<p class="hint">Example from the stock tracking guide.</p>
</div>
@elseif($step===1)
<div class="panel visual-card glass stack-back">
<div class="vhead"><div class="actions" style="gap:10px"><img src="/mark.svg" width="30" height="30" alt=""><div><span class="eyebrow">Invoice</span><b>INV-000001</b></div></div><x-status value="Paid" tone="success"/></div>
<div class="card-mini" style="padding:0">
<div class="line-item"><span>Rice · 2.5 kg × 320</span><b>800.00</b></div>
<div class="line-item"><span>Packets · 2 × 60</span><b>120.00</b></div>
<div class="sum"><small class="subtle">Total</small><strong>PKR <span data-count-from="0" data-count-to="920" data-decimals="2">920.00</span></strong></div>
</div>
<p class="hint">Example from the shop invoicing guide.</p>
</div>
@else
<div class="panel visual-card glass stack-back">
<div class="vhead"><div class="person"><span class="avatar">CA</span><div><b>Cashier</b><p class="hint">Employee access</p></div></div><x-status value="Active" tone="success"/></div>
<div>
@foreach(['Issue invoices and deduct stock'=>true,'View and print invoices'=>true,'Add products'=>false,'Edit products and adjust stock'=>false,'Delete products'=>false] as $label=>$on)
<div class="perm"><span>{{$label}}</span><span @class(['switch-ui','off'=>!$on]) aria-hidden="true"></span></div>
@endforeach
</div>
</div>
@endif
