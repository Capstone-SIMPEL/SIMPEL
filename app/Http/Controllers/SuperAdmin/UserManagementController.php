<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreUserRequest;
use App\Http\Requests\SuperAdmin\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $role = trim($request->string('role')->toString());
        $status = trim($request->string('status')->toString());

        $users = User::query()
            ->with('vendor')
            ->search($search)
            ->byRole($role)
            ->byStatus($status)
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 1 WHEN 'admin_pbj' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(6)
            ->withQueryString();

        $selectedUser = null;
        $editId = trim($request->string('edit')->toString()) ?: trim((string) old('edit_user_id', ''));

        if ($editId !== '') {
            $selectedUser = User::with('vendor')->find($editId);
        }

        if (! $selectedUser && $users->isNotEmpty()) {
            $selectedUser = $users->firstWhere('id', '!=', $request->user()->id) ?? $users->first();
        }

        return view('superadmin.users.index', [
            'users' => $users,
            'totalUsers' => User::count(),
            'selectedUser' => $selectedUser,
            'roles' => User::ROLES,
            'statuses' => User::STATUSES,
            'rolePermissions' => User::ROLE_PERMISSIONS,
            'filters' => [
                'q' => $search,
                'role' => array_key_exists($role, User::ROLES) ? $role : '',
                'status' => array_key_exists($status, User::STATUSES) ? $status : '',
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        $newUser = DB::transaction(function () use ($validated, $actor, $request): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'status' => $validated['status'],
                'password' => $validated['password'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_USER_CREATED,
                'target_label' => "{$user->name} ({$user->email})",
                'reason' => "Menambahkan pengguna baru dengan peran {$user->role_label} (status: {$user->status_label}).",
                'changes' => [
                    'role' => $user->role,
                    'status' => $user->status,
                ],
                'ip_address' => $request->ip(),
            ]);

            return $user;
        });

        return redirect()
            ->route('superadmin.users.index', ['edit' => $newUser->id])
            ->with('status', "Pengguna baru {$newUser->name} ({$newUser->role_label}) berhasil ditambahkan dan dicatat ke log audit.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        if ($user->id === $actor->id) {
            if ($validated['role'] !== User::ROLE_SUPERADMIN) {
                return back()
                    ->withInput()
                    ->withErrors(['role' => 'Anda tidak dapat menurunkan peran Super Admin milik akun sendiri.']);
            }

            if ($validated['status'] !== User::STATUS_AKTIF) {
                return back()
                    ->withInput()
                    ->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun Super Admin yang sedang digunakan.']);
            }
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
        ];

        DB::transaction(function () use ($user, $validated, $before, $actor, $request): void {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'status' => $validated['status'],
            ]);

            $summaryParts = [];
            if ($before['role'] !== $user->role) {
                $oldRole = User::ROLES[$before['role']] ?? $before['role'];
                $summaryParts[] = "peran diubah dari {$oldRole} ke {$user->role_label}";
            }
            if ($before['status'] !== $user->status) {
                $summaryParts[] = "status diubah menjadi {$user->status_label}";
            }
            if ($before['name'] !== $user->name || $before['email'] !== $user->email) {
                $summaryParts[] = 'identitas akun diperbarui';
            }

            $summary = ! empty($summaryParts)
                ? ucfirst(implode('; ', $summaryParts)).'.'
                : 'Data hak akses akun disimpan ulang oleh Super Admin.';

            AuditLog::create([
                'actor_id' => $actor->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_USER_UPDATED,
                'target_label' => "{$user->name} ({$user->email})",
                'reason' => $summary,
                'changes' => [
                    'before' => $before,
                    'after' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'status' => $user->status,
                    ],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.users.index', array_filter([
                'q' => $request->input('filter_q'),
                'role' => $request->input('filter_role'),
                'status' => $request->input('filter_status'),
                'page' => $request->input('filter_page'),
                'edit' => $user->id,
            ]))
            ->with('status', "Perubahan hak akses untuk {$user->name} berhasil disimpan dan tercatat pada log audit.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($user->id === $actor->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Super Admin yang sedang digunakan.');
        }

        $reason = trim($request->string('alasan_perubahan')->toString());
        $nextStatus = $user->isActive() ? User::STATUS_NONAKTIF : User::STATUS_AKTIF;

        if ($reason === '') {
            $reason = $nextStatus === User::STATUS_NONAKTIF
                ? 'Penonaktifan akun pengguna oleh Super Admin.'
                : 'Pengaktifan kembali akun pengguna oleh Super Admin.';
        }

        $beforeStatus = $user->status;

        DB::transaction(function () use ($user, $nextStatus, $beforeStatus, $reason, $actor, $request): void {
            $user->update(['status' => $nextStatus]);

            AuditLog::create([
                'actor_id' => $actor->id,
                'target_user_id' => $user->id,
                'action' => $nextStatus === User::STATUS_NONAKTIF
                    ? AuditLog::ACTION_USER_DEACTIVATED
                    : AuditLog::ACTION_USER_ACTIVATED,
                'target_label' => "{$user->name} ({$user->email})",
                'reason' => $reason,
                'changes' => [
                    'before' => ['status' => $beforeStatus],
                    'after' => ['status' => $nextStatus],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        $message = $nextStatus === User::STATUS_NONAKTIF
            ? "Akun {$user->name} berhasil dinonaktifkan. Riwayat aktivitas tetap tersimpan pada arsip dan log audit."
            : "Akun {$user->name} berhasil diaktifkan kembali.";

        return redirect()
            ->route('superadmin.users.index', ['edit' => $user->id])
            ->with('status', $message);
    }

    public function vendors(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $vendors = Vendor::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('nama_perusahaan', 'like', "%{$search}%")
                    ->orWhere('nama_penanggung_jawab', 'like', "%{$search}%")
                    ->orWhere('kategori_usaha', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(8)
            ->withQueryString();

        return view('superadmin.vendors.index', [
            'vendors' => $vendors,
            'search' => $search,
        ]);
    }

    public function settings(): View
    {
        return view('superadmin.settings.index', [
            'businessTypes' => Vendor::BENTUK_BADAN_USAHA,
            'businessCategories' => Vendor::KATEGORI_USAHA,
            'packageStages' => Package::TAHAP,
            'rolePermissions' => User::ROLE_PERMISSIONS,
        ]);
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::query()
            ->with(['actor', 'targetUser'])
            ->latest()
            ->paginate(12);

        return view('superadmin.audit-logs.index', [
            'logs' => $logs,
        ]);
    }
}
