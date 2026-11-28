<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentHistory extends Model
{
    use HasFactory;

    public const INTERNAL_AUDIT_STATUSES = [
        'Pengajuan Perubahan Data',
        'Pengajuan Pembatalan Booking',
        'Diverifikasi Admin & Menunggu Manager',
        'Perubahan Data Disetujui Manager',
        'Pengajuan Ditolak Manager',
    ];

    protected $table = 'shipment_history';
    protected $guarded = ['id'];

    protected $casts = [
        'is_internal_audit' => 'boolean',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function getPetugasAttribute()
    {
        return $this->updated_by;
    }

    /**
     * Scope khusus checkpoint pergerakan barang/armada (mengecualikan log audit revisi internal).
     */
    public function scopePublicTracking($query)
    {
        return $query->where('is_internal_audit', false)
            ->whereNotIn('status', self::INTERNAL_AUDIT_STATUSES);
    }

    /**
     * Deteksi apakah entri riwayat ini merupakan log alur audit revisi internal (CS/Admin/Manager).
     */
    public function isInternalAuditEntry(): bool
    {
        if ($this->is_internal_audit) {
            return true;
        }

        if (in_array($this->status, self::INTERNAL_AUDIT_STATUSES, true)) {
            return true;
        }

        $desc = (string) $this->keterangan;

        return str_starts_with($desc, 'Tiket #')
            || str_starts_with($desc, 'Admin memverifikasi')
            || str_starts_with($desc, 'Manager menyetujui')
            || str_starts_with($desc, 'Manager menolak');
    }
}
