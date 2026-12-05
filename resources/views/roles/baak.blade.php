@extends('layouts.app')

@section('title', 'Dashboard BAAK')

@section('content')
@php
    $carbonSelected = \Carbon\Carbon::parse($selectedDate);
    $prevDate = $carbonSelected->copy()->subDay()->format('Y-m-d');
    $nextDate = $carbonSelected->copy()->addDay()->format('Y-m-d');
    $weekStart = $carbonSelected->copy()->startOfWeek(\Carbon\Carbon::MONDAY);

    $indoDays = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $indoDaysShort = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
    $indoMonths = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $selectedHumanDate = ($indoDays[$carbonSelected->dayOfWeekIso] ?? '') . ', ' . $carbonSelected->day . ' ' . ($indoMonths[$carbonSelected->month] ?? '') . ' ' . $carbonSelected->year;

    $gktCount = $allRooms->where('building.name', 'GKT')->count();
    $tiCount = $allRooms->where('building.name', 'TI')->count();
    $availCount = 0;
    $busyCount = 0;
    $maintCount = 0;
    foreach ($allRooms as $rm) {
        $rmSt = $roomStatuses[$rm->id];
        if ($rm->status !== 'available') {
            $maintCount++;
        } elseif ($rmSt['approved_slots']->isNotEmpty() || $rmSt['class_slots']->isNotEmpty()) {
            $busyCount++;
        } else {
            $availCount++;
        }
    }

    $pendingResCount = $allReservations->filter(fn($r) => str_starts_with($r->status, 'MENUNGGU'))->count();
    $approvedResCount = $allReservations->where('status', 'DISETUJUI')->count();
    $rejectedResCount = $allReservations->where('status', 'DITOLAK')->count();

    // Strip 7 hari untuk tab Jadwal Kuliah
    $schedWeekDays = [];
    if ($tab === 'schedules') {
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->copy()->addDays($i);
            $dStr = $d->format('Y-m-d');
            $schedWeekDays[] = [
                'date'       => $dStr,
                'short'      => $indoDaysShort[$d->dayOfWeekIso] ?? '',
                'num'        => $d->day,
                'isSelected' => $dStr === $selectedDate,
                'isToday'    => $dStr === date('Y-m-d'),
                'hasClass'   => $allSchedules->contains('schedule_date', $dStr),
            ];
        }
    }
@endphp

@include('partials.campus_hero')

