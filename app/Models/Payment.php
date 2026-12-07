<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'invoice_type',
        'no_invoice',
        'jumlah',
        'dp_amount',
        'dp_percentage',
        'status_pembayaran',
        'metode_pembayaran',
        'bukti_pembayaran',
        'tanggal_pembayaran',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'tanggal_pembayaran' => 'datetime',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function getNoInvoiceAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }
        $resi = optional($this->shipment)->no_resi;
        return $resi ? str_replace('DTS-', 'INV-', $resi) : ('INV-DTS-' . str_pad($this->id, 5, '0', STR_PAD_LEFT));
    }

    public function getTotalTagihanAttribute()
    {
        return $this->jumlah;
    }
}
