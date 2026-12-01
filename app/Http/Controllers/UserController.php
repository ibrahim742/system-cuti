<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /** Daftar akun + modal edit */
    public function index(Request $request)
    {
        $users = User::orderBy('role')->orderBy('name')->paginate(10);

        // Daftar site yang sudah ada (untuk datalist/pilihan cepat)
        $sites = User::whereNotNull('site')
            ->where('site', '!=', '')
            ->distinct()
            ->orderBy('site')
            ->pluck('site');

        $editUser = null;
        if ($request->filled('edit')) {
            $editUser = User::find($request->edit);
        }

        return view('super-admin.users.index', compact('users', 'editUser', 'sites'));
    }

    /** Form tambah akun (halaman terpisah) */
    public function create()
    {
        $sites = User::whereNotNull('site')
            ->where('site', '!=', '')
            ->distinct()
            ->orderBy('site')
            ->pluck('site');

        return view('super-admin.users.create', compact('sites'));
    }

    /** Simpan akun baru */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'no_wa' => 'nullable|string|max:20',
            'password' => 'required|string|min:6',
            'role' => 'required|in:karyawan,admin,super_admin',
            'site' => 'nullable|string|max:100',
            'jatah_cuti_tahunan' => 'required|integer|min:0',
            'sisa_cuti_tahunan' => 'required|integer|min:0',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['site'] = isset($validated['site']) ? trim($validated['site']) ?: null : null;

        User::create($validated);

        return redirect()->route('super-admin.users.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }

    /** (Fallback) Form edit halaman terpisah */
    public function edit(User $user)
    {
        $sites = User::whereNotNull('site')
            ->where('site', '!=', '')
            ->distinct()
            ->orderBy('site')
            ->pluck('site');

        return view('super-admin.users.edit', compact('user', 'sites'));
    }

    /** Update akun (dipakai oleh modal edit) */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_wa' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:karyawan,admin,super_admin',
            'site' => 'nullable|string|max:100',
            'jatah_cuti_tahunan' => 'required|integer|min:0',
            'sisa_cuti_tahunan' => 'required|integer|min:0',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['site'] = isset($validated['site']) ? trim($validated['site']) ?: null : null;

        $user->update($validated);

        return redirect()->route('super-admin.users.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    /** Hapus akun */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['msg' => 'Anda tidak bisa menghapus akun sendiri.']);
        }

        if ($user->foto_profile && Storage::disk('public')->exists($user->foto_profile)) {
            Storage::disk('public')->delete($user->foto_profile);
        }

        $user->delete();

        return redirect()->route('super-admin.users.index')
            ->with('success', 'Akun berhasil dihapus.');
    }

    public function unlock(User $user)
    {
        $user->update([
            'login_attempts' => 0,
            'is_locked' => false,
        ]);

        return back()->with('success', "Akun {$user->name} berhasil dibuka kuncinya.");
    }

    public function resetCutiMassal()
    {
        User::where('role', 'karyawan')->update([
            'sisa_cuti_tahunan' => DB::raw('jatah_cuti_tahunan'),
            'tahun_cuti_terakhir' => now()->year,
        ]);

        return back()->with('success', 'Sisa cuti seluruh karyawan berhasil di-reset ke jatah awal tahun ini.');
    }
}