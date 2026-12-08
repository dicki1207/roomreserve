<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'room_id',
        'requester_id',
        'purpose',
        'reservation_date',
        'start_time',
        'end_time',
        'status',
        'submitted_at',
    ];

    /**
     * Relasi ERD 2: Many-to-One (N:1) — PENGAJUAN_PEMINJAMAN (N) -> Untuk -> (1) RUANGAN
     */
    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * Relasi ERD 2: Many-to-One (N:1) — PENGAJUAN_PEMINJAMAN (N) -> Diajukan Oleh -> (1) PENGGUNA
     */
    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * Relasi ERD 4: One-to-One (1 : 0..1) — PENGAJUAN_PEMINJAMAN (1) -> Memiliki -> (0..1) PERSETUJUAN
     * Satu pengajuan memiliki maksimal satu persetujuan akhir.
     */
    public function approval()
    {
        return $this->hasOne(Approval::class, 'reservation_id');
    }

    /**
     * Status yang menandakan ruangan memang dipakai pada tanggal terkait (untuk kalender & riwayat).
     *
     * @return array<int, string>
     */
    public static function occupiedStatuses(): array
    {
        return ['DISETUJUI', 'SELESAI'];
    }

    /**
     * Tandai SELESAI semua peminjaman DISETUJUI yang jam selesainya sudah terlewat.
     */
    public static function syncFinished(?Carbon $now = null): int
    {
        $now ??= now();

        return static::where('status', 'DISETUJUI')
            ->where(function ($query) use ($now) {
                $query->where('reservation_date', '<', $now->format('Y-m-d'))
                    ->orWhere(function ($sameDay) use ($now) {
                        $sameDay->where('reservation_date', $now->format('Y-m-d'))
                            ->where('end_time', '<=', $now->format('H:i'));
                    });
            })
            ->update(['status' => 'SELESAI']);
    }

    /**
     * Apakah jam mulai peminjaman sudah terlewat dari waktu sekarang.
     */
    public function hasStarted(?Carbon $now = null): bool
    {
        $now ??= now();

        return $this->reservation_date < $now->format('Y-m-d')
            || ($this->reservation_date === $now->format('Y-m-d') && $this->start_time <= $now->format('H:i'));
    }

    /**
     * Apakah peminjaman disetujui yang sedang berlangsung saat ini.
     */
    public function isInProgress(?Carbon $now = null): bool
    {
        $now ??= now();

        return $this->status === 'DISETUJUI'
            && $this->reservation_date === $now->format('Y-m-d')
            && $this->start_time <= $now->format('H:i')
            && $this->end_time > $now->format('H:i');
    }
}
