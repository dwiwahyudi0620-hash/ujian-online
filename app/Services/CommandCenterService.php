<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Attempt;
use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\Exam;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\OfflineAnswer;
use App\Models\Room;
use App\Models\ServerMetric;
use App\Models\User;

/**
 * Agregasi Pusat Kendali Ujian (v5 §6.7.1): tiga panel — ujian,
 * server, perangkat — dengan pembatasan peran:
 * - super_admin / admin: semuanya.
 * - guru: ujian yang ia susun + perangkat peserta ujian itu.
 * - pengawas: sesi di ruangan yang ditugaskan kepadanya.
 * - teknisi: panel server + perangkat.
 * - kepsek: ringkasan angka saja (tanpa detail siswa / kunci).
 */
class CommandCenterService
{
    public function __construct(
        protected AnomalyService $anomaly,
        protected ServerMetricsService $metrics,
    ) {
    }

    /**
     * Ruangan yang boleh dilihat pengguna ini (pengawas: hanya yang
     * ditugaskan; peran lain: semua ruangan).
     */
    public function visibleRoomIds(User $user): ?array
    {
        if ($user->role === 'pengawas') {
            return $user->supervisedRooms()->pluck('rooms.id')->all();
        }

        return null; // null = semua ruangan
    }

    /**
     * Ujian yang boleh dilihat pengguna ini (guru: yang ia susun;
     * pengawas: ujian pada sesi di ruangannya; lainnya: semua).
     */
    public function visibleExamIds(User $user): ?array
    {
        if ($user->role === 'guru') {
            return $user->exams()->pluck('id')->all();
        }

        if ($user->role === 'pengawas') {
            $roomIds = $this->visibleRoomIds($user);

            return ExamSession::whereIn('room_id', $roomIds)->pluck('exam_id')->unique()->all();
        }

        return null;
    }

    /**
     * Panel yang boleh dilihat peran ini.
     */
    public function visiblePanels(User $user): array
    {
        return match ($user->role) {
            'teknisi' => ['server', 'perangkat'],
            'kepsek' => ['ringkasan'],
            'pengawas' => ['ujian', 'perangkat'],
            default => ['ujian', 'server', 'perangkat'],
        };
    }

    /**
     * Data lengkap Pusat Kendali (dipakai halaman + polling JSON).
     * Cuplikan metrik server diambil bila terakhir > 30 detik lalu.
     */
    public function dashboard(User $user): array
    {
        $panels = $this->visiblePanels($user);

        $data = [
            'panels' => $panels,
            'generated_at' => now()->format('H:i:s'),
            'alerts' => $this->activeAlerts($user),
        ];

        if (in_array('ujian', $panels, true)) {
            $data['exam'] = $this->examPanel($user);
        }
        if (in_array('server', $panels, true)) {
            $data['server'] = $this->serverPanel();
        }
        if (in_array('perangkat', $panels, true)) {
            $data['devices'] = $this->devicePanel($user);
        }
        if (in_array('ringkasan', $panels, true)) {
            $data['summary'] = $this->summaryPanel();
        }

        return $data;
    }

