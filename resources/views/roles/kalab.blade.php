@extends('layouts.app')

@section('title', 'Dashboard Kepala Laboratorium')

@section('content')
@include('partials.campus_hero')

@if($tab === 'rooms')
    @include('partials.rooms_grid', [
        'title' => 'Status Ruangan GKT & Laboratorium TI',
        'routeUrl' => route('role.kalab'),
        'canBorrow' => false,
    ])
@elseif($tab === 'calendar')
    @include('partials.calendar')
@else
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Laboratorium Dikelola</div>
                <div class="stat-value">{{ $myManagedLabs->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Menunggu Keputusan</div>
                <div class="stat-value">
                    {{ $kalabApprovals->where('status', 'MENUNGGU_KALAB')->count() }}
                </div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Disetujui</div>
                <div class="stat-value">
                    {{ $kalabApprovals->whereIn('status', ['DISETUJUI', 'SELESAI'])->count() }}
                </div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Ditolak</div>
                <div class="stat-value">
                    {{ $kalabApprovals->where('status', 'DITOLAK')->count() }}
                </div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
            </div>
        </div>
    </div>

    <div class="grid-main-side">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Permintaan Peminjaman Laboratorium</div>
                    <div class="card-subtitle">Pengajuan peminjaman yang diarahkan ke laboratorium binaan Anda.</div>
                </div>
            </div>

            <div class="card-body">
                @if($kalabApprovals->isNotEmpty())
                    <div class="res-list">
                        @foreach($kalabApprovals as $item)
                            @include('partials.reservation_card', [
                                'item' => $item,
                                'mode' => 'approver',
                                'pendingStatusMatch' => 'MENUNGGU_KALAB',
                                'approveNote' => 'Disetujui oleh Kepala Laboratorium.',
                            ])
                        @endforeach
                    </div>
                @else
                    <div class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                        </div>
                        <p class="empty-state-text">Belum ada pengajuan peminjaman laboratorium saat ini.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="grid-col-stack">
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Laboratorium Saya</div>
                        <div class="card-subtitle">Status {{ $selectedDate }} · {{ $nowTime }} WIB</div>
                    </div>
                </div>
                <div class="card-body">
                    @foreach($myManagedLabs as $lab)
                        @php
                            $st = $roomStatuses[$lab->id];
                            $approvedSlots = $st['approved_slots'];
                            $isMaint = $lab->status !== 'available';
                            $stateTone = $isMaint ? 'maint' : (($approvedSlots->isNotEmpty() || $st['class_slots']->isNotEmpty()) ? 'busy' : 'avail');
                        @endphp
                        <div class="mini-lab-card">
                            <div class="mini-schedule-head">
                                <span class="room-code-chip is-ti">{{ $lab->room_code }}</span>
                                <span class="room-status-pill is-{{ $stateTone }}"><i></i>{{ $st['badge_label'] }}</span>
                            </div>
                            <div class="mini-schedule-title">{{ $lab->room_name }}</div>
                            <div class="mini-schedule-sub">Lantai {{ $lab->floor }} · {{ $lab->capacity }} PC</div>
                            @if($approvedSlots->isNotEmpty() && !$isMaint)
                                <div class="mini-slot-warn">
                                    @foreach($approvedSlots as $slot)
                                        <div>Dipinjam {{ $slot->start_time }}–{{ $slot->end_time }} WIB ({{ $slot->requester->full_name }})</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="flex-wrap:wrap; gap:8px;">
                    <div>
                        <div class="card-title">Jadwal Praktikum Lab Saya</div>
                        <div class="card-subtitle">Tanggal <strong>{{ $selectedDate }}</strong> @if($isToday) · Hari Ini @endif</div>
                    </div>
                    <form method="GET" action="{{ route('role.kalab') }}" class="mini-date-form">
                        <input type="hidden" name="tab" value="dashboard">
                        <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="form-control mini-date-input" aria-label="Pilih tanggal jadwal lab">
                        @if(!$isToday)
                            <a href="{{ route('role.kalab') }}" class="btn btn-ghost btn-xs">Hari Ini</a>
                        @endif
                    </form>
                </div>
                <div class="card-body">
                    @php
                        $managedLabIds = $myManagedLabs->pluck('id')->all();
                        $labSchedules = $dailySchedules->whereIn('room_id', $managedLabIds);
                    @endphp
                    @forelse($labSchedules as $cs)
                        <div class="mini-schedule-card">
                            <div class="mini-schedule-head">
                                <span class="room-code-chip is-ti">{{ $cs->room->room_code }}</span>
                                <span class="mini-schedule-time">{{ $cs->start_time }}–{{ $cs->end_time }} WIB</span>
                            </div>
                            <div class="mini-schedule-title">
                                {{ $cs->course_name }}@if(!empty($cs->class_name)) · {{ $cs->class_name }}@endif
                            </div>
                            <div class="mini-schedule-sub">Dosen: {{ $cs->lecturer->full_name }}</div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-state-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            </div>
                            <p class="empty-state-text">Tidak ada jadwal kuliah/praktikum di laboratorium Anda pada tanggal {{ $selectedDate }}.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