@if($tab === 'students')
    <!-- PERMINTAAN RESET SANDI (MUNCUL HANYA SAAT ADA TIKET MASUK) -->
    @if($pendingStudentResets->isNotEmpty())
        <div class="card reset-alert-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Permintaan Reset Kata Sandi Masuk ({{ $pendingStudentResets->count() }})</div>
                    <div class="card-subtitle">Verifikasi kecocokan email &amp; nomor HP terdaftar sebelum memperbarui kata sandi.</div>
                </div>
            </div>
            <div class="card-body">
                <div class="res-list">
                    @foreach($pendingStudentResets as $req)
                        <article class="res-item">
                            <div class="res-item-head">
                                <div class="res-item-room">
                                    <span class="room-code-chip is-gkt">#PR-{{ $req->id }}</span>
                                    <h3 class="res-item-title">{{ $req->user->full_name }}</h3>
                                </div>
                                <span class="res-status is-pending"><i></i>Menunggu Verifikasi</span>
                            </div>
                            @if(!empty($req->requester_notes))
                                <p class="res-item-purpose">{{ $req->requester_notes }}</p>
                            @endif
                            <div class="res-item-meta">
                                <span class="res-meta-chip">{{ $req->requested_email }}</span>
                                <span class="res-meta-chip">HP: <strong>{{ $req->requested_phone }}</strong></span>
                                <span class="res-meta-chip">{{ $req->requested_at }}</span>
                            </div>
                            <div class="res-item-foot">
                                <span class="res-foot-hint">Tiket resmi dari halaman Lupa Kata Sandi</span>
                                <div class="res-foot-actions">
                                    <form method="POST" action="{{ route('baak.students.password.reject', $req->user->id) }}" onsubmit="return confirm('Tolak/batalkan permintaan reset #PR-{{ $req->id }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost-danger btn-sm">Tolak</button>
                                    </form>
                                    <button type="button"
                                            data-id="{{ $req->user->id }}"
                                            data-name="{{ $req->user->full_name }}"
                                            data-email="{{ $req->user->email }}"
                                            data-phone="{{ $req->user->phone ?? '' }}"
                                            onclick="openResetStudentPasswordModal(this.dataset.id, this.dataset.name, this.dataset.email, this.dataset.phone)"
                                            class="btn btn-navy btn-sm">
                                        Proses Reset
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- PANEL TERPADU FULL-WIDTH: DATA MAHASISWA & ORGANISASI (TANPA KOLOM PANJANG SEBELAH) -->
    <section class="unified-panel">
        <div class="unified-panel-head">
            <div class="mgmt-toolbar-top">
                <div>
                    <div class="mgmt-title-row">
                        <h2 class="mgmt-toolbar-title">Data Akun Mahasiswa &amp; Organisasi</h2>
                        <span class="mgmt-subtle-pill">{{ $students->count() }} Akun</span>
                        @if($pendingStudentResets->isNotEmpty())
                            <span class="res-status is-pending"><i></i>{{ $pendingStudentResets->count() }} Reset Sandi</span>
                        @else
                            <span class="mgmt-subtle-pill">0 Reset Sandi</span>
                        @endif
                    </div>
                    <p class="mgmt-toolbar-sub">Kelola akun Komting kelas dan organisasi kemahasiswaan. Tombol reset sandi aktif otomatis bila ada pengajuan tiket.</p>
                </div>

                <div class="panel-head-actions">
                    <div class="rooms-search-wrap">
                        <svg class="rooms-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="search"
                               id="baak-students-search"
                               oninput="filterBaakStudents()"
                               placeholder="Cari nama, email, atau kelas..."
                               class="rooms-search-input"
                               aria-label="Cari akun mahasiswa">
                    </div>
                    <button type="button" onclick="openCreateStudentModal()" class="btn btn-navy btn-add-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Mahasiswa</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="rr-table">
                <thead>
                    <tr>
                        <th>Mahasiswa / Organisasi</th>
                        <th>Email Akun</th>
                        <th>Nomor HP Terdaftar</th>
                        <th>Status</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="baak-students-tbody">
                    @forelse($students as $mhs)
                        <tr class="baak-student-row" data-search="{{ strtolower($mhs->full_name . ' ' . $mhs->email . ' ' . $mhs->status) }}">
                            <td>
                                <div class="table-user-cell">
                                    <span class="table-avatar">{{ strtoupper(substr($mhs->full_name, 0, 2)) }}</span>
                                    <div class="table-user-text">
                                        <strong class="table-primary">{{ $mhs->full_name }}</strong>
                                        @if($mhs->pendingPasswordReset)
                                            <div style="margin-top:3px;"><span class="badge badge-amber">Tiket #PR-{{ $mhs->pendingPasswordReset->id }}</span></div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="table-primary">{{ $mhs->email }}</span></td>
                            <td><span class="table-sub" style="margin-top:0; font-size:12.5px;">{{ $mhs->maskedPhone() }}</span></td>
                            <td>
                                <span class="status-dot-pill {{ $mhs->status === 'active' ? 'is-ok' : 'is-off' }}">
                                    <i></i>{{ $mhs->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    @if($mhs->pendingPasswordReset)
                                        <button type="button"
                                                data-id="{{ $mhs->id }}"
                                                data-name="{{ $mhs->full_name }}"
                                                data-email="{{ $mhs->email }}"
                                                data-phone="{{ $mhs->phone ?? '' }}"
                                                onclick="openResetStudentPasswordModal(this.dataset.id, this.dataset.name, this.dataset.email, this.dataset.phone)"
                                                class="btn btn-navy btn-xs">
                                            Reset
                                        </button>
                                    @endif
                                    <button type="button"
                                            data-id="{{ $mhs->id }}"
                                            data-name="{{ $mhs->full_name }}"
                                            data-email="{{ $mhs->email }}"
                                            data-phone="{{ $mhs->maskedPhone() }}"
                                            data-status="{{ $mhs->status }}"
                                            onclick="openEditStudentModal(this.dataset.id, this.dataset.name, this.dataset.email, this.dataset.phone, this.dataset.status)"
                                            class="btn btn-ghost btn-xs">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('baak.students.destroy', $mhs->id) }}" onsubmit="return confirm('Hapus akun mahasiswa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost-danger btn-xs">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="cal-empty-inline">
                                    <div class="empty-state-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                                    </div>
                                    <div class="cal-empty-title">Belum ada akun mahasiswa terdaftar</div>
                                    <p class="empty-state-text">Tambahkan akun Komting kelas atau organisasi kemahasiswaan agar dapat mengajukan peminjaman ruang.</p>
                                    <button type="button" onclick="openCreateStudentModal()" class="btn btn-navy btn-sm" style="margin-top:4px;">+ Tambah Mahasiswa</button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div id="baak-students-empty" class="empty-state hidden" style="min-height:130px;">
            <p class="empty-state-text">Tidak ada akun mahasiswa yang cocok dengan pencarian Anda.</p>
        </div>
    </section>

    <!-- MODAL TAMBAH AKUN MAHASISWA / ORGANISASI -->
    <div id="create-student-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Tambah Akun Mahasiswa / Organisasi</div>
                    <div class="card-subtitle">Khusus Komting Kelas &amp; Organisasi Kemahasiswaan</div>
                </div>
                <button type="button" onclick="closeCreateStudentModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('baak.students.store') }}" class="card-body">
                @csrf
                <div class="form-group">
                    <label class="form-label">Nama &amp; Komting / Organisasi</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="Andi Saputra (Komting TI-5A)" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Akun</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nim.nama@roomreserve.ac.id" class="form-control">
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Nomor HP Terdaftar</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="081234567890" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Kata Sandi Awal</label>
                        <input type="text" name="password" value="password123" required class="form-control">
                    </div>
                </div>
                <div class="info-callout">
                    Email dan nomor HP akan dikunci otomatis setelah akun dibuat sebagai kunci verifikasi reset kata sandi.
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeCreateStudentModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Simpan Akun Mahasiswa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PERBARUI PASSWORD MAHASISWA / ORGANISASI -->
    <div id="reset-student-pw-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div class="card-title">Perbarui Password Mahasiswa / Organisasi</div>
                <button type="button" onclick="closeResetStudentPasswordModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form id="reset-student-pw-form" method="POST" action="" class="card-body">
                @csrf
                @method('PUT')
                <div class="info-callout is-blue" style="margin-bottom:14px;">
                    <div><strong>Nama / Organisasi:</strong> <span id="reset-mhs-name"></span></div>
                    <div><strong>Email Akun:</strong> <span id="reset-mhs-email"></span></div>
                    <div><strong>Nomor HP Terdaftar:</strong> <span id="reset-mhs-phone" class="callout-accent"></span></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan Verifikasi BAAK</label>
                    <input type="text" name="verification_notes" id="reset-mhs-verif" required placeholder="Contoh: Email &amp; Nomor HP sesuai data BAAK" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="text" name="password" id="reset-mhs-password" value="password123" required class="form-control">
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeResetStudentPasswordModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Perbarui Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT AKUN MAHASISWA -->
    <div id="edit-student-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div class="card-title">Edit Data Akun Mahasiswa</div>
                <button type="button" onclick="closeEditStudentModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form id="edit-student-form" method="POST" action="" class="card-body">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">Nama Lengkap / Organisasi</label>
                    <input type="text" name="full_name" id="edit-student-name" required class="form-control">
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Email Akun <span class="label-hint">(Terkunci)</span></label>
                        <input type="email" id="edit-student-email" readonly class="form-control form-readonly">
                    </div>
                    <div>
                        <label class="form-label">Nomor HP <span class="label-hint">(Terkunci)</span></label>
                        <input type="text" id="edit-student-phone" readonly class="form-control form-readonly">
                    </div>
                </div>
                <div class="info-callout is-blue">
                    <strong>Keamanan Permanen:</strong> Email dan Nomor HP dikunci setelah pembuatan akun agar verifikasi Lupa Kata Sandi tetap aman.
                </div>
                <div class="form-group">
                    <label class="form-label">Status Akun</label>
                    <select name="status" id="edit-student-status" class="form-control" required>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeEditStudentModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

@elseif($tab === 'schedules')
    <!-- PANEL TERPADU FULL-WIDTH: JADWAL KULIAH & PRAKTIKUM (STRIP 7 HARI + MODAL TAMBAH) -->
    <section class="cal-shell">
        <div class="cal-shell-head">
            <div class="cal-toolbar-top">
                <div>
                    <div class="cal-title-row">
                        <h2 class="cal-toolbar-title">Jadwal Kuliah &amp; Praktikum</h2>
                        @if($isToday)
                            <span class="cal-today-pill">Hari Ini</span>
                        @endif
                        <span class="mgmt-subtle-pill">{{ $dailySchedules->count() }} Jadwal</span>
                    </div>
                    <p class="cal-toolbar-sub">{{ $selectedHumanDate }} · Ruang kelas GKT &amp; Laboratorium TI</p>
                </div>

                <div class="panel-head-actions">
                    <div class="cal-nav-group">
                        <a href="{{ route('role.baak', ['tab' => 'schedules', 'date' => $prevDate]) }}" class="cal-nav-arrow" title="Hari sebelumnya" aria-label="Hari sebelumnya">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        </a>
                        <form method="GET" action="{{ route('role.baak') }}" class="cal-date-form">
                            <input type="hidden" name="tab" value="schedules">
                            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="form-control cal-date-input" aria-label="Pilih tanggal jadwal">
                        </form>
                        <a href="{{ route('role.baak', ['tab' => 'schedules', 'date' => $nextDate]) }}" class="cal-nav-arrow" title="Hari berikutnya" aria-label="Hari berikutnya">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </a>
                        @if(!$isToday)
                            <a href="{{ route('role.baak', ['tab' => 'schedules']) }}" class="btn btn-slate cal-today-btn">Hari Ini</a>
                        @endif
                    </div>

                    <button type="button" onclick="openCreateScheduleModal()" class="btn btn-navy btn-add-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Jadwal</span>
                    </button>
                </div>
            </div>

            <!-- STRIP 7 HARI MINGGUAN UNTUK KELOLA JADWAL -->
            <div class="cal-week-strip" role="navigation" aria-label="Pilih hari dalam minggu ini">
                @foreach($schedWeekDays as $wd)
                    <a href="{{ route('role.baak', ['tab' => 'schedules', 'date' => $wd['date']]) }}"
                       class="cal-day-chip {{ $wd['isSelected'] ? 'is-selected' : '' }} {{ $wd['isToday'] ? 'is-today' : '' }}">
                        <span class="cal-day-short">{{ $wd['short'] }}</span>
                        <span class="cal-day-num">{{ $wd['num'] }}</span>
                        <span class="cal-day-dots" aria-hidden="true">
                            @if($wd['hasClass'])
                                <i class="dot-kuliah"></i>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="cal-shell-body {{ $dailySchedules->isNotEmpty() ? 'is-flush-table' : '' }}">
            @if($dailySchedules->isNotEmpty())
                <div class="table-wrap">
                    <table class="rr-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Ruangan</th>
                                <th>Mata Kuliah &amp; Kelas</th>
                                <th>Dosen Pengajar</th>
                                <th style="text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailySchedules as $cs)
                                @php $isTi = $cs->room->building->name === 'TI'; @endphp
                                <tr>
                                    <td>
                                        <strong class="table-primary" style="white-space:nowrap;">{{ $cs->start_time }}–{{ $cs->end_time }}</strong>
                                        <div class="table-sub">WIB</div>
                                    </td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:9px;">
                                            <span class="room-code-chip {{ $isTi ? 'is-ti' : 'is-gkt' }}">{{ $cs->room->room_code }}</span>
                                            <span class="table-sub" style="margin-top:0; font-size:12.5px;">{{ $cs->room->room_name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="table-primary">{{ $cs->course_name }}</strong>
                                        @if(!empty($cs->class_name))
                                            <div style="margin-top:3px;"><span class="cal-class-chip">Kelas {{ $cs->class_name }}</span></div>
                                        @endif
                                    </td>
                                    <td>{{ $cs->lecturer->full_name }}</td>
                                    <td>
                                        <div class="table-actions">
                                            <button type="button"
                                                    data-id="{{ $cs->id }}"
                                                    data-room-id="{{ $cs->room_id }}"
                                                    data-lecturer-id="{{ $cs->lecturer_id }}"
                                                    data-course="{{ $cs->course_name }}"
                                                    data-class-name="{{ $cs->class_name ?? '' }}"
                                                    data-date="{{ $cs->schedule_date }}"
                                                    data-start="{{ $cs->start_time }}"
                                                    data-end="{{ $cs->end_time }}"
                                                    onclick="openEditScheduleModal(this.dataset.id, this.dataset.roomId, this.dataset.lecturerId, this.dataset.course, this.dataset.className, this.dataset.date, this.dataset.start, this.dataset.end)"
                                                    class="btn btn-ghost btn-xs">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('baak.schedules.destroy', $cs->id) }}" onsubmit="return confirm('Hapus jadwal kuliah tanggal {{ $cs->schedule_date }} ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-ghost-danger btn-xs">Hapus</button>
                                            </form>
                                            <form method="POST" action="{{ route('baak.schedules.destroySeries') }}" onsubmit="return confirm('Hapus seluruh seri jadwal mingguan kelas ini pada jam {{ $cs->start_time }}–{{ $cs->end_time }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="room_id" value="{{ $cs->room_id }}">
                                                <input type="hidden" name="course_name" value="{{ $cs->course_name }}">
                                                <input type="hidden" name="class_name" value="{{ $cs->class_name }}">
                                                <input type="hidden" name="start_time" value="{{ $cs->start_time }}">
                                                <input type="hidden" name="end_time" value="{{ $cs->end_time }}">
                                                <button type="submit" class="btn btn-ghost-danger btn-xs" title="Hapus semua pertemuan berulang untuk kelas &amp; jam ini">
                                                    Hapus Seri
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="cal-empty-inline">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    </div>
                    <div class="cal-empty-title">Belum ada jadwal pada {{ $selectedHumanDate }}</div>
                    <p class="empty-state-text">Pilih tanggal lain pada strip hari di atas atau tambahkan jadwal kuliah/praktikum baru (mendukung pengulangan otomatis 1 semester).</p>
                    <button type="button" onclick="openCreateScheduleModal()" class="btn btn-navy btn-sm" style="margin-top:4px;">
                        + Tambah Jadwal untuk Tanggal Ini
                    </button>
                </div>
            @endif
        </div>
    </section>

    <!-- MODAL TAMBAH JADWAL KULIAH -->
    <div id="create-schedule-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Tambah Jadwal Kuliah / Praktikum</div>
                    <div class="card-subtitle">Mendukung input satu hari maupun rutin otomatis per semester</div>
                </div>
                <button type="button" onclick="closeCreateScheduleModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('baak.schedules.store') }}" class="card-body">
                @csrf
                <div class="form-group">
                    <label class="form-label">Ruangan</label>
                    <select name="room_id" class="form-control" required>
                        <optgroup label="Gedung GKT (Ruang Kelas Lantai 1–4)">
                            @foreach($allRooms->where('building.name', 'GKT') as $gr)
                                <option value="{{ $gr->id }}">{{ $gr->room_code }} — {{ $gr->room_name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Gedung TI (Laboratorium Lantai 1–2)">
                            @foreach($allRooms->where('building.name', 'TI') as $lr)
                                <option value="{{ $lr->id }}">{{ $lr->room_code }} — {{ $lr->room_name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Dosen Pengajar</label>
                    <select name="lecturer_id" class="form-control" required>
                        @foreach($lecturers as $lec)
                            <option value="{{ $lec->id }}">{{ $lec->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Mata Kuliah</label>
                        <select name="course_name" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Mata Kuliah --</option>
                            @foreach($courseOptions as $groupLabel => $courses)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($courses as $courseItem)
                                        <option value="{{ $courseItem }}">{{ $courseItem }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Kelas</label>
                        <select name="class_name" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Kelas --</option>
                            @foreach($classOptions as $groupLabel => $classes)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($classes as $classItem)
                                        <option value="{{ $classItem }}">{{ $classItem }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- TOMBOL HARI SENIN - MINGGU (7 KOLOM RAPI 1 BARIS) -->
                <div class="form-group">
                    <label class="form-label">Ulang Otomatis per Hari <span class="label-hint">(Opsional)</span></label>
                    @php
                        $dayButtons = [
                            1 => ['short' => 'Sen', 'full' => 'Senin'],
                            2 => ['short' => 'Sel', 'full' => 'Selasa'],
                            3 => ['short' => 'Rab', 'full' => 'Rabu'],
                            4 => ['short' => 'Kam', 'full' => 'Kamis'],
                            5 => ['short' => 'Jum', 'full' => 'Jumat'],
                            6 => ['short' => 'Sab', 'full' => 'Sabtu'],
                            7 => ['short' => 'Min', 'full' => 'Minggu'],
                        ];
                    @endphp
                    <div class="day-selector-grid is-compact-7">
                        @foreach($dayButtons as $dayNum => $dInfo)
                            <button type="button"
                                    class="day-toggle-btn"
                                    data-day="{{ $dayNum }}"
                                    data-name="{{ $dInfo['full'] }}"
                                    title="{{ $dInfo['full'] }}"
                                    onclick="toggleScheduleDay(this)">
                                <span>{{ $dInfo['short'] }}</span>
                            </button>
                            <input type="checkbox" name="repeat_days[]" value="{{ $dayNum }}" id="repeat-day-{{ $dayNum }}" class="hidden">
                        @endforeach
                    </div>

                    <div id="repeat-days-panel" class="repeat-days-panel hidden">
                        <div style="font-weight:700; margin-bottom:6px;">
                            Rutin: <span id="repeat-days-summary">-</span>
                        </div>
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                            <label for="repeat-weeks-select" style="font-size:11.5px; font-weight:600;">Durasi:</label>
                            <select name="repeat_weeks" id="repeat-weeks-select" class="form-control" style="width:auto; padding:4px 10px; font-size:12px;">
                                <option value="4">4 Minggu (1 Bulan)</option>
                                <option value="8">8 Minggu (Setengah Semester)</option>
                                <option value="14">14 Minggu</option>
                                <option value="16" selected>16 Minggu (1 Semester)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-row-3 form-group">
                    <div>
                        <label class="form-label" id="schedule-date-label">Tanggal</label>
                        <input type="date" name="schedule_date" id="baak-schedule-date" value="{{ $selectedDate }}" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Jam Mulai</label>
                        <input type="time" name="start_time" value="08:00" min="08:00" max="21:30" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Jam Selesai</label>
                        <input type="time" name="end_time" value="10:30" min="08:00" max="21:30" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeCreateScheduleModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT JADWAL KULIAH -->
    <div id="edit-schedule-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div class="card-title">Edit Jadwal Kuliah</div>
                <button type="button" onclick="closeEditScheduleModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form id="edit-schedule-form" method="POST" action="" class="card-body">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">Ruangan</label>
                    <select name="room_id" id="edit-sched-room" class="form-control" required>
                        <optgroup label="Gedung GKT (Ruang Kelas Lantai 1–4)">
                            @foreach($allRooms->where('building.name', 'GKT') as $gr)
                                <option value="{{ $gr->id }}">{{ $gr->room_code }} — {{ $gr->room_name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Gedung TI (Laboratorium Lantai 1–2)">
                            @foreach($allRooms->where('building.name', 'TI') as $lr)
                                <option value="{{ $lr->id }}">{{ $lr->room_code }} — {{ $lr->room_name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Dosen Pengajar</label>
                    <select name="lecturer_id" id="edit-sched-lecturer" class="form-control" required>
                        @foreach($lecturers as $lec)
                            <option value="{{ $lec->id }}">{{ $lec->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Mata Kuliah</label>
                        <select name="course_name" id="edit-sched-course" class="form-control" required>
                            @foreach($courseOptions as $groupLabel => $courses)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($courses as $courseItem)
                                        <option value="{{ $courseItem }}">{{ $courseItem }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Kelas</label>
                        <select name="class_name" id="edit-sched-class" class="form-control" required>
                            @foreach($classOptions as $groupLabel => $classes)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($classes as $classItem)
                                        <option value="{{ $classItem }}">{{ $classItem }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row-3 form-group">
                    <div>
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="schedule_date" id="edit-sched-date" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Jam Mulai</label>
                        <input type="time" name="start_time" id="edit-sched-start" min="08:00" max="21:30" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Jam Selesai</label>
                        <input type="time" name="end_time" id="edit-sched-end" min="08:00" max="21:30" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeEditScheduleModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Perbarui Jadwal</button>
                </div>
            </form>
        </div>
    </div>

@elseif($tab === 'rooms')
    <!-- PANEL TERPADU FULL-WIDTH: DATA RUANGAN & LAB (TANPA KOLOM KOSONG DI KANAN) -->
    <section class="unified-panel">
        <div class="unified-panel-head">
            <div class="mgmt-toolbar-top">
                <div>
                    <div class="mgmt-title-row">
                        <h2 class="mgmt-toolbar-title">Data Ruangan GKT &amp; Laboratorium TI</h2>
                        <span class="rooms-summary-item is-avail" style="font-size:12px;"><i></i>{{ $availCount }} Tersedia</span>
                        @if($busyCount > 0)
                            <span class="rooms-summary-item is-busy" style="font-size:12px;"><i></i>{{ $busyCount }} Terjadwal</span>
                        @endif
                        @if($maintCount > 0)
                            <span class="rooms-summary-item is-maint" style="font-size:12px;"><i></i>{{ $maintCount }} Perbaikan</span>
                        @endif
                    </div>
                    <p class="mgmt-toolbar-sub">
                        Status tanggal <strong>{{ $selectedDate }}</strong>
                        @if($isToday) · Hari Ini ({{ $nowTime }} WIB) @endif
                    </p>
                </div>

                <button type="button" onclick="openCreateRoomModal()" class="btn btn-navy btn-add-primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Tambah Ruangan</span>
                </button>
            </div>

            <div class="rooms-toolbar-controls">
                <div class="rooms-segmented" id="baak-rooms-seg" role="tablist" aria-label="Filter gedung">
                    <span class="rooms-seg-indicator" id="baak-rooms-seg-ind" style="position:absolute;" aria-hidden="true"></span>
                    <button type="button" onclick="filterBaakRooms('ALL')" id="baak-room-ALL" class="rooms-seg-btn active">
                        Semua <span class="rooms-seg-count">{{ $allRooms->count() }}</span>
                    </button>
                    <button type="button" onclick="filterBaakRooms('GKT')" id="baak-room-GKT" class="rooms-seg-btn">
                        <span class="rooms-seg-dot dot-gkt"></span>Gedung GKT <span class="rooms-seg-count">{{ $gktCount }}</span>
                    </button>
                    <button type="button" onclick="filterBaakRooms('TI')" id="baak-room-TI" class="rooms-seg-btn">
                        <span class="rooms-seg-dot dot-ti"></span>Lab TI <span class="rooms-seg-count">{{ $tiCount }}</span>
                    </button>
                </div>

                <div class="rooms-toolbar-right">
                    <div class="rooms-search-wrap">
                        <svg class="rooms-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="search"
                               id="baak-rooms-search"
                               oninput="applyBaakRoomFilter()"
                               placeholder="Cari kode atau nama ruang..."
                               class="rooms-search-input"
                               aria-label="Cari ruangan">
                    </div>
                    <form method="GET" action="{{ route('role.baak') }}" class="rooms-date-form">
                        <input type="hidden" name="tab" value="rooms">
                        <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="form-control rooms-date-input" aria-label="Pilih tanggal">
                        @if(!$isToday)
                            <a href="{{ route('role.baak', ['tab' => 'rooms']) }}" class="btn btn-slate btn-sm">Hari Ini</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="rr-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Ruangan</th>
                        <th>Lokasi</th>
                        <th>Kapasitas</th>
                        <th>Status ({{ $selectedDate }})</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($allRooms as $r)
                        @php
                            $st = $roomStatuses[$r->id];
                            $approvedSlots = $st['approved_slots'];
                            $isTi = $r->building->name === 'TI';
                            $isMaint = $r->status !== 'available';
                            $stateTone = $isMaint ? 'maint' : (($approvedSlots->isNotEmpty() || $st['class_slots']->isNotEmpty()) ? 'busy' : 'avail');
                            $searchKey = strtolower($r->room_code . ' ' . $r->room_name . ' ' . $r->room_type . ' gedung ' . $r->building->name . ' lantai ' . $r->floor);
                        @endphp
                        <tr class="baak-room-row" data-building="{{ $r->building->name }}" data-search="{{ $searchKey }}">
                            <td>
                                <span class="room-code-chip {{ $isTi ? 'is-ti' : 'is-gkt' }}">{{ $r->room_code }}</span>
                            </td>
                            <td>
                                <strong class="table-primary">{{ $r->room_name }}</strong>
                                <div class="table-sub">{{ $r->room_type }}</div>
                            </td>
                            <td>
                                <span class="table-primary" style="white-space:nowrap;">{{ $isTi ? 'Lab TI' : 'Gedung GKT' }} · Lt. {{ $r->floor }}</span>
                            </td>
                            <td>
                                <span class="table-sub" style="margin-top:0; font-size:12.5px; white-space:nowrap;">{{ $r->capacity }} {{ $isTi ? 'PC' : 'Kursi' }}</span>
                            </td>
                            <td>
                                <span class="room-status-pill is-{{ $stateTone }}">
                                    <i></i>{{ $st['badge_label'] }}
                                </span>
                                @if($approvedSlots->isNotEmpty() && !$isMaint)
                                    @foreach($approvedSlots as $slot)
                                        <div class="table-sub is-warn">
                                            {{ $slot->start_time }}–{{ $slot->end_time }} ({{ $slot->requester->full_name }})
                                        </div>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button"
                                            data-id="{{ $r->id }}"
                                            data-code="{{ $r->room_code }}"
                                            data-name="{{ $r->room_name }}"
                                            data-type="{{ $r->room_type }}"
                                            data-capacity="{{ $r->capacity }}"
                                            data-status="{{ $r->status }}"
                                            onclick="openEditRoomModal(this.dataset.id, this.dataset.code, this.dataset.name, this.dataset.type, this.dataset.capacity, this.dataset.status)"
                                            class="btn btn-ghost btn-xs">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('baak.rooms.toggle') }}">
                                        @csrf
                                        <input type="hidden" name="room_id" value="{{ $r->id }}">
                                        <button type="submit" class="btn btn-ghost btn-xs" title="Ubah status tersedia atau perbaikan">
                                            {{ $r->status === 'available' ? 'Perbaikan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('baak.rooms.destroy', $r->id) }}" onsubmit="return confirm('Hapus ruangan {{ $r->room_code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost-danger btn-xs">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div id="baak-rooms-empty" class="empty-state hidden" style="min-height:130px;">
            <p class="empty-state-text">Tidak ada ruangan yang cocok dengan filter atau pencarian Anda.</p>
        </div>
    </section>

    <!-- MODAL TAMBAH RUANGAN BARU -->
    <div id="create-room-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Tambah Ruangan Baru</div>
                    <div class="card-subtitle">Tambahkan ruang kelas GKT atau Laboratorium TI</div>
                </div>
                <button type="button" onclick="closeCreateRoomModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('baak.rooms.store') }}" class="card-body">
                @csrf
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Gedung</label>
                        <select name="building_id" class="form-control" required>
                            <option value="1">Gedung GKT</option>
                            <option value="2">Gedung TI</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Lantai</label>
                        <select name="floor" class="form-control" required>
                            <option value="1">Lantai 1</option>
                            <option value="2">Lantai 2</option>
                            <option value="3">Lantai 3</option>
                            <option value="4">Lantai 4</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Kode Ruangan</label>
                    <select name="room_code" class="form-control" required>
                        <option value="" disabled selected>-- Pilih Kode Ruangan --</option>
                        @foreach($roomCodeOptions as $groupLabel => $codes)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($codes as $codeItem)
                                    <option value="{{ $codeItem }}">{{ $codeItem }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Ruangan</label>
                    <select name="room_name" class="form-control" required>
                        <option value="" disabled selected>-- Pilih Nama Ruangan --</option>
                        @foreach($roomNameOptions as $groupLabel => $names)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($names as $nameItem)
                                    <option value="{{ $nameItem }}">{{ $nameItem }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Tipe Ruangan</label>
                        <select name="room_type" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Tipe --</option>
                            @foreach($roomTypeOptions as $typeItem)
                                <option value="{{ $typeItem }}">{{ $typeItem }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Kapasitas</label>
                        <input type="number" name="capacity" min="1" value="40" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeCreateRoomModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Tambah Ruangan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT RUANGAN -->
    <div id="edit-room-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div class="card-title" style="display:flex; align-items:center; gap:8px;">
                    <span>Edit Data Ruangan</span>
                    <span id="edit-room-code-badge" class="badge badge-navy"></span>
                </div>
                <button type="button" onclick="closeEditRoomModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form id="edit-room-form" method="POST" action="" class="card-body">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">Nama Ruangan</label>
                    <select name="room_name" id="edit-room-name" class="form-control" required>
                        @foreach($roomNameOptions as $groupLabel => $names)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($names as $nameItem)
                                    <option value="{{ $nameItem }}">{{ $nameItem }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipe Ruangan</label>
                    <select name="room_type" id="edit-room-type" class="form-control" required>
                        @foreach($roomTypeOptions as $typeItem)
                            <option value="{{ $typeItem }}">{{ $typeItem }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Kapasitas</label>
                        <input type="number" name="capacity" id="edit-room-capacity" min="1" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Status Ruangan</label>
                        <select name="status" id="edit-room-status" class="form-control" required>
                            <option value="available">Tersedia</option>
                            <option value="maintenance">Perbaikan</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeEditRoomModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

@elseif($tab === 'calendar')
    @include('partials.calendar')

@else
    <!-- DASHBOARD BAAK: 4 RINGKASAN METRIK -->
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Pengajuan</div>
                <div class="stat-value">{{ $allReservations->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Menunggu Keputusan</div>
                <div class="stat-value">{{ $pendingResCount }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Akun Mahasiswa</div>
                <div class="stat-value">{{ $students->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Ruangan Tersedia</div>
                <div class="stat-value">{{ $allRooms->where('status', 'available')->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
            </div>
        </div>
    </div>

    <!-- 2 KOLOM SEJAJAR RATA BAWAH (TANPA PANJANG SEBELAH) -->
    <div class="grid-main-side">
        <!-- KIRI: PERMINTAAN PEMINJAMAN RUANGAN -->
        <div class="card">
            <div class="card-header card-header-stack">
                <div class="card-header-row">
                    <div>
                        <div class="card-title">Persetujuan Peminjaman Ruangan</div>
                        <div class="card-subtitle">Daftar seluruh pengajuan peminjaman ruang kelas GKT &amp; Laboratorium TI.</div>
                    </div>
                </div>
                <div class="rooms-segmented" id="baak-res-seg" role="tablist" aria-label="Filter status peminjaman">
                    <span class="rooms-seg-indicator" id="baak-res-seg-ind" style="position:absolute;" aria-hidden="true"></span>
                    <button type="button" onclick="filterBaakReservations('ALL')" id="baak-res-ALL" class="rooms-seg-btn active">
                        Semua <span class="rooms-seg-count">{{ $allReservations->count() }}</span>
                    </button>
                    <button type="button" onclick="filterBaakReservations('PENDING')" id="baak-res-PENDING" class="rooms-seg-btn">
                        Menunggu <span class="rooms-seg-count">{{ $pendingResCount }}</span>
                    </button>
                    <button type="button" onclick="filterBaakReservations('DISETUJUI')" id="baak-res-DISETUJUI" class="rooms-seg-btn">
                        Disetujui <span class="rooms-seg-count">{{ $approvedResCount }}</span>
                    </button>
                    <button type="button" onclick="filterBaakReservations('DITOLAK')" id="baak-res-DITOLAK" class="rooms-seg-btn">
                        Ditolak <span class="rooms-seg-count">{{ $rejectedResCount }}</span>
                    </button>
                </div>
            </div>

            <div class="card-body">
                @if($allReservations->isNotEmpty())
                    <div class="res-list" id="baak-res-list">
                        @foreach($allReservations as $item)
                            @include('partials.reservation_card', [
                                'item' => $item,
                                'mode' => 'approver',
                                'approveNote' => 'Disetujui oleh BAAK.',
                                'showApproverTarget' => true,
                            ])
                        @endforeach
                    </div>
                    <div id="baak-res-empty" class="empty-state hidden" style="min-height:130px;">
                        <p class="empty-state-text">Tidak ada pengajuan pada kategori status ini.</p>
                    </div>
                @else
                    <div class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                        </div>
                        <p class="empty-state-text">Belum ada permintaan peminjaman ruangan saat ini.</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- KANAN: RINGKASAN CEPAT BAAK -->
        <div class="grid-col-stack">
            @if($pendingStudentResets->isNotEmpty())
                <div class="card reset-alert-card">
                    <div class="card-body" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                        <div>
                            <div class="card-title" style="font-size:14px;">{{ $pendingStudentResets->count() }} Tiket Reset Sandi</div>
                            <div class="card-subtitle">Menunggu verifikasi BAAK di menu Data Mahasiswa.</div>
                        </div>
                        <a href="{{ route('role.baak', ['tab' => 'students']) }}" class="btn btn-navy btn-sm" style="white-space:nowrap;">Buka</a>
                    </div>
                </div>
            @endif

            <!-- RINGKASAN STATUS RUANGAN -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Ringkasan Ruangan</div>
                        <div class="card-subtitle">{{ $selectedDate }} · {{ $allRooms->count() }} total ruang</div>
                    </div>
                    <a href="{{ route('role.baak', ['tab' => 'rooms']) }}" class="btn btn-ghost btn-xs">Kelola</a>
                </div>
                <div class="card-body">
                    @php
                        $totalR = max(1, $allRooms->count());
                        $availPct = round(($availCount / $totalR) * 100);
                        $busyPct = round(($busyCount / $totalR) * 100);
                        $maintPct = max(0, 100 - $availPct - $busyPct);
                    @endphp
                    <div class="summary-bar" aria-label="Proporsi status ruangan">
                        <span class="summary-bar-avail" style="width:{{ $availPct }}%;"></span>
                        @if($busyPct > 0)<span class="summary-bar-busy" style="width:{{ $busyPct }}%;"></span>@endif
                        @if($maintPct > 0)<span class="summary-bar-maint" style="width:{{ $maintPct }}%;"></span>@endif
                    </div>
                    <div class="summary-metrics-grid">
                        <div class="summary-metric-tile">
                            <span class="summary-tile-label"><i class="dot-pinjam"></i>Tersedia</span>
                            <strong class="summary-tile-val">{{ $availCount }}</strong>
                        </div>
                        <div class="summary-metric-tile">
                            <span class="summary-tile-label"><i class="dot-kuliah"></i>Gedung GKT</span>
                            <strong class="summary-tile-val">{{ $gktCount }}</strong>
                        </div>
                        <div class="summary-metric-tile">
                            <span class="summary-tile-label"><i class="dot-ti"></i>Lab TI</span>
                            <strong class="summary-tile-val">{{ $tiCount }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- JADWAL KULIAH HARI INI -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Jadwal Kuliah Hari Ini</div>
                        <div class="card-subtitle">{{ $selectedHumanDate }}</div>
                    </div>
                    <a href="{{ route('role.baak', ['tab' => 'schedules']) }}" class="btn btn-ghost btn-xs">Kelola</a>
                </div>
                <div class="card-body">
                    @forelse($dailySchedules->take(5) as $cs)
                        <div class="mini-schedule-card">
                            <div class="mini-schedule-head">
                                <span class="room-code-chip {{ $cs->room->building->name === 'TI' ? 'is-ti' : 'is-gkt' }}">{{ $cs->room->room_code }}</span>
                                <span class="mini-schedule-time">{{ $cs->start_time }}–{{ $cs->end_time }} WIB</span>
                            </div>
                            <div class="mini-schedule-title">{{ $cs->course_name }}@if(!empty($cs->class_name)) · {{ $cs->class_name }}@endif</div>
                            <div class="mini-schedule-sub">{{ $cs->lecturer->full_name }}</div>
                        </div>
                    @empty
                        <div class="empty-state" style="min-height:110px; padding:14px;">
                            <p class="empty-state-text">Tidak ada jadwal kuliah pada {{ $selectedDate }}.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif

<script>
function updateLocalSeg(containerId, indicatorId, animate = true) {
    const container = document.getElementById(containerId);
    const indicator = document.getElementById(indicatorId);
    if (!container || !indicator) return;
    const activeBtn = container.querySelector('.rooms-seg-btn.active');
    if (!activeBtn) return;

    if (!animate) indicator.style.transition = 'none';
    indicator.style.width = activeBtn.offsetWidth + 'px';
    indicator.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
    if (!animate) {
        indicator.offsetHeight;
        indicator.style.transition = '';
    }
}

let activeBaakRoomBuilding = 'ALL';
function filterBaakRooms(building) {
    activeBaakRoomBuilding = building;
    ['ALL', 'GKT', 'TI'].forEach(b => {
        const btn = document.getElementById('baak-room-' + b);
        if (btn) btn.classList.toggle('active', b === building);
    });
    updateLocalSeg('baak-rooms-seg', 'baak-rooms-seg-ind', true);
    applyBaakRoomFilter();
}

function applyBaakRoomFilter() {
    const q = (document.getElementById('baak-rooms-search')?.value || '').trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll('.baak-room-row').forEach(row => {
        const okB = activeBaakRoomBuilding === 'ALL' || row.dataset.building === activeBaakRoomBuilding;
        const okQ = !q || (row.dataset.search || '').includes(q);
        row.classList.toggle('hidden', !(okB && okQ));
        if (okB && okQ) visible++;
    });
    const empty = document.getElementById('baak-rooms-empty');
    if (empty) empty.classList.toggle('hidden', visible > 0);
}

function filterBaakStudents() {
    const q = (document.getElementById('baak-students-search')?.value || '').trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll('.baak-student-row').forEach(row => {
        const ok = !q || (row.dataset.search || '').includes(q);
        row.classList.toggle('hidden', !ok);
        if (ok) visible++;
    });
    const empty = document.getElementById('baak-students-empty');
    if (empty) empty.classList.toggle('hidden', visible > 0);
}

function filterBaakReservations(status) {
    ['ALL', 'PENDING', 'DISETUJUI', 'DITOLAK'].forEach(s => {
        const btn = document.getElementById('baak-res-' + s);
        if (btn) btn.classList.toggle('active', s === status);
    });
    updateLocalSeg('baak-res-seg', 'baak-res-seg-ind', true);

    let visible = 0;
    document.querySelectorAll('#baak-res-list .res-item').forEach(card => {
        const ok = status === 'ALL' || card.dataset.status === status;
        card.classList.toggle('hidden', !ok);
        if (ok) visible++;
    });
    const empty = document.getElementById('baak-res-empty');
    if (empty) empty.classList.toggle('hidden', visible > 0);
}

document.addEventListener('DOMContentLoaded', function () {
    const syncAll = () => {
        updateLocalSeg('baak-rooms-seg', 'baak-rooms-seg-ind', false);
        updateLocalSeg('baak-res-seg', 'baak-res-seg-ind', false);
    };
    syncAll();
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncAll);
    }
});
window.addEventListener('resize', function () {
    updateLocalSeg('baak-rooms-seg', 'baak-rooms-seg-ind', false);
    updateLocalSeg('baak-res-seg', 'baak-res-seg-ind', false);
});

function openCreateStudentModal() {
    const modal = document.getElementById('create-student-modal');
    if (modal) modal.classList.add('show');
}
function closeCreateStudentModal() {
    const modal = document.getElementById('create-student-modal');
    if (modal) modal.classList.remove('show');
}

function openCreateScheduleModal() {
    const modal = document.getElementById('create-schedule-modal');
    if (modal) modal.classList.add('show');
}
function closeCreateScheduleModal() {
    const modal = document.getElementById('create-schedule-modal');
    if (modal) modal.classList.remove('show');
}

function openCreateRoomModal() {
    const modal = document.getElementById('create-room-modal');
    if (modal) modal.classList.add('show');
}
function closeCreateRoomModal() {
    const modal = document.getElementById('create-room-modal');
    if (modal) modal.classList.remove('show');
}

function openResetStudentPasswordModal(id, name, email, phone) {
    const modal = document.getElementById('reset-student-pw-modal');
    document.getElementById('reset-student-pw-form').action = '/baak/students/' + id + '/password';
    document.getElementById('reset-mhs-name').textContent = name;
    document.getElementById('reset-mhs-email').textContent = email;
    document.getElementById('reset-mhs-phone').textContent = phone || 'Belum tercatat';
    document.getElementById('reset-mhs-verif').value = 'Verifikasi Email & Nomor HP cocok di BAAK: ' + name;
    document.getElementById('reset-mhs-password').value = 'password123';
    modal.classList.add('show');
}
function closeResetStudentPasswordModal() {
    document.getElementById('reset-student-pw-modal').classList.remove('show');
}

function openEditStudentModal(id, name, email, phone, status) {
    const modal = document.getElementById('edit-student-modal');
    document.getElementById('edit-student-form').action = '/baak/students/' + id;
    document.getElementById('edit-student-name').value = name;
    document.getElementById('edit-student-email').value = email;
    document.getElementById('edit-student-phone').value = phone || '';
    document.getElementById('edit-student-status').value = status;
    modal.classList.add('show');
}
function closeEditStudentModal() {
    document.getElementById('edit-student-modal').classList.remove('show');
}

function toggleScheduleDay(btn) {
    const dayNum = btn.getAttribute('data-day');
    const cb = document.getElementById('repeat-day-' + dayNum);
    if (!cb) return;

    cb.checked = !cb.checked;
    btn.classList.toggle('active', cb.checked);

    const activeBtns = Array.from(document.querySelectorAll('.day-toggle-btn.active'));
    const panel = document.getElementById('repeat-days-panel');
    const summary = document.getElementById('repeat-days-summary');
    const dateLabel = document.getElementById('schedule-date-label');

    if (activeBtns.length > 0) {
        const names = activeBtns.map(b => b.getAttribute('data-name')).join(', ');
        if (summary) summary.textContent = 'Setiap ' + names;
        if (panel) panel.classList.remove('hidden');
        if (dateLabel) dateLabel.textContent = 'Mulai Tanggal';
    } else {
        if (panel) panel.classList.add('hidden');
        if (dateLabel) dateLabel.textContent = 'Tanggal';
    }
}

function openEditScheduleModal(id, roomId, lecturerId, course, className, date, start, end) {
    const modal = document.getElementById('edit-schedule-modal');
    document.getElementById('edit-schedule-form').action = '/baak/schedules/' + id;
    document.getElementById('edit-sched-room').value = String(roomId);
    document.getElementById('edit-sched-lecturer').value = String(lecturerId);

    const courseSelect = document.getElementById('edit-sched-course');
    if (course && !Array.from(courseSelect.options).some(opt => opt.value === course)) {
        courseSelect.add(new Option(course, course, true, true));
    } else {
        courseSelect.value = course;
    }

    const classSelect = document.getElementById('edit-sched-class');
    if (className && !Array.from(classSelect.options).some(opt => opt.value === className)) {
        classSelect.add(new Option(className, className, true, true));
    } else if (className) {
        classSelect.value = className;
    }

    document.getElementById('edit-sched-date').value = date;
    document.getElementById('edit-sched-start').value = start;
    document.getElementById('edit-sched-end').value = end;

    modal.classList.add('show');
}
function closeEditScheduleModal() {
    document.getElementById('edit-schedule-modal').classList.remove('show');
}

function openEditRoomModal(id, code, name, type, capacity, status) {
    const modal = document.getElementById('edit-room-modal');
    document.getElementById('edit-room-form').action = '/baak/rooms/' + id;
    document.getElementById('edit-room-code-badge').textContent = code;

    const nameSelect = document.getElementById('edit-room-name');
    if (name && !Array.from(nameSelect.options).some(opt => opt.value === name)) {
        nameSelect.add(new Option(name, name, true, true));
    } else {
        nameSelect.value = name;
    }

    const typeSelect = document.getElementById('edit-room-type');
    if (type && !Array.from(typeSelect.options).some(opt => opt.value === type)) {
        typeSelect.add(new Option(type, type, true, true));
    } else {
        typeSelect.value = type;
    }

    document.getElementById('edit-room-capacity').value = capacity;
    document.getElementById('edit-room-status').value = status;
    modal.classList.add('show');
}
function closeEditRoomModal() {
    document.getElementById('edit-room-modal').classList.remove('show');
}
</script>
@endsection
