<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Shipment extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public const BATAM_FCL_ZONES = [
        'Zona 1' => [
            'label'             => 'Zona 1 — Area 1 (Batu Ampar, Pelita, Seraya, Nagoya, Sei Panas, Baloi)',
            'areas'             => 'Batu Ampar, Pelita, Seraya, Nagoya, Sei Panas, Baloi',
            'port_of_discharge' => 'Area 1 - Batu Ampar, Pelita, Seraya, Nagoya, Sei Panas, Baloi (Round Trip)',
            'rate_20'           => 1000000,
            'rate_40'           => 1150000,
        ],
        'Zona 2' => [
            'label'             => 'Zona 2 — Area 2 (Batam Center, Muka Kuning)',
            'areas'             => 'Batam Center, Muka Kuning',
            'port_of_discharge' => 'Area 2 - Batam Center, Muka Kuning (Round Trip)',
            'rate_20'           => 1300000,
            'rate_40'           => 1450000,
        ],
        'Zona 3' => [
            'label'             => 'Zona 3 — Area 3 (Sekupang, Kabil, Batu Aji, Punggur, & Tg. Uncang)',
            'areas'             => 'Sekupang, Kabil, Batu Aji, Punggur, & Tg. Uncang',
            'port_of_discharge' => 'Area 3 - Sekupang, Kabil, Batu Aji, Punggur, & Tg. Uncang (Round Trip)',
            'rate_20'           => 1850000,
            'rate_40'           => 2000000,
        ],
    ];

    protected $casts = [
        'is_vendor' => 'boolean',
        'is_batam_local' => 'boolean',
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
        'cached_route_geojson' => 'array',
        'origin_lat' => 'float',
        'origin_lng' => 'float',
        'dest_lat' => 'float',
        'dest_lng' => 'float',
        'vendor_lat' => 'float',
        'vendor_lng' => 'float',
        'pickup_at' => 'datetime',
        'pod_at' => 'datetime',
    ];

    /**
     * Relasi ke segmen rute multimodal (legs)
     */
    public function legs()
    {
        return $this->hasMany(ShipmentLeg::class)->orderBy('leg_order', 'asc');
    }

    /**
     * Relasi ke timeline riwayat checkpoints dinamis
     */
    public function checkpoints()
    {
        return $this->hasMany(ShipmentCheckpoint::class)->orderBy('happened_at', 'desc');
    }

    /**
     * Ambil segmen rute yang sedang aktif berjalan.
     */
    public function activeLeg(): ?ShipmentLeg
    {
        return $this->legs()->where('status', 'in_transit')->first()
            ?: $this->legs()->where('status', 'pending')->first();
    }

    /**
     * Relasi ke barang (items)
     */
    public function items()
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function customerOrder()
    {
        return $this->hasOne(CustomerOrder::class);
    }

    /**
     * Relasi ke pembayaran invoice klien (default untuk kompatibilitas)
     */
    public function payment()
    {
        return $this->hasOne(Payment::class)->where('invoice_type', 'client');
    }

    /**
     * Relasi ke seluruh pembayaran (klien & vendor)
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Relasi ke pembayaran khusus invoice vendor
     */
    public function vendorPayment()
    {
        return $this->hasOne(Payment::class)->where('invoice_type', 'vendor');
    }

    /**
     * Relasi ke seluruh riwayat pengiriman (termasuk log audit revisi internal)
     */
    public function history()
    {
        return $this->hasMany(ShipmentHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Relasi khusus checkpoint pergerakan fisik barang/armada untuk Lacak Resi
     */
    public function trackingHistory()
    {
        return $this->hasMany(ShipmentHistory::class)
            ->publicTracking()
            ->orderBy('created_at', 'desc');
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

    /**
     * Ambil tarif unit kontainer round trip FCL Lokal Batam berdasarkan zona dan ukuran.
     */
    public static function getBatamFclRate(?string $zona, ?string $containerSize): ?int
    {
        if (!$zona || !isset(self::BATAM_FCL_ZONES[$zona])) {
            return null;
        }

        $size = strtolower((string) $containerSize);
        if (str_contains($size, '40')) {
            return self::BATAM_FCL_ZONES[$zona]['rate_40'];
        }
        if (str_contains($size, '20')) {
            return self::BATAM_FCL_ZONES[$zona]['rate_20'];
        }

        return null;
    }

    /**
     * Ambil deskripsi Port of Discharge otomatis untuk zona Batam tertentu.
     */
    public static function getBatamZonePortOfDischarge(?string $zona): ?string
    {
        return ($zona && isset(self::BATAM_FCL_ZONES[$zona]))
            ? self::BATAM_FCL_ZONES[$zona]['port_of_discharge']
            : null;
    }

    /**
     * Format deskripsi zona Batam FCL untuk lembar cetak Commercial Invoice & Resi.
     */
    public function batamZoneInvoiceText(): ?string
    {
        if (!$this->is_batam_local || !$this->zona_batam) {
            return null;
        }

        $zoneData = self::BATAM_FCL_ZONES[$this->zona_batam] ?? null;
        $areas = $zoneData ? $zoneData['areas'] : $this->port_of_discharge;
        $qtyContainer = max(1, (int) ($this->jumlah_kontainer ?: 1));
        $sizeContainer = $this->ukuran_kontainer ?: 'Container 20 Feet';

        return "{$this->zona_batam} ({$areas}) - Round Trip, {$qtyContainer}x {$sizeContainer}";
    }
}