    /**
     * Panel ujian: sesi aktif + status per ruangan + sinkron offline.
     */
    public function examPanel(User $user): array
    {
        $roomIds = $this->visibleRoomIds($user);
        $examIds = $this->visibleExamIds($user);

        $sessions = ExamSession::with(['exam', 'room'])
            ->where('status', 'active')
            ->when($roomIds !== null, fn ($q) => $q->whereIn('room_id', $roomIds))
            ->when($examIds !== null, fn ($q) => $q->whereIn('exam_id', $examIds))
            ->orderBy('starts_at')
            ->get();

        $rooms = [];
        foreach ($sessions as $session) {
            $examId = $session->exam_id;
            $participants = $session->participants()->with('user')->get();
            $userIds = $participants->pluck('user_id')->all();

            $attempts = Attempt::where('exam_id', $examId)
                ->whereIn('user_id', $userIds)
                ->with('user')
                ->get();

            $byUser = $attempts->keyBy('user_id');
            $started = $attempts->where('status', 'started')->count();
            $submitted = $attempts->whereIn('status', ['submitted', 'graded'])->count();
            $locked = $attempts->where('status', 'locked')->count();
            $present = $participants->where('attendance', 'hadir')->count();

            $students = [];
            foreach ($participants as $p) {
                $attempt = $byUser->get($p->user_id);
                $status = 'belum mulai';
                if ($attempt) {
                    $status = match ($attempt->status) {
                        'started' => 'sedang ujian',
                        'submitted', 'graded' => 'selesai',
                        'locked' => 'dikunci',
                        default => $attempt->status,
                    };
                }
                $hasAlert = $attempt
                    ? Alert::where('type', 'ujian')->where('status', 'aktif')
                        ->where('related_type', 'attempt')->where('related_id', $attempt->id)->exists()
                    : false;

                $students[] = [
                    'user_id' => $p->user_id,
                    'name' => $p->user?->name ?? ('siswa #'.$p->user_id),
                    'attendance' => $p->attendance,
                    'status' => $status,
                    'anomaly' => $hasAlert,
                    'attempt_id' => $attempt?->id,
                    'score' => $attempt?->score,
                    'max_score' => $attempt?->max_score,
                ];
            }

            $rooms[] = [
                'session_id' => $session->id,
                'session_name' => $session->name,
                'exam_id' => $examId,
                'exam_title' => $session->exam?->title ?? ('ujian #'.$examId),
                'room_id' => $session->room_id,
                'room_name' => $session->room?->name ?? ('ruangan #'.$session->room_id),
                'participants' => $participants->count(),
                'present' => $present,
                'started' => $started,
                'submitted' => $submitted,
                'locked' => $locked,
                'not_started' => $participants->count() - $attempts->count(),
                'students' => $students,
            ];
        }

        // Status sinkron offline per ujian yang sedang aktif.
        $examIdsActive = $sessions->pluck('exam_id')->unique()->all();
        $packages = ExamPackage::whereIn('exam_id', $examIdsActive)->count();
        $downloaded = ExamPackage::whereIn('exam_id', $examIdsActive)
            ->whereNotNull('downloaded_at')->count();
        $pendingOffline = OfflineAnswer::where('status', 'pending')
            ->whereHas('attempt', fn ($q) => $q->whereIn('exam_id', $examIdsActive))
            ->count();

        return [
            'rooms' => $rooms,
            'sessions_active' => $sessions->count(),
            'offline' => [
                'packages' => $packages,
                'downloaded' => $downloaded,
                'pending_answers' => $pendingOffline,
            ],
        ];
    }

    /**
     * Panel server: cuplikan metrik terbaru + riwayat singkat.
     * Cuplikan baru diambil bila yang terakhir lebih tua dari 30 detik.
     */
    public function serverPanel(): array
    {
        $latest = ServerMetric::latest();
        if (! $latest || $latest->recorded_at->diffInSeconds(now()) > 30) {
            $latest = $this->metrics->collect();
        }

        $history = ServerMetric::orderByDesc('recorded_at')
            ->limit(20)->get()->reverse()->values()
            ->map(fn ($m) => [
                'at' => $m->recorded_at->format('H:i:s'),
                'cpu' => $m->cpu_total,
                'mem' => $m->mem_percent,
                'req' => $m->request_rate,
                'err' => $m->error_5xx_rate,
            ])->all();

        return [
            'monitor_available' => (bool) $latest->monitor_available,
            'recorded_at' => $latest->recorded_at->format('H:i:s'),
            'cpu_total' => $latest->cpu_total,
            'load_1' => $latest->load_1,
            'load_5' => $latest->load_5,
            'mem_percent' => $latest->mem_percent,
            'disk_percent' => $latest->disk_percent,
            'disk_free_percent' => $latest->disk_percent !== null ? round(100 - (float) $latest->disk_percent, 1) : null,
            'uptime_seconds' => $latest->uptime_seconds,
            'temp_max' => $latest->temp_max,
            'php_fpm_active' => $latest->php_fpm_active,
            'php_fpm_queued' => $latest->php_fpm_queued,
            'redis_connected' => $latest->redis_connected,
            'request_rate' => $latest->request_rate,
            'attempt_start_rate' => $latest->attempt_start_rate,
            'error_5xx_rate' => $latest->error_5xx_rate,
            'p95_ms' => $latest->p95_ms,
            'history' => $history,
        ];
    }

