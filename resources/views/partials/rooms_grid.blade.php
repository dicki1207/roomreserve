@php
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
@endphp

<!-- TOOLBAR RINGKAS & MODERN DI ATAS GRID RUANGAN (TANPA KOTAK PUTIH GANDA) -->
<section class="rooms-toolbar">
    <div class="rooms-toolbar-top">
        <div>
            <h2 class="rooms-toolbar-title">{{ $title ?? 'Daftar Ruangan GKT & Laboratorium TI' }}</h2>
            <p class="rooms-toolbar-sub">
                Jadwal tanggal <strong>{{ $selectedDate }}</strong>
                @if($isToday)
                    · Hari Ini ({{ $nowTime }} WIB)
                @else
                    · Tanggal Terpilih
                @endif
                @if(!empty($subtitleSuffix))
                    · {{ $subtitleSuffix }}
                @endif
            </p>
        </div>

        <div class="rooms-summary-pills" aria-label="Ringkasan status ruangan">
            <span class="rooms-summary-item is-avail"><i></i>{{ $availCount }} Tersedia</span>
            @if($busyCount > 0)
                <span class="rooms-summary-item is-busy"><i></i>{{ $busyCount }} Terjadwal</span>
            @endif
            @if($maintCount > 0)
                <span class="rooms-summary-item is-maint"><i></i>{{ $maintCount }} Perbaikan</span>
            @endif
        </div>
    </div>

    <div class="rooms-toolbar-controls">
        <!-- Segmented Building Filter dengan Sliding Pill -->
        <div class="rooms-segmented" id="rooms-segmented" role="tablist" aria-label="Filter gedung">
            <span class="rooms-seg-indicator" id="rooms-seg-indicator" style="position:absolute;" aria-hidden="true"></span>
            <button type="button" onclick="filterRooms('ALL')" id="filter-ALL" class="rooms-seg-btn active">
                Semua <span class="rooms-seg-count">{{ $allRooms->count() }}</span>
            </button>
            <button type="button" onclick="filterRooms('GKT')" id="filter-GKT" class="rooms-seg-btn">
                <span class="rooms-seg-dot dot-gkt"></span>Gedung GKT <span class="rooms-seg-count">{{ $gktCount }}</span>
            </button>
            <button type="button" onclick="filterRooms('TI')" id="filter-TI" class="rooms-seg-btn">
                <span class="rooms-seg-dot dot-ti"></span>Lab TI <span class="rooms-seg-count">{{ $tiCount }}</span>
            </button>
        </div>

        <div class="rooms-toolbar-right">
            <!-- Pencarian Cepat -->
            <div class="rooms-search-wrap">
                <svg class="rooms-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="search"
                       id="rooms-search-input"
                       oninput="applyRoomFilters()"
                       placeholder="Cari kode atau nama ruangan..."
                       class="rooms-search-input"
                       aria-label="Cari ruangan">
            </div>

            <!-- Pilih Tanggal -->
            <form method="GET" action="{{ $routeUrl }}" class="rooms-date-form">
                <input type="hidden" name="tab" value="rooms">
                <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="form-control rooms-date-input" aria-label="Pilih tanggal">
                @if(!$isToday)
                    <a href="{{ $routeUrl }}?tab=rooms" class="btn btn-slate" style="padding:6px 10px; font-size:12px;">Hari Ini</a>
                @endif
            </form>
        </div>
    </div>
</section>

