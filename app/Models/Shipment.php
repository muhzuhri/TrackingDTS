<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Shipment extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_vendor' => 'boolean',
        'tanggal_rencana' => 'date',
        'etd' => 'date',
        'eta' => 'date',
        'tanggal_jatuh_tempo' => 'date',
        'fasilitas_ftz' => 'boolean',
        'dpp' => 'decimal:2',
        'ppn' => 'decimal:2',
        'total_berat' => 'decimal:2',
        'total_volume' => 'decimal:3',
        'total_tarif' => 'decimal:2',
    ];

    /**
     * Relasi ke barang (items)
     */
    public function items()
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Relasi ke pembayaran
     */
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Relasi ke riwayat pelacakan (history)
     */
    public function history()
    {
        return $this->hasMany(ShipmentHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Relasi ke dokumen pengiriman
     */
    public function documents()
    {
        return $this->hasMany(ShipmentDocument::class)->orderBy('created_at', 'desc');
    }

    /**
     * Relasi ke pengajuan perubahan data (Change Requests)
     */
    public function changeRequests()
    {
        return $this->hasMany(ChangeRequest::class, 'shipment_id')->orderBy('created_at', 'desc');
    }

    /**
     * Relasi ke pembuat (user)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate Nomor Resi Otomatis format DTS-01MMYYYY### (contoh: DTS-01112026001)
     */
    public static function generateNoResi(): string
    {
        $now = Carbon::now();
        $prefix = 'DTS-01' . $now->format('mY'); // misal: DTS-01112026

        $latestShipment = self::where('no_resi', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latestShipment) {
            $lastNumber = intval(substr($latestShipment->no_resi, -3));
            $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '001';
        }

        return $prefix . $nextNumber;
    }
}
