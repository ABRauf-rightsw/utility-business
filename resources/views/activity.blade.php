<x-layout title="Activity log"><div class="page">
<x-page-head title="Activity log" :eyebrow="$tenant->name" description="Every invoice, stock and team change, with the member who made it."/>
<section class="panel sheet"><div class="scroll"><table><thead><tr><th>When · {{$tenant->timezone}}</th><th>Team member</th><th>Action</th></tr></thead><tbody>
@forelse($history as $row)<tr><td class="num" style="text-align:left">{{$row->created_at->timezone($tenant->timezone)->format('d M Y, H:i')}}</td><td><div class="person"><span class="avatar" style="width:28px;height:28px">{{mb_substr($row->actor->name,0,1)}}</span>{{$row->actor->name}}</div></td><td class="wrap-cell">{{$row->action}}</td></tr>@empty<tr><td colspan="3" class="empty-cell"><x-empty icon="scroll-text" title="No activity yet."/></td></tr>@endforelse
</tbody></table></div>@if($history->hasPages())<div class="sheet-foot">{{$history->links()}}</div>@endif</section></div></x-layout>
