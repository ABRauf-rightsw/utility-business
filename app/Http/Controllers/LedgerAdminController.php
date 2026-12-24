<?php

namespace App\Http\Controllers;

use App\Models\LedgerConfig;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LedgerAdminController
{
    public function index(Request $r)
    {
        $search = $r->validate(['q' => 'nullable|string|max:120'])['q'] ?? '';
        $global = LedgerConfig::findOrFail(1);
        $plans = SubscriptionPlan::all();
        $usage = DB::table('ledger_accounts')->selectRaw('count(*) as accounts,count(distinct tenant_id) as businesses')->first();
        $usage->entries = DB::table('ledger_entries')->count();
        $businesses = Tenant::when($search !== '', fn ($q) => $q->where('name', 'like', "%$search%"))->orderBy('id')->paginate(15)->withQueryString();

        return view('digital.admin', compact('plans', 'businesses', 'usage', 'global'));
    }

    public function update(Request $r)
    {
        $rules = $r->validate(['enabled' => 'sometimes|boolean', 'exports' => 'sometimes|boolean', 'reports' => 'sometimes|boolean', 'customer' => 'required|integer|min:0|max:100000000', 'vendor' => 'required|integer|min:0|max:100000000', 'monthly' => 'required|integer|min:0|max:100000000']);
        foreach (['enabled', 'exports', 'reports'] as $key) {
            $rules[$key] = $r->boolean($key);
        }
        $type = $r->route('scope');
        $target = match ($type) {
            'global' => LedgerConfig::findOrFail(1),'plan' => SubscriptionPlan::findOrFail($r->route('id')),'business' => Tenant::findOrFail($r->route('id'))
        };
        $key = $type === 'global' ? 'rules' : 'ledger_access';
        $target->$key = $rules;
        $target->save();

        return back()->with('notice', 'Digital Khata access updated.');
    }
}
