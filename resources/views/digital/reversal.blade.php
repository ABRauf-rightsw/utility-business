<dialog class="dk-modal dk-reversal" id="reverse-{{$entry->id}}" aria-labelledby="reverse-title-{{$entry->id}}">
<form class="stack" method="post" action="{{$base}}/entries/{{$entry->id}}/reverse">
@csrf
<input type="hidden" name="request_key" value="{{Str::uuid()}}">
<div class="between">
<div>
<span class="eyebrow">Entry #{{$entry->id}} · {{$entry->posted_on}}</span>
<h2 id="reverse-title-{{$entry->id}}">{{$entry->kind==='opening'?'Reverse opening balance':'Correct or reverse entry'}}</h2>
</div>
<button class="btn soft sm" type="button" data-close aria-label="Close"><i data-lucide="x"></i></button>
</div>
<div class="dk-preview">
<div class="between"><span>{{$entry->account->name}}</span><strong>{{$money($entry->delta)}}</strong></div>
<small>{{ucfirst($entry->kind)}} · {{$entry->description}}</small>
</div>
<label>Reason for reversal<textarea name="reason" required maxlength="500" rows="2" placeholder="Explain what needs to change"></textarea></label>
@if($entry->kind!=='opening')
<label>Replacement amount ({{$tenant->currency}}, optional)<input name="corrected" inputmode="decimal" maxlength="16" placeholder="0.00"></label>
<label>New description (optional)<input name="corrected_description" maxlength="500" placeholder="Keep the original description"></label>
<small>Leave the amount blank to reverse only. A replacement keeps the original date.</small>
@else
<small>This adds a reversing entry. The original stays in the statement.</small>
@endif
<div class="dk-confirm">
<button type="button" class="btn soft" data-close>Cancel</button>
<button type="submit" class="btn danger-btn"><i data-lucide="undo-2"></i>Confirm reversal</button>
</div>
</form>
</dialog>
