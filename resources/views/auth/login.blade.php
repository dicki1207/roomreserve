@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="login-split-screen">
    <!-- SISI KIRI: BINGKAI FOTO KAMPUS BERSIH & EDITORIAL -->
    <div class="login-left-col">
        <div class="login-left-stage">
            <div class="login-brand-hero">
                <div class="login-brand-lockup">
                    <img src="{{ asset('images/logo-icon.png') }}?v=2" alt="RoomReserve Logo" class="login-brand-icon">
                    <img src="{{ asset('images/logo-wordmark.png') }}?v=2" alt="RoomReserve" class="logo-wordmark-light login-brand-wordmark">
                    <img src="{{ asset('images/logo-wordmark-dark.png') }}?v=2" alt="RoomReserve" class="logo-wordmark-dark login-brand-wordmark">
                </div>
                <p class="login-brand-tagline">
                    Sistem Peminjaman Ruang GKT &amp; Laboratorium TI
                </p>
            </div>

            <div class="login-stage-caption">
                <div class="login-stage-caption-title">Politeknik Negeri Bengkalis</div>
                <div class="login-stage-caption-sub">Jurusan Teknik Informatika · Manajemen Ruang &amp; Jadwal Terpadu</div>
            </div>
        </div>
    </div>

    <!-- SISI KANAN: KARTU FORM MASUK YANG TENANG & TERFOKUS -->
    <div class="login-right-panel">
        <div class="login-theme-bar">
            <button type="button"
                    onclick="toggleTheme()"
                    class="theme-toggle-btn"
                    aria-label="Ganti Mode Siang atau Malam"
                    title="Ganti Mode Siang / Malam">
                <span class="theme-toggle-icon-wrap" aria-hidden="true">
                    <svg class="theme-icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2"></path>
                        <path d="M12 20v2"></path>
                        <path d="m4.93 4.93 1.41 1.41"></path>
                        <path d="m17.66 17.66 1.41 1.41"></path>
                        <path d="M2 12h2"></path>
                        <path d="M20 12h2"></path>
                        <path d="m6.34 17.66-1.41 1.41"></path>
                        <path d="m19.07 4.93-1.41 1.41"></path>
                    </svg>
                    <svg class="theme-icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                </span>
            </button>
        </div>

        <div class="login-form-wrap">
            <div class="login-card">
                <!-- Logo khusus tampilan mobile -->
                <div class="login-mobile-brand">
                    <img src="{{ asset('images/logo-icon.png') }}?v=2" alt="RoomReserve Logo" style="width:36px; height:36px; object-fit:contain;">
                    <img src="{{ asset('images/logo-wordmark.png') }}?v=2" alt="RoomReserve" class="logo-wordmark-light" style="height:22px; width:auto;">
                    <img src="{{ asset('images/logo-wordmark-dark.png') }}?v=2" alt="RoomReserve" class="logo-wordmark-dark" style="height:22px; width:auto;">
                </div>

                <div class="login-eyebrow">Portal Peminjaman Ruangan</div>
                <h1 class="login-heading">Masuk</h1>
                <p class="login-subheading">Gunakan email dan kata sandi akun kampus Anda.</p>

                @if(session('error'))
                    <div class="reason-box rejected" style="margin-top:0; margin-bottom:18px; font-weight:500;">
                        {{ session('error') }}
                    </div>
                @endif

                @if(session('success'))
                    <div class="reason-box approved" style="margin-top:0; margin-bottom:18px; font-weight:500;">
                        {{ session('success') }}
                        @if(session('wa_reset_url'))
                            <div style="margin-top:10px;">
                                <a href="{{ session('wa_reset_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-emerald" style="width:100%; padding:9px 12px; font-size:12.5px;">
                                    Buka WhatsApp Administrator ({{ session('wa_ticket_code') }})
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" id="login-form">
                    @csrf
                    <div class="form-group" style="margin-bottom:16px;">
                        <label class="form-label" style="margin-bottom:6px;">Email</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon-left">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                </svg>
                            </span>
                            <input type="email" name="email" id="login-email" required value="{{ old('email', 'mahasiswa@roomreserve.ac.id') }}" placeholder="nama@roomreserve.ac.id" class="login-input">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:22px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label class="form-label" style="margin-bottom:0;">Kata Sandi</label>
                            <button type="button" onclick="openForgotModal()" class="login-forgot-link">
                                Lupa Kata Sandi?
                            </button>
                        </div>
                        <div class="input-icon-wrap">
                            <span class="input-icon-left">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                            <input type="password" name="password" id="login-password" required value="password123" placeholder="Masukkan kata sandi" class="login-input">
                            <button type="button" onclick="toggleLoginPassword()" class="password-toggle-btn" aria-label="Tampilkan kata sandi" title="Tampilkan / Sembunyikan Kata Sandi">
                                <svg id="eye-icon-show" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg id="eye-icon-hide" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                                    <line x1="2" x2="22" y1="2" y2="22"></line>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-login-primary">
                        <span>Masuk</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </button>
                </form>

                <!-- Akses Cepat Akun Demo (Smooth Accordion & Pilih Akun Rapi) -->
                <div class="demo-drawer-wrap">
                    <button type="button" onclick="toggleDemoDrawer()" class="demo-toggle-link" id="demo-toggle-btn" aria-expanded="false">
                        <span>Akses Cepat Akun Demo</span>
                        <svg id="demo-arrow" class="demo-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="demo-drawer-box" id="demo-drawer-box" aria-hidden="true">
                        <div class="demo-drawer-inner">
                            <input type="search"
                                   id="demo-search-input"
                                   oninput="filterDemoAccounts(this.value)"
                                   placeholder="Cari nama, email, atau role..."
                                   class="demo-search-input"
                                   aria-label="Cari akun demo">
                            <div class="demo-account-list" id="demo-account-list">
                                @foreach($seededAccounts as $acc)
                                    <button type="button"
                                            class="demo-account-item"
                                            data-search="{{ strtolower($acc->full_name . ' ' . $acc->email . ' ' . $acc->role) }}"
                                            onclick="quickFillAndLogin('{{ $acc->email }}', 'password123')">
                                        <span class="demo-account-main">
                                            <span class="demo-account-name">{{ $acc->full_name }}</span>
                                            <span class="demo-account-email">{{ $acc->email }}</span>
                                        </span>
                                        <span class="badge {{ $acc->role === 'admin' ? 'badge-rose' : ($acc->role === 'baak' ? 'badge-amber' : ($acc->role === 'kalab' ? 'badge-cyan' : ($acc->role === 'dosen' ? 'badge-navy' : 'badge-emerald'))) }} demo-role-tag">
                                            {{ strtoupper($acc->role) }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="login-footer-note">
            &copy; 2026 RoomReserve · Jurusan Teknik Informatika
        </div>
    </div>
</div>

<!-- MODAL ALUR LUPA KATA SANDI (VERIFIKASI EMAIL & NOMOR HP TERDAFTAR -> TIKET RESMI) -->
<div id="forgot-modal" class="modal-backdrop {{ session('open_forgot_modal') ? 'show' : '' }}">
    <div class="modal-card" style="max-width:580px;">
        <div class="card-header">
            <div class="card-title">Layanan Lupa Kata Sandi</div>
            <button type="button" onclick="closeForgotModal()" style="color:#64748b; font-size:18px;">✕</button>
        </div>

        <div class="card-body" style="display:flex; flex-direction:column; gap:14px;">
            @if(session('forgot_error'))
                <div class="reason-box rejected" style="margin-top:0; font-weight:500;">
                    {{ session('forgot_error') }}
                </div>
            @endif

            <div class="forgot-security-info">
                <strong>Keamanan Akun:</strong> Petugas BAAK maupun Administrator <strong>tidak dapat mengubah kata sandi</strong> akun mana pun tanpa permohonan resmi terverifikasi (cocok <strong>Email + Nomor HP Terdaftar</strong>).
            </div>

            <!-- JALUR 1: MAHASISWA & ORGANISASI -> BAAK -->
            <form method="POST" action="{{ route('password.request.submit') }}" class="forgot-channel forgot-channel-baak">
                @csrf
                <input type="hidden" name="channel" value="baak">
                <div class="forgot-channel-head">
                    <strong>1. Mahasiswa (Komting Kelas) &amp; Organisasi</strong>
                    <span class="badge badge-navy">Melalui BAAK</span>
                </div>
                <p class="forgot-channel-desc">
                    Ajukan permohonan reset (wajib cocok <strong>Email</strong> &amp; <strong>Nomor HP terdaftar di BAAK</strong>), lalu temui petugas BAAK untuk menerima kata sandi baru.
                </p>

                <div class="form-row-2" style="margin-bottom:8px;">
                    <div>
                        <label class="form-label" style="font-size:11.5px;">Email Akun</label>
                        <input type="email" name="email" required value="{{ old('channel') === 'baak' ? old('email') : '' }}" placeholder="mahasiswa@roomreserve.ac.id" class="form-control" style="padding:7px 10px; font-size:12.5px;">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:11.5px;">Nomor HP Terdaftar di BAAK</label>
                        <input type="text" name="phone" required value="{{ old('channel') === 'baak' ? old('phone') : '' }}" placeholder="0812xxxxxxxx" class="form-control" style="padding:7px 10px; font-size:12.5px;">
                    </div>
                </div>
                <div style="margin-bottom:10px;">
                    <label class="form-label" style="font-size:11.5px;">Komting Kelas / Nama Organisasi</label>
                    <input type="text" name="requester_notes" required value="{{ old('channel') === 'baak' ? old('requester_notes') : '' }}" placeholder="Contoh: Komting TI-5A atau Ketua HMTI / BEM" class="form-control" style="padding:7px 10px; font-size:12.5px;">
                </div>

                <button type="submit" class="btn btn-navy" style="width:100%; padding:9px 12px;">
                    Kirim Permintaan Reset ke BAAK
                </button>
            </form>

            <!-- JALUR 2: DOSEN, KALAB, & BAAK -> ADMIN VIA WHATSAPP -->
            <form method="POST" action="{{ route('password.request.submit') }}" class="forgot-channel forgot-channel-admin">
                @csrf
                <input type="hidden" name="channel" value="admin">
                <div class="forgot-channel-head">
                    <strong>2. Dosen Pengampu, Kalab, &amp; BAAK</strong>
                    <span class="badge badge-emerald">Via WhatsApp Admin</span>
                </div>
                <p class="forgot-channel-desc">
                    Masukkan <strong>Email Akun</strong> dan <strong>Nomor HP Terdaftar</strong>. Setelah terverifikasi, tiket reset aktif di Administrator dan Anda dapat melanjutkan konfirmasi via WhatsApp.
                </p>

                <div class="form-row-2" style="margin-bottom:10px;">
                    <div>
                        <label class="form-label" style="font-size:11.5px;">Email Akun</label>
                        <input type="email" name="email" required value="{{ old('channel') === 'admin' ? old('email') : '' }}" placeholder="nama@roomreserve.ac.id" class="form-control" style="padding:7px 10px; font-size:12.5px;">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:11.5px;">Nomor HP Terdaftar</label>
                        <input type="text" name="phone" required value="{{ old('channel') === 'admin' ? old('phone') : '' }}" placeholder="0812xxxxxxxx" class="form-control" style="padding:7px 10px; font-size:12.5px;">
                    </div>
                </div>

                <button type="submit" class="btn btn-emerald" style="width:100%; padding:9px 12px;">
                    Ajukan Permintaan &amp; Hubungi WhatsApp Admin
                </button>
            </form>

            <div style="display:flex; justify-content:flex-end;">
                <button type="button" onclick="closeForgotModal()" class="btn btn-slate">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function toggleLoginPassword() {
    const input = document.getElementById('login-password');
    const iconShow = document.getElementById('eye-icon-show');
    const iconHide = document.getElementById('eye-icon-hide');
    if (input.type === 'password') {
        input.type = 'text';
        iconShow.style.display = 'none';
        iconHide.style.display = 'block';
    } else {
        input.type = 'password';
        iconShow.style.display = 'block';
        iconHide.style.display = 'none';
    }
}

function toggleDemoDrawer() {
    const box = document.getElementById('demo-drawer-box');
    const btn = document.getElementById('demo-toggle-btn');
    const search = document.getElementById('demo-search-input');
    if (!box) return;
    const isOpen = box.classList.toggle('open');
    if (btn) {
        btn.classList.toggle('open', isOpen);
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }
    box.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
    if (isOpen && search) {
        setTimeout(() => search.focus({ preventScroll: true }), 180);
    }
}

function filterDemoAccounts(query) {
    const q = (query || '').trim().toLowerCase();
    document.querySelectorAll('#demo-account-list .demo-account-item').forEach(item => {
        const hay = item.dataset.search || '';
        item.classList.toggle('hidden', q !== '' && !hay.includes(q));
    });
}

function quickFillAndLogin(email, pass) {
    document.getElementById('login-email').value = email;
    document.getElementById('login-password').value = pass;
    document.getElementById('login-form').submit();
}

function openForgotModal() {
    document.getElementById('forgot-modal').classList.add('show');
}

function closeForgotModal() {
    document.getElementById('forgot-modal').classList.remove('show');
}
</script>
@endsection
