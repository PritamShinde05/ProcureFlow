<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrganizationSettingsRequest;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->hasRole(UserRole::ORG_ADMIN), 403);

        $organization = $request->user()->organization;
        $timezones = DateTimeZone::listIdentifiers();

        return view('admin.settings.edit', compact('organization', 'timezones'));
    }

    public function update(UpdateOrganizationSettingsRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole(UserRole::ORG_ADMIN), 403);

        $request->user()->organization->update($request->validated());

        return back()->with('success', 'Organization settings saved.');
    }
}