    /**
     * Panel perangkat: ringkasan + daftar perangkat bermasalah.
     */
    public function devicePanel(User $user): array
    {
        $roomIds = $this->visibleRoomIds($user);
        $examIds = $this->visibleExamIds($user);

        // Batasi ke perangkat peserta ujian yang terlihat (kecuali
        // teknisi/admin yang melihat semua perangkat).
        $participantUserIds = null;
        if ($roomIds !== null || $examIds !== null) {
            $participantUserIds = ExamSession::when($roomIds !== null, fn ($q) => $q->whereIn('room_id', $roomIds))
                ->when($examIds !== null, fn ($q) => $q->whereIn('exam_id', $examIds))
                ->with('participants')
                ->get()->flatMap(fn ($s) => $s->participants->pluck('user_id'))
                ->unique()->all();
        }

        $devices = Device::with('user')
            ->when($participantUserIds !== null, fn ($q) => $q->whereIn('user_id', $participantUserIds))
            ->orderByDesc('last_seen_at')
            ->get();

        $online = $devices->filter(fn ($d) => $d->isOnline())->count();
        $offlineLong = $devices->filter(fn ($d) => $d->isOfflineLong())->count();
        $lowBattery = $devices->filter(fn ($d) => $d->battery_level !== null && $d->battery_level < 15)->count();
        $rooted = $devices->filter(fn ($d) => $d->is_rooted)->count();

        $problems = $devices->filter(function ($d) {
            return $d->isOfflineLong()
                || ($d->battery_level !== null && $d->battery_level < 15)
                || $d->is_rooted
                || $d->status === 'blocked';
        })->take(25)->map(fn ($d) => [
            'id' => $d->id,
            'user' => $d->user?->name ?? ('siswa #'.$d->user_id),
            'device_name' => $d->device_name ?? $d->device_id,
            'online' => $d->isOnline(),
            'last_seen' => $d->last_seen_at?->format('H:i:s') ?? '-',
            'battery' => $d->battery_level,
            'network' => $d->network_type,
            'app_version' => $d->app_version,
            'app_state' => $d->app_state,
            'switch_count' => $d->switch_count,
            'is_rooted' => (bool) $d->is_rooted,
            'status' => $d->status,
        ])->values()->all();

        return [
            'total' => $devices->count(),
            'online' => $online,
            'offline_long' => $offlineLong,
            'low_battery' => $lowBattery,
            'rooted' => $rooted,
            'problems' => $problems,
        ];
    }

    /**
     * Ringkasan Kepsek: angka saja, tanpa detail siswa / kunci.
     */
    public function summaryPanel(): array
    {
        $activeSessions = ExamSession::where('status', 'active')->count();
        $participants = \App\Models\SessionParticipant::count();
        $present = \App\Models\SessionParticipant::where('attendance', 'hadir')->count();
        $attempts = Attempt::whereIn('status', ['started', 'submitted', 'graded'])->count();
        $submitted = Attempt::whereIn('status', ['submitted', 'graded'])->count();
        $activeAlerts = Alert::where('status', 'aktif')->count();
        $criticalAlerts = Alert::where('status', 'aktif')->where('level', 'kritis')->count();

        return [
            'sessions_active' => $activeSessions,
            'participants' => $participants,
            'present' => $present,
            'attempts' => $attempts,
            'submitted' => $submitted,
            'alerts_active' => $activeAlerts,
            'alerts_critical' => $criticalAlerts,
        ];
    }

