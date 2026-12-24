@can('ledgerRemind',$tenant)
@if($person->active && ($person->whatsapp||$person->phone) && ($person->side==='customer'||isset($statement)) && (isset($confirmation)||isset($statement)||$person->balance>0))
<form class="dk-whatsapp" target="_blank" rel="noopener" method="post" action="{{$base}}/account/{{$person->id}}/message" data-recipient="{{$person->name}} · +{{$person->whatsapp?:$person->phone}}">@csrf
@if(isset($confirmation))<input type="hidden" name="payment" value="{{$confirmation}}">@elseif(isset($statement))<input type="hidden" name="statement" value="1">@endif
<button class="link">{{isset($confirmation)?'Confirm via WhatsApp':(isset($statement)?'Share balance':'Remind via WhatsApp')}}</button></form>
@endif
@endcan