<!-- GRID RUANGAN DENGAN HIRARKI VISUAL HALUS (GKT BIRU vs LAB TI TEAL) -->
<div class="rooms-grid" id="rooms-grid-list">
    @foreach($allRooms as $r)
        @php
            $st = $roomStatuses[$r->id];
            $approvedSlots = $st['approved_slots'];
            $classSlots = $st['class_slots'];
            $hasSlotOnDate = $approvedSlots->isNotEmpty() || $classSlots->isNotEmpty();
            $isTi = $r->building->name === 'TI';
            $isMaint = $r->status !== 'available';
            $stateTone = $isMaint ? 'maint' : ($hasSlotOnDate ? 'busy' : 'avail');
            $searchHaystack = strtolower($r->room_code . ' ' . $r->room_name . ' gedung ' . $r->building->name . ' lantai ' . $r->floor . ' ' . ($r->labManager?->kalab?->full_name ?? ''));
        @endphp

        <article class="room-card room-card-{{ $isTi ? 'ti' : 'gkt' }} room-state-{{ $stateTone }}"
                 data-building="{{ $r->building->name }}"
                 data-search="{{ $searchHaystack }}">
            <div class="room-card-top">
                <div class="room-card-head-row">
                    <span class="room-code-chip {{ $isTi ? 'is-ti' : 'is-gkt' }}">{{ $r->room_code }}</span>
                    <span class="room-status-pill is-{{ $stateTone }}">
                        <i></i>{{ $st['badge_label'] }}
                    </span>
                </div>

                <h3 class="room-card-name">{{ $r->room_name }}</h3>

                <div class="room-card-meta">
                    <span class="room-meta-chip">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
                        <span>Lt. {{ $r->floor }}</span>
                    </span>
                    <span class="room-meta-sep">·</span>
                    <span class="room-meta-chip">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                        <span>{{ $r->capacity }} {{ $isTi ? 'PC' : 'Kursi' }}</span>
                    </span>
                    <span class="room-meta-sep">·</span>
                    <span>{{ $isTi ? 'Lab TI' : 'Gedung GKT' }}</span>
                </div>
            </div>

            <div class="room-card-middle">
                @if($isTi)
                    <div class="room-kalab-line">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <span>Kalab: <strong>{{ $r->labManager?->kalab?->full_name ?? '-' }}</strong></span>
                    </div>
                @endif

                @if($hasSlotOnDate && !$isMaint)
                    <div class="room-slots-box">
                        <div class="room-slots-title">Terpakai ({{ $selectedDate }})</div>
                        @foreach($approvedSlots as $slot)
                            @php
                                $isNowSlot = $isToday && ($slot->start_time <= $nowTime && $slot->end_time > $nowTime);
                            @endphp
                            <div class="room-slot-line">
                                <strong>{{ $isNowSlot ? 'Sedang Dipinjam' : 'Dipinjam' }} {{ $slot->start_time }}–{{ $slot->end_time }}</strong>
                                <span>({{ $slot->requester->full_name }})</span>
                            </div>
                        @endforeach
                        @foreach($classSlots as $cs)
                            @php
                                $isNowClass = $isToday && ($cs->start_time <= $nowTime && $cs->end_time > $nowTime);
                            @endphp
                            <div class="room-slot-line is-class">
                                <strong>{{ $isNowClass ? 'Sedang Kuliah' : 'Kuliah' }} {{ $cs->start_time }}–{{ $cs->end_time }}</strong>
                                — {{ $cs->course_name }}@if(!empty($cs->class_name)) ({{ $cs->class_name }})@endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if(!$isMaint && ($canBorrow ?? true))
                <div class="room-card-footer">
                    <span class="room-card-type">{{ $r->room_type }}</span>
                    @if(($st['is_full_approved'] ?? false) || (($st['is_full'] ?? false) && $isTi))
                        <button type="button" disabled class="btn btn-slate room-action-btn" style="opacity:0.6; cursor:not-allowed;">
                            Penuh
                        </button>
                    @else
                        <button type="button"
                                onclick="openReserveModal({{ $r->id }}, '{{ $selectedDate }}')"
                                class="btn {{ $isTi ? 'btn-teal' : 'btn-navy' }} room-action-btn">
                            {{ $st['is_busy_now'] ? 'Pinjam Jam Lain' : 'Pinjam Ruang' }}
                        </button>
                    @endif
                </div>
            @endif
        </article>
    @endforeach
</div>

<div id="rooms-search-empty" class="card hidden" style="padding:32px 18px;">
    <div class="empty-state" style="min-height:100px; padding:10px;">
        <div class="empty-state-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        </div>
        <p class="empty-state-text">Tidak ada ruangan yang cocok dengan pencarian Anda.</p>
    </div>
</div>