    /**
     * Peringatan aktif, dibatasi peran (pengawas: hanya ujian di
     * ruangannya; teknisi: server + perangkat; kepsek: ringkasan).
     */
    public function activeAlerts(User $user): array
    {
        $query = Alert::where('status', 'aktif')->orderByRaw(
            "CASE level WHEN 'kritis' THEN 1 WHEN 'waspada' THEN 2 ELSE 3 END"
        )->orderByDesc('created_at');

        if ($user->role === 'pengawas') {
            $examIds = $this->visibleExamIds($user) ?? [];
            $attemptIds = Attempt::whereIn('exam_id', $examIds)->pluck('id')->all();
            $query->where(function ($q) use ($attemptIds) {
                $q->where('type', '!=', 'ujian')
                    ->orWhere(function ($q2) use ($attemptIds) {
                        $q2->where('type', 'ujian')
                            ->where('related_type', 'attempt')
                            ->whereIn('related_id', $attemptIds);
                    });
            });
        } elseif ($user->role === 'teknisi') {
            $query->whereIn('type', ['server', 'perangkat']);
        } elseif ($user->role === 'kepsek') {
            return [];
        }

        return $query->limit(30)->get()->map(fn ($a) => [
            'id' => $a->id,
            'type' => $a->type,
            'level' => $a->level,
            'title' => $a->title,
            'detail' => $a->detail,
            'related_type' => $a->related_type,
            'related_id' => $a->related_id,
            'created_at' => $a->created_at->format('H:i:s'),
        ])->all();
    }

    /**
     * Detail satu siswa/attempt untuk proktor (dipakai halaman detail).
     */
    public function studentDetail(Attempt $attempt): array
    {
        $exam = $attempt->exam;
        $rows = $attempt->questionAttempts()->with('question')->orderBy('sort_order')->get();
        $answered = $rows->filter(fn ($r) => $r->isAnswered())->count();
        $lastAnswered = $rows->whereNotNull('answered_at')->sortByDesc('answered_at')->first();

        $events = DeviceEvent::where('user_id', $attempt->user_id)
            ->where('created_at', '>=', $attempt->started_at)
            ->orderByDesc('created_at')->limit(30)->get()
            ->map(fn ($e) => [
                'at' => $e->created_at->format('H:i:s'),
                'type' => $e->event_type,
                'detail' => $e->metadata['detail'] ?? null,
            ])->all();

        $switchCount = DeviceEvent::where('user_id', $attempt->user_id)
            ->whereIn('event_type', ['app_switch', 'app_background'])
            ->where('created_at', '>=', $attempt->started_at)
            ->count();

        $messages = $attempt->proctorMessages()->with('sender')->limit(10)->get()
            ->map(fn ($m) => [
                'at' => $m->created_at->format('H:i:s'),
                'from' => $m->sender?->name ?? '-',
                'message' => $m->message,
                'read' => $m->read_at !== null,
            ])->all();

        $alerts = Alert::where('type', 'ujian')->where('status', 'aktif')
            ->where('related_type', 'attempt')->where('related_id', $attempt->id)
            ->get()->map(fn ($a) => [
                'level' => $a->level,
                'title' => $a->title,
                'detail' => $a->detail,
            ])->all();

        return [
            'attempt_id' => $attempt->id,
            'user' => $attempt->user?->name ?? ('siswa #'.$attempt->user_id),
            'user_id' => $attempt->user_id,
            'exam' => $exam?->title ?? ('ujian #'.$attempt->exam_id),
            'exam_id' => $attempt->exam_id,
            'status' => $attempt->status,
            'started_at' => $attempt->started_at?->format('H:i:s'),
            'submitted_at' => $attempt->submitted_at?->format('H:i:s'),
            'lock_reason' => $attempt->lock_reason,
            'locked_by' => $attempt->locker?->name,
            'locked_at' => $attempt->locked_at?->format('H:i:s'),
            'score' => $attempt->score,
            'max_score' => $attempt->max_score,
            'answered' => $answered,
            'total_questions' => $rows->count(),
            'last_answered_at' => $lastAnswered?->answered_at?->format('H:i:s'),
            'last_answered_question' => $lastAnswered?->question?->content
                ? mb_substr($lastAnswered->question->content, 0, 80) : null,
            'switch_count' => $switchCount,
            'events' => $events,
            'messages' => $messages,
            'alerts' => $alerts,
        ];
    }
}
