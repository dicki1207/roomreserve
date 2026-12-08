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

    $selectedDayLabel = $indoDays[$carbonSelected->dayOfWeekIso] ?? '';
    $selectedHumanDate = $selectedDayLabel . ', ' . $carbonSelected->day . ' ' . ($indoMonths[$carbonSelected->month] ?? '') . ' ' . $carbonSelected->year;

    $calendarSchedules = isset($dailySchedules)
        ? $dailySchedules
        : $allSchedules->where('schedule_date', $selectedDate)->values();

    $calendarReservations = $allReservations
        ->whereIn('status', \App\Models\Reservation::occupiedStatuses())
        ->where('reservation_date', $selectedDate)
        ->sortBy('start_time')
        ->values();

    $formatDuration = function (?string $start, ?string $end): string {
        if (empty($start) || empty($end) || !str_contains($start, ':') || !str_contains($end, ':')) {
            return '';
        }
        [$sh, $sm] = array_map('intval', explode(':', $start));
        [$eh, $em] = array_map('intval', explode(':', $end));
        $mins = ($eh * 60 + $em) - ($sh * 60 + $sm);
        if ($mins <= 0) return '';
        $h = intdiv($mins, 60);
        $m = $mins % 60;
        if ($h > 0 && $m > 0) return "{$h} jam {$m} mnt";
        if ($h > 0) return "{$h} jam";
        return "{$m} mnt";
    };

    // Gabungkan semua agenda harian secara kronologis berdasarkan jam mulai
    $timelineItems = collect();
    foreach ($calendarSchedules as $cs) {
        $timelineItems->push([
            'kind'      => 'kuliah',
            'start'     => $cs->start_time,
            'end'       => $cs->end_time,
            'duration'  => $formatDuration($cs->start_time, $cs->end_time),
            'room'      => $cs->room,
            'title'     => $cs->course_name,
            'actor'     => $cs->lecturer?->full_name ?? 'Dosen Pengampu',
            'actorLbl'  => 'Dosen',
            'extra'     => !empty($cs->class_name) ? 'Kelas ' . $cs->class_name : null,
            'badge'     => 'Perkuliahan',
            'approver'  => null,
        ]);
    }
    foreach ($calendarReservations as $res) {
        $timelineItems->push([
            'kind'      => 'peminjaman',
            'start'     => $res->start_time,
            'end'       => $res->end_time,
            'duration'  => $formatDuration($res->start_time, $res->end_time),
            'room'      => $res->room,
            'title'     => $res->purpose,
            'actor'     => $res->requester?->full_name ?? '-',
            'actorLbl'  => 'Peminjam',
            'extra'     => '#RR-' . $res->id,
            'badge'     => $res->status === 'SELESAI' ? 'Selesai' : 'Disetujui',
            'approver'  => $res->approval?->approver?->full_name ?? $res->approval?->approver_type ?? null,
        ]);
    }
    $timelineItems = $timelineItems->sortBy('start')->values();

    // Strip 7 hari mingguan dengan indikator agenda
    $weekDays = [];
    for ($i = 0; $i < 7; $i++) {
        $d = $weekStart->copy()->addDays($i);
        $dStr = $d->format('Y-m-d');
        $hasClass = $allSchedules->contains('schedule_date', $dStr);
        $hasRes = $allReservations->whereIn('status', \App\Models\Reservation::occupiedStatuses())->contains('reservation_date', $dStr);
        $weekDays[] = [
            'date'       => $dStr,
            'short'      => $indoDaysShort[$d->dayOfWeekIso] ?? '',
            'num'        => $d->day,
            'isSelected' => $dStr === $selectedDate,
            'isToday'    => $dStr === date('Y-m-d'),
            'hasClass'   => $hasClass,
            'hasRes'     => $hasRes,
        ];
    }

    $kuliahCount = $calendarSchedules->count();
    $pinjamCount = $calendarReservations->count();
    $totalCount = $timelineItems->count();
    $canQuickReserve = auth()->check() && in_array(auth()->user()->role, ['mahasiswa', 'dosen'], true);
