<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Modules\UserManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Support\MultiStoreHelper;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of users
     */
    public function index()
    {
        // Restrict User Management: Only available in Default Store or Main PMS
        $isStoreContext = session('store_context') === 'store' && session('current_store_id');
        $isDefaultStore = false;
        
        if ($isStoreContext && MultiStoreHelper::available() && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
            try {
                $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                $isDefaultStore = $currentStore && $currentStore->is_default;
            } catch (\Exception $e) {
                // If stores table doesn't exist or error, treat as not default store
                \Log::debug('Error checking default store: ' . $e->getMessage());
            }
        }
        
        // Check if user is Super Admin
        $isSuperAdmin = Auth::user()->hasRole('Super Admin') || Auth::user()->email === 'superadmin@ayaantec.com';
        
        // Branch users (non-default stores) cannot access User Management
        if ($isStoreContext && !$isDefaultStore && !$isSuperAdmin) {
            abort(403, 'User Management is only available in the Default Store. Please contact Super Admin for user management.');
        }
        
        $users = User::with('roles')->latest()->paginate(20);
        return view('user-management::users.index', compact('users'));
    }

    /**
     * Show the form for creating a new user
     */
    public function create()
    {
        // Restrict user creation: Only Super Admin or Default Store users can create users
        $isStoreContext = session('store_context') === 'store' && session('current_store_id');
        $isDefaultStore = false;
        
        if ($isStoreContext && MultiStoreHelper::available() && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
            try {
                $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                $isDefaultStore = $currentStore && $currentStore->is_default;
            } catch (\Exception $e) {
                // If stores table doesn't exist or error, treat as not default store
                \Log::debug('Error checking default store: ' . $e->getMessage());
            }
        }
        
        // Check if user is Super Admin
        $isSuperAdmin = Auth::user()->hasRole('Super Admin') || Auth::user()->email === 'superadmin@ayaantec.com';
        
        // Branch users (non-default stores) cannot create users
        if ($isStoreContext && !$isDefaultStore && !$isSuperAdmin) {
            abort(403, 'You do not have permission to create users. Only Super Admin or Default Store users can create users.');
        }
        
        $roles = collect();
        if (Schema::hasTable('roles')) {
            $roles = Role::all();
        }
        
        // Get stores for Super Admin to assign users to any store
        $stores = null;
        if ($isSuperAdmin && MultiStoreHelper::available()) {
            // Check if stores table exists before querying
            if (\Illuminate\Support\Facades\Schema::hasTable('stores')) {
                try {
                    $stores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->get();
                } catch (\Exception $e) {
                    // If error, stores will remain null
                    \Log::debug('Error fetching stores for user creation: ' . $e->getMessage());
                }
            }
        }
        
        return view('user-management::users.create', compact('roles', 'stores', 'isSuperAdmin'));
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request)
    {
        // Restrict user creation: Only Super Admin or Default Store users can create users
        $isStoreContext = session('store_context') === 'store' && session('current_store_id');
        $isDefaultStore = false;
        
        if ($isStoreContext && MultiStoreHelper::available() && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
            try {
                $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                $isDefaultStore = $currentStore && $currentStore->is_default;
            } catch (\Exception $e) {
                // If stores table doesn't exist or error, treat as not default store
                \Log::debug('Error checking default store: ' . $e->getMessage());
            }
        }
        
        // Check if user is Super Admin
        $isSuperAdmin = Auth::user()->hasRole('Super Admin') || Auth::user()->email === 'superadmin@ayaantec.com';
        
        // Branch users (non-default stores) cannot create users
        if ($isStoreContext && !$isDefaultStore && !$isSuperAdmin) {
            abort(403, 'You do not have permission to create users. Only Super Admin or Default Store users can create users.');
        }
        
        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ];
        if (Schema::hasTable('roles')) {
            $validationRules['roles'] = 'nullable|array';
            $validationRules['roles.*'] = 'exists:roles,id';
        }
        $request->validate($validationRules);

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
        ];

        // Set store_id if in store context (Super Admin can assign to any store)
        if (Schema::hasColumn('users', 'store_id') && $isSuperAdmin && $request->has('store_id')) {
            // Super Admin can assign user to any store
            $userData['store_id'] = $request->store_id;
        } elseif (Schema::hasColumn('users', 'store_id') && session('current_store_id') && session('store_context') === 'store') {
            // Default store users create users for their store
            $userData['store_id'] = session('current_store_id');
        }

        $user = User::create($userData);
        // Ensure admin-created users are verified (email_verified_at is not fillable)
        $user->forceFill(['email_verified_at' => now()])->save();

        if (Schema::hasTable('roles') && $request->has('roles') && !empty($request->roles)) {
            // Convert role IDs to Role models
            $roles = Role::whereIn('id', $request->roles)->get();
            $user->syncRoles($roles);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Show the form for editing the specified user
     */
    public function edit(User $user)
    {
        $roles = collect();
        if (Schema::hasTable('roles')) {
            $roles = Role::all();
        }
        $user->load('roles');
        return view('user-management::users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, User $user)
    {
        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
        ];
        if (Schema::hasTable('roles')) {
            $validationRules['roles'] = 'nullable|array';
            $validationRules['roles.*'] = 'exists:roles,id';
        }
        $request->validate($validationRules);

        $updateData = [
            'name' => $request->name,
            'email' => $request->email,
        ];
        $user->update($updateData);
        if ($user->email !== $request->email) {
            // Ensure email verification is set for admin-updated users
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($request->filled('password')) {
            $user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        if (Schema::hasTable('roles') && $request->has('roles') && !empty($request->roles)) {
            // Convert role IDs to Role models
            $roles = Role::whereIn('id', $request->roles)->get();
            $user->syncRoles($roles);
        } else {
            if (Schema::hasTable('roles')) {
                $user->syncRoles([]);
            }
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user
     */
    public function destroy(User $user)
    {
        // Prevent deleting yourself
        if ($user->id === Auth::id()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
