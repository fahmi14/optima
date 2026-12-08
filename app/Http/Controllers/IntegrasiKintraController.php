<?php

namespace App\Http\Controllers;

use App\Models\MasterKegiatan;
use App\Models\TimKerja;
use App\Models\User;
use App\Services\KintraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegrasiKintraController extends Controller
{
    public function __construct(
        private readonly KintraService $kintra
    ) {}

    public function index(Request $request): View
    {
        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $timKerjaId = $request->filled('tim_kerja_id') ? (int) $request->input('tim_kerja_id') : null;
        $search = trim((string) $request->input('search', ''));

        $health = $this->kintra->health();

        $query = MasterKegiatan::query()
            ->with('timKerja:id,nama')
            ->withCount('periodes');

        $auth = auth()->user();
        if ($auth && $auth->hasRole('katim')) {
            $katimTeamIds = $auth->managedTimKerjaIds();
            $query->whereIn('tim_kerja_id', empty($katimTeamIds) ? [0] : $katimTeamIds);
        }

        if ($tahun !== null) {
            $query->where('tahun', $tahun);
        }
        if ($timKerjaId !== null) {
            $query->where('tim_kerja_id', $timKerjaId);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        $kegiatans = $query->orderByDesc('tahun')->orderBy('nama')->get();

        $officerTipe = (string) $request->input('officer_tipe', '');
        $officerGrade = (string) $request->input('officer_grade', '');
        $officerStatus = (string) $request->input('officer_status', '');
        $officerSearch = trim((string) $request->input('officer_search', ''));

        $officerQuery = User::query()
            ->with(['timKerja:id,nama', 'kecamatan:id,nama', 'masterMitra:id,user_id,sobat_id,alamat_kecamatan'])
            ->where(function ($q) {
                $q->whereNotNull('kintra_grade')
                    ->orWhereNotNull('kintra_synced_at')
                    ->orWhere('kintra_is_blacklisted', true)
                    ->orWhere('kintra_is_recommended', true);
            });

        if (in_array($officerTipe, ['organik', 'mitra'], true)) {
            $officerQuery->where('tipe', $officerTipe);
        }
        if ($officerGrade !== '') {
            $officerQuery->where('kintra_grade', $officerGrade);
        }
        if ($officerStatus === 'recommended') {
            $officerQuery->where('kintra_is_recommended', true);
        } elseif ($officerStatus === 'blacklisted') {
            $officerQuery->where('kintra_is_blacklisted', true);
        }
        if ($officerSearch !== '') {
            $officerQuery->where(function ($q) use ($officerSearch) {
                $q->where('name', 'like', "%{$officerSearch}%")
                    ->orWhere('nip', 'like', "%{$officerSearch}%")
                    ->orWhere('id_sobat', 'like', "%{$officerSearch}%")
                    ->orWhere('email', 'like', "%{$officerSearch}%");
            });
        }

        $syncedUsers = $officerQuery->orderBy('kintra_is_blacklisted', 'desc')
            ->orderByDesc('kintra_score')
            ->orderBy('name')
            ->paginate(20, ['*'], 'officer_page')
            ->withQueryString();

        $timKerjas = TimKerja::orderBy('nama')->get(['id', 'nama']);
        $tahunList = MasterKegiatan::select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        return view('integrasi.kintra.index', compact(
            'health',
            'kegiatans',
            'syncedUsers',
            'timKerjas',
            'tahunList',
            'tahun',
            'timKerjaId',
            'search',
            'officerTipe',
            'officerGrade',
            'officerStatus',
            'officerSearch'
        ));
    }

    public function health(): JsonResponse
    {
        return response()->json($this->kintra->health());
    }

    public function syncActivities(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'master_ids' => ['required', 'array', 'min:1'],
            'master_ids.*' => ['integer', 'exists:master_kegiatans,id'],
        ], [
            'master_ids.required' => 'Centang minimal 1 kegiatan yang akan dikirim ke KINTRA.',
        ]);

        $masters = MasterKegiatan::whereIn('id', $data['master_ids'])->get();
        $syncedActivities = 0;
        $teamsProcessed = 0;
        $updatedUsers = 0;
        $notFoundEmails = [];
        $errors = [];

        foreach ($masters as $master) {
            $res = $this->kintra->pushMasterAndAllocate($master);
            if ($res['ok']) {
                $syncedActivities++;
                $teamsProcessed += (int) ($res['teams_processed'] ?? 0);
                $updatedUsers += $res['updated_users'];
                $notFoundEmails = array_merge($notFoundEmails, $res['not_found_emails']);
            } else {
                $errors[] = "{$master->nama}: {$res['message']}";
            }
        }

        $notFoundEmails = array_values(array_unique($notFoundEmails));

        if ($syncedActivities === 0 && !empty($errors)) {
            return back()->with('error', implode(' | ', $errors));
        }

        $msg = "Berhasil mengirim {$syncedActivities} kegiatan ({$teamsProcessed} tim diproses KINTRA) & memperbarui nilai {$updatedUsers} petugas.";
        if (!empty($notFoundEmails)) {
            $msg .= ' Email belum terdaftar di KINTRA: ' . implode(', ', $notFoundEmails) . '.';
        }
        if (!empty($errors)) {
            $msg .= ' Gagal pada sebagian kegiatan: ' . implode('; ', $errors);
        }

        return back()->with('success', $msg);
    }

    public function activityScores(MasterKegiatan $master): JsonResponse
    {
        $res = $this->kintra->pullMasterScores($master);

        return response()->json([
            'ok' => $res['ok'],
            'message' => $res['message'],
            'master_nama' => $master->nama_lengkap ?: $master->nama,
            'kintra_activity_id' => $master->kintra_activity_id,
            'summary' => $res['summary'],
            'recap' => $res['recap'],
        ]);
    }

    public function syncOfficers(Request $request): RedirectResponse
    {
        $page = 1;
        $updated = 0;
        $userLookup = $this->kintra->buildUserLookup();

        do {
            $res = $this->kintra->officers(['per_page' => 100, 'page' => $page]);
            if (!$res['ok']) {
                return back()->with('error', $res['message']);
            }

            $payload = $res['data'];
            $items = [];
            $lastPage = 1;

            if (is_array($payload)) {
                if (isset($payload['data']) && is_array($payload['data'])) {
                    $items = $payload['data'];
                    $lastPage = (int) ($payload['last_page'] ?? $payload['meta']['last_page'] ?? 1);
                } elseif (isset($payload['items']) && is_array($payload['items'])) {
                    $items = $payload['items'];
                    $lastPage = (int) ($payload['last_page'] ?? 1);
                } else {
                    $items = $payload;
                }
            }

            foreach ($items as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $user = $this->kintra->matchUser($row, $userLookup);
                if (!$user) {
                    continue;
                }

                $user->update([
                    'kintra_officer_id' => isset($row['id']) ? (string) $row['id'] : $user->kintra_officer_id,
                    'kintra_grade' => $row['grade'] ?? $user->kintra_grade,
                    'kintra_score' => isset($row['average_score']) ? (float) $row['average_score'] : (isset($row['final_score']) ? (float) $row['final_score'] : $user->kintra_score),
                    'kintra_recommendation' => $row['grade_recommendation'] ?? $user->kintra_recommendation,
                    'kintra_is_recommended' => array_key_exists('is_recommended', $row) ? (bool) $row['is_recommended'] : $user->kintra_is_recommended,
                    'kintra_is_blacklisted' => array_key_exists('is_blacklisted', $row) ? (bool) $row['is_blacklisted'] : $user->kintra_is_blacklisted,
                    'kintra_synced_at' => now(),
                ]);
                $updated++;
            }

            $page++;
        } while ($page <= $lastPage && $page <= 20);

        return back()->with('success', "Sinkronisasi master biodata & grade KINTRA selesai. {$updated} pegawai/mitra diperbarui.");
    }

    public function officerDetail(User $user): JsonResponse
    {
        $user->loadMissing('masterMitra:id,user_id,sobat_id');
        $identifier = $user->kintra_officer_id
            ?: ($user->masterMitra?->sobat_id ?: ($user->id_sobat ?: ($user->email ?: $user->name)));

        $res = $this->kintra->officer((string) $identifier);
        if ($res['ok'] && is_array($res['data'])) {
            $detail = $res['data'];
            $history = $detail['history'] ?? $user->kintra_history_json;
            $user->update([
                'kintra_officer_id' => isset($detail['id']) ? (string) $detail['id'] : $user->kintra_officer_id,
                'kintra_grade' => $detail['grade'] ?? $user->kintra_grade,
                'kintra_recommendation' => $detail['grade_recommendation'] ?? $user->kintra_recommendation,
                'kintra_is_recommended' => array_key_exists('is_recommended', $detail) ? (bool) $detail['is_recommended'] : $user->kintra_is_recommended,
                'kintra_is_blacklisted' => array_key_exists('is_blacklisted', $detail) ? (bool) $detail['is_blacklisted'] : $user->kintra_is_blacklisted,
                'kintra_history_json' => is_array($history) ? $history : $user->kintra_history_json,
                'kintra_synced_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'live' => true,
                'user' => [
                    'name' => $user->name,
                    'tipe' => $user->tipe,
                    'grade' => $user->kintra_grade,
                    'score' => $user->kintra_score,
                    'recommendation' => $user->kintra_recommendation,
                    'is_recommended' => $user->kintra_is_recommended,
                    'is_blacklisted' => $user->kintra_is_blacklisted,
                ],
                'history' => is_array($history) ? $history : [],
            ]);
        }

        return response()->json([
            'ok' => true,
            'live' => false,
            'message' => $res['message'],
            'user' => [
                'name' => $user->name,
                'tipe' => $user->tipe,
                'grade' => $user->kintra_grade,
                'score' => $user->kintra_score,
                'recommendation' => $user->kintra_recommendation,
                'is_recommended' => $user->kintra_is_recommended,
                'is_blacklisted' => $user->kintra_is_blacklisted,
            ],
            'history' => is_array($user->kintra_history_json) ? $user->kintra_history_json : [],
        ]);
    }
}
