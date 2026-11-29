<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        return view('super-admin.settings.index');
    }

    /** Simpan pengaturan berdasarkan section (umum, fonnte, alert) */
    public function update(Request $request)
    {
        $section = $request->input('section');

        // 1. Bagian Umum & Login
        if ($section === 'umum') {
            $validated = $request->validate([
                'app_name'             => 'required|string|max:100',
                'login_title'          => 'required|string|max:150',
                'login_subtitle'       => 'required|string|max:200',
                'login_branding_title' => 'nullable|string|max:200',
                'login_branding_desc'  => 'nullable|string|max:300',
                'favicon'              => 'nullable|image|mimes:png,ico,jpg,jpeg|max:512',
                'login_logo'           => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
                'pwa_icon_192'         => 'nullable|image|mimes:png|max:2048',
                'pwa_icon_512'         => 'nullable|image|mimes:png|max:2048',
            ]);

            if ($request->hasFile('favicon')) {
                $old = Setting::get('favicon');
                if ($old && Storage::disk('public')->exists($old)) {
                    Storage::disk('public')->delete($old);
                }
                $path = $request->file('favicon')->store('favicon', 'public');
                Setting::set('favicon', $path);
            }

            if ($request->hasFile('login_logo')) {
                $old = Setting::get('login_logo');
                if ($old && Storage::disk('public')->exists($old)) {
                    Storage::disk('public')->delete($old);
                }
                $path = $request->file('login_logo')->store('branding', 'public');
                Setting::set('login_logo', $path);
            }

            $version = Setting::get('pwa_icon_version', '1');
            $iconsDir = public_path('icons');

            if (($request->hasFile('pwa_icon_192') || $request->hasFile('pwa_icon_512')) && !is_dir($iconsDir)) {
                mkdir($iconsDir, 0755, true);
            }

            $pwaUpdated = false;

            if ($request->hasFile('pwa_icon_192')) {
                $this->resizePng($request->file('pwa_icon_192')->getRealPath(), $iconsDir . '/icon-192.png', 192, 192);
                $pwaUpdated = true;
            }

            if ($request->hasFile('pwa_icon_512')) {
                $this->resizePng($request->file('pwa_icon_512')->getRealPath(), $iconsDir . '/icon-512.png', 512, 512);
                $pwaUpdated = true;
            }

            if ($pwaUpdated) {
                $version = (string) time();
                Setting::set('pwa_icon_version', $version);
            }

            foreach ([
                'app_name',
                'login_title',
                'login_subtitle',
                'login_branding_title',
                'login_branding_desc',
            ] as $key) {
                if (array_key_exists($key, $validated)) {
                    Setting::set($key, $validated[$key]);
                }
            }

            // Sinkronkan nama aplikasi & versi ikon ke public/manifest.json
            $this->syncManifest($validated['app_name'] ?? 'Sistem Cuti', $version);

            return back()
                ->with('success', 'Pengaturan Umum & Login berhasil disimpan.')
                ->with('active_section', 'umum');
        }

        // 2. Bagian WhatsApp (Fonnte)
        if ($section === 'fonnte') {
            $validated = $request->validate([
                'fonnte_token'          => 'nullable|string|max:255',
                'fonnte_admin_wa'       => 'nullable|string|max:20',
                'fonnte_group_wa'       => 'nullable|string|max:100',
                'fonnte_admin_group_id' => 'nullable|string|max:100',
            ]);

            foreach ([
                'fonnte_token',
                'fonnte_admin_wa',
                'fonnte_group_wa',
                'fonnte_admin_group_id',
            ] as $key) {
                Setting::set($key, $validated[$key] ?? null);
            }

            $this->updateEnv([
                'FONNTE_TOKEN'          => $validated['fonnte_token'] ?? '',
                'FONNTE_ADMIN_WA'       => $validated['fonnte_admin_wa'] ?? '',
                'FONNTE_GROUP_WA'       => $validated['fonnte_group_wa'] ?? '',
                'FONNTE_ADMIN_GROUP_ID' => $validated['fonnte_admin_group_id'] ?? '',
            ]);

            Artisan::call('config:clear');

            return back()
                ->with('success', 'Pengaturan WhatsApp (Fonnte) berhasil disimpan.')
                ->with('active_section', 'fonnte');
        }

        // 3. Bagian Pesan Alert
        if ($section === 'alert') {
            $alertKeys = [
                'alert_judul_batas_bulanan_pas',
                'alert_judul_gagal_cuti',
                'alert_cuti_habis',
                'alert_melebihi_sisa',
                'alert_sisa_menipis',
                'alert_cuti_berhasil',
                'alert_tanggal_tidak_valid',
                'alert_batas_bulanan_pas',
                'alert_batas_bulanan_lebih',
                'alert_konfirmasi_batal_cuti',
                'alert_cuti_dibatalkan',
                'alert_batal_bukan_pemilik',
                'alert_batal_bukan_pending',
                'alert_cuti_sudah_diproses',
                'alert_cuti_disetujui',
                'alert_cuti_ditolak',
                'alert_login_terkunci',
                'alert_login_salah_sisa',
                'alert_login_gagal',
                'alert_akun_ditambahkan',
                'alert_akun_diperbarui',
                'alert_akun_dihapus',
                'alert_hapus_akun_sendiri',
                'alert_akun_dibuka',
                'alert_reset_cuti_massal',
                'alert_profil_diperbarui',
                'alert_foto_terlalu_besar',
                'alert_foto_bukan_gambar',
                'alert_foto_format_salah',
                'alert_foto_maksimal',
                'alert_foto_gagal_upload',
                'alert_password_minimal',
                'alert_password_konfirmasi',
            ];

            $rules = [];
            foreach ($alertKeys as $key) {
                $rules[$key] = 'nullable|string|max:500';
            }

            $validated = $request->validate($rules);

            foreach ($alertKeys as $key) {
                if ($request->has($key)) {
                    Setting::set($key, $validated[$key] ?? null);
                }
            }

            return back()
                ->with('success', 'Pengaturan Pesan Alert berhasil disimpan.')
                ->with('active_section', 'alert');
        }

        return back()->withErrors(['msg' => 'Bagian pengaturan tidak dikenali.']);
    }

    /** Export database (MySQL .sql / SQLite .sqlite) */
    public function exportDatabase()
    {
        $connection = config('database.default');

        if ($connection === 'sqlite') {
            $path = config('database.connections.sqlite.database') ?: database_path('database.sqlite');

            if (!file_exists($path)) {
                return back()->withErrors(['msg' => 'File database SQLite tidak ditemukan.']);
            }

            return response()->download($path, 'backup-' . now()->format('Ymd-His') . '.sqlite');
        }

        if ($connection === 'mysql') {
            $dbName = config('database.connections.mysql.database');
            $filename = 'backup-' . ($dbName ?: 'mysql') . '-' . now()->format('Ymd-His') . '.sql';

            $sql = "-- Backup Database MySQL: {$dbName}\n";
            $sql .= "-- Tanggal: " . now()->toDateTimeString() . "\n\n";
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n";
            $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            $sql .= "SET NAMES utf8mb4;\n\n";

            $tables = DB::select('SHOW TABLES');

            foreach ($tables as $tableObj) {
                $table = array_values((array) $tableObj)[0];

                $createResult = DB::select("SHOW CREATE TABLE `{$table}`");
                $createSql = $createResult[0]->{'Create Table'} ?? null;

                if ($createSql) {
                    $sql .= "-- Struktur tabel `{$table}`\n";
                    $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
                    $sql .= $createSql . ";\n\n";
                }

                $rows = DB::table($table)->get();
                if ($rows->count() > 0) {
                    $sql .= "-- Data tabel `{$table}`\n";

                    foreach ($rows as $row) {
                        $rowArray = (array) $row;
                        $columns = array_map(fn($col) => "`{$col}`", array_keys($rowArray));
                        $values = array_map(function ($val) {
                            if (is_null($val)) {
                                return 'NULL';
                            }
                            if (is_bool($val)) {
                                return $val ? '1' : '0';
                            }
                            if (is_int($val) || is_float($val)) {
                                return (string) $val;
                            }
                            return DB::getPdo()->quote((string) $val);
                        }, array_values($rowArray));

                        $sql .= "INSERT INTO `{$table}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n";
                    }

                    $sql .= "\n";
                }
            }

            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

            return response($sql, 200, [
                'Content-Type'        => 'application/sql; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        return back()->withErrors(['msg' => 'Koneksi database tidak didukung untuk export otomatis.']);
    }

    /** Import database (SQLite / MySQL .sql) */
    public function importDatabase(Request $request)
    {
        $request->validate([
            'database_file' => 'required|file|max:51200',
        ], [
            'database_file.required' => 'Pilih file database terlebih dahulu.',
            'database_file.max'      => 'Ukuran file maksimal 50 MB.',
        ]);

        $file = $request->file('database_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $connection = config('database.default');

        if ($connection === 'sqlite') {
            if (!in_array($ext, ['sqlite', 'db'])) {
                return back()->withErrors(['msg' => 'File harus berformat .sqlite atau .db']);
            }

            $oldPath = config('database.connections.sqlite.database') ?: database_path('database.sqlite');
            $backupPath = database_path('database-backup-' . now()->format('Ymd-His') . '.sqlite');
            if (file_exists($oldPath)) {
                copy($oldPath, $backupPath);
            }

            $file->move(dirname($oldPath), basename($oldPath));
            Artisan::call('config:clear');

            return back()
                ->with('success', 'Database SQLite berhasil diimpor. Backup lama tersimpan sebagai ' . basename($backupPath))
                ->with('active_section', 'database');
        }

        if ($connection === 'mysql') {
            if ($ext !== 'sql') {
                return back()->withErrors(['msg' => 'Untuk database MySQL, pilih file berformat .sql']);
            }

            $sqlContent = file_get_contents($file->getRealPath());
            if ($sqlContent === false || trim($sqlContent) === '') {
                return back()->withErrors(['msg' => 'File .sql kosong atau tidak dapat dibaca.']);
            }

            DB::unprepared($sqlContent);

            return back()
                ->with('success', 'File backup MySQL (.sql) berhasil diimpor.')
                ->with('active_section', 'database');
        }

        return back()->withErrors(['msg' => 'Koneksi database tidak didukung untuk import.']);
    }

    /** Helper: sinkronisasi public/manifest.json */
    private function syncManifest(string $appName, string $version): void
    {
        $manifestPath = public_path('manifest.json');
        $manifest = file_exists($manifestPath)
            ? (json_decode(file_get_contents($manifestPath), true) ?: [])
            : [];

        $manifest['name'] = $appName;
        $manifest['short_name'] = $appName;
        $manifest['start_url'] = $manifest['start_url'] ?? '/';
        $manifest['display'] = $manifest['display'] ?? 'standalone';
        $manifest['background_color'] = $manifest['background_color'] ?? '#0A1628';
        $manifest['theme_color'] = $manifest['theme_color'] ?? '#0E8A8F';
        $manifest['icons'] = [
            [
                'src'     => '/icons/icon-192.png?v=' . $version,
                'sizes'   => '192x192',
                'type'    => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src'     => '/icons/icon-512.png?v=' . $version,
                'sizes'   => '512x512',
                'type'    => 'image/png',
                'purpose' => 'any',
            ],
        ];

        file_put_contents(
            $manifestPath,
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    /** Helper: update key di .env */
    private function updateEnv(array $data): void
    {
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            return;
        }

        $content = file_get_contents($envPath);

        foreach ($data as $key => $value) {
            $value = $value ?? '';
            if (preg_match("/^{$key}=.*/m", $content)) {
                $content = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $content);
            } else {
                $content .= "\n{$key}={$value}";
            }
        }

        file_put_contents($envPath, $content);
    }

    /** Helper: resize PNG untuk ikon PWA (fallback copy jika GD tidak aktif) */
    private function resizePng(string $sourcePath, string $destPath, int $width, int $height): void
    {
        if (!function_exists('imagecreatefrompng')) {
            copy($sourcePath, $destPath);
            return;
        }

        $src = @imagecreatefrompng($sourcePath);
        if (!$src) {
            copy($sourcePath, $destPath);
            return;
        }

        $dst = imagecreatetruecolor($width, $height);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $width, $height, $transparent);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $height, imagesx($src), imagesy($src));
        imagepng($dst, $destPath);

        imagedestroy($src);
        imagedestroy($dst);
    }
}