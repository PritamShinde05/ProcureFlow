<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FailedJobController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole(UserRole::ORG_ADMIN), 403);

        $failedJobs = DB::table('failed_jobs')->orderByDesc('failed_at')->paginate(25);

        return view('admin.failed-jobs.index', compact('failedJobs'));
    }

    public function retry(Request $request, string $uuid): RedirectResponse
    {
        abort_unless($request->user()->hasRole(UserRole::ORG_ADMIN), 403);

        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('success', 'Failed job re-queued for execution.');
    }
}
