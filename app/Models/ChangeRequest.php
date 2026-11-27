<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeRequest extends Model
{
    use HasFactory;

    protected $table = 'change_requests';

    protected $fillable = [
        'shipment_id',
        'requested_by_cs',
        'cs_request_type',
        'cs_message',
        'reviewed_by_admin',
        'admin_notes',
        'proposed_data',
        'approved_by_manager',
        'manager_notes',
        'status',
    ];

    protected $casts = [
        'proposed_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relasi ke data Shipment
     */
    public function shipment()
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    /**
     * Akun CS pemohon perubahan
     */
    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by_cs');
    }

    /**
     * Akun Admin pemeriksa/pengusul draft
     */
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by_admin');
    }

    /**
     * Akun Manager pemutus persetujuan
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by_manager');
    }

    /**
     * Helper status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending_admin' => 'Menunggu Admin',
            'pending_manager' => 'Menunggu Manager',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }
}
