<x-layout title="Employees">
@php($base='/workspace/'.$tenant->id.'/employees')
<div class="page">
<x-page-head title="Employees" :eyebrow="$tenant->name" description="Assign sign-in credentials and choose exactly which tools each team member can use." :count="$employees->total()"><a href="{{$base}}/new" class="btn"><i data-lucide="user-plus"></i>Add employee</a></x-page-head>
<section class="panel sheet"><div class="scroll"><table><thead><tr><th>Employee</th><th>Status</th><th>Access</th><th class="num"><span class="sr-only">Actions</span></th></tr></thead>
<tbody>@forelse($employees as $member)<tr><td><div class="person"><span class="avatar">{{mb_substr($member->user->name,0,1)}}</span><div><b>{{$member->user->name}}</b><p>{{$member->user->email}}</p></div></div></td>
<td><x-status :value="$member->enabled?'Active':'Disabled'"/></td>
@php($granted=collect($member::ABILITIES)->filter(fn($label,$key)=>$member->allows($key)))
<td class="wrap-cell">@if($granted->isEmpty())<span class="subtle">No permissions</span>@else<div class="access-list" title="{{$granted->implode(' · ')}}">@foreach($granted as $label)<span>{{$label}}</span>@endforeach</div>@endif</td>
<td class="num"><a class="btn soft sm" href="{{$base}}/{{$member->id}}/edit"><i data-lucide="pencil"></i>Edit access</a></td></tr>
@empty<tr><td colspan="4" class="empty-cell"><x-empty icon="users" title="No employees yet">Add your first employee to assign access to this business.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($employees->hasPages())<div class="sheet-foot">{{$employees->links()}}</div>@endif</section></div></x-layout>
