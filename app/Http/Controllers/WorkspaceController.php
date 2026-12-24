<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Invoice;
use App\Models\Membership;
use App\Services\CompressedImages;
use App\Services\SalesReport;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WorkspaceController
{
    public function index(Request $request)
    {
        return view('dashboard', ['memberships' => Membership::with('tenant')->whereUserId($request->user()->id)->where('enabled', true)->paginate(20)]);
    }

    public function show(TenantContext $context)
    {
        $tenant = $context->member()->tenant;

        if (Gate::denies('viewSales', $tenant)) {
            return view('workspace', compact('tenant'));
        }
        $today = now($tenant->timezone);
        $start = $today->copy()->subDays(6);
        $daily = Invoice::where('is_sample', false)->whereBetween('issued_on', [$start->toDateString(), $today->toDateString()])->selectRaw('issued_on, sum(total_minor) as revenue')->groupBy('issued_on')->pluck('revenue', 'issued_on');
        $days = [];
        for ($day = $start; $day->lte($today); $day->addDay()) {
            $days[$day->format('D j')] = $daily[$day->toDateString()] ?? 0;
        }

        return view('workspace', compact('tenant', 'days') + (new SalesReport($tenant, '', 'week'))->dashboard(true));
    }

    public function sales(TenantContext $context)
    {
        $tenant = $context->member()->tenant;
        Gate::authorize('viewSales', $tenant);

        return view('sales', compact('tenant') + SalesReport::filters(request(), $tenant, 'month')->dashboard());
    }

    public function profile(TenantContext $context)
    {
        $tenant = $context->member()->tenant;
        Gate::authorize('manage', $tenant);

        return view('profile', compact('tenant'));
    }

    public function activity(TenantContext $context)
    {
        $tenant = $context->member()->tenant;
        Gate::authorize('viewActivity', $tenant);
        $history = Activity::with('actor:id,name')->latest('id')->paginate(20);

        return view('activity', compact('tenant', 'history'));
    }

    public function update(Request $request, TenantContext $context, CompressedImages $images)
    {
        Gate::authorize('manage', $context->member()->tenant);
        $data = $request->validate(['phone' => ['sometimes', 'required', 'string', 'max:32', 'regex:/^\+?[0-9 ()-]{7,32}$/'], 'address' => 'nullable|string|max:255', 'contact_email' => 'nullable|email|max:200', 'invoice_footer' => 'nullable|string|max:500', 'logo' => CompressedImages::RULE, 'name' => 'required|string|max:120', 'city' => 'required|string|max:100']);
        $images->replace($request->file('logo'), 'logo', function () use ($context, $data, $request) {
            return DB::transaction(function () use ($context, $data, $request) {
                $tenant = $context->member()->tenant()->lockForUpdate()->firstOrFail();
                Gate::authorize('manage', $tenant);
                $tenant->name = $data['name'];
                $tenant->city = $data['city'];
                foreach (['phone', 'address', 'contact_email', 'invoice_footer'] as $key) {
                    if (array_key_exists($key, $data)) {
                        $tenant->$key = $data[$key];
                    }
                }
                $tenant->save();
                $event = new Activity;
                $event->user_id = $request->user()->id;
                $event->action = 'Updated business profile';
                $event->save();

                return $tenant;
            });
        });

        return back()->with('notice', 'Business profile saved.');
    }
}
