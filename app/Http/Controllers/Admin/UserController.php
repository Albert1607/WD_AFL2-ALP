<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('role');
        $customerType = $request->query('customer_type');
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $showTrashed = $request->boolean('trashed');

        $query = User::withCount(['vehicles', 'sales']);

        if ($showTrashed) {
            $query->onlyTrashed();
        }

        if (is_string($role) && UserRole::tryFrom(strtoupper($role))) {
            $query->where('role', UserRole::from(strtoupper($role)));
        }

        if (is_string($customerType) && CustomerType::tryFrom(strtoupper($customerType))) {
            $query->where('role', UserRole::Customer)
                ->where('customer_type', CustomerType::from(strtoupper($customerType)));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('user_id')->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'customerTypes' => CustomerType::cases(),
            'role' => $role,
            'customerType' => $customerType,
            'search' => $search,
            'showTrashed' => $showTrashed,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isMitra = $request->input('role') === UserRole::Customer->value
            && $request->input('customer_type') === CustomerType::Mitra->value;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => [$isMitra ? 'required' : 'nullable', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'customer_type' => ['nullable', Rule::enum(CustomerType::class)],
            'company_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:150'],
            'company_address' => [$isMitra ? 'required' : 'nullable', 'string', 'max:255'],
            'company_pic_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:100'],
            'company_npwp' => ['nullable', 'string', 'max:50'],
        ]);

        $user = new User([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone_number' => $validated['phone_number'] ?? null,
            'company_name' => $isMitra ? $validated['company_name'] : null,
            'company_address' => $isMitra ? $validated['company_address'] : null,
            'company_pic_name' => $isMitra ? $validated['company_pic_name'] : null,
            'company_npwp' => $isMitra ? ($validated['company_npwp'] ?? null) : null,
            'password' => $validated['password'],
        ]);
        $user->role = UserRole::from($validated['role']);
        $user->customer_type = $isMitra ? CustomerType::Mitra : CustomerType::Personal;
        $user->email_verified_at = now();
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->displayCompanyOrName()}\" berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
            'customerTypes' => CustomerType::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $isMitra = $request->input('role') === UserRole::Customer->value
            && $request->input('customer_type') === CustomerType::Mitra->value;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->user_id, 'user_id')],
            'email' => [$isMitra ? 'required' : 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'customer_type' => ['nullable', Rule::enum(CustomerType::class)],
            'company_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:150'],
            'company_address' => [$isMitra ? 'required' : 'nullable', 'string', 'max:255'],
            'company_pic_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:100'],
            'company_npwp' => ['nullable', 'string', 'max:50'],
        ]);

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->email = $validated['email'] ?? null;
        $user->phone_number = $validated['phone_number'] ?? null;
        $user->role = UserRole::from($validated['role']);
        $user->customer_type = $isMitra ? CustomerType::Mitra : CustomerType::Personal;
        $user->company_name = $isMitra ? $validated['company_name'] : null;
        $user->company_address = $isMitra ? $validated['company_address'] : null;
        $user->company_pic_name = $isMitra ? $validated['company_pic_name'] : null;
        $user->company_npwp = $isMitra ? ($validated['company_npwp'] ?? null) : null;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->displayCompanyOrName()}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->user_id === $user->user_id) {
            return back()->with('error', 'Anda tidak dapat mengarsipkan akun Anda sendiri.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->displayCompanyOrName()}\" berhasil diarsipkan.");
    }

    public function restore(int $userId): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($userId);
        $user->restore();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->displayCompanyOrName()}\" berhasil dipulihkan.");
    }
}
