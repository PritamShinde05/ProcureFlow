<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private readonly BudgetService $budgetService) {}

    public function index(): View
    {
        $this->authorize('viewAny', Department::class);

        $departments = Department::orderBy('name')->paginate(25);
        $budgets = [];
        foreach ($departments as $dept) {
            $budgets[$dept->id] = $this->budgetService->summary($dept);
        }

        return view('admin.departments.index', compact('departments', 'budgets'));
    }

    public function create(): View
    {
        $this->authorize('create', Department::class);

        return view('admin.departments.create');
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Department::class);

        Department::create($request->validated());

        return redirect()->route('admin.departments.index')->with('success', 'Department created.');
    }

    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        $budget = $this->budgetService->summary($department);
        $editHistory = AuditLog::where('auditable_type', Department::class)
            ->where('auditable_id', $department->id)
            ->with('user')
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.departments.edit', compact('department', 'budget', 'editHistory'));
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $department->update($request->validated());

        return redirect()->route('admin.departments.index')->with('success', 'Department budget and threshold updated.');
    }
}
