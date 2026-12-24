@php
$catalogs = [
    'Pharmacy' => ['Batch number|Expiry date|Pack size', [['Paracetamol 500mg', 'B-2291', '03/2027', '10 × 10'], ['Amoxicillin 250mg', 'A-1170', '11/2026', '12 caps']]],
    'Clothing' => ['Size|Fabric|Color', [['Cotton kurta', 'M', 'Lawn', 'White'], ['Denim jeans', '32', 'Denim', 'Blue']]],
    'Electronics' => ['Model|Serial number|Warranty', [['LED bulb 12W', 'LB-12', 'SN-04182', '1 year'], ['Power bank', 'PB-10K', 'SN-22719', '6 months']]],
    'Grocery' => ['Weight|Unit|Brand', [['Basmati rice', '5 kg', 'Bag', 'House brand'], ['Cooking oil', '1 L', 'Bottle', 'House brand']]],
];
@endphp
<div class="sample">
<label>Example catalog<select id="example">@foreach($catalogs as $name=>[$cols])<option value="{{$cols}}">{{$name}}</option>@endforeach</select></label>
<div class="columns" id="examples" aria-live="polite">@foreach(['Batch number','Expiry date','Pack size'] as $label)<div><i data-lucide="columns-3"></i><b>{{$label}}</b></div>@endforeach</div>
@foreach($catalogs as $name=>[$cols,$rows])
<div class="sample-table" data-example-table @if(!$loop->first) hidden @endif aria-label="Example {{strtolower($name)}} rows" role="table">
<div role="row"><span role="columnheader">Product</span>@foreach(explode('|',$cols) as $col)<span role="columnheader">{{$col}}</span>@endforeach</div>
@foreach($rows as $row)<div role="row">@foreach($row as $cell)<span role="cell">{{$cell}}</span>@endforeach</div>@endforeach
</div>
@endforeach
<p class="hint">Example rows only. Your own fields appear as columns in your catalog.</p>
</div>
