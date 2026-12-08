@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
@php
    $unitLabels = [
        'mahasiswa' => 'Mahasiswa (Komting Kelas / Organisasi)',
        'dosen'     => 'Dosen Pengampu — Jurusan Teknik Informatika',
        'kalab'     => 'Kepala Laboratorium — Jurusan Teknik Informatika',
        'baak'      => 'Bagian Administrasi Akademik & Kemahasiswaan (BAAK)',
        'admin'     => 'Administrator Sistem',
    ];
    $unitLabel = $unitLabels[$profileUser->role] ?? ucfirst($profileUser->role);
@endphp

<!-- HEADER PROFIL TENANG & RINGKAS (UPLOAD FOTO MENYATU DI AVATAR) -->
<section class="profile-hero">
    <div class="profile-hero-left">
        <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" id="avatar-upload-form" class="profile-avatar-form">
            @csrf
            <input type="file" name="avatar" id="avatar-file-input" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="document.getElementById('avatar-upload-form').submit();">
            <button type="button"
                    onclick="document.getElementById('avatar-file-input').click();"
                    class="profile-avatar-trigger"
                    aria-label="Ganti foto profil"
                    title="Ganti foto profil (JPG / PNG / WebP, maks. 2 MB)">
                <span class="profile-avatar-frame">
                    @if(!empty($profileUser->avatar))
                        <img src="{{ $profileUser->avatar }}" alt="{{ $profileUser->full_name }}" class="profile-avatar-img">
                    @else
                        <span class="profile-avatar-fallback">{{ strtoupper(substr($profileUser->full_name, 0, 2)) }}</span>
                    @endif
                    <span class="profile-avatar-hover" aria-hidden="true">Ubah</span>
                </span>
                <span class="profile-avatar-cam" aria-hidden="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"></path><circle cx="12" cy="13" r="3"></circle></svg>
                </span>
            </button>
        </form>

        <div class="profile-hero-info">
            <div class="profile-hero-title-row">
                <h1 class="profile-hero-name">{{ $profileUser->full_name }}</h1>
                <span class="profile-status-dot {{ $profileUser->status === 'active' ? 'active' : 'inactive' }}">
                    <i></i>{{ $profileUser->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            <p class="profile-hero-sub">
                <span>{{ $unitLabel }}</span>
                <span class="profile-dot-sep">·</span>
                <span>{{ $profileUser->email }}</span>
            </p>
        </div>
    </div>

    <!-- RINGKASAN AKTIVITAS RINGKAS MENYATU DI KANAN HEADER -->
    <div class="profile-hero-metrics">
        @if(in_array($profileUser->role, ['mahasiswa', 'dosen']))
            <div class="profile-metric">
                <span class="profile-metric-val">{{ $myReservationCount }}</span>
                <span class="profile-metric-lbl">Pengajuan</span>
            </div>
        @endif
        @if($profileUser->role === 'dosen')
            <div class="profile-metric">
                <span class="profile-metric-val">{{ $myTeachingCount }}</span>
                <span class="profile-metric-lbl">Jadwal Hari Ini</span>
            </div>
        @endif
        @if($profileUser->role === 'kalab')
            <div class="profile-metric">
                <span class="profile-metric-val">{{ $myManagedLabs->count() }}</span>
                <span class="profile-metric-lbl">Lab Dikelola</span>
            </div>
        @endif
        @if(in_array($profileUser->role, ['dosen', 'kalab', 'baak']))
            <div class="profile-metric">
                <span class="profile-metric-val">{{ $myApprovalCount }}</span>
                <span class="profile-metric-lbl">Persetujuan</span>
            </div>
        @endif
        @if($profileUser->role === 'admin')
            <div class="profile-metric">
                <span class="profile-metric-val">{{ $allRooms->count() }}</span>
                <span class="profile-metric-lbl">Total Ruangan</span>
            </div>
            <div class="profile-metric">
                <span class="profile-metric-val">DB</span>
                <span class="profile-metric-lbl">Akses Sistem</span>
            </div>
        @endif
    </div>
</section>

<!-- 2 KARTU UTAMA YANG TENANG, BERSIH, DAN SEIMBANG -->
<div class="grid-main-side profile-two-col">
    <!-- KIRI: INFORMASI AKUN (+ LAB DIKELOLA KHUSUS KALAB) -->
    <div class="card profile-panel">
        <div class="profile-panel-head">
            <div>
                <h2 class="profile-panel-title">Informasi Akun</h2>
                <p class="profile-panel-desc">Email dan nomor HP terkunci sebagai identitas verifikasi akun.</p>
            </div>
        </div>

        <div class="card-body profile-panel-body">
            <dl class="profile-dl">
                <div class="profile-dl-row">
                    <dt>Nama Lengkap</dt>
                    <dd>{{ $profileUser->full_name }}</dd>
                </div>
                <div class="profile-dl-row">
                    <dt>Email Akun</dt>
                    <dd class="profile-dl-break">{{ $profileUser->email }}</dd>
                </div>
                <div class="profile-dl-row">
                    <dt>Nomor HP Terdaftar</dt>
                    <dd class="profile-dl-accent">{{ $profileUser->phone ?: 'Belum tercatat' }}</dd>
                </div>
                @if($profileUser->role === 'mahasiswa')
                    <div class="profile-dl-row">
                        <dt>Kelas</dt>
                        <dd>{{ $profileUser->class_name ?: 'Belum diatur oleh BAAK' }}</dd>
                    </div>
                @endif
                <div class="profile-dl-row">
                    <dt>Jabatan / Unit</dt>
                    <dd>{{ $unitLabel }}</dd>
                </div>
                <div class="profile-dl-row">
                    <dt>Terdaftar Sejak</dt>
                    <dd>{{ $profileUser->created_at?->format('d M Y') ?? '-' }}</dd>
                </div>
            </dl>

            <div class="profile-subsection">
                <div class="profile-subsection-label">Edit Profil</div>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <label class="form-label" for="profile-full-name">Nama Lengkap</label>
                        <input type="text" id="profile-full-name" name="full_name" value="{{ old('full_name', $profileUser->full_name) }}" required maxlength="120" class="form-control">
                    </div>
                    <p class="profile-muted-note">Email dan nomor HP tidak dapat diubah karena menjadi kunci verifikasi akun. Foto profil diganti dengan mengklik avatar di atas.</p>
                    <button type="submit" class="btn btn-navy profile-submit-btn">Simpan Perubahan</button>
                </form>
            </div>

            @if($profileUser->role === 'kalab')
                <div class="profile-subsection">
                    <div class="profile-subsection-label">Laboratorium Dikelola ({{ $myManagedLabs->count() }})</div>
                    @forelse($myManagedLabs as $lab)
                        <div class="profile-lab-row">
                            <div>
                                <div class="profile-lab-title">{{ $lab->room_name }}</div>
                                <div class="profile-lab-sub">Lantai {{ $lab->floor }} · {{ $lab->capacity }} PC</div>
                            </div>
                            <span class="badge badge-cyan">{{ $lab->room_code }}</span>
                        </div>
                    @empty
                        <p class="profile-muted-note">Belum ada penugasan laboratorium.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>

    <!-- KANAN: KEAMANAN & PERBAIKAN KATA SANDI -->
    <div class="card profile-panel">
        <div class="profile-panel-head">
            <div>
                <h2 class="profile-panel-title">Perbaikan Kata Sandi</h2>
                <p class="profile-panel-desc">
                    {{ $profileUser->role === 'mahasiswa' ? 'Verifikasi melalui petugas BAAK' : ($profileUser->role === 'admin' ? 'Dikelola langsung di database' : 'Verifikasi melalui Administrator (WhatsApp)') }}
                </p>
            </div>
        </div>

        <div class="card-body profile-panel-body">
            @if(session('wa_reset_url'))
                <div class="reason-box approved" style="margin-top:0; margin-bottom:14px;">
                    <strong>Tiket {{ session('wa_ticket_code') }} Aktif.</strong> Lanjutkan konfirmasi ke Administrator melalui tautan berikut:
                    <div style="margin-top:8px;">
                        <a href="{{ session('wa_reset_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-emerald" style="width:100%; padding:8px 12px; font-size:12.5px;">
                            Buka WhatsApp Administrator ({{ session('wa_ticket_code') }})
                        </a>
                    </div>
                </div>
            @endif

            @if($profileUser->role === 'admin')
                <div class="profile-callout">
                    Akun <strong>Administrator Sistem</strong> dikelola langsung di tingkat database untuk menjaga keamanan tertinggi sistem.
                </div>
            @elseif($activeResetTicket)
                <div class="profile-ticket-box">
                    <div class="profile-ticket-head">
                        <strong>Permintaan Menunggu Verifikasi</strong>
                        <span class="badge badge-amber">#PR-{{ $activeResetTicket->id }}</span>
                    </div>
                    <div class="profile-ticket-desc">
                        Dikirim ke <strong>{{ $activeResetTicket->target_handler === 'BAAK' ? 'BAAK' : 'Administrator Sistem' }}</strong> pada {{ $activeResetTicket->requested_at }}.
                    </div>
                    @if($activeResetTicket->target_handler === 'ADMIN')
                        @php
                            $waMsg = "Halo Administrator RoomReserve, saya mengonfirmasi tiket perubahan kata sandi *#PR-{$activeResetTicket->id}*.\n- Email: {$profileUser->email}\n- Nomor HP Terdaftar: {$profileUser->phone}\nTerima kasih.";
                            $waDirectUrl = 'https://wa.me/6281234567890?text=' . rawurlencode($waMsg);
                        @endphp
                        <a href="{{ $waDirectUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-emerald" style="width:100%; margin-top:12px; padding:9px 12px; font-size:12.5px;">
                            Konfirmasi via WhatsApp (#PR-{{ $activeResetTicket->id }})
                        </a>
                    @else
                        <div class="profile-ticket-foot">
                            Silakan temui petugas BAAK untuk menerima kata sandi baru Anda.
                        </div>
                    @endif
                </div>
            @else
                <p class="profile-reset-copy">
                    @if($profileUser->role === 'mahasiswa')
                        Masukkan nomor HP yang terdaftar di BAAK untuk membuat tiket permohonan ubah kata sandi, lalu konfirmasi langsung ke petugas BAAK.
                    @else
                        Masukkan nomor HP terdaftar untuk membuat tiket resmi di sistem Administrator, lalu lanjutkan konfirmasi melalui WhatsApp.
                    @endif
                </p>

                <form method="POST" action="{{ route('profile.password.request') }}" class="profile-reset-form">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Nomor HP Terdaftar</label>
                        <input type="text" name="phone" required placeholder="08xxxxxxxxxx" class="form-control">
                    </div>

                    @if($profileUser->role === 'mahasiswa')
                        <div class="form-group">
                            <label class="form-label">Komting Kelas / Nama Organisasi</label>
                            <input type="text" name="requester_notes" required placeholder="Contoh: Komting TI-5A atau Ketua HMTI" class="form-control">
                        </div>
                    @endif

                    <button type="submit" class="btn {{ $profileUser->role === 'mahasiswa' ? 'btn-navy' : 'btn-emerald' }} profile-submit-btn">
                        {{ $profileUser->role === 'mahasiswa' ? 'Kirim Permohonan ke BAAK' : 'Ajukan & Hubungi Admin (WA)' }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
