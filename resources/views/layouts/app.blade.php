<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RoomReserve — @yield('title', 'Sistem Peminjaman Ruangan')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('rr_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/roomreserve-tailwind.css') }}?v=32">
</head>
<body>

    @guest
        @yield('content')
    @else
        @php
            $user = auth()->user();
            $roleRoute = 'role.' . $user->role;
            $roleLabels = [
                'mahasiswa' => 'Mahasiswa / Organisasi',
                'dosen'     => 'Dosen Pengampu',
                'kalab'     => 'Kepala Laboratorium',
                'baak'      => 'BAAK',
                'admin'     => 'Administrator',
            ];
        @endphp
        <div class="app-shell">
            <!-- SIDEBAR KONSEP A: CLEAN ACADEMIC LIGHT (PUTIH BERSIH MENYATU DENGAN LOGO ASLI) -->
            <aside id="app-sidebar" class="sidebar">
                <div>
                    <div class="sidebar-brand">
                        <a href="{{ route($roleRoute) }}" class="brand-box">
                            <img src="{{ asset('images/logo-icon.png') }}?v=2" alt="RoomReserve" style="width:38px; height:38px; object-fit:contain; flex-shrink:0;">
                            <div style="min-width:0;">
                                <img src="{{ asset('images/logo-wordmark.png') }}?v=2" alt="RoomReserve" class="logo-wordmark-light" style="height:20px; width:auto; margin-bottom:2px;">
                                <img src="{{ asset('images/logo-wordmark-dark.png') }}?v=2" alt="RoomReserve" class="logo-wordmark-dark" style="height:20px; width:auto; margin-bottom:2px;">
                                <div class="brand-sub">GKT &amp; Laboratorium TI</div>
                            </div>
                        </a>
                    </div>

                    <div class="nav-section-title">Menu Utama</div>
                    <div class="nav-list">
                        <a href="{{ route($roleRoute, ['tab' => 'dashboard']) }}"
                           class="nav-link {{ ($tab ?? 'dashboard') === 'dashboard' ? 'active' : '' }}">
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect></svg>
                                <span>Dashboard</span>
                            </span>
                        </a>

                        @if($user->role === 'mahasiswa')
                            <a href="{{ route('role.mahasiswa', ['tab' => 'rooms']) }}"
                               class="nav-link {{ ($tab ?? '') === 'rooms' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path><path d="M9 9v.01"></path><path d="M9 12v.01"></path><path d="M9 15v.01"></path><path d="M9 18v.01"></path></svg>
                                    <span>Daftar Ruangan</span>
                                </span>
                                <span class="nav-pill">{{ isset($allRooms) ? $allRooms->count() : 24 }}</span>
                            </a>
                            <a href="{{ route('role.mahasiswa', ['tab' => 'calendar']) }}"
                               class="nav-link {{ ($tab ?? '') === 'calendar' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span>Kalender Ruangan</span>
                                </span>
                            </a>

                        @elseif($user->role === 'dosen')
                            <a href="{{ route('role.dosen', ['tab' => 'rooms']) }}"
                               class="nav-link {{ ($tab ?? '') === 'rooms' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path><path d="M9 9v.01"></path><path d="M9 12v.01"></path><path d="M9 15v.01"></path><path d="M9 18v.01"></path></svg>
                                    <span>Daftar Ruangan</span>
                                </span>
                                <span class="nav-pill">{{ isset($allRooms) ? $allRooms->count() : 24 }}</span>
                            </a>
                            <a href="{{ route('role.dosen', ['tab' => 'calendar']) }}"
                               class="nav-link {{ ($tab ?? '') === 'calendar' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span>Kalender Ruangan</span>
                                </span>
                            </a>

                        @elseif($user->role === 'kalab')
                            <a href="{{ route('role.kalab', ['tab' => 'rooms']) }}"
                               class="nav-link {{ ($tab ?? '') === 'rooms' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
                                    <span>Daftar Ruangan</span>
                                </span>
                                <span class="nav-pill">{{ isset($allRooms) ? $allRooms->count() : 24 }}</span>
                            </a>
                            <a href="{{ route('role.kalab', ['tab' => 'calendar']) }}"
                               class="nav-link {{ ($tab ?? '') === 'calendar' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span>Kalender Ruangan</span>
                                </span>
                            </a>

                        @elseif($user->role === 'baak')
                            <a href="{{ route('role.baak', ['tab' => 'students']) }}"
                               class="nav-link {{ ($tab ?? '') === 'students' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                    <span>Data Mahasiswa</span>
                                </span>
                                @if(isset($students))
                                    <span class="nav-pill">{{ $students->count() }}</span>
                                @endif
                            </a>
                            <a href="{{ route('role.baak', ['tab' => 'schedules']) }}"
                               class="nav-link {{ ($tab ?? '') === 'schedules' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
                                    <span>Jadwal Kuliah &amp; Lab</span>
                                </span>
                                @if(isset($dailySchedules) && $dailySchedules->count() > 0)
                                    <span class="nav-pill">{{ $dailySchedules->count() }}</span>
                                @endif
                            </a>
                            <a href="{{ route('role.baak', ['tab' => 'rooms']) }}"
                               class="nav-link {{ ($tab ?? '') === 'rooms' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
                                    <span>Data Ruangan &amp; Lab</span>
                                </span>
                                <span class="nav-pill">{{ isset($allRooms) ? $allRooms->count() : 24 }}</span>
                            </a>
                            <a href="{{ route('role.baak', ['tab' => 'calendar']) }}"
                               class="nav-link {{ ($tab ?? '') === 'calendar' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span>Kalender Ruangan</span>
                                </span>
                            </a>

                        @elseif($user->role === 'admin')
                            <a href="{{ route('role.admin', ['tab' => 'rooms']) }}"
                               class="nav-link {{ ($tab ?? '') === 'rooms' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
                                    <span>Status Ruangan &amp; Lab</span>
                                </span>
                                <span class="nav-pill">{{ isset($allRooms) ? $allRooms->count() : 24 }}</span>
                            </a>
                            <a href="{{ route('role.admin', ['tab' => 'calendar']) }}"
                               class="nav-link {{ ($tab ?? '') === 'calendar' ? 'active' : '' }}">
                                <span class="nav-link-inner">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span>Kalender Ruangan</span>
                                </span>
                            </a>
                        @endif

                        <a href="{{ route('profile.show') }}"
                           class="nav-link {{ ($tab ?? '') === 'profile' ? 'active' : '' }}">
                            <span class="nav-link-inner">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                <span>Profil Saya</span>
                            </span>
                        </a>
                    </div>
                </div>

                <div class="sidebar-footer">
                    <a href="{{ route('profile.show') }}" class="user-mini" title="Buka Profil Saya">
                        @if(!empty($user->avatar))
                            <img src="{{ $user->avatar }}" alt="{{ $user->full_name }}"
                                 style="width:34px; height:34px; border-radius:8px; object-fit:cover; flex-shrink:0; border:1px solid rgba(147, 197, 253, 0.45);">
                        @else
                            <div class="user-avatar">{{ strtoupper(substr($user->full_name, 0, 2)) }}</div>
                        @endif
                        <div style="min-width:0;">
                            <div class="user-name" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $user->full_name }}</div>
                            <div class="user-role">{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</div>
                        </div>
                    </a>
                    <a href="{{ route('logout') }}" class="btn sidebar-logout-btn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span>Keluar</span>
                    </a>
                </div>
            </aside>

            <!-- AREA UTAMA -->
            <div class="main-area">
                <header class="topbar">
                    <div class="topbar-left">
                        <button type="button" onclick="toggleSidebar()" class="menu-toggle-btn" style="align-items:center; gap:6px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"></line><line x1="4" y1="12" x2="20" y2="12"></line><line x1="4" y1="18" x2="20" y2="18"></line></svg>
                            <span>Menu</span>
                        </button>
                        <div class="topbar-clock" title="Waktu Indonesia Barat (WIB)">
                            <span class="topbar-clock-dot"></span>
                            <span>{{ now()->translatedFormat('d M Y') }} • {{ now()->format('H:i') }} WIB</span>
                        </div>
                    </div>
                    <div class="topbar-right">
                        @if(in_array($user->role, ['mahasiswa', 'dosen']))
                            <button type="button" onclick="openReserveModal()" class="btn btn-navy">+ Ajukan Peminjaman</button>
                        @endif

                        <!-- TOMBOL MODE SIANG / MALAM (ICON ONLY) -->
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

                        <!-- LONCENG NOTIFIKASI DI POJOK KANAN ATAS (SCROLLABLE MINI TAB + BISA DIHAPUS) -->
                        <div class="notif-wrapper" id="notif-wrapper">
                            @php
                                $notifList = $userNotifications ?? collect();
                                $unreadCount = $unreadNotifCount ?? 0;
                            @endphp
                            <button type="button" id="notif-bell-btn" onclick="toggleNotifDropdown(event)" class="notif-bell-btn" title="Notifikasi">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                                <span id="notif-unread-badge" class="notif-badge {{ $unreadCount > 0 ? '' : 'hidden' }}">{{ $unreadCount }}</span>
                            </button>

                            <div id="notif-dropdown" class="notif-dropdown">
                                <div class="notif-header">
                                    <div class="notif-header-title">
                                        <span>Notifikasi</span>
                                        <span id="notif-count-pill" class="nav-pill">{{ $notifList->count() }}</span>
                                    </div>
                                    <button type="button"
                                            id="notif-clear-all-btn"
                                            onclick="clearAllNotifs()"
                                            class="notif-clear-btn {{ $notifList->isEmpty() ? 'hidden' : '' }}">
                                        Hapus Semua
                                    </button>
                                </div>

                                <div id="notif-scroll-area" class="notif-scroll-area">
                                    @forelse($notifList as $nf)
                                        <div class="notif-item {{ !$nf->is_read ? 'unread' : '' }}" data-notif-id="{{ $nf->id }}">
                                            <div style="min-width:0; flex:1;">
                                                <div class="notif-item-title {{ $nf->type === 'rejected' ? 'rejected' : 'approved' }}">
                                                    @if($nf->type === 'rejected')
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                                    @else
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                    @endif
                                                    <span>{{ $nf->title }}</span>
                                                </div>
                                                <div class="notif-item-msg">{{ $nf->message }}</div>
                                                <div class="notif-item-time">
                                                    {{ $nf->created_at ? $nf->created_at->format('d M Y • H:i') . ' WIB' : '' }}
                                                </div>
                                            </div>
                                            <button type="button"
                                                    onclick="deleteNotifItem({{ $nf->id }}, this)"
                                                    class="notif-delete-btn"
                                                    title="Hapus notifikasi ini"
                                                    aria-label="Hapus notifikasi ini">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                            </button>
                                        </div>
                                    @empty
                                        <div class="notif-empty" id="notif-empty-state">
                                            Belum ada notifikasi peminjaman ruangan.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="content-container">
                    @if(session('success'))
                        <div class="flash-banner is-success" role="status">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="flash-banner is-error" role="alert">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="flash-banner is-error" role="alert">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="margin-top:1px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            <div>
                                @foreach($errors->all() as $err)
                                    <div>{{ $err }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>

        <!-- MODAL 1: FORM PENGAJUAN PEMINJAMAN RUANGAN (MAHASISWA & DOSEN) -->
        @if(in_array($user->role, ['mahasiswa', 'dosen']) && isset($allRooms))
        <div id="reserve-modal" class="modal-backdrop">
            <div class="modal-card">
                <div class="card-header">
                    <div class="card-title">Form Pengajuan Peminjaman Ruangan</div>
                    <button type="button" onclick="closeReserveModal()" class="modal-close-btn" aria-label="Tutup">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('reservations.store') }}" class="card-body">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Ruangan</label>
                        <select name="room_id" id="modal-room-select" onchange="updateRoutingPreview()" class="form-control">
                            <optgroup label="Gedung GKT (Lantai 1 - 4)">
                                @foreach($allRooms->where('building.name', 'GKT')->where('status', 'available') as $r)
                                    <option value="{{ $r->id }}" data-building="GKT" data-kalab="">
                                        {{ $r->room_code }} — {{ $r->room_name }} (Lantai {{ $r->floor }})
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Gedung TI (Laboratorium)">
                                @foreach($allRooms->where('building.name', 'TI')->where('status', 'available') as $r)
                                    <option value="{{ $r->id }}" data-building="TI" data-kalab="{{ $r->labManager?->kalab?->full_name ?? 'Kalab TI' }}">
                                        {{ $r->room_code }} — {{ $r->room_name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <div class="form-row-3 form-group">
                        <div>
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="reservation_date" id="modal-date" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" onchange="updateRoutingPreview()" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Jam Mulai</label>
                            <input type="time" name="start_time" id="modal-start" value="08:30" min="08:00" max="21:30" onchange="updateRoutingPreview()" oninput="updateRoutingPreview()" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Jam Selesai</label>
                            <input type="time" name="end_time" id="modal-end" value="10:30" min="08:00" max="21:30" onchange="updateRoutingPreview()" oninput="updateRoutingPreview()" class="form-control">
                        </div>
                    </div>

                    <div id="routing-preview-box" class="reason-box approved" style="margin-bottom:14px;">
                        <div id="routing-preview-text">Memeriksa ketersediaan jadwal...</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Keperluan Peminjaman</label>
                        <textarea name="purpose" rows="3" required placeholder="Tuliskan keperluan kegiatan..." class="form-control"></textarea>
                    </div>

                    <div class="modal-footer">
                        <button type="button" onclick="closeReserveModal()" class="btn btn-slate">Batal</button>
                        <button type="submit" id="reserve-submit-btn" class="btn btn-navy">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        <!-- MODAL 2: TOLAK PEMINJAMAN -->
        <div id="reject-modal" class="modal-backdrop">
            <div class="modal-card" style="max-width:440px;">
                <div class="card-header">
                    <div class="card-title">Tolak Pengajuan Peminjaman</div>
                    <button type="button" onclick="closeRejectModal()" class="modal-close-btn" aria-label="Tutup">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('reservations.decide') }}" class="card-body">
                    @csrf
                    <input type="hidden" name="decision" value="DITOLAK">
                    <input type="hidden" name="reservation_id" id="reject-res-id" value="">

                    <p class="modal-lead-copy">
                        Pengajuan <strong id="reject-res-code"></strong> — <strong id="reject-res-room"></strong>
                    </p>

                    <div class="form-group">
                        <label class="form-label">Alasan Penolakan <span style="color:#e11d48;">*</span></label>
                        <textarea name="notes" id="reject-notes" rows="3" required placeholder="Tuliskan alasan penolakan..." class="form-control"></textarea>
                    </div>

                    <div class="modal-footer">
                        <button type="button" onclick="closeRejectModal()" class="btn btn-slate">Batal</button>
                        <button type="submit" class="btn btn-rose">Tolak Peminjaman</button>
                    </div>
                </form>
            </div>
        </div>
    @endguest

    <script>
        @php
            $needScheduleJson = auth()->check() && in_array(auth()->user()->role, ['mahasiswa', 'dosen'], true);
            $jsSchedules = ($needScheduleJson && isset($allSchedules)) ? $allSchedules->map(fn($cs) => [
                'room_id' => $cs->room_id,
                'schedule_date' => $cs->schedule_date,
                'start_time' => $cs->start_time,
                'end_time' => $cs->end_time,
                'course_name' => $cs->course_name,
                'class_name' => $cs->class_name ?? '',
                'lecturer_id' => $cs->lecturer_id,
                'lecturer_name' => $cs->lecturer?->full_name ?? 'Dosen',
            ])->values() : collect();

            $jsApproved = ($needScheduleJson && isset($allReservations)) ? $allReservations->where('status', 'DISETUJUI')->map(fn($r) => [
                'room_id' => $r->room_id,
                'reservation_date' => $r->reservation_date,
                'start_time' => $r->start_time,
                'end_time' => $r->end_time,
                'purpose' => $r->purpose,
            ])->values() : collect();
        @endphp
        const classSchedules = @json($jsSchedules);
        const approvedReservations = @json($jsApproved);
        const currentUserId = {{ (int) auth()->id() }};

        function toggleSidebar() {
            const sb = document.getElementById('app-sidebar');
            if (sb) sb.classList.toggle('open');
        }

        let activeRoomBuilding = 'ALL';

        function applyRoomFilters() {
            const searchEl = document.getElementById('rooms-search-input');
            const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
            let visibleCount = 0;

            document.querySelectorAll('.room-card').forEach(card => {
                const matchBuilding = (activeRoomBuilding === 'ALL' || card.dataset.building === activeRoomBuilding);
                const haystack = (card.dataset.search || card.textContent || '').toLowerCase();
                const matchQuery = (!query || haystack.includes(query));

                if (matchBuilding && matchQuery) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            const emptyBox = document.getElementById('rooms-search-empty');
            if (emptyBox) {
                emptyBox.classList.toggle('hidden', visibleCount > 0);
            }
        }

        function updateSegIndicator(animate = true) {
            const container = document.getElementById('rooms-segmented');
            const indicator = document.getElementById('rooms-seg-indicator');
            if (!container || !indicator) return;
            const activeBtn = container.querySelector('.rooms-seg-btn.active');
            if (!activeBtn) return;

            if (!animate) {
                indicator.style.transition = 'none';
            }
            indicator.style.width = activeBtn.offsetWidth + 'px';
            indicator.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
            if (!animate) {
                indicator.offsetHeight; // force reflow
                indicator.style.transition = '';
            }
        }

        function filterRooms(building) {
            activeRoomBuilding = building;
            ['ALL', 'GKT', 'TI'].forEach(b => {
                const btn = document.getElementById('filter-' + b);
                if (btn) {
                    if (btn.classList.contains('rooms-seg-btn')) {
                        btn.classList.toggle('active', b === building);
                    } else {
                        btn.className = (b === building) ? 'btn btn-navy' : 'btn btn-slate';
                    }
                }
            });
            updateSegIndicator(true);
            applyRoomFilters();
        }

        function timeToMinutes(t) {
            if (!t || !t.includes(':')) return -1;
            const [h, m] = t.split(':').map(Number);
            return h * 60 + m;
        }

        function computeCoveredMinutes(intervals) {
            const minOpen = 8 * 60;
            const maxClose = 21 * 60 + 30;
            const clamped = [];
            intervals.forEach(([s, e]) => {
                const cs = Math.max(minOpen, s);
                const ce = Math.min(maxClose, e);
                if (cs < ce) clamped.push([cs, ce]);
            });
            if (!clamped.length) return 0;
            clamped.sort((a, b) => a[0] - b[0]);
            const merged = [clamped[0]];
            for (let i = 1; i < clamped.length; i++) {
                const last = merged[merged.length - 1];
                if (clamped[i][0] <= last[1]) {
                    last[1] = Math.max(last[1], clamped[i][1]);
                } else {
                    merged.push(clamped[i]);
                }
            }
            return merged.reduce((sum, [s, e]) => sum + (e - s), 0);
        }

        function checkRoomFullState(roomId, date) {
            const totalSpan = (21 * 60 + 30) - (8 * 60); // 810 menit
            const appList = approvedReservations
                .filter(r => parseInt(r.room_id, 10) === roomId && r.reservation_date === date)
                .map(r => [timeToMinutes(r.start_time), timeToMinutes(r.end_time)]);
            const clsList = classSchedules
                .filter(cs => parseInt(cs.room_id, 10) === roomId && cs.schedule_date === date)
                .map(cs => [timeToMinutes(cs.start_time), timeToMinutes(cs.end_time)]);

            const appCovered = computeCoveredMinutes(appList);
            const allCovered = computeCoveredMinutes(appList.concat(clsList));
            return {
                isFullApproved: appCovered >= totalSpan,
                isFullAll: allCovered >= totalSpan,
            };
        }

        function openReserveModal(roomId = null, targetDate = null) {
            const modal = document.getElementById('reserve-modal');
            if (!modal) return;
            if (roomId) {
                document.getElementById('modal-room-select').value = String(roomId);
            }
            if (targetDate) {
                document.getElementById('modal-date').value = targetDate;
            }
            modal.classList.add('show');
            updateRoutingPreview();
        }

        function closeReserveModal() {
            const modal = document.getElementById('reserve-modal');
            if (modal) modal.classList.remove('show');
        }

        function updateRoutingPreview() {
            const select = document.getElementById('modal-room-select');
            if (!select || select.options.length === 0) return;
            const opt = select.options[select.selectedIndex];
            const roomId = parseInt(select.value, 10);
            const building = opt.dataset.building;
            const kalab = opt.dataset.kalab;
            const date = document.getElementById('modal-date').value;
            const start = document.getElementById('modal-start').value;
            const end = document.getElementById('modal-end').value;
            const submitBtn = document.getElementById('reserve-submit-btn');

            const box = document.getElementById('routing-preview-box');
            const text = document.getElementById('routing-preview-text');

            const fullState = checkRoomFullState(roomId, date);
            if (fullState.isFullApproved || (fullState.isFullAll && building === 'TI')) {
                box.className = 'reason-box rejected';
                text.innerHTML = '<strong>Status Ruangan PENUH:</strong> Seluruh jam operasional kampus (08:00–21:30 WIB) pada tanggal ini sudah terpakai.';
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            const startMin = timeToMinutes(start);
            const endMin = timeToMinutes(end);
            if (startMin < 8 * 60 || endMin > (21 * 60 + 30)) {
                box.className = 'reason-box rejected';
                text.innerHTML = '<strong>Batas Jam Operasional:</strong> Peminjaman hanya diperbolehkan pukul <strong>08:00 – 21:30 WIB</strong>.';
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            if (startMin >= endMin) {
                box.className = 'reason-box rejected';
                text.innerHTML = '<strong>Waktu Tidak Valid:</strong> Jam mulai harus lebih awal daripada jam selesai.';
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            const nowLocal = new Date();
            const pad2 = (n) => String(n).padStart(2, '0');
            const todayLocal = nowLocal.getFullYear() + '-' + pad2(nowLocal.getMonth() + 1) + '-' + pad2(nowLocal.getDate());
            const nowMinutes = nowLocal.getHours() * 60 + nowLocal.getMinutes();
            if (date && (date < todayLocal || (date === todayLocal && startMin < nowMinutes))) {
                box.className = 'reason-box rejected';
                text.innerHTML = '<strong>Waktu Sudah Terlewat:</strong> Tidak dapat memesan pada tanggal atau jam yang sudah berlalu.';
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            const conflictRes = approvedReservations.find(r =>
                parseInt(r.room_id, 10) === roomId &&
                r.reservation_date === date &&
                (start < r.end_time && end > r.start_time)
            );

            if (conflictRes) {
                box.className = 'reason-box rejected';
                text.innerHTML = '<strong>Jadwal Bentrok:</strong> Sudah disetujui untuk <em>"' + conflictRes.purpose + '"</em> (' + conflictRes.start_time + '–' + conflictRes.end_time + ' WIB).';
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            if (submitBtn) submitBtn.disabled = false;

            const conflictClass = classSchedules.find(cs =>
                parseInt(cs.room_id, 10) === roomId &&
                cs.schedule_date === date &&
                (start < cs.end_time && end > cs.start_time)
            );

            if (building === 'TI') {
                if (conflictClass) {
                    const clsLabel = conflictClass.class_name ? ' (' + conflictClass.class_name + ')' : '';
                    box.className = 'reason-box rejected';
                    text.innerHTML = 'Terdapat jadwal kuliah/praktikum <em>"' + conflictClass.course_name + clsLabel + '"</em> (' + conflictClass.lecturer_name + '). Persetujuan dikirim ke <strong>Kepala Laboratorium: ' + kalab + '</strong>.';
                } else {
                    box.className = 'reason-box approved';
                    text.innerHTML = 'Persetujuan dikirim ke <strong>Kepala Laboratorium: ' + kalab + '</strong>.';
                }
                return;
            }

            if (conflictClass && parseInt(conflictClass.lecturer_id, 10) === currentUserId) {
                const clsLabelSelf = conflictClass.class_name ? ' (' + conflictClass.class_name + ')' : '';
                box.className = 'reason-box approved';
                text.innerHTML = 'Ruang ini terjadwal untuk kuliah Anda sendiri <em>"' + conflictClass.course_name + clsLabelSelf + '"</em>. Pengajuan tidak dikirim ke diri sendiri, melainkan ke <strong>BAAK</strong>.';
            } else if (conflictClass) {
                const clsLabel = conflictClass.class_name ? ' (' + conflictClass.class_name + ')' : '';
                box.className = 'reason-box rejected';
                text.innerHTML = 'Terdapat jadwal kuliah <em>"' + conflictClass.course_name + clsLabel + '"</em>. Persetujuan dikirim ke <strong>Dosen Pengampu: ' + conflictClass.lecturer_name + '</strong>.';
            } else {
                box.className = 'reason-box approved';
                text.innerHTML = 'Tidak ada jadwal kuliah pada jam ini. Persetujuan dikirim ke <strong>BAAK</strong>.';
            }
        }

        // =====================================================================
        // NOTIFIKASI LONCENG (MINI TAB SCROLLABLE & HAPUS NOTIFIKASI)
        // =====================================================================
        function getCsrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }

        function toggleNotifDropdown(e) {
            if (e) e.stopPropagation();
            const dropdown = document.getElementById('notif-dropdown');
            const bellBtn = document.getElementById('notif-bell-btn');
            if (!dropdown) return;

            const isOpen = dropdown.classList.toggle('open');
            if (bellBtn) bellBtn.classList.toggle('active', isOpen);

            if (isOpen) {
                const badge = document.getElementById('notif-unread-badge');
                if (badge && !badge.classList.contains('hidden')) {
                    badge.classList.add('hidden');
                    badge.textContent = '0';
                    document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
                    fetch('/notifications/read-all', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'Accept': 'application/json',
                        }
                    }).catch(() => {});
                }
            }
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('notif-wrapper');
            const dropdown = document.getElementById('notif-dropdown');
            const bellBtn = document.getElementById('notif-bell-btn');
            if (wrapper && dropdown && !wrapper.contains(e.target)) {
                dropdown.classList.remove('open');
                if (bellBtn) bellBtn.classList.remove('active');
            }
        });

        function refreshNotifHeaderCount() {
            const items = document.querySelectorAll('#notif-scroll-area .notif-item');
            const countPill = document.getElementById('notif-count-pill');
            const clearBtn = document.getElementById('notif-clear-all-btn');
            const scrollArea = document.getElementById('notif-scroll-area');

            if (countPill) countPill.textContent = String(items.length);
            if (clearBtn) clearBtn.classList.toggle('hidden', items.length === 0);

            if (items.length === 0 && scrollArea && !document.getElementById('notif-empty-state')) {
                scrollArea.innerHTML = '<div class="notif-empty" id="notif-empty-state">Belum ada notifikasi peminjaman ruangan.</div>';
            }
        }

        function deleteNotifItem(id, btn) {
            const item = btn.closest('.notif-item');
            if (item) {
                item.style.maxHeight = item.offsetHeight + 'px';
                item.offsetHeight;
                item.classList.add('removing');
            }
            fetch('/notifications/' + id, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                }
            }).then(() => {
                setTimeout(() => {
                    if (item) item.remove();
                    refreshNotifHeaderCount();
                }, 220);
            }).catch(() => {
                if (item) item.classList.remove('removing');
            });
        }

        function clearAllNotifs() {
            fetch('/notifications/all', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                }
            }).then(() => {
                const scrollArea = document.getElementById('notif-scroll-area');
                const badge = document.getElementById('notif-unread-badge');
                if (scrollArea) {
                    scrollArea.innerHTML = '<div class="notif-empty" id="notif-empty-state">Belum ada notifikasi peminjaman ruangan.</div>';
                }
                if (badge) {
                    badge.classList.add('hidden');
                    badge.textContent = '0';
                }
                refreshNotifHeaderCount();
            }).catch(() => {});
        }

        function openRejectModal(id, code, roomName) {
            document.getElementById('reject-res-id').value = id;
            document.getElementById('reject-res-code').textContent = code;
            document.getElementById('reject-res-room').textContent = roomName;
            document.getElementById('reject-notes').value = '';
            document.getElementById('reject-modal').classList.add('show');
        }

        function closeRejectModal() {
            document.getElementById('reject-modal').classList.remove('show');
        }

        // =====================================================================
        // MODE SIANG / MALAM (LIGHT & DARK THEME CONTROLLER)
        // =====================================================================
        let themeTransitionTimer = null;

        function syncThemeUI(theme) {
            const isDark = theme === 'dark';
            document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
                btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                btn.setAttribute('title', isDark ? 'Beralih ke Mode Siang' : 'Beralih ke Mode Malam');
            });
        }

        function toggleTheme() {
            const root = document.documentElement;
            const current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';

            const applyTheme = () => {
                root.setAttribute('data-theme', next);
                try {
                    localStorage.setItem('rr_theme', next);
                } catch (e) {}
                syncThemeUI(next);
            };

            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (typeof document.startViewTransition === 'function' && !prefersReduced) {
                root.classList.add('vt-switching');
                const transition = document.startViewTransition(() => {
                    applyTheme();
                });
                transition.finished.finally(() => {
                    root.classList.remove('vt-switching');
                });
                return;
            }

            root.classList.add('theme-transition');
            applyTheme();
            if (themeTransitionTimer) clearTimeout(themeTransitionTimer);
            themeTransitionTimer = setTimeout(() => {
                root.classList.remove('theme-transition');
            }, 520);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            syncThemeUI(current);
            updateSegIndicator(false);
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => updateSegIndicator(false));
            }

            // Tutup modal halus saat klik area gelap di luar kartu modal
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                backdrop.addEventListener('click', function (e) {
                    if (e.target === backdrop) {
                        backdrop.classList.remove('show');
                    }
                });
            });
        });

        window.addEventListener('resize', function () {
            updateSegIndicator(false);
        });

        // Tutup modal & dropdown notifikasi halus dengan tombol Esc
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.modal-backdrop.show').forEach(m => m.classList.remove('show'));
            const dropdown = document.getElementById('notif-dropdown');
            const bellBtn = document.getElementById('notif-bell-btn');
            if (dropdown) dropdown.classList.remove('open');
            if (bellBtn) bellBtn.classList.remove('active');
        });
    </script>
</body>
</html>
