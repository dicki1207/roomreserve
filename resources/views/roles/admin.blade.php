@extends('layouts.app')

@section('title', 'Dashboard Administrator')

@section('content')
@include('partials.campus_hero')

@if($tab === 'calendar')
    @include('partials.calendar')

@elseif($tab === 'rooms')
    @include('partials.rooms_grid', [
        'title' => 'Status Ruangan GKT & Laboratorium TI',
        'routeUrl' => route('role.admin'),
        'canBorrow' => false,
        'subtitleSuffix' => 'Mode Lihat Saja · Dikelola BAAK',
    ])

@else
    @php
        $dosenCount = $staffUsers->where('role', 'dosen')->count();
        $kalabCount = $staffUsers->where('role', 'kalab')->count();
        $baakCount = $staffUsers->where('role', 'baak')->count();

        $gktCount = $allRooms->where('building.name', 'GKT')->count();
        $tiCount = $allRooms->where('building.name', 'TI')->count();
        $availCount = $allRooms->where('status', 'available')->count();
        $maintCount = $allRooms->where('status', '!=', 'available')->count();
        $totalR = max(1, $allRooms->count());
        $availPct = round(($availCount / $totalR) * 100);
        $maintPct = max(0, 100 - $availPct);

        $roleBadgeMap = [
            'dosen' => ['label' => 'Dosen', 'class' => 'badge-navy'],
            'kalab' => ['label' => 'Kalab TI', 'class' => 'badge-cyan'],
            'baak'  => ['label' => 'BAAK', 'class' => 'badge-amber'],
        ];
    @endphp

    <!-- 4 METRIK UTAMA DASHBOARD ADMINISTRATOR -->
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Akun Staf (Dosen, Kalab, BAAK)</div>
                <div class="stat-value">{{ $staffUsers->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Kelas GKT &amp; Lab TI</div>
                <div class="stat-value">{{ $allRooms->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path><path d="M9 9v.01"></path><path d="M9 12v.01"></path><path d="M9 15v.01"></path><path d="M9 18v.01"></path></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Ruangan Tersedia</div>
                <div class="stat-value">{{ $availCount }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Ruangan Perbaikan</div>
                <div class="stat-value">{{ $maintCount }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
            </div>
        </div>
    </div>

    <!-- PERMINTAAN RESET KATA SANDI (TAMPIL HANYA JIKA ADA TIKET MASUK) -->
    @if($pendingStaffResets->isNotEmpty())
        <div class="card reset-alert-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Permintaan Reset Kata Sandi Masuk ({{ $pendingStaffResets->count() }})</div>
                    <div class="card-subtitle">Administrator hanya mengubah password akun yang mengajukan tiket resmi dari halaman Lupa Kata Sandi.</div>
                </div>
            </div>
            <div class="card-body">
                <div class="res-list">
                    @foreach($pendingStaffResets as $req)
                        <article class="res-item">
                            <div class="res-item-head">
                                <div class="res-item-room">
                                    <span class="room-code-chip is-gkt">#PR-{{ $req->id }}</span>
                                    <h3 class="res-item-title">{{ $req->user->full_name }}</h3>
                                </div>
                                <span class="res-status is-pending"><i></i>Menunggu Verifikasi</span>
                            </div>
                            <div class="res-item-meta">
                                <span class="res-meta-chip">{{ $req->requested_email }}</span>
                                <span class="res-meta-chip">HP: <strong>{{ $req->requested_phone }}</strong></span>
                                <span class="res-meta-chip">{{ $req->requested_at }}</span>
                            </div>
                            <div class="res-item-foot">
                                <span class="res-foot-hint">Konfirmasi verifikasi melalui WhatsApp resmi</span>
                                <div class="res-foot-actions">
                                    <form method="POST" action="{{ route('admin.users.password.reject', $req->user->id) }}" onsubmit="return confirm('Tolak/batalkan permintaan reset #PR-{{ $req->id }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost-danger btn-sm">Tolak</button>
                                    </form>
                                    <button type="button"
                                            data-id="{{ $req->user->id }}"
                                            data-name="{{ $req->user->full_name }}"
                                            data-email="{{ $req->user->email }}"
                                            data-phone="{{ $req->user->phone ?? '' }}"
                                            onclick="openResetStaffPasswordModal(this.dataset.id, this.dataset.name, this.dataset.email, this.dataset.phone)"
                                            class="btn btn-navy btn-sm">
                                        Proses Reset (WA)
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- PANEL FULL-WIDTH: KELOLA AKUN STAF (LEGA, TANPA KOLOM PANJANG SEBELAH) -->
    <section class="unified-panel">
        <div class="unified-panel-head">
            <div class="mgmt-toolbar-top">
                <div>
                    <div class="mgmt-title-row">
                        <h2 class="mgmt-toolbar-title" style="font-size:18px;">Kelola Akun Staf</h2>
                        @if($pendingStaffResets->isEmpty())
                            <span class="mgmt-subtle-pill">0 Tiket Reset</span>
                        @endif
                    </div>
                    <p class="mgmt-toolbar-sub">Dosen Pengampu, Kepala Laboratorium, dan petugas BAAK. Akun Mahasiswa dikelola oleh BAAK.</p>
                </div>

                <button type="button" onclick="openCreateUserModal()" class="btn btn-navy btn-add-primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Buat Akun Staf</span>
                </button>
            </div>

            <div class="admin-staff-controls">
                <div class="rooms-segmented" id="admin-role-seg" role="tablist" aria-label="Filter peran staf">
                    <span class="rooms-seg-indicator" id="admin-role-seg-ind" style="position:absolute;" aria-hidden="true"></span>
                    <button type="button" onclick="filterAdminStaff('ALL')" id="admin-role-ALL" class="rooms-seg-btn active">
                        Semua <span class="rooms-seg-count">{{ $staffUsers->count() }}</span>
                    </button>
                    <button type="button" onclick="filterAdminStaff('dosen')" id="admin-role-dosen" class="rooms-seg-btn">
                        Dosen <span class="rooms-seg-count">{{ $dosenCount }}</span>
                    </button>
                    <button type="button" onclick="filterAdminStaff('kalab')" id="admin-role-kalab" class="rooms-seg-btn">
                        Kalab <span class="rooms-seg-count">{{ $kalabCount }}</span>
                    </button>
                    <button type="button" onclick="filterAdminStaff('baak')" id="admin-role-baak" class="rooms-seg-btn">
                        BAAK <span class="rooms-seg-count">{{ $baakCount }}</span>
                    </button>
                </div>

                <div class="rooms-search-wrap">
                    <svg class="rooms-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search"
                           id="admin-staff-search"
                           oninput="applyAdminStaffFilter()"
                           placeholder="Cari nama atau email staf..."
                           class="rooms-search-input"
                           aria-label="Cari akun staf">
                </div>
            </div>
        </div>

        <div class="table-wrap table-scroll-staff">
            <table class="rr-table">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Peran</th>
                        <th>Email Akun</th>
                        <th>Nomor HP</th>
                        <th>Status</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffUsers as $u)
                        @php
                            $rMeta = $roleBadgeMap[$u->role] ?? ['label' => ucfirst($u->role), 'class' => 'badge-navy'];
                        @endphp
                        <tr class="admin-staff-row"
                            data-role="{{ $u->role }}"
                            data-search="{{ strtolower($u->full_name . ' ' . $u->email . ' ' . $u->role) }}">
                            <td>
                                <div class="table-user-cell">
                                    <span class="table-avatar is-{{ $u->role }}">{{ strtoupper(substr($u->full_name, 0, 2)) }}</span>
                                    <div class="table-user-text">
                                        <strong class="table-primary">{{ $u->full_name }}</strong>
                                        @if($u->pendingPasswordReset)
                                            <div style="margin-top:3px;"><span class="badge badge-amber">Tiket #PR-{{ $u->pendingPasswordReset->id }}</span></div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $rMeta['class'] }}">{{ $rMeta['label'] }}</span>
                            </td>
                            <td><span class="table-primary">{{ $u->email }}</span></td>
                            <td><span class="table-sub" style="margin-top:0; font-size:12.5px; white-space:nowrap;">{{ $u->maskedPhone() }}</span></td>
                            <td>
                                <span class="status-dot-pill {{ $u->status === 'active' ? 'is-ok' : 'is-off' }}">
                                    <i></i>{{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    @if($u->pendingPasswordReset)
                                        <button type="button"
                                                data-id="{{ $u->id }}"
                                                data-name="{{ $u->full_name }}"
                                                data-email="{{ $u->email }}"
                                                data-phone="{{ $u->phone ?? '' }}"
                                                onclick="openResetStaffPasswordModal(this.dataset.id, this.dataset.name, this.dataset.email, this.dataset.phone)"
                                                class="btn btn-navy btn-xs">
                                            Reset
                                        </button>
                                    @endif
                                    <button type="button"
                                            data-id="{{ $u->id }}"
                                            data-name="{{ $u->full_name }}"
                                            data-email="{{ $u->email }}"
                                            data-phone="{{ $u->maskedPhone() }}"
                                            data-role="{{ $u->role }}"
                                            data-status="{{ $u->status }}"
                                            onclick="openEditUserModal(this.dataset.id, this.dataset.name, this.dataset.email, this.dataset.phone, this.dataset.role, this.dataset.status)"
                                            class="btn btn-ghost btn-xs">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" onsubmit="return confirm('Hapus akun ini?')">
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
        <div id="admin-staff-empty" class="empty-state hidden" style="min-height:120px;">
            <p class="empty-state-text">Tidak ada akun staf yang cocok dengan filter atau pencarian Anda.</p>
        </div>
    </section>

    <!-- BARIS BAWAH SEIMBANG 2 KOLOM RATA BAWAH (RINGKASAN + AUDIT LOG) -->
    <div class="admin-bottom-grid">
        <div class="grid-col-stack">
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Ringkasan Ruangan</div>
                        <div class="card-subtitle">Mode lihat saja · {{ $allRooms->count() }} total ruang</div>
                    </div>
                    <a href="{{ route('role.admin', ['tab' => 'rooms']) }}" class="btn btn-ghost btn-xs">Lihat Detail</a>
                </div>
                <div class="card-body">
                    <div class="summary-bar" aria-label="Proporsi ruangan tersedia">
                        <span class="summary-bar-avail" style="width:{{ $availPct }}%;"></span>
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

            <div class="card">
                <div class="card-header">
                    <div class="card-title">Akun Administrator</div>
                    <span class="mgmt-subtle-pill">Database</span>
                </div>
                <div class="card-body">
                    @foreach($adminUsers as $adm)
                        <div class="mini-item-row">
                            <div class="table-user-cell">
                                <span class="table-avatar is-admin">{{ strtoupper(substr($adm->full_name, 0, 2)) }}</span>
                                <div class="table-user-text">
                                    <strong class="table-primary">{{ $adm->full_name }}</strong>
                                    <div class="table-sub">{{ $adm->email }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card admin-audit-card">
            <div class="card-header">
                <div class="card-title">Riwayat Aktivitas Sistem</div>
                <span class="mgmt-subtle-pill">{{ $auditLogs->count() }} terbaru</span>
            </div>
            <div class="card-body audit-log-scroll is-matched">
                @forelse($auditLogs as $lg)
                    <div class="audit-log-item">
                        <div class="audit-log-top">
                            <span class="audit-log-action">{{ $lg->action }}</span>
                            <span class="audit-log-time">{{ $lg->created_at }}</span>
                        </div>
                        <div class="audit-log-actor">{{ $lg->user?->full_name ?? 'Sistem' }}</div>
                    </div>
                @empty
                    <div class="empty-state" style="min-height:110px; padding:12px;">
                        <p class="empty-state-text">Belum ada catatan aktivitas sistem.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- MODAL BUAT AKUN STAF BARU -->
    <div id="create-user-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Buat Akun Staf Baru</div>
                    <div class="card-subtitle">Dosen Pengampu, Kepala Laboratorium, atau BAAK</div>
                </div>
                <button type="button" onclick="closeCreateUserModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="card-body">
                @csrf
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="Nama Dosen / Kalab / BAAK" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Akun</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@roomreserve.ac.id" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor HP Terdaftar</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="081234567890" class="form-control">
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Peran (Role)</label>
                        <select name="role" class="form-control" required>
                            <option value="dosen">Dosen Pengampu</option>
                            <option value="kalab">Kepala Laboratorium</option>
                            <option value="baak">BAAK</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Kata Sandi</label>
                        <input type="text" name="password" value="password123" required class="form-control">
                    </div>
                </div>
                <div class="info-callout">
                    Akun <strong>Administrator</strong> dibuat di database; akun <strong>Mahasiswa</strong> dikelola oleh <strong>BAAK</strong>.
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeCreateUserModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Buat Akun Staf</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT PENGGUNA (KHUSUS DOSEN, KALAB, BAAK) -->
    <div id="edit-user-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div class="card-title">Edit Akun Staf</div>
                <button type="button" onclick="closeEditUserModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form id="edit-user-form" method="POST" action="" class="card-body">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="full_name" id="edit-user-name" required class="form-control">
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Email Akun <span class="label-hint">(Terkunci)</span></label>
                        <input type="email" id="edit-user-email" readonly class="form-control form-readonly">
                    </div>
                    <div>
                        <label class="form-label">Nomor HP <span class="label-hint">(Terkunci)</span></label>
                        <input type="text" id="edit-user-phone" readonly class="form-control form-readonly">
                    </div>
                </div>
                <div class="info-callout is-blue">
                    <strong>Keamanan Permanen:</strong> Email dan Nomor HP dikunci setelah pembuatan akun untuk mencegah pembajakan verifikasi Lupa Kata Sandi.
                </div>
                <div class="form-row-2 form-group">
                    <div>
                        <label class="form-label">Peran (Role)</label>
                        <select name="role" id="edit-user-role" class="form-control" required>
                            <option value="dosen">Dosen Pengampu</option>
                            <option value="kalab">Kepala Laboratorium</option>
                            <option value="baak">BAAK</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <select name="status" id="edit-user-status" class="form-control" required>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeEditUserModal()" class="btn btn-slate">Batal</button>
                    <button type="submit" class="btn btn-navy">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PERBARUI PASSWORD STAF (KONFIRMASI VIA WHATSAPP) -->
    <div id="reset-staff-pw-modal" class="modal-backdrop">
        <div class="modal-card">
            <div class="card-header">
                <div class="card-title">Perbarui Password Akun (Konfirmasi WA)</div>
                <button type="button" onclick="closeResetStaffPasswordModal()" class="modal-close-btn" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <form id="reset-staff-pw-form" method="POST" action="" class="card-body">
                @csrf
                @method('PUT')
                <div class="info-callout is-blue" style="margin-bottom:14px;">
                    <div><strong>Nama:</strong> <span id="reset-staff-name"></span></div>
                    <div><strong>Email:</strong> <span id="reset-staff-email"></span></div>
                    <div><strong>Nomor HP Terdaftar:</strong> <span id="reset-staff-phone-display" class="callout-accent"></span></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="text" name="password" id="reset-staff-password" value="password123" required class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor WhatsApp Penerima</label>
                    <input type="text" id="reset-staff-phone" placeholder="081234567890" class="form-control">
                </div>
                <div class="modal-footer" style="justify-content:space-between;">
                    <button type="button" onclick="sendStaffResetWhatsApp()" class="btn btn-approve">
                        Kirim Info via WA
                    </button>
                    <div style="display:flex; gap:8px;">
                        <button type="button" onclick="closeResetStaffPasswordModal()" class="btn btn-slate">Batal</button>
                        <button type="submit" class="btn btn-navy">Simpan Password</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
    function updateAdminRoleSeg(animate = true) {
        const container = document.getElementById('admin-role-seg');
        const indicator = document.getElementById('admin-role-seg-ind');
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

    let activeAdminRole = 'ALL';
    function filterAdminStaff(role) {
        activeAdminRole = role;
        ['ALL', 'dosen', 'kalab', 'baak'].forEach(r => {
            const btn = document.getElementById('admin-role-' + r);
            if (btn) btn.classList.toggle('active', r === role);
        });
        updateAdminRoleSeg(true);
        applyAdminStaffFilter();
    }

    function applyAdminStaffFilter() {
        const q = (document.getElementById('admin-staff-search')?.value || '').trim().toLowerCase();
        let visible = 0;
        document.querySelectorAll('.admin-staff-row').forEach(row => {
            const okR = activeAdminRole === 'ALL' || row.dataset.role === activeAdminRole;
            const okQ = !q || (row.dataset.search || '').includes(q);
            row.classList.toggle('hidden', !(okR && okQ));
            if (okR && okQ) visible++;
        });
        const empty = document.getElementById('admin-staff-empty');
        if (empty) empty.classList.toggle('hidden', visible > 0);
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateAdminRoleSeg(false);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => updateAdminRoleSeg(false));
        }
    });
    window.addEventListener('resize', function () {
        updateAdminRoleSeg(false);
    });

    function openCreateUserModal() {
        const modal = document.getElementById('create-user-modal');
        if (modal) modal.classList.add('show');
    }
    function closeCreateUserModal() {
        const modal = document.getElementById('create-user-modal');
        if (modal) modal.classList.remove('show');
    }

    function openResetStaffPasswordModal(id, name, email, phone) {
        const modal = document.getElementById('reset-staff-pw-modal');
        document.getElementById('reset-staff-pw-form').action = '/admin/users/' + id + '/password';
        document.getElementById('reset-staff-name').textContent = name;
        document.getElementById('reset-staff-email').textContent = email;
        document.getElementById('reset-staff-phone-display').textContent = phone || 'Belum tercatat';
        document.getElementById('reset-staff-phone').value = phone || '';
        document.getElementById('reset-staff-password').value = 'password123';
        modal.classList.add('show');
    }
    function closeResetStaffPasswordModal() {
        document.getElementById('reset-staff-pw-modal').classList.remove('show');
    }
    function sendStaffResetWhatsApp() {
        const name = document.getElementById('reset-staff-name').textContent;
        const email = document.getElementById('reset-staff-email').textContent;
        const pass = document.getElementById('reset-staff-password').value;
        let phone = document.getElementById('reset-staff-phone').value.replace(/[^0-9]/g, '');
        if (phone.startsWith('0')) phone = '62' + phone.substring(1);
        const msg = 'Halo ' + name + ', berikut informasi perbaikan kata sandi akun RoomReserve Anda:\n- Email: ' + email + '\n- Password Baru: *' + pass + '*\nSilakan masuk kembali ke sistem.';
        const url = (phone ? 'https://wa.me/' + phone : 'https://wa.me/') + '?text=' + encodeURIComponent(msg);
        window.open(url, '_blank');
    }

    function openEditUserModal(id, name, email, phone, role, status) {
        const modal = document.getElementById('edit-user-modal');
        document.getElementById('edit-user-form').action = '/admin/users/' + id;
        document.getElementById('edit-user-name').value = name;
        document.getElementById('edit-user-email').value = email;
        document.getElementById('edit-user-phone').value = phone || '';
        document.getElementById('edit-user-role').value = role;
        document.getElementById('edit-user-status').value = status;
        modal.classList.add('show');
    }
    function closeEditUserModal() {
        document.getElementById('edit-user-modal').classList.remove('show');
    }
    </script>
@endif
@endsection
