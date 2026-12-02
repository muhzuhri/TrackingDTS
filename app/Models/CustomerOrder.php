<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shipment_id',
        'nomor_penawaran',
        'file_penawaran',
        'nomor_po',
        'file_po',
        'penerima_nama',
        'penerima_pic',
        'penerima_telepon',
        'penerima_alamat',
        'penerima_lat',
        'penerima_lng',
        'penerima_provinsi',
        'penerima_kota',
        'penerima_kecamatan',
        'penerima_kelurahan',
        'penerima_kode_pos',
        'catatan',
        'cs_notes',
        'status',
    ];

    protected $casts = [
        'penerima_lat' => 'float',
        'penerima_lng' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function scopeMenungguCs($query)
    {
        return $query->where('status', 'menunggu_cs');
    }

    public function scopeDiproses($query)
    {
        return $query->where('status', 'diproses')->orWhere('status', 'booking_dibuat');
    }
}
