<?php

namespace App\Http\Controllers;

use App\Jobs\SendFonnteNotification;
use App\Models\Cuti;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CutiController extends Controller
{
    /** Dashboard Karyawan */
    public function dashboardKaryawan(Request $request)
    {
        $user = auth()->user();

        $bulan = $request->input('bulan', now()->month);
        $tahun = $request->input('tahun', now()->year);
        $tanggal = $request->input('tanggal');

        $query = $user->cutis()
            ->with('pengganti')
            ->whereMonth('tanggal_mulai', $bulan)
            ->whereYear('tanggal_mulai', $tahun);

        if ($tanggal) {
            $query->whereDate('tanggal_mulai', $tanggal);
        }

        $riwayat = $query->latest()->paginate(10)->withQueryString();

        $cutiBulanIni = $user->cutis()
            ->where('status', 'approved')
            ->whereMonth('tanggal_mulai', $bulan)
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('jumlah_hari');

        // Daftar site unik untuk dropdown Ajukan Cuti
        $sites = User::where('role', 'karyawan')
            ->whereNotNull('site')
            ->where('site', '!=', '')
            ->distinct()
            ->orderBy('site')
            ->pluck('site');

        // Permintaan cuti di mana user ini dipilih sebagai pengganti
        $permintaanPengganti = Cuti::with('user')
            ->where('pengganti_id', $user->id)
            ->where('status', 'pending')
            ->where('status_pengganti', 'pending')
            ->latest()
            ->get();

        return view('karyawan.dashboard', compact(
            'user',
            'cutiBulanIni',
            'riwayat',
            'bulan',
            'tahun',
            'tanggal',
            'sites',
            'permintaanPengganti'
        ));
    }

    /** API: Ambil daftar karyawan berdasarkan Site (kecuali diri sendiri) */
    public function karyawanBySite(Request $request)
    {
        $site = $request->query('site');

        if (!$site) {
            return response()->json([]);
        }

        $karyawan = User::where('role', 'karyawan')
            ->where('site', $site)
            ->where('id', '!=', auth()->id())
            ->orderBy('name')
            ->get(['id', 'name', 'site']);

        return response()->json($karyawan);
    }

    /** Dashboard Admin */
    public function dashboardAdmin(Request $request)
    {
        $bulan = $request->input('bulan', now()->month);
        $tahun = $request->input('tahun', now()->year);
        $tanggal = $request->input('tanggal');

        $pending = Cuti::with(['user', 'pengganti'])->where('status', 'pending')->latest()->get()->map(function ($cuti) {
            $totalHariBulanIni = Cuti::where('user_id', $cuti->user_id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereMonth('tanggal_mulai', $cuti->tanggal_mulai->month)
                ->whereYear('tanggal_mulai', $cuti->tanggal_mulai->year)
                ->sum('jumlah_hari');

            $cuti->total_hari_bulan_ini = $totalHariBulanIni;
            return $cuti;
        });

        $cutiBulanIni = Cuti::where('status', 'approved')
            ->whereMonth('tanggal_mulai', $bulan)
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('jumlah_hari');

        $belumCuti = User::where('role', 'karyawan')
            ->whereDoesntHave('cutis', function ($query) {
                $query->where('status', 'approved');
            })
            ->get();

        $queryRiwayat = Cuti::with(['user', 'pengganti'])->where('status', 'approved');

        if ($tanggal) {
            $queryRiwayat->whereDate('tanggal_mulai', $tanggal);
        } else {
            $queryRiwayat->whereMonth('tanggal_mulai', $bulan)->whereYear('tanggal_mulai', $tahun);
        }

        $riwayatDisetujui = $queryRiwayat->latest()->paginate(10)->withQueryString();

        return view('admin.dashboard', compact(
            'pending',
            'cutiBulanIni',
            'belumCuti',
            'riwayatDisetujui',
            'bulan',
            'tahun',
            'tanggal'
        ));
    }

    /** Dashboard Super Admin */
    public function dashboardSuperAdmin(Request $request)
    {
        $bulan = $request->input('bulan', now()->month);
        $tahun = $request->input('tahun', now()->year);

        $totalUsers = User::count();
        $totalKaryawan = User::where('role', 'karyawan')->count();
        $totalAdmin = User::whereIn('role', ['admin', 'super_admin'])->count();

        $pending = Cuti::where('status', 'pending')->count();
        $approved = Cuti::where('status', 'approved')->count();
        $rejected = Cuti::where('status', 'rejected')->count();

        $cutiBulanIni = Cuti::where('status', 'approved')
            ->whereMonth('tanggal_mulai', $bulan)
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('jumlah_hari');

        $belumCutiCount = User::where('role', 'karyawan')
            ->whereDoesntHave('cutis', function ($query) {
                $query->where('status', 'approved');
            })
            ->count();

        $cutiTerbaru = Cuti::with(['user', 'pengganti'])->latest()->take(5)->get();

        $arsipCuti = Cuti::with('user')
            ->whereNotNull('arsip_pdf')
            ->latest()
            ->take(10)
            ->get();

        return view('super-admin.dashboard', compact(
            'totalUsers',
            'totalKaryawan',
            'totalAdmin',
            'pending',
            'approved',
            'rejected',
            'cutiBulanIni',
            'belumCutiCount',
            'cutiTerbaru',
            'arsipCuti',
            'bulan',
            'tahun'
        ));
    }

    /** Halaman Arsip Cuti Karyawan */
    public function arsipKaryawan(Request $request)
    {
        $bulan = $request->input('bulan', now()->month);
        $tahun = $request->input('tahun', now()->year);

        $arsip = Cuti::with('user')
            ->whereNotNull('arsip_pdf')
            ->whereMonth('tanggal_mulai', $bulan)
            ->whereYear('tanggal_mulai', $tahun)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('super-admin.arsip.index', compact('arsip', 'bulan', 'tahun'));
    }

    /** Ajukan Cuti */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'site'            => 'required|string|max:100',
            'pengganti_id'    => 'required|exists:users,id|different:' . auth()->id(),
            'tanggal_mulai'   => 'required|date|after_or_equal:today',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan'          => 'nullable|string|max:500',
        ], [
            'site.required'         => 'Silakan pilih Site terlebih dahulu.',
            'pengganti_id.required' => 'Silakan pilih Karyawan Pengganti.',
        ]);

        $user = auth()->user();

        if ((int) $validated['pengganti_id'] === $user->id) {
            return back()->withErrors(['msg' => 'Anda tidak bisa memilih diri sendiri sebagai pengganti.']);
        }

        // Validasi Bentrok Tanggal di Site yang Sama
        $bentrok = Cuti::where('site', $validated['site'])
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) use ($validated) {
                $q->where('tanggal_mulai', '<=', $validated['tanggal_selesai'])
                  ->where('tanggal_selesai', '>=', $validated['tanggal_mulai']);
            })
            ->with('user')
            ->first();

        if ($bentrok) {
            return back()->withErrors([
                'msg' => "Cuti gagal diajukan karena di site {$validated['site']} sudah ada yang cuti ({$bentrok->user->name}) pada tanggal tersebut."
            ]);
        }

        $mulai = Carbon::parse($validated['tanggal_mulai']);
        $selesai = Carbon::parse($validated['tanggal_selesai']);
        $durasi = $mulai->diffInDays($selesai) + 1;

        // Aturan 1: cuti tahunan habis
        if ($user->sisa_cuti_tahunan <= 0) {
            $pesanHabis = Setting::get('alert_cuti_habis') ?? 'Sisa cuti Anda habis. Silakan hubungi BOS.';
            return back()->withErrors(['msg' => $pesanHabis]);
        }

        // Aturan 2: durasi melebihi sisa cuti tahunan
        if ($durasi > $user->sisa_cuti_tahunan) {
            $pesanMelebihi = Setting::get('alert_melebihi_sisa') ?? 'Durasi cuti melebihi sisa cuti Anda.';
            return back()->withErrors([
                'msg' => "{$pesanMelebihi} (Durasi: {$durasi} hari, sisa: {$user->sisa_cuti_tahunan} hari)"
            ]);
        }

        // Hitung TOTAL HARI cuti di bulan yang sama
        $totalHariBulanIni = Cuti::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereMonth('tanggal_mulai', $mulai->month)
            ->whereYear('tanggal_mulai', $mulai->year)
            ->sum('jumlah_hari');

        $totalHariSetelahPengajuan = $totalHariBulanIni + $durasi;

        // Simpan Pengajuan
        $cuti = Cuti::create([
            'user_id'          => $user->id,
            'site'             => $validated['site'],
            'pengganti_id'     => $validated['pengganti_id'],
            'status_pengganti' => 'pending',
            'tanggal_mulai'    => $validated['tanggal_mulai'],
            'tanggal_selesai'  => $validated['tanggal_selesai'],
            'jumlah_hari'      => $durasi,
            'alasan'           => $validated['alasan'] ?? null,
        ]);

        // POTONG KUOTA TAHUNAN LANGSUNG SAAT PENGAJUAN
        $user->decrement('sisa_cuti_tahunan', $durasi);

        $pengganti = User::find($validated['pengganti_id']);
        $sisaSetelahPengajuan = $user->sisa_cuti_tahunan;
        $alasan = $validated['alasan'] ?: '-';
        $waktu  = now()->format('d/m/Y H:i:s');

        $pesan = "📋 PENGAJUAN CUTI BARU\n"
            . "Nama: {$user->name}\n"
            . "Site: {$validated['site']}\n"
            . "Pengganti: " . ($pengganti->name ?? '-') . "\n"
            . "Tanggal: {$validated['tanggal_mulai']} s/d {$validated['tanggal_selesai']}\n"
            . "Durasi: {$durasi} hari\n"
            . "Alasan: {$alasan}\n"
            . "Status: Menunggu persetujuan Pengganti & Admin\n\n"
            . "📊 Informasi Cuti:\n"
            . "- Total cuti bulan ini: {$totalHariSetelahPengajuan} hari\n"
            . "- Sisa cuti tahunan: {$sisaSetelahPengajuan} hari\n\n"
            . "🕒 {$waktu}";

        $statusPeringatan = '';
        if ($totalHariSetelahPengajuan > 3) {
            $pesan .= "\n🚫 PERINGATAN KERAS: Total cuti bulan ini menjadi {$totalHariSetelahPengajuan} hari (melebihi batas 3 hari/bulan).";
            $statusPeringatan = 'danger';
        } elseif ($totalHariSetelahPengajuan == 3) {
            $pesan .= "\n⚠️ PERINGATAN: Total cuti bulan ini tepat 3 hari (mencapai batas maksimal bulan ini).";
            $statusPeringatan = 'warning';
        }

        if ($sisaSetelahPengajuan <= 0) {
            $pesan .= "\n🚫 PERINGATAN: Sisa cuti tahunan Anda sudah HABIS.";
        } elseif ($sisaSetelahPengajuan <= 2) {
            $pesan .= "\n⚠️ PERINGATAN: Sisa cuti tahunan Anda tinggal {$sisaSetelahPengajuan} hari.";
        }

        // 1. Kirim ke Pemohon
        if (!empty($user->no_wa)) {
            SendFonnteNotification::dispatch($user->no_wa, $pesan);
        }

        // 2. Kirim ke Karyawan Pengganti
        if ($pengganti && !empty($pengganti->no_wa)) {
            $pesanPengganti = "🔔 PERMINTAAN MENJADI PENGGANTI CUTI\n"
                . "Halo {$pengganti->name}, Anda dipilih oleh {$user->name} (Site: {$validated['site']}) sebagai pengganti cuti.\n"
                . "Tanggal: {$validated['tanggal_mulai']} s/d {$validated['tanggal_selesai']} ({$durasi} hari)\n"
                . "Alasan: {$alasan}\n\n"
                . "Silakan login ke aplikasi untuk menyetujui atau menolak.";
            SendFonnteNotification::dispatch($pengganti->no_wa, $pesanPengganti);
        }

        // 3. Kirim ke Admin
        $adminWa = Setting::get('fonnte_admin_wa') ?? config('services.fonnte.admin_wa');
        if (!empty($adminWa)) {
            SendFonnteNotification::dispatch($adminWa, $pesan);
        }

        // 4. Kirim ke Grup
        $groupWa = Setting::get('fonnte_group_wa')
            ?? config('services.fonnte.group_wa')
            ?? Setting::get('fonnte_admin_group_id')
            ?? config('services.fonnte.admin_group_id');
        if (!empty($groupWa)) {
            SendFonnteNotification::dispatch($groupWa, $pesan);
        }

        if ($statusPeringatan === 'danger') {
            return back()->withErrors(['msg' => "PERINGATAN KERAS: Total cuti Anda bulan ini menjadi {$totalHariSetelahPengajuan} hari. Anda sudah melebihi batas maksimal 3 hari per bulan!"]);
        } elseif ($statusPeringatan === 'warning') {
            return back()->with('warning', "PERINGATAN: Total cuti Anda bulan ini tepat 3 hari. Anda sudah mencapai batas maksimal bulan ini.");
        }

        return back()->with('success', 'Pengajuan cuti berhasil dikirim. Menunggu persetujuan pengganti dan admin.');
    }

    /** Approve oleh Karyawan Pengganti */
    public function approvePengganti(Cuti $cuti)
    {
        if ($cuti->pengganti_id !== auth()->id()) {
            return back()->withErrors(['msg' => 'Anda bukan pengganti untuk pengajuan cuti ini.']);
        }

        if ($cuti->status !== 'pending' || $cuti->status_pengganti !== 'pending') {
            return back()->withErrors(['msg' => 'Pengajuan ini sudah diproses.']);
        }

        $cuti->update([
            'status_pengganti'      => 'approved',
            'approved_pengganti_at' => now(),
        ]);

        $pemohon = $cuti->user;
        $pengganti = auth()->user();

        $pesan = "✅ PENGGANTI MENYETUJUI CUTI\n"
            . "Pemohon: {$pemohon->name}\n"
            . "Pengganti: {$pengganti->name}\n"
            . "Site: {$cuti->site}\n"
            . "Tanggal: {$cuti->tanggal_mulai->format('d/m/Y')} s/d {$cuti->tanggal_selesai->format('d/m/Y')}\n"
            . "Status: Menunggu persetujuan Admin.";

        if (!empty($pemohon->no_wa)) {
            SendFonnteNotification::dispatch($pemohon->no_wa, $pesan);
        }

        $adminWa = Setting::get('fonnte_admin_wa') ?? config('services.fonnte.admin_wa');
        if (!empty($adminWa)) {
            SendFonnteNotification::dispatch($adminWa, $pesan);
        }

        return back()->with('success', 'Anda telah menyetujui menjadi pengganti cuti. Pengajuan diteruskan ke Admin.');
    }

    /** Reject oleh Karyawan Pengganti */
    public function rejectPengganti(Cuti $cuti)
    {
        if ($cuti->pengganti_id !== auth()->id()) {
            return back()->withErrors(['msg' => 'Anda bukan pengganti untuk pengajuan cuti ini.']);
        }

        if ($cuti->status !== 'pending' || $cuti->status_pengganti !== 'pending') {
            return back()->withErrors(['msg' => 'Pengajuan ini sudah diproses.']);
        }

        $pemohon = $cuti->user;
        $pengganti = auth()->user();

        // Kembalikan kuota cuti pemohon
        $pemohon->increment('sisa_cuti_tahunan', $cuti->jumlah_hari);

        $cuti->update([
            'status_pengganti' => 'rejected',
            'status'           => 'rejected',
        ]);

        $pesan = "❌ PENGGANTI MENOLAK CUTI\n"
            . "Pemohon: {$pemohon->name}\n"
            . "Pengganti: {$pengganti->name}\n"
            . "Tanggal: {$cuti->tanggal_mulai->format('d/m/Y')} s/d {$cuti->tanggal_selesai->format('d/m/Y')}\n"
            . "Sisa cuti dikembalikan menjadi: {$pemohon->sisa_cuti_tahunan} hari.";

        if (!empty($pemohon->no_wa)) {
            SendFonnteNotification::dispatch($pemohon->no_wa, $pesan);
        }

        return back()->with('success', 'Permintaan menjadi pengganti telah ditolak. Sisa cuti pemohon dikembalikan.');
    }

    /** Batalkan Cuti (Oleh Karyawan) */
    public function cancel(Cuti $cuti)
    {
        if ($cuti->user_id !== auth()->id()) {
            return back()->withErrors(['msg' => 'Anda tidak berhak membatalkan cuti ini.']);
        }

        if ($cuti->status !== 'pending') {
            return back()->withErrors(['msg' => 'Hanya cuti yang belum disetujui yang dapat dibatalkan.']);
        }

        $user = auth()->user();
        $user->increment('sisa_cuti_tahunan', $cuti->jumlah_hari);
        $cuti->update(['status' => 'cancelled']);

        $pesanCancel = "🚫 Pembatalan Cuti\n"
            . "Nama: {$user->name}\n"
            . "Tanggal: {$cuti->tanggal_mulai->format('d/m/Y')} s/d {$cuti->tanggal_selesai->format('d/m/Y')}\n"
            . "Durasi: {$cuti->jumlah_hari} hari\n"
            . "Status: Dibatalkan oleh Karyawan\n"
            . "Sisa cuti dikembalikan menjadi: {$user->sisa_cuti_tahunan} hari";

        if (!empty($user->no_wa)) {
            SendFonnteNotification::dispatch($user->no_wa, $pesanCancel);
        }

        $adminWa = Setting::get('fonnte_admin_wa') ?? config('services.fonnte.admin_wa');
        if (!empty($adminWa)) {
            SendFonnteNotification::dispatch($adminWa, $pesanCancel);
        }

        $groupWa = Setting::get('fonnte_group_wa')
            ?? config('services.fonnte.group_wa')
            ?? Setting::get('fonnte_admin_group_id')
            ?? config('services.fonnte.admin_group_id');
        if (!empty($groupWa)) {
            SendFonnteNotification::dispatch($groupWa, $pesanCancel);
        }

        return back()->with('success', 'Pengajuan cuti berhasil dibatalkan. Sisa cuti Anda telah dikembalikan.');
    }

    /** Approve Cuti (Oleh Admin) */
    public function approve(Cuti $cuti)
    {
        if ($cuti->status !== 'pending') {
            return back()->withErrors(['msg' => 'Cuti ini sudah diproses.']);
        }

        // Jika ada pengganti, pastikan pengganti sudah menyetujui lebih dulu
        if ($cuti->pengganti_id && $cuti->status_pengganti !== 'approved') {
            return back()->withErrors(['msg' => 'Pengajuan belum bisa disetujui karena masih menunggu persetujuan karyawan pengganti.']);
        }

        $cuti->update(['status' => 'approved']);
        $user = $cuti->user;

        $pesanApprove = "✅ CUTI DI SETUJUI\n"
            . "Nama: {$user->name}\n"
            . "Site: " . ($cuti->site ?? '-') . "\n"
            . "Pengganti: " . ($cuti->pengganti->name ?? '-') . "\n"
            . "Tanggal: {$cuti->tanggal_mulai->format('d/m/Y')} s/d {$cuti->tanggal_selesai->format('d/m/Y')}\n"
            . "Durasi: {$cuti->jumlah_hari} hari\n"
            . "Sisa cuti tersisa: {$user->sisa_cuti_tahunan} hari";

        if ($user->sisa_cuti_tahunan <= 0) {
            $pesanApprove .= "\n\n🚫 PERINGATAN: Sisa cuti {$user->name} sudah HABIS. Silakan hubungi BOS.";
        } elseif ($user->sisa_cuti_tahunan <= 2) {
            $pesanApprove .= "\n\n⚠️ PERINGATAN: Sisa cuti {$user->name} tinggal {$user->sisa_cuti_tahunan} hari.";
        }

        if (!empty($user->no_wa)) {
            SendFonnteNotification::dispatch($user->no_wa, $pesanApprove);
        }

        $adminWa = Setting::get('fonnte_admin_wa') ?? config('services.fonnte.admin_wa');
        if (!empty($adminWa)) {
            SendFonnteNotification::dispatch($adminWa, $pesanApprove);
        }

        $groupWa = Setting::get('fonnte_group_wa')
            ?? config('services.fonnte.group_wa')
            ?? Setting::get('fonnte_admin_group_id')
            ?? config('services.fonnte.admin_group_id');
        if (!empty($groupWa)) {
            SendFonnteNotification::dispatch($groupWa, $pesanApprove);
        }

        return back()->with('success', 'Cuti disetujui.');
    }

    /** Reject Cuti (Oleh Admin) */
    public function reject(Cuti $cuti)
    {
        if ($cuti->status !== 'pending') {
            return back()->withErrors(['msg' => 'Cuti ini sudah diproses.']);
        }

        $user = $cuti->user;
        $user->increment('sisa_cuti_tahunan', $cuti->jumlah_hari);
        $cuti->update(['status' => 'rejected']);

        $pesanReject = "❌ PENGAJUAN CUTI DI TOLAK\n"
            . "Nama: {$user->name}\n"
            . "Tanggal: {$cuti->tanggal_mulai->format('d/m/Y')} s/d {$cuti->tanggal_selesai->format('d/m/Y')}\n"
            . "Durasi: {$cuti->jumlah_hari} hari\n"
            . "Sisa cuti Anda dikembalikan menjadi: {$user->sisa_cuti_tahunan} hari";

        if (!empty($user->no_wa)) {
            SendFonnteNotification::dispatch($user->no_wa, $pesanReject);
        }

        $adminWa = Setting::get('fonnte_admin_wa') ?? config('services.fonnte.admin_wa');
        if (!empty($adminWa)) {
            SendFonnteNotification::dispatch($adminWa, $pesanReject);
        }

        $groupWa = Setting::get('fonnte_group_wa')
            ?? config('services.fonnte.group_wa')
            ?? Setting::get('fonnte_admin_group_id')
            ?? config('services.fonnte.admin_group_id');
        if (!empty($pemohon->no_wa)) {
         SendFonnteNotification::dispatch($pemohon->no_wa, $pesan);
        }

        $adminWa = Setting::get('fonnte_admin_wa') ?? config('services.fonnte.admin_wa');
        if (!empty($adminWa)) {
            SendFonnteNotification::dispatch($adminWa, $pesan);
        }

        // Kirim ke Grup WA
        $groupWa = Setting::get('fonnte_group_wa')
            ?? config('services.fonnte.group_wa')
            ?? Setting::get('fonnte_admin_group_id')
            ?? config('services.fonnte.admin_group_id');
        if (!empty($groupWa)) {
            SendFonnteNotification::dispatch($groupWa, $pesan);
        }

        return back()->with('success', 'Cuti ditolak. Sisa cuti karyawan telah dikembalikan.');
    }
}