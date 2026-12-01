<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');
        $status = $request->input('status');

        $users = User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, ['admin', 'staff', 'viewer'], true), function ($query) use ($role) {
                $query->where('role', $role);
            })
            ->when(in_array($status, ['active', 'inactive'], true), function ($query) use ($status) {
                $query->where('is_active', $status === 'active');
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact(
            'users',
            'search',
            'role',
            'status'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return redirect()->route('users.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'role' => [
                'required',
                Rule::in([
                    User::ROLE_ADMIN,
                    User::ROLE_STAFF,
                    User::ROLE_VIEWER,
                ]),
            ],

            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],

            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            'created',
            "User account: {$user->name} ({$user->email}) was created with role {$user->role}.",
            'User',
            $request->user()->name
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User {$user->name} created successfully!");
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return redirect()->route('users.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'role' => [
                'required',
                Rule::in([
                    User::ROLE_ADMIN,
                    User::ROLE_STAFF,
                    User::ROLE_VIEWER,
                ]),
            ],

            'is_active' => ['required', 'boolean'],

            'password' => [
                'nullable',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ]);

        // Prevent Admin from deactivating their own account.
        if (
            $request->user()->id === $user->id &&
            ! $request->boolean('is_active')
        ) {
            return back()->withErrors([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        // Prevent Admin from removing their own Admin role.
        if (
            $request->user()->id === $user->id &&
            $validated['role'] !== User::ROLE_ADMIN
        ) {
            return back()->withErrors([
                'role' => 'You cannot remove your own Admin role.',
            ]);
        }

        $shouldInvalidateSessions = ! $validated['is_active'] || $validated['role'] !== $user->role;

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $validated['is_active'],
        ]);

        // Only update password when Admin provides a new one.
        if (! empty($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        if (! $user->isDirty()) {
            return redirect()
                ->route('users.index')
                ->with('info', 'No changes were made to the user.');
        }

        $user->save();

        if ($shouldInvalidateSessions && config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLogger::log(
            'updated',
            "User account: {$user->name} ({$user->email}) was updated.",
            'User',
            $request->user()->name
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User {$user->name} updated successfully!");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
