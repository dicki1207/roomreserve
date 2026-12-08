<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\ClassSchedule;
use App\Models\LabManager;
use App\Models\PasswordResetRequest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class RoomReserveController extends Controller
{
    public const OPERATIONAL_START = '08:00';

    public const OPERATIONAL_END = '21:30';

    /**
     * Pilihan Jam Mulai (08:00 s/d 21:00 WIB, interval 30 menit)
     */
    public static function operationalStartSlots(): array
    {
        $slots = [];
        for ($m = 8 * 60; $m <= 21 * 60; $m += 30) {
            $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }

        return $slots;
    }

    /**
     * Pilihan Jam Selesai (08:30 s/d 21:30 WIB, interval 30 menit)
     */
    public static function operationalEndSlots(): array
    {
        $slots = [];
        for ($m = 8 * 60 + 30; $m <= 21 * 60 + 30; $m += 30) {
            $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }

        return $slots;
    }

    private function timeToMinutes(string $time): int
    {
        if (! preg_match('/^(\d{2}):(\d{2})$/', trim($time), $m)) {
            return -1;
        }

        return ((int) $m[1]) * 60 + ((int) $m[2]);
    }

    private function validateOperationalTime(string $startTime, string $endTime): ?string
    {
        $startMin = $this->timeToMinutes($startTime);
        $endMin = $this->timeToMinutes($endTime);
        $minOpen = 8 * 60;       // 08:00
        $maxClose = 21 * 60 + 30; // 21:30

        if ($startMin < 0 || $endMin < 0) {
            return 'Format waktu tidak valid.';
        }
        if ($startMin < $minOpen || $endMin > $maxClose) {
            return 'Jam operasional kampus hanya berlaku pukul 08:00 sampai 21:30 WIB.';
        }
        if ($startMin >= $endMin) {
            return 'Waktu mulai harus lebih awal daripada waktu selesai.';
        }

        return null;
    }

    /**
     * Hitung apakah rentang jam operasional (08:00 - 21:30) sudah terpakai penuh
     */
    private function computeOperationalCoverage($dayApproved, $daySchedules): array
    {
        $minOpen = 8 * 60;       // 480
        $maxClose = 21 * 60 + 30; // 1290
        $totalSpan = $maxClose - $minOpen; // 810 menit

        $mergeSum = function (array $rawIntervals) use ($minOpen, $maxClose): int {
            $clamped = [];
            foreach ($rawIntervals as [$s, $e]) {
                $cs = max($minOpen, $s);
                $ce = min($maxClose, $e);
                if ($cs < $ce) {
                    $clamped[] = [$cs, $ce];
                }
            }
            if (empty($clamped)) {
                return 0;
            }
            usort($clamped, fn ($a, $b) => $a[0] <=> $b[0]);
            $merged = [$clamped[0]];
            for ($i = 1, $n = count($clamped); $i < $n; $i++) {
                $lastIdx = count($merged) - 1;
                if ($clamped[$i][0] <= $merged[$lastIdx][1]) {
                    $merged[$lastIdx][1] = max($merged[$lastIdx][1], $clamped[$i][1]);
                } else {
                    $merged[] = $clamped[$i];
                }
            }
            $sum = 0;
            foreach ($merged as [$ms, $me]) {
                $sum += ($me - $ms);
            }

            return $sum;
        };

        $approvedIntervals = [];
        foreach ($dayApproved as $res) {
            $s = $this->timeToMinutes((string) $res->start_time);
            $e = $this->timeToMinutes((string) $res->end_time);
            if ($s >= 0 && $e > $s) {
                $approvedIntervals[] = [$s, $e];
            }
        }

        $allIntervals = $approvedIntervals;
        foreach ($daySchedules as $cs) {
            $s = $this->timeToMinutes((string) $cs->start_time);
            $e = $this->timeToMinutes((string) $cs->end_time);
            if ($s >= 0 && $e > $s) {
                $allIntervals[] = [$s, $e];
            }
        }

        $approvedCovered = $mergeSum($approvedIntervals);
        $totalCovered = $mergeSum($allIntervals);

        return [
            'is_full' => $totalCovered >= $totalSpan,
            'is_full_approved' => $approvedCovered >= $totalSpan,
            'free_minutes' => max(0, $totalSpan - $totalCovered),
        ];
    }

    /**
     * Data umum yang dibutuhkan oleh komponen kalender, daftar ruangan (berbasis tanggal & jam WIB), & modal pengajuan
     */
    private function sharedViewData(?Request $request = null): array
    {
        Reservation::syncFinished();

        $allRooms = Room::with(['building', 'labManager.kalab'])
            ->orderBy('building_id')
            ->orderBy('floor')
            ->orderBy('room_code')
            ->get();

        $allSchedules = ClassSchedule::with(['room', 'lecturer'])
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        $allReservations = Reservation::with(['room.building', 'requester', 'approval.approver'])
            ->orderByDesc('id')
            ->get();

        $today = now()->format('Y-m-d');
        $nowTime = now()->format('H:i');
        $rawDate = $request ? trim((string) $request->query('date', '')) : '';
        $selectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : $today;
        $isToday = ($selectedDate === $today);

        $roomStatuses = [];
        foreach ($allRooms as $r) {
            $dayApproved = $allReservations
                ->filter(fn ($res) => (int) $res->room_id === (int) $r->id
                    && in_array($res->status, Reservation::occupiedStatuses(), true)
                    && $res->reservation_date === $selectedDate)
                ->sortBy('start_time')
                ->values();

            $daySchedules = $allSchedules
                ->filter(fn ($cs) => (int) $cs->room_id === (int) $r->id
                    && $cs->schedule_date === $selectedDate)
                ->sortBy('start_time')
                ->values();

            $coverage = $this->computeOperationalCoverage($dayApproved, $daySchedules);

            $activeBookingNow = $isToday
                ? $dayApproved->first(fn ($res) => $res->start_time <= $nowTime && $res->end_time > $nowTime)
                : null;

            $activeClassNow = $isToday
                ? $daySchedules->first(fn ($cs) => $cs->start_time <= $nowTime && $cs->end_time > $nowTime)
                : null;

            $relevantApproved = $isToday
                ? $dayApproved->filter(fn ($res) => $res->end_time > $nowTime)->values()
                : $dayApproved;

            $relevantSchedules = $isToday
                ? $daySchedules->filter(fn ($cs) => $cs->end_time > $nowTime)->values()
                : $daySchedules;

            if ($r->status !== 'available') {
                $badgeClass = 'badge-rose';
                $badgeLabel = 'Perbaikan';
                $isBusyNow = true;
            } elseif ($coverage['is_full']) {
                $badgeClass = 'badge-rose';
                $badgeLabel = 'Penuh';
                $isBusyNow = true;
            } elseif ($activeBookingNow) {
                $badgeClass = 'badge-amber';
                $badgeLabel = "Dipinjam ({$activeBookingNow->start_time}–{$activeBookingNow->end_time} WIB)";
                $isBusyNow = true;
            } elseif ($activeClassNow) {
                $badgeClass = 'badge-royal';
                $badgeLabel = "Dipakai Kuliah ({$activeClassNow->start_time}–{$activeClassNow->end_time} WIB)";
                $isBusyNow = true;
            } elseif (! $isToday && $relevantApproved->isNotEmpty()) {
                $first = $relevantApproved->first();
                $badgeClass = 'badge-amber';
                $badgeLabel = $relevantApproved->count() === 1
                    ? "Dipinjam ({$first->start_time}–{$first->end_time} WIB)"
                    : "Dipinjam ({$relevantApproved->count()} jadwal)";
                $isBusyNow = false;
            } elseif (! $isToday && $relevantSchedules->isNotEmpty()) {
                $firstCs = $relevantSchedules->first();
                $badgeClass = 'badge-royal';
                $badgeLabel = $relevantSchedules->count() === 1
                    ? "Ada Kuliah ({$firstCs->start_time}–{$firstCs->end_time} WIB)"
                    : "Ada Kuliah ({$relevantSchedules->count()} jadwal)";
                $isBusyNow = false;
            } else {
                $badgeClass = 'badge-emerald';
                $badgeLabel = 'Tersedia';
                $isBusyNow = false;
            }

            $roomStatuses[$r->id] = [
                'badge_class' => $badgeClass,
                'badge_label' => $badgeLabel,
                'is_busy_now' => $isBusyNow,
                'is_full' => $coverage['is_full'],
                'is_full_approved' => $coverage['is_full_approved'],
                'active_booking' => $activeBookingNow,
                'active_class' => $activeClassNow,
                'approved_slots' => $relevantApproved,
                'class_slots' => $relevantSchedules,
            ];
        }

        $operationalStartSlots = self::operationalStartSlots();
        $operationalEndSlots = self::operationalEndSlots();

        $userNotifications = collect();
        $unreadNotifCount = 0;
        if (Auth::check()) {
            try {
                if (! Schema::hasTable('user_notifications')) {
                    Artisan::call('migrate', ['--force' => true]);
                }
                $userNotifications = UserNotification::where('user_id', Auth::id())
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get();
                $unreadNotifCount = $userNotifications->where('is_read', false)->count();
            } catch (\Throwable $e) {
                $userNotifications = collect();
                $unreadNotifCount = 0;
            }
        }

        $dailySchedules = $allSchedules
            ->filter(fn ($cs) => $cs->schedule_date === $selectedDate)
            ->values();

        return compact(
            'allRooms',
            'allSchedules',
            'dailySchedules',
            'allReservations',
            'today',
            'nowTime',
            'selectedDate',
            'isToday',
            'roomStatuses',
            'operationalStartSlots',
            'operationalEndSlots',
            'userNotifications',
            'unreadNotifCount'
        );
    }

    // =========================================================================
    // 1. TAMPILAN KHUSUS ROLE: MAHASISWA / ORGANISASI
    // =========================================================================
    public function mahasiswaDashboard(Request $request)
    {
        $data = $this->sharedViewData($request);
        $data['tab'] = $request->query('tab', 'dashboard');
        $data['myReservations'] = Reservation::with(['room.building', 'approval.approver'])
            ->where('requester_id', Auth::id())
            ->orderByDesc('id')
            ->get();

        $className = Auth::user()->class_name;
        $normalizedClass = $this->normalizeClassName($className);
        $data['myClassName'] = $className;
        $data['myDailySchedules'] = $normalizedClass === ''
            ? collect()
            : $data['dailySchedules']
                ->filter(fn ($cs) => $this->normalizeClassName($cs->class_name) === $normalizedClass)
                ->values();
        $data['myDailyReservations'] = $data['allReservations']
            ->filter(fn ($res) => (int) $res->requester_id === (int) Auth::id()
                && in_array($res->status, Reservation::occupiedStatuses(), true)
                && $res->reservation_date === $data['selectedDate'])
            ->sortBy('start_time')
            ->values();

        return view('roles.mahasiswa', $data);
    }

    /**
     * Samakan penulisan kelas (TI-5C, TI5C, ti 5c) agar dapat dibandingkan.
     */
    private function normalizeClassName(?string $className): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $className));
    }

    // =========================================================================
    // 2. TAMPILAN KHUSUS ROLE: DOSEN PENGAMPU (GKT)
    // =========================================================================
    public function dosenDashboard(Request $request)
    {
        $data = $this->sharedViewData($request);
        $data['tab'] = $request->query('tab', 'dashboard');
        $data['myLectures'] = ClassSchedule::with('room')
            ->where('lecturer_id', Auth::id())
            ->where('schedule_date', $data['selectedDate'])
            ->orderBy('start_time')
            ->get();

        $data['dosenApprovals'] = Reservation::with(['room.building', 'requester', 'approval.approver'])
            ->whereHas('approval', function ($q) {
                $q->where('approver_type', 'DOSEN')
                    ->where('approver_id', Auth::id());
            })
            ->orderByDesc('id')
            ->get();

        $data['myReservations'] = Reservation::with(['room.building', 'approval.approver'])
            ->where('requester_id', Auth::id())
            ->orderByDesc('id')
            ->get();

        return view('roles.dosen', $data);
    }

    // =========================================================================
    // 3. TAMPILAN KHUSUS ROLE: KEPALA LABORATORIUM / KALAB (10 LAB TI)
    // =========================================================================
    public function kalabDashboard(Request $request)
    {
        $data = $this->sharedViewData($request);
        $data['tab'] = $request->query('tab', 'dashboard');
        $data['myManagedLabs'] = Room::with('building')
            ->whereHas('labManager', fn ($q) => $q->where('user_id', Auth::id()))
            ->orderBy('room_code')
            ->get();

        $data['kalabApprovals'] = Reservation::with(['room.building', 'requester', 'approval.approver'])
            ->whereHas('approval', function ($q) {
                $q->where('approver_type', 'KALAB')
                    ->where('approver_id', Auth::id());
            })
            ->orderByDesc('id')
            ->get();

        return view('roles.kalab', $data);
    }

    /**
     * Daftar Mata Kuliah Resmi Jurusan Teknik Informatika (Pilihan Dropdown Bebas Typo)
     */
    private function courseOptions(): array
    {
        return [
            'Mata Kuliah Dasar & Umum Jurusan TI' => [
                'Algoritma dan Pemrograman',
                'Struktur Data',
                'Basis Data',
                'Pemrograman Berorientasi Objek (PBO)',
                'Jaringan Komputer',
                'Sistem Operasi',
                'Matematika Diskrit',
                'Aljabar Linear dan Matriks',
                'Statistika dan Probabilitas',
                'Interaksi Manusia dan Komputer (IMK)',
                'Metodologi Penelitian',
                'Bahasa Inggris Teknik',
                'Etika Profesi TI',
                'Kewirausahaan Teknologi',
            ],
            'D-III Teknik Informatika (TI)' => [
                'Pemrograman Web',
                'Pemrograman Web Lanjut',
                'Pemrograman Perangkat Bergerak (Mobile)',
                'Administrasi Sistem dan Jaringan',
                'Administrasi Basis Data',
                'Sistem Informasi Manajemen',
                'Desain Grafis dan Multimedia',
                'Pengolahan Citra Digital',
                'Internet of Things (IoT)',
                'Komputasi Awan (Cloud Computing)',
                'Proyek Teknik Informatika',
            ],
            'D-IV Rekayasa Perangkat Lunak (RPL)' => [
                'Rekayasa Perangkat Lunak',
                'Analisis dan Perancangan Perangkat Lunak',
                'Arsitektur dan Desain Perangkat Lunak',
                'Konstruksi dan Evolusi Perangkat Lunak',
                'Pengujian dan Penjaminan Kualitas Perangkat Lunak (Software Testing)',
                'Manajemen Proyek Perangkat Lunak',
                'Pemrograman Framework & Microservices',
                'DevOps dan Continuous Integration (CI/CD)',
                'Kecerdasan Buatan (Artificial Intelligence)',
                'Machine Learning & Data Mining',
                'Data Warehouse dan Business Intelligence',
            ],
            'D-IV Keamanan Sistem Informasi (KSI)' => [
                'Pengantar Keamanan Informasi',
                'Kriptografi Terapan',
                'Keamanan Jaringan Komputer',
                'Keamanan Aplikasi Web',
                'Keamanan Sistem Operasi & Server',
                'Keamanan Infrastruktur Cloud & Kontainer',
                'Ethical Hacking dan Penetration Testing',
                'Forensik Digital dan Investigasi Siber',
                'Manajemen Risiko dan Tata Kelola Keamanan (Audit TI)',
                'Security Operations Center (SOC) & Incident Response',
                'Keamanan Perangkat Bergerak dan IoT',
            ],
        ];
    }

    /**
     * Daftar Kelas Resmi Jurusan Teknik Informatika (Pilihan Dropdown Terpisah dari Mata Kuliah)
     */
    private function classOptions(): array
    {
        return [
            'D-III Teknik Informatika (TI)' => [
                'TI-1A', 'TI-1B', 'TI-1C',
                'TI-2A', 'TI-2B', 'TI-2C',
                'TI-3A', 'TI-3B', 'TI-3C',
                'TI-4A', 'TI-4B', 'TI-4C',
                'TI-5A', 'TI-5B', 'TI-5C',
                'TI-6A', 'TI-6B', 'TI-6C',
            ],
            'D-IV Rekayasa Perangkat Lunak (RPL)' => [
                'RPL-1A', 'RPL-1B', 'RPL-1C',
                'RPL-2A', 'RPL-2B', 'RPL-2C',
                'RPL-3A', 'RPL-3B', 'RPL-3C',
                'RPL-4A', 'RPL-4B', 'RPL-4C',
                'RPL-5A', 'RPL-5B', 'RPL-5C',
                'RPL-6A', 'RPL-6B', 'RPL-6C',
                'RPL-7A', 'RPL-7B', 'RPL-7C',
                'RPL-8A', 'RPL-8B', 'RPL-8C',
            ],
            'D-IV Keamanan Sistem Informasi (KSI)' => [
                'KSI-1A', 'KSI-1B', 'KSI-1C',
                'KSI-2A', 'KSI-2B', 'KSI-2C',
                'KSI-3A', 'KSI-3B', 'KSI-3C',
                'KSI-4A', 'KSI-4B', 'KSI-4C',
                'KSI-5A', 'KSI-5B', 'KSI-5C',
                'KSI-6A', 'KSI-6B', 'KSI-6C',
                'KSI-7A', 'KSI-7B', 'KSI-7C',
                'KSI-8A', 'KSI-8B', 'KSI-8C',
            ],
        ];
    }

    /**
     * Daftar Nama Ruangan Resmi GKT & Laboratorium Gedung TI (Pilihan Dropdown Bebas Typo)
     */
    private function roomNameOptions(): array
    {
        return [
            'Gedung GKT (Ruang Kelas & Aula Lantai 1–4)' => [
                'Ruang Kelas GKT 101',
                'Ruang Kelas GKT 102',
                'Ruang Kelas GKT 103',
                'Ruang Kelas GKT 104',
                'Ruang Kelas GKT 201',
                'Ruang Kelas GKT 202',
                'Ruang Kelas GKT 203',
                'Ruang Kelas GKT 204',
                'Ruang Diskusi GKT 203',
                'Ruang Kuliah Gabungan GKT 301',
                'Ruang Kelas GKT 302',
                'Ruang Kelas GKT 303',
                'Ruang Kelas GKT 304',
                'Aula Seminar GKT Lantai 4',
                'Ruang Kelas GKT 402',
                'Ruang Kelas GKT 403',
                'Ruang Kelas GKT 404',
            ],
            'Gedung TI (Laboratorium Jurusan TI)' => [
                'Laboratorium Artificial Intelligence',
                'Laboratorium Pengembangan Perangkat Lunak',
                'Laboratorium Keamanan Informasi',
                'Laboratorium High Performance Computing',
                'Lab Pemrograman',
                'Laboratorium Software Testing',
                'Laboratorium Internet of Things',
                'Laboratorium Multimedia',
                'Laboratorium Jaringan Komputer',
                'Laboratorium Sistem Informasi',
            ],
        ];
    }

    /**
     * Daftar Tipe Ruangan Resmi (Pilihan Dropdown Bebas Typo)
     */
    private function roomTypeOptions(): array
    {
        return [
            'Ruang Kelas',
            'Ruang Kuliah Gabungan',
            'Aula Seminar',
            'Ruang Diskusi',
            'Laboratorium TI',
            'Laboratorium Praktikum',
            'Laboratorium Riset',
        ];
    }

    /**
     * Daftar Kode Ruangan Standar (Pilihan Dropdown Bebas Typo)
     */
    private function roomCodeOptions(): array
    {
        return [
            'Kode Ruang Gedung GKT' => [
                'GKT-101', 'GKT-102', 'GKT-103', 'GKT-104',
                'GKT-201', 'GKT-202', 'GKT-203', 'GKT-204',
                'GKT-301', 'GKT-302', 'GKT-303', 'GKT-304',
                'GKT-401', 'GKT-402', 'GKT-403', 'GKT-404',
            ],
            'Kode Laboratorium Gedung TI' => [
                'LAB-TI-01', 'LAB-TI-02', 'LAB-TI-03', 'LAB-TI-04', 'LAB-TI-05',
                'LAB-TI-06', 'LAB-TI-07', 'LAB-TI-08', 'LAB-TI-09', 'LAB-TI-10',
                'LAB-TI-11', 'LAB-TI-12',
            ],
        ];
    }

    // =========================================================================
    // 4. TAMPILAN KHUSUS ROLE: BAAK
    // =========================================================================
    public function baakDashboard(Request $request)
    {
        $data = $this->sharedViewData($request);
        $data['tab'] = $request->query('tab', 'dashboard');
        // BAAK hanya mengurus peminjaman ruang GKT; laboratorium TI khusus Kalab.
        // $allReservations tetap utuh agar kalender ruangan tetap menampilkan seluruh gedung.
        $data['baakReservations'] = $data['allReservations']
            ->filter(fn ($res) => $res->room?->building?->name === 'GKT')
            ->values();
        $data['lecturers'] = User::where('role', 'dosen')->orderBy('full_name')->get();
        $data['kalabUsers'] = User::where('role', 'kalab')->orderBy('full_name')->get();
        $data['students'] = User::with('pendingPasswordReset')->where('role', 'mahasiswa')->orderBy('id')->get();
        $data['pendingStudentResets'] = PasswordResetRequest::with('user')
            ->where('target_handler', 'BAAK')
            ->where('status', 'MENUNGGU')
            ->orderByDesc('id')
            ->get();
        $data['gktRooms'] = $data['allRooms']->filter(fn ($r) => $r->building->name === 'GKT');
        $data['courseOptions'] = $this->courseOptions();
        $data['classOptions'] = $this->classOptions();
        $data['roomNameOptions'] = $this->roomNameOptions();
        $data['roomTypeOptions'] = $this->roomTypeOptions();
        $data['roomCodeOptions'] = $this->roomCodeOptions();

        return view('roles.baak', $data);
    }

    // =========================================================================
    // 5. TAMPILAN KHUSUS ROLE: ADMIN SISTEM
    // =========================================================================
    public function adminDashboard(Request $request)
    {
        $data = $this->sharedViewData($request);
        $data['tab'] = $request->query('tab', 'dashboard');
        $data['staffUsers'] = User::with('pendingPasswordReset')->whereIn('role', ['dosen', 'kalab', 'baak'])->orderBy('id')->get();
        $data['pendingStaffResets'] = PasswordResetRequest::with('user')
            ->where('target_handler', 'ADMIN')
            ->where('status', 'MENUNGGU')
            ->orderByDesc('id')
            ->get();
        $data['adminUsers'] = User::where('role', 'admin')->orderBy('id')->get();
        $data['auditLogs'] = AuditLog::with('user')->orderByDesc('id')->limit(40)->get();

        return view('roles.admin', $data);
    }

    // =========================================================================
    // CRUD 1: MAHASISWA — PENGAJUAN PEMINJAMAN (CREATE, UPDATE, CANCEL/DELETE)
    // =========================================================================
    /**
     * Tolak pemesanan pada tanggal atau jam yang sudah berlalu (waktu server, WIB).
     */
    private function validateNotInPast(string $date, string $startTime): ?string
    {
        $today = now()->format('Y-m-d');

        if ($date < $today) {
            return 'Tanggal peminjaman sudah terlewat. Pilih hari ini atau tanggal setelahnya.';
        }
        if ($date === $today && $startTime < now()->format('H:i')) {
            return 'Jam mulai sudah terlewat. Pilih jam mulai dari sekarang ('.now()->format('H:i').' WIB) atau setelahnya.';
        }

        return null;
    }

    /**
     * Tentukan penyetuju pengajuan: Kalab (Lab TI), Dosen pengampu (GKT berjadwal kuliah), atau BAAK.
     * Bila dosen pengampu adalah peminjam itu sendiri, pengajuan diteruskan ke BAAK.
     *
     * @return array{0: string, 1: string, 2: int|null} [approverType, status, approverId]
     */
    private function resolveApprover(Room $room, string $date, string $startTime, string $endTime, int $requesterId): array
    {
        if ($room->building->name === 'TI') {
            return [
                'KALAB',
                'MENUNGGU_KALAB',
                $room->labManager?->user_id ?? User::where('role', 'kalab')->value('id'),
            ];
        }

        $classSchedule = ClassSchedule::where('room_id', $room->id)
            ->where('schedule_date', $date)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->first();

        if ($classSchedule && (int) $classSchedule->lecturer_id !== $requesterId) {
            return ['DOSEN', 'MENUNGGU_DOSEN', $classSchedule->lecturer_id];
        }

        return ['BAAK', 'MENUNGGU_BAAK', User::where('role', 'baak')->value('id')];
    }

    public function storeReservation(Request $request)
    {
        Reservation::syncFinished();

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'reservation_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'purpose' => 'required|string|max:500',
        ]);

        $roomId = (int) $request->input('room_id');
        $date = $request->input('reservation_date');
        $startTime = trim($request->input('start_time'));
        $endTime = trim($request->input('end_time'));
        $purpose = trim($request->input('purpose'));

        if ($timeErr = $this->validateOperationalTime($startTime, $endTime)) {
            return back()->with('error', $timeErr);
        }
        if ($pastErr = $this->validateNotInPast($date, $startTime)) {
            return back()->with('error', $pastErr);
        }

        $room = Room::with(['building', 'labManager.kalab'])->findOrFail($roomId);
        if ($room->status !== 'available') {
            return back()->with('error', "Ruangan {$room->room_code} sedang berstatus {$room->status} dan tidak dapat dipinjam.");
        }

        // Cek konflik dengan peminjaman berstatus DISETUJUI
        $conflict = Reservation::with('requester')
            ->where('room_id', $roomId)
            ->where('reservation_date', $date)
            ->where('status', 'DISETUJUI')
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->first();

        if ($conflict) {
            return back()->with(
                'error',
                "Jadwal Bentrok! Ruangan {$room->room_code} pada {$date} ({$conflict->start_time}–{$conflict->end_time}) sudah disetujui untuk kegiatan lain."
            );
        }

        [$approverType, $status, $approverId] = $this->resolveApprover($room, $date, $startTime, $endTime, (int) Auth::id());

        DB::transaction(function () use ($room, $date, $startTime, $endTime, $purpose, $status, $approverId, $approverType) {
            $res = Reservation::create([
                'room_id' => $room->id,
                'requester_id' => Auth::id(),
                'purpose' => $purpose,
                'reservation_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => $status,
                'submitted_at' => now(),
            ]);

            Approval::create([
                'reservation_id' => $res->id,
                'approver_id' => $approverId,
                'approver_type' => $approverType,
                'decision' => 'MENUNGGU',
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "CREATE_RESERVATION ({$room->room_code} -> {$status})",
                'entity' => 'RESERVATIONS',
                'entity_id' => $res->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Pengajuan peminjaman {$room->room_code} berhasil dikirim.");
    }

    public function updateReservation(Request $request, $id)
    {
        Reservation::syncFinished();

        $reservation = Reservation::where('id', $id)
            ->where('requester_id', Auth::id())
            ->firstOrFail();

        if (! str_starts_with($reservation->status, 'MENUNGGU')) {
            return back()->with('error', 'Hanya pengajuan dengan status MENUNGGU yang dapat diubah.');
        }

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'reservation_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'purpose' => 'required|string|max:500',
        ]);

        $roomId = (int) $request->input('room_id');
        $date = $request->input('reservation_date');
        $startTime = trim($request->input('start_time'));
        $endTime = trim($request->input('end_time'));
        $purpose = trim($request->input('purpose'));

        if ($timeErr = $this->validateOperationalTime($startTime, $endTime)) {
            return back()->with('error', $timeErr);
        }
        if ($pastErr = $this->validateNotInPast($date, $startTime)) {
            return back()->with('error', $pastErr);
        }

        $conflict = Reservation::where('room_id', $roomId)
            ->where('reservation_date', $date)
            ->where('status', 'DISETUJUI')
            ->where('id', '!=', $reservation->id)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();

        if ($conflict) {
            return back()->with('error', 'Jadwal bentrok dengan peminjaman lain yang sudah disetujui.');
        }

        $room = Room::with(['building', 'labManager.kalab'])->findOrFail($roomId);

        [$approverType, $status, $approverId] = $this->resolveApprover($room, $date, $startTime, $endTime, (int) Auth::id());

        DB::transaction(function () use ($reservation, $room, $date, $startTime, $endTime, $purpose, $status, $approverId, $approverType) {
            $reservation->update([
                'room_id' => $room->id,
                'purpose' => $purpose,
                'reservation_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => $status,
            ]);

            $reservation->approval()->update([
                'approver_id' => $approverId,
                'approver_type' => $approverType,
                'decision' => 'MENUNGGU',
                'notes' => null,
                'decided_at' => null,
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "UPDATE_RESERVATION (#RR-{$reservation->id})",
                'entity' => 'RESERVATIONS',
                'entity_id' => $reservation->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Pengajuan peminjaman #RR-{$reservation->id} berhasil diperbarui.");
    }

    public function destroyReservation($id)
    {
        Reservation::syncFinished();

        $reservation = Reservation::where('id', $id)
            ->where('requester_id', Auth::id())
            ->firstOrFail();

        // Pengajuan yang belum diputuskan: dihapus bersih seperti semula.
        if (str_starts_with($reservation->status, 'MENUNGGU')) {
            DB::transaction(function () use ($reservation) {
                $resId = $reservation->id;
                $reservation->approval()->delete();
                $reservation->delete();

                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => "CANCEL_RESERVATION (#RR-{$resId})",
                    'entity' => 'RESERVATIONS',
                    'entity_id' => $resId,
                    'created_at' => now(),
                ]);
            });

            return back()->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
        }

        // Peminjaman yang sudah disetujui (ruang GKT maupun Lab TI): dapat dibatalkan selama belum dimulai.
        if ($reservation->status === 'DISETUJUI') {
            if ($reservation->hasStarted()) {
                return back()->with('error', 'Peminjaman sudah dimulai dan tidak dapat dibatalkan. Gunakan tombol Selesai.');
            }

            DB::transaction(function () use ($reservation) {
                $reservation->update(['status' => 'DIBATALKAN']);

                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => "CANCEL_APPROVED_RESERVATION (#RR-{$reservation->id})",
                    'entity' => 'RESERVATIONS',
                    'entity_id' => $reservation->id,
                    'created_at' => now(),
                ]);
            });

            return back()->with('success', "Peminjaman #RR-{$reservation->id} berhasil dibatalkan dan ruangan kembali tersedia.");
        }

        return back()->with('error', 'Peminjaman dengan status ini tidak dapat dibatalkan.');
    }

    public function finishReservation($id)
    {
        Reservation::syncFinished();

        $reservation = Reservation::where('id', $id)
            ->where('requester_id', Auth::id())
            ->firstOrFail();

        if ($reservation->status !== 'DISETUJUI' || ! $reservation->isInProgress()) {
            return back()->with('error', 'Hanya peminjaman yang sedang berlangsung yang dapat diselesaikan.');
        }

        DB::transaction(function () use ($reservation) {
            $reservation->update([
                'status' => 'SELESAI',
                'end_time' => now()->format('H:i'),
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "FINISH_RESERVATION (#RR-{$reservation->id})",
                'entity' => 'RESERVATIONS',
                'entity_id' => $reservation->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Peminjaman #RR-{$reservation->id} diselesaikan. Ruangan kini tersedia kembali.");
    }

    // =========================================================================
    // CRUD 2: DOSEN, KALAB, BAAK — KEPUTUSAN PERSETUJUAN / PENOLAKAN
    // =========================================================================
    public function decideReservation(Request $request)
    {
        Reservation::syncFinished();

        $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'decision' => 'required|in:DISETUJUI,DITOLAK',
            'notes' => 'nullable|string',
        ]);

        $decision = $request->input('decision');
        $notes = trim((string) $request->input('notes', ''));

        if ($decision === 'DITOLAK' && $notes === '') {
            return back()->with('error', 'Validasi Gagal: Pemberi persetujuan WAJIB menulis alasan jika menolak peminjaman!');
        }

        $reservation = Reservation::with(['room.building', 'approval'])->findOrFail((int) $request->input('reservation_id'));
        $user = Auth::user();

        if (! str_starts_with($reservation->status, 'MENUNGGU')) {
            return back()->with('error', 'Pengajuan ini sudah diputuskan atau tidak lagi menunggu persetujuan.');
        }

        // Verifikasi RBAC
        if ($user->role === 'dosen') {
            if ($reservation->approval?->approver_type !== 'DOSEN' || (int) $reservation->approval?->approver_id !== (int) $user->id) {
                return back()->with('error', 'Akses Ditolak (RBAC): Dosen hanya dapat memproses peminjaman ruang GKT pada jadwal kuliahnya sendiri.');
            }
        } elseif ($user->role === 'kalab') {
            if ($reservation->approval?->approver_type !== 'KALAB' || (int) $reservation->approval?->approver_id !== (int) $user->id) {
                return back()->with('error', 'Akses Ditolak (RBAC): Kalab hanya dapat memproses peminjaman laboratorium yang dikelolanya.');
            }
        } elseif ($user->role === 'baak') {
            if ($reservation->room?->building?->name !== 'GKT') {
                return back()->with('error', 'Akses Ditolak (RBAC): BAAK hanya mengurus peminjaman ruang GKT. Peminjaman Laboratorium TI khusus Kepala Laboratorium.');
            }
        }

        if ($decision === 'DISETUJUI') {
            $today = now()->format('Y-m-d');
            if ($reservation->reservation_date < $today
                || ($reservation->reservation_date === $today && $reservation->end_time <= now()->format('H:i'))) {
                return back()->with('error', 'Tidak dapat disetujui karena jadwal peminjaman sudah terlewat. Silakan tolak pengajuan ini.');
            }

            $conflict = Reservation::where('room_id', $reservation->room_id)
                ->where('reservation_date', $reservation->reservation_date)
                ->where('status', 'DISETUJUI')
                ->where('id', '!=', $reservation->id)
                ->where('start_time', '<', $reservation->end_time)
                ->where('end_time', '>', $reservation->start_time)
                ->exists();

            if ($conflict) {
                return back()->with('error', 'Tidak dapat disetujui karena ruangan sudah disetujui untuk kegiatan lain pada jam yang sama.');
            }
        }

        $finalNotes = $notes !== '' ? $notes : 'Disetujui.';

        $processorLabel = match ($user->role) {
            'baak' => 'Admin BAAK',
            'dosen' => "Dosen Pengampu ({$user->full_name})",
            'kalab' => "Kepala Laboratorium ({$user->full_name})",
            default => $user->full_name,
        };

        DB::transaction(function () use ($reservation, $user, $decision, $finalNotes, $notes, $processorLabel) {
            $reservation->update(['status' => $decision]);

            $reservation->approval()->update([
                'approver_id' => $user->id,
                'decision' => $decision,
                'notes' => $finalNotes,
                'decided_at' => now(),
            ]);

            if (! Schema::hasTable('user_notifications')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if ($decision === 'DISETUJUI') {
                $extraNote = ($notes !== '' && ! str_starts_with($notes, 'Disetujui')) ? " Catatan: {$finalNotes}" : '';
                UserNotification::create([
                    'user_id' => $reservation->requester_id,
                    'reservation_id' => $reservation->id,
                    'type' => 'approved',
                    'title' => 'Peminjaman ruangan disetujui',
                    'message' => "Peminjaman ruangan {$reservation->room->room_code} ({$reservation->room->room_name}) pada {$reservation->reservation_date} ({$reservation->start_time}–{$reservation->end_time} WIB) telah disetujui oleh {$processorLabel}.{$extraNote}",
                    'is_read' => false,
                ]);
            } else {
                UserNotification::create([
                    'user_id' => $reservation->requester_id,
                    'reservation_id' => $reservation->id,
                    'type' => 'rejected',
                    'title' => 'Peminjaman ruangan ditolak',
                    'message' => "Peminjaman ruangan {$reservation->room->room_code} ({$reservation->room->room_name}) pada {$reservation->reservation_date} ({$reservation->start_time}–{$reservation->end_time} WIB) ditolak oleh {$processorLabel}. Alasan: {$finalNotes}",
                    'is_read' => false,
                ]);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action' => "{$decision}_RESERVATION ({$reservation->room->room_code})",
                'entity' => 'APPROVALS',
                'entity_id' => $reservation->id,
                'created_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            $decision === 'DISETUJUI'
                ? "Peminjaman {$reservation->room->room_code} berhasil DISETUJUI dan notifikasi telah dikirim ke peminjam."
                : "Peminjaman {$reservation->room->room_code} telah DITOLAK dan notifikasi telah dikirim ke peminjam."
        );
    }

    public function markNotificationsRead(Request $request)
    {
        if (Schema::hasTable('user_notifications')) {
            UserNotification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function destroyNotification(Request $request, $id)
    {
        if (Schema::hasTable('user_notifications')) {
            UserNotification::where('id', $id)
                ->where('user_id', Auth::id())
                ->delete();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }

    public function destroyAllNotifications(Request $request)
    {
        if (Schema::hasTable('user_notifications')) {
            UserNotification::where('user_id', Auth::id())->delete();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Seluruh notifikasi berhasil dihapus.');
    }

    // =========================================================================
    // CRUD 3: BAAK — JADWAL KULIAH GKT & MASTER RUANGAN
    // =========================================================================
    public function storeSchedule(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'lecturer_id' => 'required|exists:users,id',
            'course_name' => 'required|string|max:150',
            'class_name' => 'nullable|string|max:60',
            'schedule_date' => 'required|date',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'repeat_days' => 'nullable|array',
            'repeat_days.*' => 'integer|between:1,7',
            'repeat_weeks' => 'nullable|integer|min:1|max:24',
        ]);

        $startTime = trim($request->input('start_time'));
        $endTime = trim($request->input('end_time'));

        if ($timeErr = $this->validateOperationalTime($startTime, $endTime)) {
            return redirect()->route('role.baak', ['tab' => 'schedules'])
                ->with('error', $timeErr);
        }

        $roomId = (int) $request->input('room_id');
        $lecturerId = (int) $request->input('lecturer_id');
        $courseName = trim($request->input('course_name'));
        $className = $request->filled('class_name') ? trim($request->input('class_name')) : null;
        $baseDate = $request->input('schedule_date');
        $label = $className ? "{$courseName} ({$className})" : $courseName;

        $selectedDays = collect($request->input('repeat_days', []))
            ->map(fn ($d) => (int) $d)
            ->filter(fn ($d) => $d >= 1 && $d <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        // Jika tombol hari (Senin - Minggu) dinyalakan -> generate otomatis setiap hari yang dipilih
        if (! empty($selectedDays)) {
            $repeatWeeks = (int) $request->input('repeat_weeks', 16);
            $startCursor = Carbon::parse($baseDate)->startOfDay();
            $endCursor = $startCursor->copy()->addWeeks($repeatWeeks)->subDay();

            $createdCount = 0;
            $firstCreatedId = 0;
            $firstCreatedDate = $baseDate;

            DB::transaction(function () use (
                $startCursor,
                $endCursor,
                $selectedDays,
                $roomId,
                $lecturerId,
                $courseName,
                $className,
                $startTime,
                $endTime,
                &$createdCount,
                &$firstCreatedId,
                &$firstCreatedDate
            ) {
                $cursor = $startCursor->copy();
                while ($cursor->lte($endCursor)) {
                    if (in_array($cursor->dayOfWeekIso, $selectedDays, true)) {
                        $dateStr = $cursor->format('Y-m-d');
                        $existsConflict = ClassSchedule::where('room_id', $roomId)
                            ->where('schedule_date', $dateStr)
                            ->where('start_time', '<', $endTime)
                            ->where('end_time', '>', $startTime)
                            ->exists();

                        if (! $existsConflict) {
                            $sc = ClassSchedule::create([
                                'room_id' => $roomId,
                                'lecturer_id' => $lecturerId,
                                'course_name' => $courseName,
                                'class_name' => $className,
                                'schedule_date' => $dateStr,
                                'start_time' => $startTime,
                                'end_time' => $endTime,
                            ]);
                            if ($firstCreatedId === 0) {
                                $firstCreatedId = $sc->id;
                                $firstCreatedDate = $dateStr;
                            }
                            $createdCount++;
                        }
                    }
                    $cursor->addDay();
                }
            });

            if ($createdCount === 0) {
                return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $baseDate])
                    ->with('error', 'Tidak ada jadwal baru yang dibuat karena jam tersebut sudah terisi pada hari yang dipilih.');
            }

            $dayNamesText = implode(', ', array_map(fn ($d) => $dayMap[$d], $selectedDays));

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "CREATE_RECURRING_SCHEDULE ({$label} — {$dayNamesText}, {$createdCount}x)",
                'entity' => 'CLASS_SCHEDULES',
                'entity_id' => $firstCreatedId ?: 1,
                'created_at' => now(),
            ]);

            return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $firstCreatedDate])
                ->with('success', "Jadwal kuliah \"{$label}\" berhasil dijadwalkan otomatis setiap hari {$dayNamesText} ({$createdCount} pertemuan dibuat). Menampilkan jadwal tanggal {$firstCreatedDate}.");
        }

        $existsSingleConflict = ClassSchedule::where('room_id', $roomId)
            ->where('schedule_date', $baseDate)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();

        if ($existsSingleConflict) {
            return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $baseDate])
                ->with('error', 'Ruangan tersebut sudah memiliki jadwal kuliah lain pada tanggal dan jam yang dipilih.');
        }

        $schedule = ClassSchedule::create([
            'room_id' => $roomId,
            'lecturer_id' => $lecturerId,
            'course_name' => $courseName,
            'class_name' => $className,
            'schedule_date' => $baseDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "CREATE_CLASS_SCHEDULE ({$label})",
            'entity' => 'CLASS_SCHEDULES',
            'entity_id' => $schedule->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $baseDate])
            ->with('success', "Jadwal kuliah \"{$label}\" berhasil ditambahkan.");
    }

    public function updateSchedule(Request $request, $id)
    {
        $schedule = ClassSchedule::findOrFail($id);

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'lecturer_id' => 'required|exists:users,id',
            'course_name' => 'required|string|max:150',
            'class_name' => 'nullable|string|max:60',
            'schedule_date' => 'required|date',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
        ]);

        $startTime = trim($request->input('start_time'));
        $endTime = trim($request->input('end_time'));

        if ($timeErr = $this->validateOperationalTime($startTime, $endTime)) {
            return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $schedule->schedule_date])
                ->with('error', $timeErr);
        }

        $schedule->update([
            'room_id' => $request->input('room_id'),
            'lecturer_id' => $request->input('lecturer_id'),
            'course_name' => trim($request->input('course_name')),
            'class_name' => $request->filled('class_name') ? trim($request->input('class_name')) : null,
            'schedule_date' => $request->input('schedule_date'),
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);

        $label = $schedule->class_name ? "{$schedule->course_name} ({$schedule->class_name})" : $schedule->course_name;

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "UPDATE_CLASS_SCHEDULE ({$label})",
            'entity' => 'CLASS_SCHEDULES',
            'entity_id' => $schedule->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $schedule->schedule_date])
            ->with('success', "Jadwal kuliah \"{$label}\" berhasil diperbarui.");
    }

    public function destroySchedule($id)
    {
        $schedule = ClassSchedule::findOrFail($id);
        $courseName = $schedule->course_name;
        $scheduleDate = $schedule->schedule_date;
        $scheduleId = $schedule->id;
        $schedule->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "DELETE_CLASS_SCHEDULE ({$courseName})",
            'entity' => 'CLASS_SCHEDULES',
            'entity_id' => $scheduleId,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'schedules', 'date' => $scheduleDate])
            ->with('success', "Jadwal kuliah \"{$courseName}\" berhasil dihapus.");
    }

    public function destroyScheduleSeries(Request $request)
    {
        $request->validate([
            'room_id' => 'required|integer',
            'course_name' => 'required|string',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
        ]);

        $className = $request->input('class_name');
        $query = ClassSchedule::where('room_id', (int) $request->input('room_id'))
            ->where('course_name', $request->input('course_name'))
            ->where('start_time', $request->input('start_time'))
            ->where('end_time', $request->input('end_time'));

        if ($className !== null && $className !== '') {
            $query->where('class_name', $className);
        } else {
            $query->whereNull('class_name');
        }

        $deleted = $query->delete();
        $label = $className ? "{$request->input('course_name')} ({$className})" : $request->input('course_name');

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "DELETE_SCHEDULE_SERIES ({$label} — {$deleted}x)",
            'entity' => 'CLASS_SCHEDULES',
            'entity_id' => (int) $request->input('room_id'),
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'schedules'])
            ->with('success', "Seluruh jadwal seri \"{$label}\" ({$deleted} pertemuan) berhasil dihapus.");
    }

    public function storeRoom(Request $request)
    {
        $request->validate([
            'building_id' => 'required|exists:buildings,id',
            'floor' => 'required|integer|min:1|max:10',
            'room_code' => 'required|string|max:50|unique:rooms,room_code',
            'room_name' => 'required|string|max:150',
            'room_type' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1',
        ]);

        $room = Room::create([
            'building_id' => $request->input('building_id'),
            'floor' => $request->input('floor'),
            'room_code' => strtoupper(trim($request->input('room_code'))),
            'room_name' => trim($request->input('room_name')),
            'room_type' => trim($request->input('room_type')),
            'capacity' => (int) $request->input('capacity'),
            'status' => 'available',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "CREATE_ROOM ({$room->room_code})",
            'entity' => 'ROOMS',
            'entity_id' => $room->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'rooms'])
            ->with('success', "Ruangan {$room->room_code} berhasil ditambahkan.");
    }

    public function updateRoom(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $request->validate([
            'room_code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('rooms', 'room_code')->ignore($room->id)],
            'room_name' => 'required|string|max:150',
            'room_type' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1',
            'status' => 'required|in:available,maintenance',
        ]);

        $room->update([
            'room_code' => $request->filled('room_code') ? strtoupper(trim($request->input('room_code'))) : $room->room_code,
            'room_name' => trim($request->input('room_name')),
            'room_type' => trim($request->input('room_type')),
            'capacity' => (int) $request->input('capacity'),
            'status' => $request->input('status'),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "UPDATE_ROOM ({$room->room_code})",
            'entity' => 'ROOMS',
            'entity_id' => $room->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'rooms'])
            ->with('success', "Data ruangan {$room->room_code} berhasil diperbarui.");
    }

    public function destroyRoom($id)
    {
        $room = Room::findOrFail($id);

        if (Reservation::where('room_id', $room->id)->exists()) {
            return redirect()->route('role.baak', ['tab' => 'rooms'])
                ->with('error', "Ruangan {$room->room_code} tidak dapat dihapus karena memiliki riwayat peminjaman.");
        }

        $code = $room->room_code;
        $roomId = $room->id;
        $room->labManager()?->delete();
        $room->classSchedules()?->delete();
        $room->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "DELETE_ROOM ({$code})",
            'entity' => 'ROOMS',
            'entity_id' => $roomId,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'rooms'])
            ->with('success', "Ruangan {$code} berhasil dihapus.");
    }

    public function toggleRoomStatus(Request $request)
    {
        $room = Room::findOrFail((int) $request->input('room_id'));
        $newStatus = $room->status === 'available' ? 'maintenance' : 'available';
        $room->update(['status' => $newStatus]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "UPDATE_ROOM_STATUS ({$room->room_code} -> {$newStatus})",
            'entity' => 'ROOMS',
            'entity_id' => $room->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'rooms'])
            ->with('success', "Status ruangan {$room->room_code} diubah menjadi {$newStatus}.");
    }

    // =========================================================================
    // CRUD 4: BAAK — KELOLA AKUN MAHASISWA (MAHASISWA DIHANDLE OLEH BAAK)
    // =========================================================================
    public function storeMahasiswa(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'class_name' => 'nullable|string|max:60',
            'password' => 'required|string|min:4',
        ]);

        $student = User::create([
            'full_name' => trim($request->input('full_name')),
            'email' => trim($request->input('email')),
            'phone' => $request->filled('phone') ? trim($request->input('phone')) : null,
            'class_name' => $request->filled('class_name') ? trim($request->input('class_name')) : null,
            'password_hash' => Hash::make($request->input('password')),
            'role' => 'mahasiswa',
            'status' => 'active',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "BAAK_CREATE_MAHASISWA ({$student->email})",
            'entity' => 'USERS',
            'entity_id' => $student->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'students'])
            ->with('success', "Akun mahasiswa {$student->full_name} berhasil ditambahkan oleh BAAK.");
    }

    public function updateMahasiswa(Request $request, $id)
    {
        $student = User::where('id', $id)->where('role', 'mahasiswa')->firstOrFail();

        $request->validate([
            'full_name' => 'required|string|max:120',
            'class_name' => 'nullable|string|max:60',
            'status' => 'required|in:active,inactive',
        ]);

        // Keamanan Opsi B (Immutable Recovery Key):
        // Email, Nomor HP Terdaftar, dan Kata Sandi DIKUNCI di form Edit Akun agar tidak dapat dimanipulasi.
        $student->update([
            'full_name' => trim($request->input('full_name')),
            'class_name' => $request->filled('class_name') ? trim($request->input('class_name')) : null,
            'status' => $request->input('status'),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "BAAK_UPDATE_MAHASISWA ({$student->email})",
            'entity' => 'USERS',
            'entity_id' => $student->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'students'])
            ->with('success', "Data akun mahasiswa {$student->full_name} berhasil diperbarui (Email & Nomor HP tetap terkunci).");
    }

    public function destroyMahasiswa($id)
    {
        $student = User::where('id', $id)->where('role', 'mahasiswa')->firstOrFail();
        $name = $student->full_name;
        $studentId = $student->id;

        Reservation::where('requester_id', $studentId)->each(function ($res) {
            $res->approval()?->delete();
            $res->delete();
        });
        $student->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "BAAK_DELETE_MAHASISWA ({$name})",
            'entity' => 'USERS',
            'entity_id' => $studentId,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'students'])
            ->with('success', "Akun mahasiswa {$name} berhasil dihapus.");
    }

    public function resetMahasiswaPassword(Request $request, $id)
    {
        $student = User::where('id', $id)->where('role', 'mahasiswa')->firstOrFail();

        // KEAMANAN WAJIB: Hanya boleh ubah password jika ada tiket aktif dari halaman Lupa Kata Sandi
        $ticket = PasswordResetRequest::where('user_id', $student->id)
            ->where('target_handler', 'BAAK')
            ->where('status', 'MENUNGGU')
            ->latest('id')
            ->first();

        if (! $ticket) {
            return redirect()->route('role.baak', ['tab' => 'students'])
                ->with('error', "Akses Ditolak: Kata sandi {$student->full_name} tidak dapat diubah karena belum ada permintaan reset kata sandi yang diajukan dari halaman Lupa Kata Sandi.");
        }

        $request->validate([
            'password' => 'required|string|min:4',
            'verification_notes' => 'nullable|string|max:250',
        ]);

        $newPassword = $request->input('password');
        $verif = trim((string) $request->input('verification_notes', 'Verifikasi langsung di BAAK (Komting Kelas / Organisasi)'));

        DB::transaction(function () use ($student, $ticket, $newPassword, $verif) {
            $student->update([
                'password_hash' => Hash::make($newPassword),
            ]);

            $ticket->update([
                'status' => 'SELESAI',
                'handled_by' => Auth::id(),
                'handled_notes' => $verif,
                'handled_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "BAAK_RESET_PASSWORD_MAHASISWA (#PR-{$ticket->id} {$student->full_name} — {$verif})",
                'entity' => 'PASSWORD_RESET_REQUESTS',
                'entity_id' => $ticket->id,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('role.baak', ['tab' => 'students'])
            ->with('success', "Tiket #PR-{$ticket->id} selesai: Password untuk {$student->full_name} ({$student->email}) berhasil diperbarui oleh BAAK.");
    }

    public function rejectMahasiswaPasswordReset($id)
    {
        $student = User::where('id', $id)->where('role', 'mahasiswa')->firstOrFail();
        $ticket = PasswordResetRequest::where('user_id', $student->id)
            ->where('target_handler', 'BAAK')
            ->where('status', 'MENUNGGU')
            ->latest('id')
            ->first();

        if (! $ticket) {
            return redirect()->route('role.baak', ['tab' => 'students'])
                ->with('error', 'Tidak ditemukan permintaan reset kata sandi yang aktif.');
        }

        $ticket->update([
            'status' => 'DITOLAK',
            'handled_by' => Auth::id(),
            'handled_notes' => 'Permintaan reset ditolak / dibatalkan oleh BAAK.',
            'handled_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "BAAK_REJECT_PASSWORD_RESET (#PR-{$ticket->id} {$student->email})",
            'entity' => 'PASSWORD_RESET_REQUESTS',
            'entity_id' => $ticket->id,
            'created_at' => now(),
        ]);

        return redirect()->route('role.baak', ['tab' => 'students'])
            ->with('success', "Permintaan reset kata sandi #PR-{$ticket->id} untuk {$student->full_name} telah dibatalkan.");
    }

    // =========================================================================
    // CRUD 5: ADMIN — HANYA MEMBUAT AKUN DOSEN, KALAB, DAN BAAK
    // (Akun Admin dibuat di Database; Akun Mahasiswa dihandle oleh BAAK)
    // =========================================================================
    public function storeUser(Request $request)
    {
        if ($request->input('role') === 'admin') {
            return back()->with('error', 'Akun Administrator hanya dibuat langsung di database, tidak dapat dibuat melalui form.');
        }

        if ($request->input('role') === 'mahasiswa') {
            return back()->with('error', 'Akun Mahasiswa dikelola oleh BAAK, bukan melalui Administrator.');
        }

        $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:4',
            'role' => 'required|in:dosen,kalab,baak',
        ]);

        $newUser = User::create([
            'full_name' => $request->input('full_name'),
            'email' => $request->input('email'),
            'phone' => $request->filled('phone') ? trim($request->input('phone')) : null,
            'password_hash' => Hash::make($request->input('password')),
            'role' => $request->input('role'),
            'status' => 'active',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "CREATE_USER ({$newUser->email} as {$newUser->role})",
            'entity' => 'USERS',
            'entity_id' => $newUser->id,
            'created_at' => now(),
        ]);

        return back()->with('success', "Akun {$newUser->full_name} ({$newUser->role}) berhasil ditambahkan.");
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin' || $request->input('role') === 'admin') {
            return back()->with('error', 'Akun Administrator dibuat langsung di database dan tidak dapat diubah.');
        }

        if ($user->role === 'mahasiswa' || $request->input('role') === 'mahasiswa') {
            return back()->with('error', 'Akun Mahasiswa dikelola oleh BAAK.');
        }

        $request->validate([
            'full_name' => 'required|string|max:120',
            'role' => 'required|in:dosen,kalab,baak',
            'status' => 'required|in:active,inactive',
        ]);

        // Keamanan Opsi B (Immutable Recovery Key):
        // Email, Nomor HP Terdaftar, dan Kata Sandi DIKUNCI di form Edit Akun agar tidak dapat dimanipulasi.
        $user->update([
            'full_name' => trim($request->input('full_name')),
            'role' => $request->input('role'),
            'status' => $request->input('status'),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "UPDATE_USER ({$user->email})",
            'entity' => 'USERS',
            'entity_id' => $user->id,
            'created_at' => now(),
        ]);

        return back()->with('success', "Akun {$user->full_name} berhasil diperbarui (Email & Nomor HP tetap terkunci).");
    }

    public function resetStaffPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if (! in_array($user->role, ['dosen', 'kalab', 'baak'], true)) {
            return back()->with('error', 'Administrator hanya dapat memperbarui kata sandi untuk akun Dosen, Kalab, atau BAAK.');
        }

        // KEAMANAN WAJIB: Hanya boleh ubah password jika user telah mengajukan permintaan dari halaman Lupa Kata Sandi
        $ticket = PasswordResetRequest::where('user_id', $user->id)
            ->where('target_handler', 'ADMIN')
            ->where('status', 'MENUNGGU')
            ->latest('id')
            ->first();

        if (! $ticket) {
            return back()->with(
                'error',
                "Akses Ditolak: Kata sandi {$user->full_name} tidak dapat diubah karena pengguna tidak mengajukan permintaan reset dari halaman Lupa Kata Sandi."
            );
        }

        $request->validate([
            'password' => 'required|string|min:4',
        ]);

        $newPassword = $request->input('password');

        DB::transaction(function () use ($user, $ticket, $newPassword) {
            $user->update([
                'password_hash' => Hash::make($newPassword),
            ]);

            $ticket->update([
                'status' => 'SELESAI',
                'handled_by' => Auth::id(),
                'handled_notes' => 'Password diperbarui oleh Administrator sesuai tiket konfirmasi WA.',
                'handled_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => "ADMIN_RESET_PASSWORD_STAFF (#PR-{$ticket->id} {$user->full_name} via Konfirmasi WA)",
                'entity' => 'PASSWORD_RESET_REQUESTS',
                'entity_id' => $ticket->id,
                'created_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            "Tiket #PR-{$ticket->id} selesai: Password akun {$user->full_name} berhasil diperbarui menjadi \"{$newPassword}\". Silakan informasikan kembali via WhatsApp."
        );
    }

    public function rejectStaffPasswordReset($id)
    {
        $user = User::findOrFail($id);
        $ticket = PasswordResetRequest::where('user_id', $user->id)
            ->where('target_handler', 'ADMIN')
            ->where('status', 'MENUNGGU')
            ->latest('id')
            ->first();

        if (! $ticket) {
            return back()->with('error', 'Tidak ditemukan permintaan reset kata sandi yang aktif.');
        }

        $ticket->update([
            'status' => 'DITOLAK',
            'handled_by' => Auth::id(),
            'handled_notes' => 'Permintaan reset ditolak / dibatalkan oleh Administrator.',
            'handled_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "ADMIN_REJECT_PASSWORD_RESET (#PR-{$ticket->id} {$user->email})",
            'entity' => 'PASSWORD_RESET_REQUESTS',
            'entity_id' => $ticket->id,
            'created_at' => now(),
        ]);

        return back()->with('success', "Permintaan reset kata sandi #PR-{$ticket->id} untuk {$user->full_name} telah dibatalkan.");
    }

    public function destroyUser($id)
    {
        if ((int) Auth::id() === (int) $id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'Akun Administrator dibuat di database dan tidak dapat dihapus.');
        }

        if ($user->role === 'mahasiswa') {
            return back()->with('error', 'Akun Mahasiswa dikelola oleh BAAK.');
        }

        $name = $user->full_name;
        $userId = $user->id;
        $user->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "DELETE_USER ({$name})",
            'entity' => 'USERS',
            'entity_id' => $userId,
            'created_at' => now(),
        ]);

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }

    public function assignKalab(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'kalab_id' => 'required|exists:users,id',
        ]);

        LabManager::updateOrCreate(
            ['room_id' => (int) $request->input('room_id')],
            ['user_id' => (int) $request->input('kalab_id'), 'assigned_at' => now()]
        );

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => "ASSIGN_KALAB (Room #{$request->input('room_id')} -> User #{$request->input('kalab_id')})",
            'entity' => 'LAB_MANAGERS',
            'entity_id' => (int) $request->input('room_id'),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Penugasan Kepala Laboratorium berhasil diperbarui.');
    }

    // =========================================================================
    // 6. PROFIL SAYA (DOSEN, KALAB, BAAK, MAHASISWA, & ADMIN)
    // =========================================================================
    public function showProfile(Request $request)
    {
        $data = $this->sharedViewData($request);
        $user = Auth::user();
        $data['tab'] = 'profile';
        $data['profileUser'] = $user;

        $data['myManagedLabs'] = $user->role === 'kalab'
            ? Room::with('building')->whereHas('labManager', fn ($q) => $q->where('user_id', $user->id))->orderBy('room_code')->get()
            : collect();

        $data['myTeachingCount'] = $user->role === 'dosen'
            ? ClassSchedule::where('lecturer_id', $user->id)
                ->where('schedule_date', $data['today'])
                ->count()
            : 0;

        $data['myReservationCount'] = Reservation::where('requester_id', $user->id)->count();
        $data['myApprovalCount'] = Approval::where('approver_id', $user->id)
            ->whereIn('decision', ['DISETUJUI', 'DITOLAK'])
            ->count();
        $data['activeResetTicket'] = PasswordResetRequest::where('user_id', $user->id)
            ->where('status', 'MENUNGGU')
            ->latest('id')
            ->first();

        return view('profile', $data);
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:120',
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.max' => 'Nama lengkap maksimal 120 karakter.',
        ]);

        $user = Auth::user();
        $user->update(['full_name' => trim($request->input('full_name'))]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => "UPDATE_PROFILE ({$user->email})",
            'entity' => 'USERS',
            'entity_id' => $user->id,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updateProfileAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih file gambar terlebih dahulu.',
            'avatar.image' => 'File harus berupa gambar (JPG, PNG, atau WebP).',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $file = $request->file('avatar');
        $uploadDir = public_path('uploads/avatars');

        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if ($user->avatar) {
            $oldPath = public_path(ltrim($user->avatar, '/'));
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $filename = 'user_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);

        $user->update([
            'avatar' => '/uploads/avatars/'.$filename,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => "UPDATE_PROFILE_AVATAR ({$user->email})",
            'entity' => 'USERS',
            'entity_id' => $user->id,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Foto profil Anda berhasil diperbarui.');
    }

    public function requestOwnPasswordReset(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return back()->with('error', 'Akun Administrator dikelola langsung di database.');
        }

        $request->validate([
            'phone' => 'required|string|max:30',
            'requester_notes' => 'nullable|string|max:255',
        ], [
            'phone.required' => 'Konfirmasi Nomor HP Terdaftar wajib diisi.',
        ]);

        $normalize = function (?string $p): string {
            $d = preg_replace('/[^0-9]/', '', (string) $p);

            return str_starts_with($d, '62') ? '0'.substr($d, 2) : $d;
        };

        $inputPhone = $normalize($request->input('phone'));
        $registeredPhone = $normalize($user->phone);

        if ($registeredPhone === '' || $inputPhone !== $registeredPhone) {
            return back()->with('error', 'Verifikasi gagal: Nomor HP yang dimasukkan tidak sesuai dengan Nomor HP Terdaftar di akun Anda.');
        }

        $targetHandler = $user->role === 'mahasiswa' ? 'BAAK' : 'ADMIN';

        if ($user->role === 'mahasiswa' && trim((string) $request->input('requester_notes', '')) === '') {
            return back()->with('error', 'Harap sertakan keterangan Komting Kelas berapa atau Nama Organisasi Anda untuk verifikasi BAAK.');
        }

        $ticket = PasswordResetRequest::where('user_id', $user->id)
            ->where('target_handler', $targetHandler)
            ->where('status', 'MENUNGGU')
            ->latest('id')
            ->first();

        if (! $ticket) {
            $ticket = PasswordResetRequest::create([
                'user_id' => $user->id,
                'requested_email' => $user->email,
                'requested_phone' => $user->phone,
                'requester_notes' => $user->role === 'mahasiswa'
                    ? trim((string) $request->input('requester_notes'))
                    : 'Permohonan ubah kata sandi dari halaman Profil Saya (Konfirmasi WA)',
                'target_handler' => $targetHandler,
                'status' => 'MENUNGGU',
                'requested_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => "PROFILE_REQUEST_PASSWORD_RESET (#PR-{$ticket->id} -> {$targetHandler})",
                'entity' => 'PASSWORD_RESET_REQUESTS',
                'entity_id' => $ticket->id,
                'created_at' => now(),
            ]);
        }

        if ($targetHandler === 'BAAK') {
            return back()->with('success', "Permohonan perubahan kata sandi (#PR-{$ticket->id}) telah dikirim ke BAAK. Silakan menemui petugas BAAK untuk konfirmasi.");
        }

        $waMessage = "Halo Administrator RoomReserve, saya mengajukan permohonan perubahan kata sandi dengan tiket *#PR-{$ticket->id}*.\n"
            ."- Email: {$user->email}\n"
            ."- Nomor HP Terdaftar: {$user->phone}\n"
            .'Mohon bantuan pembaruan kata sandi akun saya. Terima kasih.';
        $waUrl = 'https://wa.me/6281234567890?text='.rawurlencode($waMessage);

        return back()
            ->with('success', "Permohonan perubahan kata sandi (#PR-{$ticket->id}) telah dikirim ke Administrator. Silakan lanjutkan konfirmasi via WhatsApp.")
            ->with('wa_reset_url', $waUrl)
            ->with('wa_ticket_code', "#PR-{$ticket->id}");
    }

    public function resetSeeder()
    {
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            Auth::login($admin);
        }

        return redirect()->route('role.admin')
            ->with('success', 'Database berhasil di-reset.');
    }
}
