<fieldset class="capture">
<legend><i data-lucide="hand-coins"></i>Customer payment</legend>
<div class="capture-grid">
<label>Payment status<select name="mode" required>
@if(!$bill)<option value="later">Record later</option>@else<option value="">Choose status</option>@endif
@foreach(['full'=>'Paid in full','partial'=>'Partial payment','credit'=>'Credit / Udhaar'] as $key=>$label)
@if($key!=='credit' || $bill?->balance_minor===null)<option value="{{$key}}" @selected(old('mode')===$key)>{{$label}}</option>@endif
@endforeach</select></label>
<label class="method">Received via<select name="method">@foreach(\App\Models\InvoicePayment::METHODS as $key=>$label)<option value="{{$key}}" @selected(old('method')===$key)>{{$label}}</option>@endforeach</select></label>
<label class="partial">Amount received ({{$tenant->currency}})<input type="number" step=".01" min=".01" name="amount" value="{{old('amount')}}" inputmode="decimal"></label>
@if(!$bill?->due_on)<label class="due">Balance due on<input type="date" min="{{$bill?->issued_on??now($tenant->timezone)->toDateString()}}" name="due_on" value="{{old('due_on')}}"></label>@endif
@if($bill)<label class="method">Received on<input type="date" name="received_on" min="{{$bill->issued_on}}" max="{{now($tenant->timezone)->toDateString()}}" value="{{old('received_on',now($tenant->timezone)->toDateString())}}"></label>@endif
</div>
<p>Full payment records the remaining amount. Credit records a balance without a payment.</p>
</fieldset>
