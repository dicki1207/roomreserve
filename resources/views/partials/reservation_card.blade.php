@php
    $mode = $mode ?? 'approver'; // 'approver' | 'requester'
    $pendingStatusMatch = $pendingStatusMatch ?? null; // e.g. 'MENUNGGU_KALAB', 'MENUNGGU_DOSEN', or null for any MENUNGGU*
    $approveNote = $approveNote ?? 'Disetujui.';
    $deleteRouteName = $deleteRouteName ?? 'reservations.destroy';

    $isTi = $item->room?->building?->name === 'TI';
    $isPendingAny = str_starts_with($item->status, 'MENUNGGU');
    $canDecide = $mode === 'approver' && ($pendingStatusMatch ? $item->status === $pendingStatusMatch : $isPendingAny);
    $canManageOwn = $mode === 'requester' && $isPendingAny;
    $canFinishOwn = $mode === 'requester' && $item->status === 'DISETUJUI' && $item->isInProgress();
    $canCancelApproved = $mode === 'requester' && $item->status === 'DISETUJUI' && ! $item->hasStarted();

    $statusMap = [
        'DISETUJUI'      => ['label' => 'Disetujui', 'tone' => 'approved'],
        'SELESAI'        => ['label' => 'Selesai', 'tone' => 'neutral'],
        'DIBATALKAN'     => ['label' => 'Dibatalkan', 'tone' => 'neutral'],
        'DITOLAK'        => ['label' => 'Ditolak', 'tone' => 'rejected'],
        'MENUNGGU_BAAK'  => ['label' => 'Menunggu BAAK', 'tone' => 'pending'],
        'MENUNGGU_KALAB' => ['label' => 'Menunggu Kalab', 'tone' => 'pending'],
        'MENUNGGU_DOSEN' => ['label' => 'Menunggu Dosen', 'tone' => 'pending'],
    ];
    $stInfo = $statusMap[$item->status] ?? [
        'label' => ucwords(strtolower(str_replace('_', ' ', $item->status))),
        'tone'  => $isPendingAny ? 'pending' : 'neutral',
    ];

    $indoMonthsShort = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    try {
        $cDate = \Carbon\Carbon::parse($item->reservation_date);
        $formattedDate = $cDate->format('d') . ' ' . ($indoMonthsShort[$cDate->month] ?? '') . ' ' . $cDate->year;
    } catch (\Throwable $e) {
        $formattedDate = $item->reservation_date;
    }

    $statusGroup = $isPendingAny ? 'PENDING' : ($item->status === 'SELESAI' ? 'DISETUJUI' : $item->status);
    $approverName = $item->approval?->approver?->full_name ?? $item->approval?->approver_type ?? '-';
@endphp

<article class="res-item" data-status="{{ $statusGroup }}">
    <div class="res-item-head">
        <div class="res-item-room">
            <span class="room-code-chip {{ $isTi ? 'is-ti' : 'is-gkt' }}">{{ $item->room?->room_code ?? '-' }}</span>
            <h3 class="res-item-title">{{ $item->room?->room_name ?? 'Ruangan' }}</h3>
            <span class="res-item-ref">#RR-{{ $item->id }}</span>
        </div>

        <span class="res-status is-{{ $stInfo['tone'] }}">
            <i></i>{{ $stInfo['label'] }}
        </span>
    </div>

    <p class="res-item-purpose">{{ $item->purpose }}</p>

    <div class="res-item-meta">
        <span class="res-meta-chip">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            <span>{{ $formattedDate }}</span>
        </span>
        <span class="res-meta-chip">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            <span>{{ $item->start_time }}–{{ $item->end_time }} WIB</span>
        </span>

        @if($mode === 'approver')
            <span class="res-meta-chip">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span>{{ $item->requester?->full_name ?? '-' }}</span>
            </span>
            @if(!empty($showApproverTarget))
                <span class="res-meta-chip is-muted">
                    <span>Tujuan: <strong>{{ $approverName }}</strong></span>
                </span>
            @endif
        @else
            <span class="res-meta-chip">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <span>Tujuan: <strong>{{ $approverName }}</strong></span>
            </span>
        @endif
    </div>

    @if(!empty($item->approval?->notes))
        <div class="res-note {{ $item->status === 'DITOLAK' ? 'is-rejected' : 'is-approved' }}">
            <strong>{{ $item->status === 'DITOLAK' ? 'Alasan Penolakan:' : 'Catatan:' }}</strong>
            <span>{{ $item->approval->notes }}</span>
        </div>
    @endif

    @if($canDecide)
        <div class="res-item-foot">
            <span class="res-foot-hint">Menunggu konfirmasi persetujuan</span>
            <div class="res-foot-actions">
                <button type="button"
                        data-id="{{ $item->id }}"
                        data-code="#RR-{{ $item->id }}"
                        data-room="{{ $item->room?->room_name ?? 'Ruangan' }}"
                        onclick="openRejectModal(this.dataset.id, this.dataset.code, this.dataset.room)"
                        class="btn btn-ghost-danger btn-sm">
                    Tolak
                </button>
                <form method="POST" action="{{ route('reservations.decide') }}">
                    @csrf
                    <input type="hidden" name="reservation_id" value="{{ $item->id }}">
                    <input type="hidden" name="decision" value="DISETUJUI">
                    <input type="hidden" name="notes" value="{{ $approveNote }}">
                    <button type="submit" class="btn btn-approve btn-sm">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span>Setujui</span>
                    </button>
                </form>
            </div>
        </div>
    @elseif($canManageOwn)
        <div class="res-item-foot">
            <span class="res-foot-hint">Masih dapat diubah sebelum diputuskan</span>
            <div class="res-foot-actions">
                <button type="button"
                        data-id="{{ $item->id }}"
                        data-room-id="{{ $item->room_id }}"
                        data-date="{{ $item->reservation_date }}"
                        data-start="{{ $item->start_time }}"
                        data-end="{{ $item->end_time }}"
                        data-purpose="{{ $item->purpose }}"
                        onclick="openEditReserveModal(this.dataset.id, this.dataset.roomId, this.dataset.date, this.dataset.start, this.dataset.end, this.dataset.purpose)"
                        class="btn btn-ghost btn-sm">
                    Edit
                </button>
                <form method="POST" action="{{ route($deleteRouteName, $item->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan peminjaman ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost-danger btn-sm">Batalkan</button>
                </form>
            </div>
        </div>
    @elseif($canFinishOwn)
        <div class="res-item-foot">
            <span class="res-foot-hint">Peminjaman sedang berlangsung hingga {{ $item->end_time }} WIB</span>
            <div class="res-foot-actions">
                <form method="POST" action="{{ route('reservations.finish', $item->id) }}" onsubmit="return confirm('Selesaikan peminjaman ini sekarang? Ruangan akan tersedia kembali untuk pengguna lain.')">
                    @csrf
                    <button type="submit" class="btn btn-approve btn-sm">Selesai</button>
                </form>
            </div>
        </div>
    @elseif($canCancelApproved)
        <div class="res-item-foot">
            <span class="res-foot-hint">Dapat dibatalkan sebelum waktu peminjaman dimulai</span>
            <div class="res-foot-actions">
                <form method="POST" action="{{ route($deleteRouteName, $item->id) }}" onsubmit="return confirm('Batalkan peminjaman yang sudah disetujui ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost-danger btn-sm">Batalkan</button>
                </form>
            </div>
        </div>
    @endif
</article>