@endphp

<!-- PANEL KALENDER TERPADU -->
<section class="cal-shell">
    <div class="cal-shell-head">
        <div class="cal-toolbar-top">
            <div>
                <div class="cal-title-row">
                    <h2 class="cal-toolbar-title">Kalender Penggunaan Ruangan</h2>
                    @if($isToday)
                        <span class="cal-today-pill">Hari Ini</span>
                    @endif
                </div>
                <p class="cal-toolbar-sub">{{ $selectedHumanDate }} · {{ $allRooms->count() }} ruang GKT &amp; Lab TI</p>
            </div>

            <div class="cal-nav-group">
                <a href="{{ url()->current() }}?tab=calendar&amp;date={{ $prevDate }}" class="cal-nav-arrow" title="Hari sebelumnya" aria-label="Hari sebelumnya">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </a>
                <form method="GET" action="{{ url()->current() }}" class="cal-date-form">
                    <input type="hidden" name="tab" value="calendar">
                    <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="form-control cal-date-input" aria-label="Pilih tanggal kalender">
                </form>
                <a href="{{ url()->current() }}?tab=calendar&amp;date={{ $nextDate }}" class="cal-nav-arrow" title="Hari berikutnya" aria-label="Hari berikutnya">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </a>
                @if(!$isToday)
                    <a href="{{ url()->current() }}?tab=calendar" class="btn btn-slate cal-today-btn">Hari Ini</a>
                @endif
            </div>
        </div>

        <!-- STRIP 7 HARI MINGGUAN -->
        <div class="cal-week-strip" role="navigation" aria-label="Pilih hari dalam minggu ini">
            @foreach($weekDays as $wd)
                <a href="{{ url()->current() }}?tab=calendar&amp;date={{ $wd['date'] }}"
                   class="cal-day-chip {{ $wd['isSelected'] ? 'is-selected' : '' }} {{ $wd['isToday'] ? 'is-today' : '' }}">
                    <span class="cal-day-short">{{ $wd['short'] }}</span>
                    <span class="cal-day-num">{{ $wd['num'] }}</span>
                    <span class="cal-day-dots" aria-hidden="true">
                        @if($wd['hasClass'])
                            <i class="dot-kuliah"></i>
                        @endif
                        @if($wd['hasRes'])
                            <i class="dot-pinjam"></i>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>

        <!-- FILTER JENIS AGENDA & LEGENDA -->
        <div class="cal-toolbar-bottom">
            <div class="rooms-segmented cal-segmented" id="cal-segmented" role="tablist" aria-label="Filter jenis agenda">
                <span class="rooms-seg-indicator" id="cal-seg-indicator" style="position:absolute;" aria-hidden="true"></span>
                <button type="button" onclick="filterCalendar('ALL')" id="cal-filter-ALL" class="rooms-seg-btn active">
                    Semua <span class="rooms-seg-count">{{ $totalCount }}</span>
                </button>
                <button type="button" onclick="filterCalendar('kuliah')" id="cal-filter-kuliah" class="rooms-seg-btn">
                    <span class="rooms-seg-dot dot-gkt"></span>Perkuliahan <span class="rooms-seg-count">{{ $kuliahCount }}</span>
                </button>
                <button type="button" onclick="filterCalendar('peminjaman')" id="cal-filter-peminjaman" class="rooms-seg-btn">
                    <span class="rooms-seg-dot dot-pinjam"></span>Peminjaman <span class="rooms-seg-count">{{ $pinjamCount }}</span>
                </button>
            </div>

            <div class="cal-legend">
                <span class="cal-legend-item"><i class="dot-kuliah"></i>Perkuliahan</span>
                <span class="cal-legend-item"><i class="dot-pinjam"></i>Peminjaman Disetujui</span>
            </div>
        </div>

        <!-- FILTER GEDUNG (GKT / LAB TI) & PENCARIAN RUANGAN -->
        <div class="cal-toolbar-bottom" style="margin-top:8px; flex-wrap:wrap; gap:8px;">
            <div style="display:flex; gap:6px; flex-wrap:wrap;" role="group" aria-label="Filter gedung">
                <button type="button" onclick="filterCalendarBuilding('ALL')" id="cal-bld-ALL" class="btn btn-navy btn-sm">Semua Ruang</button>
                <button type="button" onclick="filterCalendarBuilding('GKT')" id="cal-bld-GKT" class="btn btn-slate btn-sm">GKT</button>
                <button type="button" onclick="filterCalendarBuilding('TI')" id="cal-bld-TI" class="btn btn-slate btn-sm">Lab TI</button>
            </div>
            <div class="rooms-search-wrap">
                <svg class="rooms-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="search"
                       id="cal-room-search"
                       oninput="applyCalendarFilters()"
                       placeholder="Cari ruangan, mis. GKT101 atau lab..."
                       class="rooms-search-input"
                       aria-label="Cari ruangan pada kalender">
            </div>
        </div>
    </div>

    <!-- DAFTAR AGENDA HARIAN TERSTRUKTUR (FLUSH, SEJAJAR DENGAN HEADER, ZERO CELAH) -->
    <div class="cal-shell-body {{ $timelineItems->isNotEmpty() ? 'is-flush-agenda' : '' }}">
        @if($timelineItems->isNotEmpty())
            <div class="cal-agenda-header" aria-hidden="true">
                <span>Waktu</span>
                <span>Kegiatan &amp; Penanggung Jawab</span>
                <span>Ruangan</span>
                <span style="text-align:right;">Status</span>
            </div>

            <div class="cal-agenda-list" id="cal-timeline-list">
                @foreach($timelineItems as $ev)
                    @php
                        $isTiRoom = $ev['room']?->building?->name === 'TI';
                        $roomCodeRaw = (string) ($ev['room']?->room_code ?? '');
                        $searchBlob = strtolower($roomCodeRaw.' '.($ev['room']?->room_name ?? '').' '.$ev['title'].' '.$ev['actor'])
                            .' '.strtolower(preg_replace('/[^A-Za-z0-9]/', '', $roomCodeRaw));
                    @endphp
                    <article class="cal-agenda-row is-{{ $ev['kind'] }}" data-kind="{{ $ev['kind'] }}" data-building="{{ $isTiRoom ? 'TI' : 'GKT' }}" data-search="{{ $searchBlob }}">
                        <!-- 1. WAKTU & DURASI (RATA KIRI SEJAJAR HEADER) -->
                        <div class="cal-agenda-time">
                            <div class="cal-agenda-clock">{{ $ev['start'] }} – {{ $ev['end'] }}</div>
                            <div class="cal-agenda-dur">{{ !empty($ev['duration']) ? 'WIB · ' . $ev['duration'] : 'WIB' }}</div>
                        </div>

                        <!-- 2. KEGIATAN & PEMINJAM / DOSEN -->
                        <div class="cal-agenda-main">
                            <div class="cal-agenda-title-row">
                                <h3 class="cal-agenda-title">{{ $ev['title'] }}</h3>
                                @if(!empty($ev['extra']))
                                    <span class="cal-agenda-ref">{{ $ev['extra'] }}</span>
                                @endif
                            </div>
                            <div class="cal-agenda-people">
                                <span>{{ $ev['actorLbl'] }}: <strong>{{ $ev['actor'] }}</strong></span>
                                @if(!empty($ev['approver']))
                                    <span class="cal-meta-sep">·</span>
                                    <span>Disetujui {{ $ev['approver'] }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- 3. RUANGAN & LANTAI -->
                        <div class="cal-agenda-room">
                            <div class="cal-agenda-room-top">
                                <span class="room-code-chip {{ $isTiRoom ? 'is-ti' : 'is-gkt' }}">
                                    {{ $ev['room']?->room_code ?? '-' }}
                                </span>
                                @if($ev['room'])
                                    <span class="cal-agenda-floor">Lt. {{ $ev['room']->floor }} · {{ $isTiRoom ? 'Lab TI' : 'GKT' }}</span>
                                @endif
                            </div>
                            <div class="cal-agenda-room-name">{{ $ev['room']?->room_name ?? '-' }}</div>
                        </div>

                        <!-- 4. STATUS -->
                        <div class="cal-agenda-status">
                            <span class="res-status is-{{ $ev['kind'] === 'kuliah' ? 'kuliah' : 'approved' }}">
                                <i></i>{{ $ev['badge'] }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>

            <div id="cal-filter-empty" class="cal-empty-inline hidden">
                <div class="empty-state-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                </div>
                <p class="empty-state-text">Tidak ada agenda pada kategori ini untuk {{ $selectedHumanDate }}.</p>
            </div>
        @else
            <div class="cal-empty-inline">
                <div class="empty-state-icon" aria-hidden="true">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                </div>
                <div class="cal-empty-title">Belum ada jadwal pada {{ $selectedHumanDate }}</div>
                <p class="empty-state-text">
                    Seluruh ruang kelas GKT dan Laboratorium TI belum memiliki jadwal perkuliahan maupun peminjaman yang disetujui pada tanggal ini.
                </p>
                @if($canQuickReserve)
                    <button type="button"
                            onclick="openReserveModal(null, '{{ $selectedDate }}')"
                            class="btn btn-navy btn-sm"
                            style="margin-top:4px;">
                        + Ajukan Peminjaman untuk Tanggal Ini
                    </button>
                @endif
            </div>
        @endif
    </div>
</section>

<script>
function updateCalSegIndicator(animate = true) {
    const container = document.getElementById('cal-segmented');
    const indicator = document.getElementById('cal-seg-indicator');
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

let calActiveKind = 'ALL';
let calActiveBuilding = 'ALL';

function applyCalendarFilters() {
    const searchEl = document.getElementById('cal-room-search');
    const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
    const compactQuery = query.replace(/[^a-z0-9]/g, '');

    const rows = document.querySelectorAll('#cal-timeline-list .cal-agenda-row');
    let visible = 0;
    rows.forEach(row => {
        const matchKind = (calActiveKind === 'ALL' || row.dataset.kind === calActiveKind);
        const matchBuilding = (calActiveBuilding === 'ALL' || row.dataset.building === calActiveBuilding);
        const haystack = (row.dataset.search || '').toLowerCase();
        const matchQuery = !query
            || haystack.includes(query)
            || (compactQuery !== '' && haystack.includes(compactQuery))
            || ((query === 'lab' || query === 'laboratorium') && row.dataset.building === 'TI');
        const show = matchKind && matchBuilding && matchQuery;
        row.classList.toggle('hidden', !show);
        if (show) visible++;
    });

    const header = document.querySelector('.cal-agenda-header');
    if (header) header.classList.toggle('hidden', visible === 0);

    const emptyBox = document.getElementById('cal-filter-empty');
    if (emptyBox) emptyBox.classList.toggle('hidden', visible > 0);
}

function filterCalendarBuilding(building) {
    calActiveBuilding = building;
    ['ALL', 'GKT', 'TI'].forEach(b => {
        const btn = document.getElementById('cal-bld-' + b);
        if (btn) btn.className = (b === building) ? 'btn btn-navy btn-sm' : 'btn btn-slate btn-sm';
    });
    applyCalendarFilters();
}

function filterCalendar(kind) {
    ['ALL', 'kuliah', 'peminjaman'].forEach(k => {
        const btn = document.getElementById('cal-filter-' + k);
        if (btn) btn.classList.toggle('active', k === kind);
    });
    updateCalSegIndicator(true);

    calActiveKind = kind;
    applyCalendarFilters();
}

document.addEventListener('DOMContentLoaded', function () {
    updateCalSegIndicator(false);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => updateCalSegIndicator(false));
    }
});
window.addEventListener('resize', function () {
    updateCalSegIndicator(false);
});
</script>
