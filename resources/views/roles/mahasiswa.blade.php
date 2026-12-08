@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
@include('partials.campus_hero')

@if($tab === 'rooms')
    @include('partials.rooms_grid', [
        'title' => 'Daftar Ruangan GKT & Laboratorium TI',
        'routeUrl' => route('role.mahasiswa'),
    ])
@elseif($tab === 'calendar')
    @include('partials.calendar')
@else
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Pengajuan</div>
                <div class="stat-value">{{ $myReservations->count() }}</div>
            </div>
            <div class="stat-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Menunggu Persetujuan</div>
                <div class="stat-value">
                    {{ $myReservations->filter(fn($r) => str_starts_with($r->status, 'MENUNGGU'))->count() }}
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
                    {{ $myReservations->whereIn('status', ['DISETUJUI', 'SELESAI'])->count() }}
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
                    {{ $myReservations->where('status', 'DITOLAK')->count() }}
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
                    <div class="card-title">Riwayat Pengajuan Peminjaman</div>
                    <div class="card-subtitle">Pantau status persetujuan ruang kelas GKT dan Laboratorium TI Anda.</div>
                </div>
                <button type="button" onclick="openReserveModal()" class="btn btn-navy btn-sm">+ Buat Pengajuan</button>
            </div>
            <div class="card-body">
                @if($myReservations->isNotEmpty())
                    <div class="res-list">
                        @foreach($myReservations as $res)
                            @include('partials.reservation_card', [
                                'item' => $res,
                                'mode' => 'requester',
                                'deleteRouteName' => 'mahasiswa.reservations.destroy',
                            ])
                        @endforeach
                    </div>
                @else
                    <div class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path></svg>
                        </div>
                        <p class="empty-state-text">Belum ada pengajuan peminjaman ruangan. Klik tombol <strong>+ Buat Pengajuan</strong> untuk mulai meminjam.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="flex-wrap:wrap; gap:8px;">
                <div>
                    <div class="card-title">Jadwal Kelas Saya{{ !empty($myClassName) ? ' · '.$myClassName : '' }}</div>
                    <div class="card-subtitle">
                        Tanggal <strong>{{ $selectedDate }}</strong> @if($isToday) · Hari Ini @endif
                    </div>
                </div>
                <form method="GET" action="{{ route('role.mahasiswa') }}" class="mini-date-form">
                    <input type="hidden" name="tab" value="dashboard">
                    <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="form-control mini-date-input" aria-label="Pilih tanggal jadwal kuliah">
                    @if(!$isToday)
                        <a href="{{ route('role.mahasiswa') }}" class="btn btn-ghost btn-xs">Hari Ini</a>
                    @endif
                </form>
            </div>
            <div class="card-body">
                @if(empty($myClassName))
                    <div class="info-callout is-blue" style="margin-bottom:10px;">
                        Kelas akun Anda belum diatur oleh BAAK, sehingga jadwal perkuliahan belum dapat dicocokkan. Hubungi BAAK untuk mengisi kelas Anda (contoh: TI-5C).
                    </div>
                @endif

                @foreach($myDailyReservations as $res)
                    <div class="mini-schedule-card">
                        <div class="mini-schedule-head">
                            <span class="room-code-chip {{ $res->room?->building?->name === 'TI' ? 'is-ti' : 'is-gkt' }}">{{ $res->room?->room_code }}</span>
                            <span class="mini-schedule-time">{{ $res->start_time }}–{{ $res->end_time }} WIB</span>
                        </div>
                        <div class="mini-schedule-title">Peminjaman Saya · {{ $res->purpose }}</div>
                        <div class="mini-schedule-sub">{{ $res->status === 'SELESAI' ? 'Selesai' : 'Disetujui' }} · #RR-{{ $res->id }}</div>
                    </div>
                @endforeach

                @foreach($myDailySchedules as $cs)
                    <div class="mini-schedule-card">
                        <div class="mini-schedule-head">
                            <span class="room-code-chip {{ $cs->room->building->name === 'TI' ? 'is-ti' : 'is-gkt' }}">{{ $cs->room->room_code }}</span>
                            <span class="mini-schedule-time">{{ $cs->start_time }}–{{ $cs->end_time }} WIB</span>
                        </div>
                        <div class="mini-schedule-title">
                            {{ $cs->course_name }}@if(!empty($cs->class_name)) · {{ $cs->class_name }}@endif
                        </div>
                        <div class="mini-schedule-sub">{{ $cs->lecturer->full_name }}</div>
                    </div>
                @endforeach

                @if($myDailySchedules->isEmpty() && $myDailyReservations->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        </div>
                        <p class="empty-state-text">Tidak ada jadwal kuliah kelas Anda maupun peminjaman pada tanggal {{ $selectedDate }}.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

<!-- MODAL EDIT PENGAJUAN PEMINJAMAN (MAHASISWA) -->
<div id="edit-reserve-modal" class="modal-backdrop">
    <div class="modal-card">
        <div class="card-header">
            <div class="card-title">Edit Pengajuan Peminjaman</div>
            <button type="button" onclick="closeEditReserveModal()" class="modal-close-btn" aria-label="Tutup">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <form id="edit-reserve-form" method="POST" action="" class="card-body">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label class="form-label">Ruangan</label>
                <select name="room_id" id="edit-modal-room-select" class="form-control" required>
                    <optgroup label="Gedung GKT (Lantai 1 - 4)">
                        @foreach($allRooms->where('building.name', 'GKT')->where('status', 'available') as $r)
                            <option value="{{ $r->id }}">{{ $r->room_code }} — {{ $r->room_name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Gedung TI (Laboratorium)">
                        @foreach($allRooms->where('building.name', 'TI')->where('status', 'available') as $r)
                            <option value="{{ $r->id }}">{{ $r->room_code }} — {{ $r->room_name }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>

            <div class="form-row-3 form-group">
                <div>
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="reservation_date" id="edit-modal-date" min="{{ date('Y-m-d') }}" required class="form-control">
                </div>
                <div>
                    <label class="form-label">Jam Mulai</label>
                    <input type="time" name="start_time" id="edit-modal-start" min="08:00" max="21:30" required class="form-control">
                </div>
                <div>
                    <label class="form-label">Jam Selesai</label>
                    <input type="time" name="end_time" id="edit-modal-end" min="08:00" max="21:30" required class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Keperluan Peminjaman</label>
                <textarea name="purpose" id="edit-modal-purpose" rows="3" required class="form-control"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="closeEditReserveModal()" class="btn btn-slate">Batal</button>
                <button type="submit" class="btn btn-navy">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditReserveModal(id, roomId, date, start, end, purpose) {
    const modal = document.getElementById('edit-reserve-modal');
    const form = document.getElementById('edit-reserve-form');
    form.action = '/mahasiswa/reservations/' + id;
    document.getElementById('edit-modal-room-select').value = String(roomId);
    document.getElementById('edit-modal-date').value = date;
    document.getElementById('edit-modal-start').value = start;
    document.getElementById('edit-modal-end').value = end;
    document.getElementById('edit-modal-purpose').value = purpose || '';
    modal.classList.add('show');
}
function closeEditReserveModal() {
    document.getElementById('edit-reserve-modal').classList.remove('show');
}
</script>
@endsection
