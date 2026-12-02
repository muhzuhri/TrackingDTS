<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShipmentLeg extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'leg_order'       => 'integer',
        'origin_lat'      => 'float',
        'origin_lng'      => 'float',
        'destination_lat' => 'float',
        'destination_lng' => 'float',
        'started_at'      => 'datetime',
        'completed_at'    => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function checkpoints(): HasMany
    {
        return $this->hasMany(ShipmentCheckpoint::class, 'shipment_leg_id');
    }

    /**
     * Label representasi moda transportasi.
     */
    public function getModaLabelAttribute(): string
    {
        return match (strtolower($this->moda)) {
            'laut'  => 'Laut (Kapal)',
            'udara' => 'Udara (Pesawat)',
            default => 'Darat (Truk)',
        };
    }

    /**
     * Ikon representasi moda transportasi (Lucide / Emoji).
     */
    public function getModaIconAttribute(): string
    {
        return match (strtolower($this->moda)) {
            'laut'  => 'ship',
            'udara' => 'plane',
            default => 'truck',
        };
    }
}
