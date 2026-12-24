<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Tenant;
use App\Services\CatalogSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PlatformController
{
    public function index(Request $request)
    {
        $search = $request->validate(['search' => 'nullable|string|max:150'])['search'] ?? '';
        $applications = Membership::with(['tenant', 'user'])->whereRole('owner');
        if ($search !== '') {
            $applications->where(fn ($query) => $query
                ->whereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', "%{$search}%"))
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%")));
        }

        return view('platform', [
            'counts' => Tenant::selectRaw('status,count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'expired' => Tenant::whereStatus('active')->where('expires_at', '<=', now())->count(),
            'applications' => $applications->latest('id')->paginate(20)->withQueryString(),
            'pages' => Gate::allows('publish') ? DB::table('pages')->orderBy('slug')->paginate(12, ['*'], 'cms')->withQueryString()->fragment('pages') : []]);
    }

    public function review(Request $request, Tenant $tenant)
    {
        $decision = $request->validate(['decision' => 'required|in:active,rejected,suspended'])['decision'];
        DB::transaction(function () use ($tenant, $decision, $request) {
            $row = Tenant::lockForUpdate()->findOrFail($tenant->id);
            abort_unless(match ($row->status) {
                'pending' => in_array($decision, ['active', 'rejected']),
                'active' => $decision === 'suspended',
                'suspended' => $decision === 'active' && $row->expires_at !== null,
                default => false
            }, 409);
            if ($decision === 'active') {
                abort_unless(Membership::whereTenantId($row->id)->whereRole('owner')->whereHas('user', fn ($q) => $q->whereNotNull('email_verified_at'))->exists(), 409);
                if ($row->status === 'pending') {
                    $row->expires_at = now()->addDays(14);
                    app(CatalogSchema::class)->provision($row);
                }
            }
            $row->status = $decision;
            $row->save();
            DB::table('activities')->insert(['tenant_id' => $row->id, 'user_id' => $request->user()->id, 'action' => 'Access changed to '.$decision, 'created_at' => now(), 'updated_at' => now()]);
        }, 3);

        return back()->with('notice', 'Access updated.');
    }

    public function edit(string $slug)
    {
        return view('edit', ['page' => DB::table('pages')->where('slug', $slug)->firstOrFail()]);
    }

    public function save(Request $request, string $slug)
    {
        $data = $request->validate(['body' => 'required|string|max:6000', 'mode' => 'required|in:draft,publish']);
        DB::table('pages')->where('slug', $slug)->update(($data['mode'] === 'draft' ? ['draft' => $data['body']] : ['draft' => null, 'body' => $data['body']]) + ['updated_at' => now()]);

        return back()->with('notice', $data['mode'] === 'draft' ? 'Draft saved.' : 'Page published.');
    }
}
