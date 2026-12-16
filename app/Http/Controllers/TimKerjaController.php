<?php

namespace App\Http\Controllers;

use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimKerjaController extends Controller
{
    public function index(): View
    {
        TimKerja::syncKetuaFromUsers();

        $timKerjas = TimKerja::withCount(['users', 'anggotaUsers', 'masterKegiatans'])->orderBy('nama')->get();
        $organikUsers = User::query()
            ->where(fn ($q) => $q->where('tipe', 'organik')->orWhere('role', 'pegawai'))
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'jabatan']);

        return view('master.tim.index', compact('timKerjas', 'organikUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:tim_kerjas,kode'],
            'nama' => ['required', 'string', 'max:255'],
            'ketua_tim' => ['nullable', 'string', 'max:255'],
        ]);

        $data['ketua_tim'] = trim((string) ($data['ketua_tim'] ?? '')) ?: null;

        $tim = TimKerja::create($data);
        $tim->syncKetuaToUser($tim->ketua_tim);
        TimKerja::syncKetuaFromUsers();

        return back()->with('success', 'Tim Kerja berhasil ditambahkan.');
    }

    public function update(Request $request, TimKerja $tim): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:tim_kerjas,kode,' . $tim->id],
            'nama' => ['required', 'string', 'max:255'],
            'ketua_tim' => ['nullable', 'string', 'max:255'],
        ]);

        $oldKetua = $tim->ketua_tim;
        $data['ketua_tim'] = trim((string) ($data['ketua_tim'] ?? '')) ?: null;

        $tim->update($data);

        if (TimKerja::normalizeKetuaName($oldKetua) !== TimKerja::normalizeKetuaName($tim->ketua_tim) && $oldKetua) {
            $oldNorm = TimKerja::normalizeKetuaName($oldKetua);
            $oldUser = User::where('tipe', 'organik')->get()
                ->first(fn (User $u) => TimKerja::normalizeKetuaName($u->name) === $oldNorm);
            if ($oldUser) {
                $remainingIds = $oldUser->timKerjas()->pluck('tim_kerjas.id')
                    ->map(fn ($id) => (int) $id)
                    ->reject(fn (int $id) => $id === (int) $tim->id)
                    ->values()
                    ->all();
                $oldUser->syncTimKerjas($remainingIds);
            }
        }

        if ($tim->ketua_tim) {
            $tim->syncKetuaToUser($tim->ketua_tim);
        }
        TimKerja::syncKetuaFromUsers();

        return back()->with('success', 'Tim Kerja berhasil diperbarui.');
    }

    public function destroy(TimKerja $tim): RedirectResponse
    {
        $tim->delete();

        return back()->with('success', 'Tim Kerja berhasil dihapus.');
    }
}
