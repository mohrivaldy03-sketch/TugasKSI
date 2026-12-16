<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Category;
use App\Models\Report;
use App\Models\AuditUnmaskLog;
use App\Models\ActivityLog;
use App\Services\BlindIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'users');
        if (!in_array($tab, ['users', 'categories', 'reports', 'overview', 'audit_logs', 'security'], true)) {
            $tab = 'users';
        }

        $overview = [
            'total_users'          => User::count(),
            'total_citizens'       => User::where('role', 'citizen')->count(),
            'total_officers'       => User::where('role', 'officer')->count(),
            'total_admins'         => User::where('role', 'admin')->count(),
            'total_reports'        => Report::count(),
            'total_resolved'       => Report::where('status', 'resolved')->count(),
            'total_unmask_audits'  => AuditUnmaskLog::count(),
            'total_activity_logs'  => ActivityLog::count(),
        ];

        // Tab 1: Users
        $usersQuery = User::withCount('reports');
        if ($request->filled('uq')) {
            $uq = $request->input('uq');
            $emailHash = BlindIndex::email($uq);
            $phoneHash = BlindIndex::phone($uq);

            $usersQuery->where(function ($q) use ($uq, $emailHash, $phoneHash) {
                $q->where('name', 'like', "%{$uq}%");

                if ($emailHash) {
                    $q->orWhere('email_hash', $emailHash);
                }

                if ($phoneHash) {
                    $q->orWhere('phone_hash', $phoneHash);
                }
            });
        }
        if ($request->filled('role')) {
            $usersQuery->where('role', $request->input('role'));
        }
        $allUsers = $usersQuery->orderBy('created_at', 'desc')->get();

        // Tab 2: Categories
        $allCategories = Category::withCount('reports')->orderBy('name', 'asc')->get();

        // Tab 3: Reports
        $reportsQuery = Report::with(['category', 'user']);
        if ($request->filled('rq')) {
            $rq = $request->input('rq');
            $reportsQuery->where(function ($q) use ($rq) {
                $q->where('title', 'like', "%{$rq}%")
                  ->orWhere('ticket_number', 'like', "%{$rq}%")
                  ->orWhereHas('user', function ($uq) use ($rq) {
                      $uq->where('name', 'like', "%{$rq}%");
                  });
            });
        }
        $allReports = $reportsQuery->orderBy('created_at', 'desc')->get();

        // Tab 4: Log Audit Pembukaan Identitas (Security Audit Trail)
        $allAuditLogs = AuditUnmaskLog::with(['report.user', 'admin'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Tab 5: Keamanan & Log Aktivitas
        $securityLogs = null;
        $securitySummary = [];

        if ($tab === 'security') {
            $since = now()->subDay();

            $securitySummary = [
                'login_success'   => ActivityLog::where('event', 'login_success')->where('created_at', '>=', $since)->count(),
                'login_failed'    => ActivityLog::whereIn('event', ['login_failed', 'otp_failed', '2fa_failed'])->where('created_at', '>=', $since)->count(),
                'login_locked'    => ActivityLog::whereIn('event', ['login_locked_out', 'otp_locked_out'])->where('created_at', '>=', $since)->count(),
                'session_ended'   => ActivityLog::whereIn('event', ['session_replaced', 'idle_timeout'])->where('created_at', '>=', $since)->count(),
                'unmasked'        => ActivityLog::where('event', 'identity_unmasked')->where('created_at', '>=', $since)->count(),
                'active_sessions' => User::whereNotNull('active_session_id')->count(),
            ];

            $securityQuery = ActivityLog::query();

            if ($request->filled('event') && array_key_exists($request->input('event'), ActivityLog::EVENT_LABELS)) {
                $securityQuery->where('event', $request->input('event'));
            }

            if ($request->filled('severity') && in_array($request->input('severity'), ['info', 'warning', 'critical'], true)) {
                $securityQuery->where('severity', $request->input('severity'));
            }

            if ($request->filled('q')) {
                $q = $request->input('q');
                $emailHash = BlindIndex::email($q);
                $ipHash = BlindIndex::value($q);

                $securityQuery->where(function ($query) use ($q, $emailHash, $ipHash) {
                    $query->where('actor_name', 'like', "%{$q}%")
                          ->orWhere('description', 'like', "%{$q}%");

                    if ($emailHash) {
                        $query->orWhere('actor_email_hash', $emailHash);
                    }

                    if ($ipHash) {
                        $query->orWhere('ip_hash', $ipHash);
                    }
                });
            }

            if ($request->filled('from') && strtotime((string) $request->input('from')) !== false) {
                $securityQuery->whereDate('created_at', '>=', $request->input('from'));
            }

            if ($request->filled('to') && strtotime((string) $request->input('to')) !== false) {
                $securityQuery->whereDate('created_at', '<=', $request->input('to'));
            }

            $securityLogs = $securityQuery->latest('created_at')->paginate(25)->withQueryString();
        }

        return view('admin.index', compact(
            'tab',
            'overview',
            'allUsers',
            'allCategories',
            'allReports',
            'allAuditLogs',
            'securityLogs',
            'securitySummary'
        ));
    }

    public function addOfficer(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => [
                'required',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (User::where('email_hash', BlindIndex::email($value))->exists()) {
                        $fail('Email ini sudah terdaftar.');
                    }
                },
            ],
            'phone'    => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required'     => 'Nama petugas wajib diisi.',
            'email.required'    => 'Alamat email wajib diisi.',
            'phone.required'    => 'Nomor telepon wajib diisi.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min'      => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'phone'    => $validated['phone'],
            'role'     => 'officer',
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.index', ['tab' => 'users'])
            ->with('success', "Akun Petugas Lapangan '{$validated['name']}' berhasil didaftarkan ke sistem.");
    }

    public function changeRole(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.index', ['tab' => 'users'])
                ->with('error', 'Anda tidak dapat mengubah hak akses akun Anda sendiri demi keamanan.');
        }

        $validated = $request->validate([
            'new_role' => ['required', 'in:citizen,officer,admin'],
        ]);

        $user->update(['role' => $validated['new_role']]);

        return redirect()->route('admin.index', ['tab' => 'users'])
            ->with('success', "Peran akun {$user->name} berhasil diperbarui.");
    }

    public function deleteUser(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.index', ['tab' => 'users'])
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.index', ['tab' => 'users'])
            ->with('info', 'Akun pengguna telah dihapus dari basis data.');
    }

    public function addCategory(Request $request)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
        ]);

        $slug = Str::slug($validated['name']);
        if (Category::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(4);
        }

        Category::create([
            'name'        => $validated['name'],
            'slug'        => $slug,
            'description' => $validated['description'] ?? null,
            'color_code'  => 'slate',
        ]);

        return redirect()->route('admin.index', ['tab' => 'categories'])
            ->with('success', "Klasifikasi kategori baru '{$validated['name']}' berhasil ditambahkan.");
    }

    public function deleteCategory(Request $request, Category $category)
    {
        if ($category->reports()->count() > 0) {
            return redirect()->route('admin.index', ['tab' => 'categories'])
                ->with('error', 'Kategori ini tidak dapat dihapus karena masih digunakan oleh beberapa berkas pengaduan.');
        }

        $category->delete();

        return redirect()->route('admin.index', ['tab' => 'categories'])
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
