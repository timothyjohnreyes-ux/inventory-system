<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display departments with search and sorting.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
        ];

        $sort = $request->input('sort', 'newest');

        if (! is_string($search)) {
            $search = null;
        }

        if (! is_string($sort) || ! array_key_exists($sort, $sortOptions)) {
            $sort = 'newest';
        }

        if (! is_string($status) || ! in_array($status, ['active', 'inactive'], true)) {
            $status = null;
        }

        $departments = Department::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status !== null, function ($query) use ($status) {
                $query->where('is_active', $status === 'active');
            })
            ->orderBy($sortOptions[$sort][0], $sortOptions[$sort][1])
            ->orderBy('id', $sortOptions[$sort][1])
            ->paginate(10)
            ->withQueryString();

        return view('departments.index', compact(
            'departments',
            'search',
            'sort',
            'status'
        ));
    }

    /**
     * Store a new department.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
            'code' => ['required', 'string', 'max:50', 'unique:departments,code'],
            'description' => ['nullable', 'string'],
        ]);

        $department = Department::create($validated);

        ActivityLogger::log(
            'created',
            "Department: {$department->name} ({$department->code}) was created.",
            'Department',
            $request->user()->name
        );

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Update an existing department.
     */
    public function update(
        Request $request,
        Department $department
    ): RedirectResponse {
        $wasActive = $department->is_active;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'name')->ignore($department->id),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('departments', 'code')->ignore($department->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $department->fill($validated);

        if (! $department->isDirty()) {
            return redirect()
                ->route('departments.index')
                ->with('info', 'No changes were made to the department.');
        }

        $department->save();

        $action = $wasActive !== $department->is_active
            ? ($department->is_active ? 'activated' : 'deactivated')
            : 'updated';

        ActivityLogger::log(
            $action,
            "Department: {$department->name} ({$department->code}) was {$action}.",
            'Department',
            $request->user()->name
        );

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Activate or deactivate a department.
     */
    public function toggleStatus(Request $request, Department $department): RedirectResponse
    {
        $department->update([
            'is_active' => ! $department->is_active,
        ]);

        $action = $department->is_active
            ? 'activated'
            : 'deactivated';

        ActivityLogger::log(
            $action,
            "Department: {$department->name} ({$department->code}) was {$action}.",
            'Department',
            $request->user()->name
        );

        return redirect()
            ->route('departments.index')
            ->with('success', "Department {$action} successfully.");
    }
}
