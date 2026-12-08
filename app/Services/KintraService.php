<?php

namespace App\Services;

use App\Models\MasterKegiatan;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class KintraService
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.kintra.url', ''), '/');
        $this->apiKey = (string) config('services.kintra.key', '');
        $this->timeout = (int) config('services.kintra.timeout', 12);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiKey !== '';
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function health(): array
    {
        return $this->get('/health');
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function activities(?int $year = null, ?bool $isActive = null): array
    {
        $query = [];
        if ($year !== null) {
            $query['year'] = $year;
        }
        if ($isActive !== null) {
            $query['is_active'] = $isActive ? 'true' : 'false';
        }

        return $this->get('/activities', $query);
    }

    /**
     * @param array{district?: string, grade?: string, status?: string, search?: string, per_page?: int, page?: int} $filters
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function officers(array $filters = []): array
    {
        $query = array_filter($filters, fn ($v) => $v !== null && $v !== '');
        if (!isset($query['per_page'])) {
            $query['per_page'] = 50;
        }

        return $this->get('/officers', $query);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function officer(string $identifier): array
    {
        return $this->get('/officers/' . rawurlencode($identifier));
    }

    /**
     * @param array{district?: string, role?: string, grade?: string} $filters
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function recap(int|string $activityId, array $filters = []): array
    {
        $query = array_filter($filters, fn ($v) => $v !== null && $v !== '');

        return $this->get('/recap/' . rawurlencode((string) $activityId), $query);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function summary(int|string $activityId): array
    {
        return $this->get('/summary/' . rawurlencode((string) $activityId));
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function createActivity(array $payload): array
    {
        return $this->post('/activities', $payload);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    public function allocateActivity(int|string $activityId, array $payload): array
    {
        return $this->post('/activities/' . rawurlencode((string) $activityId) . '/allocate', $payload);
    }

    /**
     * Kirim/update MasterKegiatan ke KINTRA (POST /activities), alokasikan petugas by email
     * (POST /activities/{id}/allocate), lalu tarik nilai & summary terbaru ke database OPTIMA.
     *
     * @return array{ok: bool, message: string, activity_id: ?string, not_found_emails: array<int, string>, updated_users: int}
     */
    public function pushMasterAndAllocate(MasterKegiatan $master): array
    {
        $master->loadMissing([
            'timKerja',
            'periodes.subKegiatans.penugasans.user.masterMitra:id,user_id,sobat_id',
            'periodes.subKegiatans.penugasans.pengawas:id,name,email',
            'periodes.subKegiatans.penugasans.kecamatan:id,kode,nama',
        ]);

        $startDates = [];
        $endDates = [];
        $hasProcessing = false;
        $teamGroups = [];
        $procSupervisors = [];
        $procOfficers = [];

        foreach ($master->periodes as $per) {
            if ($per->tgl_mulai) {
                $startDates[] = $per->tgl_mulai->format('Y-m-d');
            }
            if ($per->tgl_selesai) {
                $endDates[] = $per->tgl_selesai->format('Y-m-d');
            }
            foreach ($per->subKegiatans as $sub) {
                if ($sub->tgl_mulai_tahapan) {
                    $startDates[] = $sub->tgl_mulai_tahapan->format('Y-m-d');
                }
                if ($sub->deadline_tahapan) {
                    $endDates[] = $sub->deadline_tahapan->format('Y-m-d');
                }
                $jenisTahapan = mb_strtolower(trim((string) ($sub->jenis_tahapan ?? '')), 'UTF-8');
                $isPelaksanaan = $jenisTahapan === 'pelaksanaan';
                $isPengolahan = $jenisTahapan === 'pengolahan';
                if ($isPengolahan) {
                    $hasProcessing = true;
                }

                // Hanya alokasikan petugas untuk jenis tahapan Pelaksanaan (PPL/PML) dan Pengolahan
                if (!$isPelaksanaan && !$isPengolahan) {
                    continue;
                }

                foreach ($sub->penugasans as $t) {
                    $u = $t->user;
                    if (!$u || empty($u->email)) {
                        continue;
                    }
                    $email = trim($u->email);
                    $isPengawas = $sub->kategori_sbml === 'pengawasan';

                    if ($isPengolahan) {
                        if ($isPengawas) {
                            $procSupervisors[$email] = $email;
                        } else {
                            $procOfficers[$email] = $email;
                        }
                        continue;
                    }

                    // Jenis tahapan = Pelaksanaan -> masuk ke teams (PPL / PML)
                    $kecNama = $t->kecamatan?->nama ?: ($u->tipe === 'organik' ? 'Wonosobo' : ($u->kecamatan?->nama ?: 'Wonosobo'));
                    $kecKodeRaw = preg_replace('/\D/', '', (string) ($t->kecamatan?->kode ?? ''));
                    $kecKode = $kecKodeRaw !== '' ? str_pad(substr($kecKodeRaw, -3), 3, '0', STR_PAD_LEFT) : '';
                    $districtLabel = ($kecKode !== '' ? "({$kecKode}) " : '') . mb_strtoupper($kecNama, 'UTF-8');
                    $pmlEmail = trim((string) ($t->pengawas?->email ?? ''));
                    $pmlName = trim((string) ($t->pengawas?->name ?? ''));
                    $groupKey = $districtLabel . '|' . ($pmlEmail ?: 'no-pml');

                    if (!isset($teamGroups[$groupKey])) {
                        $teamGroups[$groupKey] = [
                            'district' => $districtLabel,
                            'team_name' => 'Tim ' . mb_convert_case($kecNama, MB_CASE_TITLE, 'UTF-8') . ($t->pengawas ? ' - ' . $t->pengawas->name : ''),
                            'pml_email' => $pmlEmail !== '' ? $pmlEmail : null,
                            'pml_name' => $pmlName !== '' ? $pmlName : null,
                            'members' => [],
                        ];
                    }

                    $roleLabel = $isPengawas ? 'PML' : 'PPL';
                    $teamGroups[$groupKey]['members'][$email . '|' . $roleLabel] = [
                        'email' => $email,
                        'name' => $u->name,
                        'role' => $roleLabel,
                    ];
                }
            }
        }

        sort($startDates);
        sort($endDates);
        $startDate = $startDates[0] ?? ($master->tahun . '-01-01');
        $endDate = !empty($endDates) ? end($endDates) : ($master->tahun . '-12-31');

        $teams = [];
        foreach ($teamGroups as $tg) {
            $item = [
                'district' => $tg['district'],
                'team_name' => $tg['team_name'],
                'members' => array_values($tg['members']),
            ];
            if (!empty($tg['pml_email'])) {
                $item['pml_email'] = $tg['pml_email'];
                if (!empty($tg['pml_name'])) {
                    $item['pml_name'] = $tg['pml_name'];
                }
            }
            $teams[] = $item;
        }

        $allocPayload = [];
        if (!empty($teams)) {
            $allocPayload['teams'] = $teams;
        }
        if (!empty($procSupervisors) || !empty($procOfficers)) {
            $allocPayload['processing'] = [
                'supervisor_emails' => array_values($procSupervisors),
                'officer_emails' => array_values($procOfficers),
            ];
        }

        $actPayload = [
            'name' => $master->nama_lengkap ?: $master->nama,
            'code' => 'OPTIMA-' . $master->tahun . '-' . $master->id,
            'year' => (int) $master->tahun,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'team_weight' => 50,
            'organik_weight' => 50,
            'is_active' => true,
            'has_processing' => $hasProcessing,
            'description' => (string) ($master->deskripsi ?: ''),
        ];
        if (!empty($allocPayload)) {
            $actPayload = array_merge($actPayload, $allocPayload);
        }

        $actRes = $this->createActivity($actPayload);
        if (!$actRes['ok']) {
            return [
                'ok' => false,
                'message' => $actRes['message'],
                'activity_id' => $master->kintra_activity_id,
                'teams_processed' => 0,
                'not_found_emails' => [],
                'updated_users' => 0,
            ];
        }

        $actData = is_array($actRes['data']) ? $actRes['data'] : [];
        $activityId = (string) ($actData['id'] ?? $master->kintra_activity_id ?? '');
        if ($activityId === '') {
            return [
                'ok' => false,
                'message' => 'KINTRA tidak mengembalikan ID kegiatan.',
                'activity_id' => null,
                'teams_processed' => 0,
                'not_found_emails' => [],
                'updated_users' => 0,
            ];
        }

        $master->update([
            'kintra_activity_id' => $activityId,
            'kintra_activity_name' => $actData['name'] ?? $actPayload['name'],
            'kintra_synced_at' => now(),
        ]);

        $notFoundEmails = [];
        $teamsProcessed = (int) ($actData['allocation']['teams_processed'] ?? $actData['teams_processed'] ?? 0);
        if (isset($actData['allocation']['not_found_emails'])) {
            $notFoundEmails = array_values(array_filter((array) $actData['allocation']['not_found_emails']));
        } elseif (isset($actData['not_found_emails'])) {
            $notFoundEmails = array_values(array_filter((array) $actData['not_found_emails']));
        }

        // Jika POST /activities belum memproses alokasi tim, kirim eksplisit ke POST /activities/{id}/allocate
        if (!empty($allocPayload) && $teamsProcessed === 0) {
            $allocRes = $this->allocateActivity($activityId, $allocPayload);
            if ($allocRes['ok'] && is_array($allocRes['data'])) {
                $aData = $allocRes['data'];
                $teamsProcessed = (int) ($aData['allocation']['teams_processed'] ?? $aData['teams_processed'] ?? $teamsProcessed);
                $nf = $aData['allocation']['not_found_emails'] ?? $aData['not_found_emails'] ?? [];
                $notFoundEmails = array_values(array_unique(array_merge($notFoundEmails, array_filter((array) $nf))));
            }
        }

        $pullRes = $this->pullMasterScores($master);

        return [
            'ok' => true,
            'message' => $pullRes['ok']
                ? "Kegiatan {$master->nama} berhasil dikirim ke KINTRA (Tim diproses: {$teamsProcessed}) dan {$pullRes['updated_users']} nilai petugas diperbarui."
                : "Kegiatan {$master->nama} berhasil dikirim ke KINTRA (Tim diproses: {$teamsProcessed}).",
            'activity_id' => $activityId,
            'teams_processed' => $teamsProcessed,
            'not_found_emails' => $notFoundEmails,
            'updated_users' => $pullRes['updated_users'],
        ];
    }

    /**
     * Tarik summary & recap nilai dari KINTRA untuk MasterKegiatan dan padankan ke tabel users.
     *
     * @return array{ok: bool, message: string, updated_users: int, summary: mixed, recap: array<int, array<string, mixed>>}
     */
    public function pullMasterScores(MasterKegiatan $master): array
    {
        $activityId = (string) ($master->kintra_activity_id ?? '');
        if ($activityId === '') {
            return [
                'ok' => false,
                'message' => 'Kegiatan ini belum dikirim/terhubung ke KINTRA.',
                'updated_users' => 0,
                'summary' => null,
                'recap' => [],
            ];
        }

        $summaryRes = $this->summary($activityId);
        $recapRes = $this->recap($activityId);

        if (!$recapRes['ok'] && !$summaryRes['ok']) {
            return [
                'ok' => false,
                'message' => $recapRes['message'] ?: $summaryRes['message'],
                'updated_users' => 0,
                'summary' => $master->kintra_summary_json,
                'recap' => [],
            ];
        }

        $master->update([
            'kintra_summary_json' => $summaryRes['ok'] ? $summaryRes['data'] : $master->kintra_summary_json,
            'kintra_synced_at' => now(),
        ]);

        $recapRows = is_array($recapRes['data']) ? $recapRes['data'] : [];
        if (isset($recapRows['items']) && is_array($recapRows['items'])) {
            $recapRows = $recapRows['items'];
        }

        $lookup = $this->buildUserLookup();
        $updatedUsers = 0;

        foreach ($recapRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $user = $this->matchUser($row, $lookup);
            if (!$user) {
                continue;
            }

            $history = is_array($user->kintra_history_json) ? $user->kintra_history_json : [];
            $historyEntry = [
                'activity_id' => $activityId,
                'activity_name' => $master->kintra_activity_name ?: ($master->nama_lengkap ?: $master->nama),
                'year' => $master->tahun,
                'role' => $row['role'] ?? null,
                'team_score' => $row['team_score'] ?? null,
                'organik_score' => $row['organik_score'] ?? null,
                'score_gap' => $row['score_gap'] ?? null,
                'final_score' => $row['final_score'] ?? null,
                'grade' => $row['grade'] ?? null,
                'eval_status' => $row['eval_status'] ?? null,
                'synced_at' => now()->toDateTimeString(),
            ];

            $replaced = false;
            foreach ($history as $hIdx => $hItem) {
                if ((string) ($hItem['activity_id'] ?? '') === $activityId) {
                    $history[$hIdx] = $historyEntry;
                    $replaced = true;
                    break;
                }
            }
            if (!$replaced) {
                array_unshift($history, $historyEntry);
            }

            $user->update([
                'kintra_officer_id' => isset($row['officer_id']) ? (string) $row['officer_id'] : $user->kintra_officer_id,
                'kintra_grade' => $row['grade'] ?? $user->kintra_grade,
                'kintra_score' => isset($row['final_score']) ? (float) $row['final_score'] : $user->kintra_score,
                'kintra_is_recommended' => array_key_exists('is_recommended', $row) ? (bool) $row['is_recommended'] : $user->kintra_is_recommended,
                'kintra_is_blacklisted' => array_key_exists('is_blacklisted', $row) ? (bool) $row['is_blacklisted'] : $user->kintra_is_blacklisted,
                'kintra_history_json' => $history,
                'kintra_synced_at' => now(),
            ]);
            $updatedUsers++;
        }

        return [
            'ok' => true,
            'message' => 'OK',
            'updated_users' => $updatedUsers,
            'summary' => $summaryRes['ok'] ? $summaryRes['data'] : $master->kintra_summary_json,
            'recap' => $recapRows,
        ];
    }

    /**
     * @return array{by_sobat: array<string, User>, by_email: array<string, User>, by_nip: array<string, User>, by_name: array<string, User>}
     */
    public function buildUserLookup(): array
    {
        $bySobat = [];
        $byEmail = [];
        $byNip = [];
        $byName = [];

        $users = User::with('masterMitra:id,user_id,sobat_id')->get();
        foreach ($users as $u) {
            $sobat = trim((string) ($u->masterMitra?->sobat_id ?: $u->id_sobat ?: ''));
            if ($sobat !== '') {
                $bySobat[mb_strtolower($sobat, 'UTF-8')] = $u;
            }
            if (!empty($u->email)) {
                $byEmail[mb_strtolower(trim($u->email), 'UTF-8')] = $u;
            }
            if (!empty($u->nip)) {
                $byNip[preg_replace('/\D/', '', $u->nip)] = $u;
            }
            $normName = preg_replace('/[^a-z0-9]/', '', mb_strtolower($u->name, 'UTF-8')) ?? '';
            if ($normName !== '') {
                $byName[$normName] = $u;
            }
        }

        return [
            'by_sobat' => $bySobat,
            'by_email' => $byEmail,
            'by_nip' => $byNip,
            'by_name' => $byName,
        ];
    }

    public function matchUser(array $row, array $lookup): ?User
    {
        $sobat = mb_strtolower(trim((string) ($row['sobat_id'] ?? $row['id_sobat'] ?? '')), 'UTF-8');
        if ($sobat !== '' && isset($lookup['by_sobat'][$sobat])) {
            return $lookup['by_sobat'][$sobat];
        }

        $email = mb_strtolower(trim((string) ($row['email'] ?? '')), 'UTF-8');
        if ($email !== '' && isset($lookup['by_email'][$email])) {
            return $lookup['by_email'][$email];
        }

        $nip = preg_replace('/\D/', '', (string) ($row['nip'] ?? ''));
        if ($nip !== '' && isset($lookup['by_nip'][$nip])) {
            return $lookup['by_nip'][$nip];
        }

        $name = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) ($row['name'] ?? $row['officer_name'] ?? $row['nama'] ?? ''), 'UTF-8')) ?? '';
        if ($name !== '' && isset($lookup['by_name'][$name])) {
            return $lookup['by_name'][$name];
        }

        return null;
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    private function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, $query);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    private function post(string $path, array $body = []): array
    {
        return $this->request('POST', $path, $body);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data: mixed}
     */
    private function request(string $method, string $path, array $payload = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 0,
                'message' => 'Konfigurasi KINTRA_API_URL atau KINTRA_INTEGRATION_KEY belum diatur di file .env.',
                'data' => null,
            ];
        }

        try {
            $client = Http::withHeaders([
                'X-INTEGRATION-KEY' => $this->apiKey,
                'Accept' => 'application/json',
            ])
                ->connectTimeout(6)
                ->timeout($this->timeout);

            $response = $method === 'POST'
                ? $client->asJson()->post($this->baseUrl . $path, $payload)
                : $client->get($this->baseUrl . $path, $payload);

            $json = $response->json();

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => $response->status(),
                    'message' => is_array($json) ? (string) ($json['message'] ?? 'OK') : 'OK',
                    'data' => is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json,
                ];
            }

            $errMsg = is_array($json)
                ? (string) ($json['message'] ?? $json['error'] ?? "KINTRA mengembalikan status HTTP {$response->status()}.")
                : "KINTRA mengembalikan status HTTP {$response->status()}.";

            return [
                'ok' => false,
                'status' => $response->status(),
                'message' => $errMsg,
                'data' => $json,
            ];
        } catch (ConnectionException $e) {
            Log::warning('KINTRA connection error', ['method' => $method, 'path' => $path, 'error' => $e->getMessage()]);
            return [
                'ok' => false,
                'status' => 0,
                'message' => 'Server KINTRA tidak dapat dijangkau saat ini. Silakan coba beberapa saat lagi.',
                'data' => null,
            ];
        } catch (Throwable $e) {
            Log::error('KINTRA unexpected error', ['method' => $method, 'path' => $path, 'error' => $e->getMessage()]);
            return [
                'ok' => false,
                'status' => 0,
                'message' => 'Terjadi gangguan saat menghubungi KINTRA: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }
}
