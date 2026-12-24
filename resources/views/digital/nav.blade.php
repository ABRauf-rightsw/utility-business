<nav class="dk-nav no-print" aria-label="Digital Khata">
@can('ledgerDashboard',$tenant)<a href="{{$base}}">Overview</a>@endcan
@foreach($sides as $tab)<a href="{{$base}}/accounts/{{$tab}}">{{ucfirst($tab)}} Khata</a>@endforeach
@if($sides)<a href="{{$base}}/transactions">All transactions</a><a href="{{$base}}/reminders">Reminders</a>@endif
@if($rules['reports'])@can('ledgerReports',$tenant)<a href="{{$base}}/reports">Reports</a>@endcan @endif
@can('ledgerSettings',$tenant)<a href="{{$base}}/settings">Settings</a>@endcan
@can('collectPayments',$tenant)<a href="/workspace/{{$tenant->id}}/khata">Invoice collections ↗</a>@endcan
</nav>
@if(session('ledger_warning'))<div class="notice warn">{{session('ledger_warning')}}</div>@endif
