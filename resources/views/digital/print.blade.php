<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Digital Khata</title><style>body{font:14px sans-serif}table{width:100%;border-collapse:collapse}td,th{padding:6px;border:1px solid #bbb;text-align:left;overflow-wrap:anywhere}tr{break-inside:avoid}@page{size:landscape}@media print{button{display:none}}</style><script defer src="/ledger-print.js"></script></head>
<body><button>Print</button>
@if($logo)<img width="68" src="{{$logo}}" alt="">@endif
@foreach($heading as $line)<p>{{$line}}</p>@endforeach
<table><thead><tr>@foreach($report['cols'] as $label)<th>{{$label}}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $row)<tr>@foreach($book->cells($row,$report) as $cell)<td>{{$cell}}</td>@endforeach</tr>@endforeach</tbody></table>
<h3>{{implode(' · ',$footer)}}</h3></body></html>
