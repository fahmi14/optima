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
}
