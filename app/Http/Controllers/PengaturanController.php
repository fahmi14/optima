<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $pengaturans = Pengaturan::orderBy('id')->get();

        return view('pengaturan.index', compact('pengaturans'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sbml_organik_pendataan' => ['required', 'numeric', 'min:0'],
            'sbml_organik_pengawasan' => ['required', 'numeric', 'min:0'],
            'sbml_organik_pengolahan' => ['required', 'numeric', 'min:0'],
            'sbml_mitra_pendataan' => ['required', 'numeric', 'min:0'],
            'sbml_mitra_pengawasan' => ['required', 'numeric', 'min:0'],
            'sbml_mitra_pengolahan' => ['required', 'numeric', 'min:0'],
            'jam_kerja_per_hari' => ['required', 'numeric', 'min:1', 'max:24'],
            'tarif_transport_misi_lapangan' => ['required', 'numeric', 'min:0'],
            'min_jam_misi_lapangan' => ['required', 'numeric', 'min:1', 'max:24'],
        ]);

        $labels = [
            'sbml_organik_pendataan' => 'SBML Organik - Pendataan (Rp)',
            'sbml_organik_pengawasan' => 'SBML Organik - Pengawasan (Rp)',
            'sbml_organik_pengolahan' => 'SBML Organik - Pengolahan (Rp)',
            'sbml_mitra_pendataan' => 'SBML Mitra - Pendataan (Rp)',
            'sbml_mitra_pengawasan' => 'SBML Mitra - Pengawasan (Rp)',
            'sbml_mitra_pengolahan' => 'SBML Mitra - Pengolahan (Rp)',
            'jam_kerja_per_hari' => 'Standar Jam Kerja per Hari',
            'tarif_transport_misi_lapangan' => 'Tarif Transport Misi Lapangan (Rp)',
            'min_jam_misi_lapangan' => 'Minimal Jam Kerja Misi Lapangan (Jam)',
        ];

        foreach ($data as $key => $val) {
            Pengaturan::set($key, $val, $labels[$key] ?? null);
        }

        // Sinkronisasi fallback legacy sbml_mitra_per_bulan
        Pengaturan::set('sbml_mitra_per_bulan', $data['sbml_mitra_pendataan'], 'SBML Mitra Bulanan (Rp)');

        return back()->with('success', 'Standar Biaya Masukan (SBML Organik & Mitra) serta aturan jam kerja berhasil diperbarui.');
    }

    public function aplikasiAndroid(): View
    {
        $versionCode = (int) Pengaturan::get('android_apk_version_code', 1);
        $versionName = (string) Pengaturan::get('android_apk_version_name', '1.0.0');
        $notes = (string) Pengaturan::get('android_apk_notes', '');
        $apkRelPath = (string) Pengaturan::get('android_apk_path', '');
        $updatedAt = (string) Pengaturan::get('android_apk_updated_at', '');

        $fullPath = $apkRelPath !== '' ? public_path($apkRelPath) : '';
        $apkExists = $fullPath !== '' && is_file($fullPath);
        $apkSizeMb = $apkExists ? number_format(filesize($fullPath) / (1024 * 1024), 2) : '0';

        return view('pengaturan.aplikasi-android', compact(
            'versionCode',
            'versionName',
            'notes',
            'apkExists',
            'apkSizeMb',
            'updatedAt'
        ));
    }

    public function uploadApk(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Hanya Admin yang dapat mengunggah APK.');

        $validated = $request->validate([
            'version_code' => 'required|integer|min:1',
            'version_name' => 'required|string|max:50',
            'notes' => 'nullable|string|max:2000',
            'apk_file' => 'required|file|max:153600',
        ]);

        $file = $request->file('apk_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'apk') {
            return back()->withErrors(['apk_file' => 'File harus berekstensi .apk'])->withInput();
        }

        $dir = public_path('apk');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'optima-3307-latest.apk';
        $file->move($dir, $filename);

        Pengaturan::set('android_apk_version_code', (string) $validated['version_code'], 'Android APK Version Code');
        Pengaturan::set('android_apk_version_name', trim($validated['version_name']), 'Android APK Version Name');
        Pengaturan::set('android_apk_notes', trim((string) ($validated['notes'] ?? '')), 'Catatan Rilis Android APK');
        Pengaturan::set('android_apk_path', 'apk/' . $filename, 'Path File Android APK');
        Pengaturan::set('android_apk_updated_at', now()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB', 'Waktu Update Android APK');

        return back()->with('success', 'APK versi ' . trim($validated['version_name']) . ' (Code ' . $validated['version_code'] . ') berhasil diunggah.');
    }

    public function downloadApk()
    {
        $apkRelPath = (string) Pengaturan::get('android_apk_path', '');
        $versionName = (string) Pengaturan::get('android_apk_version_name', '1.0.0');
        $fullPath = $apkRelPath !== '' ? public_path($apkRelPath) : '';

        if ($fullPath === '' || !is_file($fullPath)) {
            return redirect()->route('aplikasi-android.index')
                ->with('error', 'File APK belum tersedia di server.');
        }

        $safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '_', $versionName);
        return response()->download($fullPath, 'OPTIMA-3307-v' . $safeVersion . '.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
