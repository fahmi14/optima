<?php

namespace App\Http\Controllers\Api;

use App\Models\LaporanFoto;
use App\Models\LaporanKegiatan;
use App\Models\LaporanKunjungan;
use App\Models\Penugasan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LaporanController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = LaporanKegiatan::with(['kunjungans', 'fotos'])
            ->where('user_id', $request->user()->id);

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->input('tanggal'));
        }

        if ($request->filled('penugasan_id')) {
            $query->where('penugasan_id', (int) $request->input('penugasan_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $items = $query->latest('tanggal')->latest('id')->limit(50)->get();

        return $this->ok(['laporan' => $items->map(fn ($l) => $this->serialize($l))->values()]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $laporan = LaporanKegiatan::with(['kunjungans', 'fotos'])
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $laporan) {
            return $this->fail('Laporan tidak ditemukan.', 404);
        }

        return $this->ok(['laporan' => $this->serialize($laporan)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request);

        $penugasan = null;
        if (! empty($data['penugasan_id'])) {
            $penugasan = Penugasan::where('id', $data['penugasan_id'])
                ->where('user_id', $request->user()->id)
                ->first();

            if (! $penugasan) {
                return $this->fail('Penugasan tidak ditemukan atau bukan milik Anda.', 404);
            }
        }

        return DB::transaction(function () use ($data, $request, $penugasan) {
            $laporan = LaporanKegiatan::firstOrNew([
                'uuid' => $data['uuid'],
                'user_id' => $request->user()->id,
            ]);

            $status = $data['status'] ?? $laporan->status ?? 'draft';
            if (! in_array($status, ['draft', 'terkirim'], true) || $laporan->status === 'diverifikasi') {
                $status = $laporan->status ?? 'draft';
            }

            $laporan->fill([
                'penugasan_id' => $penugasan?->id,
                'jenis' => $data['jenis'] ?? $laporan->jenis ?? 'lapangan',
                'tanggal' => $data['tanggal'],
                'status' => $status,
                'progres_persen' => $data['progres_persen'] ?? 0,
                'capaian' => $data['capaian'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'berangkat_at' => $this->parseDate($data['berangkat_at'] ?? null),
                'berangkat_lat' => $data['berangkat_lat'] ?? null,
                'berangkat_lng' => $data['berangkat_lng'] ?? null,
                'berangkat_akurasi' => $data['berangkat_akurasi'] ?? null,
                'berangkat_alamat' => $data['berangkat_alamat'] ?? null,
                'kembali_at' => $this->parseDate($data['kembali_at'] ?? null),
                'kembali_lat' => $data['kembali_lat'] ?? null,
                'kembali_lng' => $data['kembali_lng'] ?? null,
                'kembali_akurasi' => $data['kembali_akurasi'] ?? null,
                'kembali_alamat' => $data['kembali_alamat'] ?? null,
            ]);
            $laporan->save();

            if (array_key_exists('kunjungans', $data) && is_array($data['kunjungans'])) {
                $keep = [];

                foreach ($data['kunjungans'] as $index => $row) {
                    $uuid = $row['uuid'] ?? (string) Str::uuid();

                    $kunjungan = LaporanKunjungan::firstOrNew([
                        'uuid' => $uuid,
                        'laporan_kegiatan_id' => $laporan->id,
                    ]);

                    $kunjungan->fill([
                        'kegiatan_id' => $row['kegiatan_id'] ?? null,
                        'urutan' => $row['urutan'] ?? $index + 1,
                        'nama_kegiatan' => $row['nama_kegiatan'] ?? null,
                        'kecamatan_nama' => $row['kecamatan_nama'] ?? null,
                        'desa_nama' => $row['desa_nama'] ?? null,
                        'pejabat_nama' => $row['pejabat_nama'] ?? null,
                        'responden_nama' => $row['responden_nama'] ?? null,
                        'catatan' => $row['catatan'] ?? null,
                        'status' => $row['status'] ?? 'selesai',
                        'waktu' => $this->parseDate($row['waktu'] ?? null),
                        'lat' => $row['lat'] ?? null,
                        'lng' => $row['lng'] ?? null,
                        'akurasi' => $row['akurasi'] ?? null,
                        'alamat' => $row['alamat'] ?? null,
                    ]);
                    $kunjungan->save();
                    $keep[] = $kunjungan->uuid;
                }

                LaporanKunjungan::where('laporan_kegiatan_id', $laporan->id)
                    ->whereNotIn('uuid', $keep)
                    ->delete();
            }

            if (array_key_exists('fotos', $data) && is_array($data['fotos'])) {
                foreach ($data['fotos'] as $row) {
                    if (empty($row['uuid'])) {
                        continue;
                    }

                    $kunjungan = null;
                    if (! empty($row['kunjungan_uuid'])) {
                        $kunjungan = LaporanKunjungan::where('uuid', $row['kunjungan_uuid'])
                            ->where('laporan_kegiatan_id', $laporan->id)
                            ->first();
                    }

                    LaporanFoto::updateOrCreate(
                        ['uuid' => $row['uuid'], 'laporan_kegiatan_id' => $laporan->id],
                        [
                            'laporan_kunjungan_id' => $kunjungan?->id,
                            'path' => $row['path'] ?? '',
                            'lat' => $row['lat'] ?? null,
                            'lng' => $row['lng'] ?? null,
                            'akurasi' => $row['akurasi'] ?? null,
                            'alamat' => $row['alamat'] ?? null,
                            'taken_at' => $this->parseDate($row['taken_at'] ?? null),
                            'watermark' => $row['watermark'] ?? null,
                            'mime' => $row['mime'] ?? 'image/jpeg',
                            'size' => (int) ($row['size'] ?? 0),
                            'sha256' => $row['sha256'] ?? null,
                        ]
                    );
                }
            }

            $laporan->recalculateTotals();
            $this->syncPenugasan($laporan, $penugasan);

            return $this->ok([
                'laporan' => $this->serialize($laporan->fresh(['kunjungans', 'fotos'])),
            ], [], $laporan->wasRecentlyCreated ? 201 : 200);
        });
    }

    /**
     * Upload satu foto (multipart). Metadata geotag ikut dikirim.
     */
    public function uploadFoto(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
            'uuid' => ['required', 'string', 'max:64'],
            'laporan_uuid' => ['required', 'string', 'max:64'],
            'kunjungan_uuid' => ['nullable', 'string', 'max:64'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'taken_at' => ['nullable', 'date'],
            'watermark' => ['nullable', 'string', 'max:2000'],
        ]);

        $laporan = LaporanKegiatan::where('uuid', $data['laporan_uuid'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $laporan) {
            return $this->fail('Laporan tidak ditemukan. Simpan draft laporan terlebih dahulu.', 404);
        }

        $kunjungan = null;
        if (! empty($data['kunjungan_uuid'])) {
            $kunjungan = LaporanKunjungan::where('uuid', $data['kunjungan_uuid'])
                ->where('laporan_kegiatan_id', $laporan->id)
                ->first();
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $size = (int) $file->getSize();
        $mime = $file->getClientMimeType() ?: 'image/jpeg';
        $dir = public_path('uploads/laporan/'.$request->user()->id.'/'.now()->format('Y-m'));

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = $data['uuid'].'.'.$extension;
        $file->move($dir, $filename);

        $relative = 'uploads/laporan/'.$request->user()->id.'/'.now()->format('Y-m').'/'.$filename;

        $foto = LaporanFoto::updateOrCreate(
            ['uuid' => $data['uuid'], 'laporan_kegiatan_id' => $laporan->id],
            [
                'laporan_kunjungan_id' => $kunjungan?->id,
                'path' => $relative,
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'akurasi' => $data['akurasi'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'taken_at' => $this->parseDate($data['taken_at'] ?? null) ?? now(),
                'watermark' => $data['watermark'] ?? null,
                'mime' => $mime,
                'size' => $size,
                'sha256' => hash_file('sha256', public_path($relative)) ?: null,
            ]
        );

        $laporan->recalculateTotals();

        return $this->ok([
            'foto' => $this->fotoPayload($foto->fresh()),
            'total_foto' => $laporan->total_foto,
        ], [], $foto->wasRecentlyCreated ? 201 : 200);
    }

    public function kirim(Request $request, string $uuid): JsonResponse
    {
        $laporan = LaporanKegiatan::with(['kunjungans', 'fotos'])
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $laporan) {
            return $this->fail('Laporan tidak ditemukan.', 404);
        }

        if ($laporan->total_foto < 1) {
            return $this->fail('Belum ada foto. Ambil minimal satu foto kunjungan sebelum mengirim laporan.', 422);
        }

        $laporan->status = 'terkirim';
        $laporan->dikirim_at = now();
        $laporan->save();

        $this->syncPenugasan($laporan, $laporan->penugasan);

        return $this->ok([
            'laporan' => $this->serialize($laporan->fresh(['kunjungans', 'fotos'])),
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'uuid' => ['required', 'string', 'max:64'],
            'penugasan_id' => ['nullable', 'integer', 'exists:penugasans,id'],
            'jenis' => ['nullable', 'in:lapangan,kantor'],
            'tanggal' => ['required', 'date'],
            'status' => ['nullable', 'in:draft,terkirim'],
            'progres_persen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'capaian' => ['nullable', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:5000'],

            'berangkat_at' => ['nullable', 'date'],
            'berangkat_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'berangkat_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'berangkat_akurasi' => ['nullable', 'numeric', 'min:0'],
            'berangkat_alamat' => ['nullable', 'string', 'max:500'],

            'kembali_at' => ['nullable', 'date'],
            'kembali_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'kembali_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'kembali_akurasi' => ['nullable', 'numeric', 'min:0'],
            'kembali_alamat' => ['nullable', 'string', 'max:500'],

            'kunjungans' => ['nullable', 'array'],
            'kunjungans.*.uuid' => ['nullable', 'string', 'max:64'],
            'kunjungans.*.kegiatan_id' => ['nullable', 'integer'],
            'kunjungans.*.urutan' => ['nullable', 'integer', 'min:1'],
            'kunjungans.*.nama_kegiatan' => ['nullable', 'string', 'max:255'],
            'kunjungans.*.kecamatan_nama' => ['nullable', 'string', 'max:150'],
            'kunjungans.*.desa_nama' => ['nullable', 'string', 'max:150'],
            'kunjungans.*.pejabat_nama' => ['nullable', 'string', 'max:150'],
            'kunjungans.*.responden_nama' => ['nullable', 'string', 'max:150'],
            'kunjungans.*.catatan' => ['nullable', 'string', 'max:2000'],
            'kunjungans.*.status' => ['nullable', 'string', 'max:30'],
            'kunjungans.*.waktu' => ['nullable', 'date'],
            'kunjungans.*.lat' => ['nullable', 'numeric'],
            'kunjungans.*.lng' => ['nullable', 'numeric'],
            'kunjungans.*.akurasi' => ['nullable', 'numeric'],
            'kunjungans.*.alamat' => ['nullable', 'string', 'max:500'],

            'fotos' => ['nullable', 'array'],
            'fotos.*.uuid' => ['required', 'string', 'max:64'],
            'fotos.*.kunjungan_uuid' => ['nullable', 'string', 'max:64'],
            'fotos.*.path' => ['nullable', 'string', 'max:500'],
            'fotos.*.lat' => ['nullable', 'numeric'],
            'fotos.*.lng' => ['nullable', 'numeric'],
            'fotos.*.akurasi' => ['nullable', 'numeric'],
            'fotos.*.alamat' => ['nullable', 'string', 'max:500'],
            'fotos.*.taken_at' => ['nullable', 'date'],
            'fotos.*.watermark' => ['nullable', 'string', 'max:2000'],
            'fotos.*.mime' => ['nullable', 'string', 'max:60'],
            'fotos.*.size' => ['nullable', 'integer', 'min:0'],
            'fotos.*.sha256' => ['nullable', 'string', 'max:64'],
        ]);
    }

    private function syncPenugasan(LaporanKegiatan $laporan, ?Penugasan $penugasan): void
    {
        if (! $penugasan) {
            return;
        }

        $updates = [];

        if ((int) $laporan->progres_persen > 0) {
            $updates['progres_persen'] = max((int) $penugasan->progres_persen, (int) $laporan->progres_persen);
        }

        if ($laporan->status === 'terkirim' && ! in_array($penugasan->status, ['Selesai'], true)) {
            $updates['status'] = 'Menunggu Verifikasi';
        }

        if ($updates) {
            $penugasan->update($updates);
        }
    }

    private function serialize(LaporanKegiatan $l): array
    {
        return [
            'id' => $l->id,
            'uuid' => $l->uuid,
            'penugasan_id' => $l->penugasan_id,
            'jenis' => $l->jenis,
            'tanggal' => $l->tanggal?->toDateString(),
            'status' => $l->status,
            'progres_persen' => (int) $l->progres_persen,
            'capaian' => $l->capaian,
            'catatan' => $l->catatan,
            'berangkat_at' => $l->berangkat_at?->toIso8601String(),
            'berangkat' => $this->lokasi($l->berangkat_lat, $l->berangkat_lng, $l->berangkat_akurasi, $l->berangkat_alamat),
            'kembali_at' => $l->kembali_at?->toIso8601String(),
            'kembali' => $this->lokasi($l->kembali_lat, $l->kembali_lng, $l->kembali_akurasi, $l->kembali_alamat),
            'total_kegiatan' => (int) $l->total_kegiatan,
            'total_foto' => (int) $l->total_foto,
            'dikirim_at' => $l->dikirim_at?->toIso8601String(),
            'kunjungans' => $l->kunjungans->map(fn (LaporanKunjungan $k) => [
                'id' => $k->id,
                'uuid' => $k->uuid,
                'kegiatan_id' => $k->kegiatan_id,
                'urutan' => (int) $k->urutan,
                'nama_kegiatan' => $k->nama_kegiatan,
                'kecamatan_nama' => $k->kecamatan_nama,
                'desa_nama' => $k->desa_nama,
                'pejabat_nama' => $k->pejabat_nama,
                'responden_nama' => $k->responden_nama,
                'catatan' => $k->catatan,
                'status' => $k->status,
                'waktu' => $k->waktu?->toIso8601String(),
                'lokasi' => $this->lokasi($k->lat, $k->lng, $k->akurasi, $k->alamat),
                'total_foto' => $k->fotos->count(),
            ])->values(),
            'fotos' => $l->fotos->map(fn (LaporanFoto $f) => $this->fotoPayload($f))->values(),
        ];
    }

    private function fotoPayload(LaporanFoto $f): array
    {
        return [
            'id' => $f->id,
            'uuid' => $f->uuid,
            'laporan_kunjungan_id' => $f->laporan_kunjungan_id,
            'url' => $f->url,
            'path' => $f->path,
            'lat' => $f->lat !== null ? (float) $f->lat : null,
            'lng' => $f->lng !== null ? (float) $f->lng : null,
            'akurasi' => $f->akurasi !== null ? (float) $f->akurasi : null,
            'alamat' => $f->alamat,
            'taken_at' => $f->taken_at?->toIso8601String(),
            'watermark' => $f->watermark,
            'mime' => $f->mime,
            'size' => (int) $f->size,
            'sha256' => $f->sha256,
        ];
    }

    private function lokasi(mixed $lat, mixed $lng, mixed $akurasi, mixed $alamat): ?array
    {
        if ($lat === null && $lng === null) {
            return null;
        }

        return [
            'lat' => $lat !== null ? (float) $lat : null,
            'lng' => $lng !== null ? (float) $lng : null,
            'akurasi' => $akurasi !== null ? (float) $akurasi : null,
            'alamat' => $alamat,
        ];
    }
}
