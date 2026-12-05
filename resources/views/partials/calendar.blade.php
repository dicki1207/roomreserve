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
        ->where('status', 'DISETUJUI')
        ->where('reservation_date', $selectedDate)
        ->sortBy('start_time')
        ->values();

    // Gabungkan semua agenda harian secara kronologis berdasarkan jam mulai
    $timelineItems = collect();
    foreach ($calendarSchedules as $cs) {
        $timelineItems->push([
            'kind'      => 'kuliah',
            'start'     => $cs->start_time,
            'end'       => $cs->end_time,
            'room'      => $cs->room,
            'title'     => $cs->course_name,
            'subtitle'  => $cs->lecturer?->full_name ?? 'Dosen Pengampu',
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
            'room'      => $res->room,
            'title'     => $res->purpose,
            'subtitle'  => 'Peminjam: ' . ($res->requester?->full_name ?? '-'),
            'extra'     => null,
            'badge'     => 'Disetujui',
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
        $hasRes = $allReservations->where('status', 'DISETUJUI')->contains('reservation_date', $dStr);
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

<!-- PANEL KALENDER TERPADU (1 KESATUAN UTUH TANPA CELAH KOTAK TERPISAH) -->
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
    </div>

    <!-- ISI AGENDA HARIAN (MENYATU RAPI DI DALAM PANEL KALENDER) -->
    <div class="cal-shell-body">
        @if($timelineItems->isNotEmpty())
            <div class="cal-timeline" id="cal-timeline-list">
                @foreach($timelineItems as $ev)
                    @php
                        $isTiRoom = $ev['room']?->building?->name === 'TI';
                    @endphp
                    <article class="cal-event-card is-{{ $ev['kind'] }}" data-kind="{{ $ev['kind'] }}">
                        <div class="cal-event-time">
                            <span class="cal-time-start">{{ $ev['start'] }}</span>
                            <span class="cal-time-end">{{ $ev['end'] }} WIB</span>
                        </div>

                        <div class="cal-event-accent" aria-hidden="true"></div>

                        <div class="cal-event-body">
                            <div class="cal-event-top">
                                <span class="room-code-chip {{ $isTiRoom ? 'is-ti' : 'is-gkt' }}">
                                    {{ $ev['room']?->room_code ?? '-' }}
                                </span>
                                @if(!empty($ev['extra']))
                                    <span class="cal-class-chip">{{ $ev['extra'] }}</span>
                                @endif
                                <span class="cal-room-label">{{ $ev['room']?->room_name ?? '' }}</span>
                            </div>

                            <h3 class="cal-event-title">{{ $ev['title'] }}</h3>

                            <div class="cal-event-meta">
                                <span>{{ $ev['subtitle'] }}</span>
                                @if(!empty($ev['approver']))
                                    <span class="cal-meta-sep">·</span>
                                    <span>Disetujui: <strong>{{ $ev['approver'] }}</strong></span>
                                @endif
                            </div>
                        </div>

                        <div class="cal-event-status">
                            <span class="res-status is-{{ $ev['kind'] === 'kuliah' ? 'neutral' : 'approved' }}">
                                <i style="{{ $ev['kind'] === 'kuliah' ? 'background:#2563eb;' : '' }}"></i>{{ $ev['badge'] }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>

            <div id="cal-filter-empty" class="empty-state hidden" style="min-height:140px;">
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

function filterCalendar(kind) {
    ['ALL', 'kuliah', 'peminjaman'].forEach(k => {
        const btn = document.getElementById('cal-filter-' + k);
        if (btn) btn.classList.toggle('active', k === kind);
    });
    updateCalSegIndicator(true);

    const cards = document.querySelectorAll('#cal-timeline-list .cal-event-card');
    let visible = 0;
    cards.forEach(card => {
        const show = (kind === 'ALL' || card.dataset.kind === kind);
        card.classList.toggle('hidden', !show);
        if (show) visible++;
    });

    const emptyBox = document.getElementById('cal-filter-empty');
    if (emptyBox) emptyBox.classList.toggle('hidden', visible > 0);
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
