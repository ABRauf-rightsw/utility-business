<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EmployeeController
{
    public function __construct(private TenantContext $context) {}

    private function owner(bool $lock = false): Tenant
    {
        $tenant = $this->context->member()->tenant;
        if ($lock) {
            $tenant = Tenant::lockForUpdate()->findOrFail($tenant->id);
            $this->context->resolve(auth()->id(), $tenant->id);
        }
        Gate::authorize('manage', $tenant);

        return $tenant;
    }

    private function employees(Tenant $tenant)
    {
        return Membership::whereTenantId($tenant->id)->whereRole('employee')->with('user');
    }

    public function index()
    {
        $tenant = $this->owner();
        $employees = $this->employees($tenant)->latest('id')->paginate(15);

        return view('employees', compact('tenant', 'employees'));
    }

    public function form(Request $request)
    {
        $tenant = $this->owner();
        $employee = $request->route('employee') ? $this->employees($tenant)->findOrFail($request->route('employee')) : null;

        return view('employee-form', compact('tenant', 'employee'));
    }

    public function save(Request $request)
    {
        $tenant = $this->owner();
        $id = $request->route('employee');
        if ($id !== null) {
            $this->employees($tenant)->findOrFail($id);
        }
        if ($request->has('email') && is_string($request->email)) {
            $request->merge(['email' => strtolower($request->email)]);
        }
        $data = $request->validate([
            'permissions' => 'sometimes|array|list',
            'permissions.*' => ['string', 'distinct', Rule::in(array_keys(Membership::ABILITIES))],
            'enabled' => 'required|boolean',
            'role' => 'prohibited', 'platform_role' => 'prohibited', 'tenant_id' => 'prohibited', 'user_id' => 'prohibited', 'membership_id' => 'prohibited', 'owner_provisioned' => 'prohibited',
        ] + ($id === null ? ['name' => 'required|string|max:120', 'email' => 'required|email|max:200|unique:users', 'password' => 'required|string|ascii|confirmed|min:12|max:72'] : ['email' => 'prohibited', 'password' => 'prohibited', 'name' => 'prohibited']));
        DB::transaction(function () use ($data, $id) {
            $tenant = $this->owner(true);
            if ($id === null) {
                $user = new User;
                $user->name = $data['name'];
                $user->email = strtolower($data['email']);
                $user->password = $data['password'];
                $user->save();
                $member = new Membership;
                $member->tenant_id = $tenant->id;
                $member->user_id = $user->id;
                $member->role = 'employee';
                $member->owner_provisioned = true;
            } else {
                $member = $this->employees($tenant)->lockForUpdate()->findOrFail($id);
            }
            $member->permissions = $data['permissions'] ?? [];
            $member->enabled = (bool) $data['enabled'];
            $member->save();
            $event = new Activity;
            $event->user_id = auth()->id();
            $event->action = ($id === null ? 'Created employee ' : ($member->enabled ? 'Updated access for ' : 'Disabled access for ')).$member->user->name;
            $event->save();
        });

        return redirect('/workspace/'.$tenant->id.'/employees')->with('notice', 'Employee access saved.');
    }
}
