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
        'reviewed_at',
        'admin_notes',
        'previous_data',
        'proposed_data',
        'changed_fields',
        'approved_by_manager',
        'approved_at',
        'manager_notes',
        'status',
    ];

    protected $casts = [
        'previous_data' => 'array',
        'proposed_data' => 'array',
        'changed_fields' => 'array',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Pastikan changed_fields selalu mengembalikan array JSON yang valid
     */
    public function getChangedFieldsAttribute($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
            if (is_string($decoded)) {
                $secondDecoded = json_decode($decoded, true);
                if (is_array($secondDecoded)) {
                    return array_values($secondDecoded);
                }
            }
        }
        return [];
    }

    /**
     * Pastikan previous_data selalu mengembalikan array atau null
     */
    public function getPreviousDataAttribute($value): ?array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            if (is_string($decoded)) {
                $secondDecoded = json_decode($decoded, true);
                if (is_array($secondDecoded)) {
                    return $secondDecoded;
                }
            }
        }
        return null;
    }

    /**
     * Pastikan proposed_data selalu mengembalikan array atau null
     */
    public function getProposedDataAttribute($value): ?array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            if (is_string($decoded)) {
                $secondDecoded = json_decode($decoded, true);
                if (is_array($secondDecoded)) {
                    return $secondDecoded;
                }
            }
        }
        return null;
    }

    /**
     * Normalisasi penyimpanan changed_fields ke JSON murni
     */
    public function setChangedFieldsAttribute($value): void
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $this->attributes['changed_fields'] = json_encode(is_array($decoded) ? array_values($decoded) : []);
        } elseif (is_array($value)) {
            $this->attributes['changed_fields'] = json_encode(array_values($value));
        } else {
            $this->attributes['changed_fields'] = json_encode([]);
        }
    }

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

    /**
     * Kamus label field Shipment yang dilacak perubahannya
     */
    public static function trackedFieldLabels(): array
    {
        return [
            'pengirim_nama' => 'Nama Pengirim (Shipper)',
            'pengirim_pic' => 'PIC Pengirim',
            'pengirim_telepon' => 'Telepon Pengirim',
            'pengirim_npwp' => 'NPWP Pengirim',
            'pengirim_alamat' => 'Alamat Pengirim',
            'pengirim_provinsi' => 'Provinsi Pengirim',
            'pengirim_kota' => 'Kota Pengirim',
            'pengirim_kecamatan' => 'Kecamatan Pengirim',
            'pengirim_kelurahan' => 'Kelurahan Pengirim',
            'pengirim_kodepos' => 'Kode Pos Pengirim',
            'penerima_nama' => 'Nama Penerima (Consignee)',
            'penerima_pic' => 'PIC Penerima',
            'penerima_telepon' => 'Telepon Penerima',
            'penerima_npwp' => 'NPWP Penerima',
            'penerima_alamat' => 'Alamat Penerima',
            'penerima_provinsi' => 'Provinsi Penerima',
            'penerima_kota' => 'Kota Penerima',
            'penerima_kecamatan' => 'Kecamatan Penerima',
            'penerima_kelurahan' => 'Kelurahan Penerima',
            'penerima_kodepos' => 'Kode Pos Penerima',
            'is_vendor' => 'Penagihan Vendor',
            'vendor_nama' => 'Nama Vendor',
            'vendor_npwp' => 'NPWP Vendor',
            'vendor_pic' => 'PIC Vendor',
            'vendor_telepon' => 'Telepon Vendor',
            'vendor_alamat' => 'Alamat Vendor',
            'vendor_kota' => 'Kota Vendor',
            'no_po_pelanggan' => 'No. PO Pelanggan',
            'no_invoice_pelanggan' => 'No. Invoice Pelanggan',
            'no_bl' => 'No. B/L',
            'no_faktur_pajak' => 'No. Faktur Pajak',
            'moda_layanan' => 'Moda Layanan',
            'kota_asal' => 'Kota / Hub Asal',
            'kota_tujuan' => 'Kota / Hub Tujuan',
            'port_of_loading' => 'Port of Loading',
            'port_of_discharge' => 'Port of Discharge',
            'nama_kapal' => 'Nama Kapal / Vessel',
            'no_voyage' => 'No. Voyage',
            'ukuran_kontainer' => 'Ukuran Kontainer',
            'jumlah_kontainer' => 'Jumlah Kontainer',
            'no_kontainer' => 'No. Kontainer',
            'etd' => 'Tanggal Berangkat (ETD)',
            'eta' => 'Tanggal Tiba (ETA)',
            'tanggal_jatuh_tempo' => 'Tenggat Pembayaran',
            'total_pcs' => 'Total Koli / Pcs',
            'total_berat' => 'Total Berat (Kg)',
            'total_volume' => 'Total Volume (CBM)',
            'fasilitas_ftz' => 'Fasilitas FTZ (Bebas PPN)',
            'tarif_freight' => 'Tarif Jasa Freight',
            'jasa_dokumen' => 'Jasa Dokumen (PPJK)',
            'dpp' => 'DPP / Total Jasa',
            'ppn' => 'PPN Tagihan',
            'total_tarif' => 'Total Tagihan Invoice',
            'harga_bm' => 'Harga Barang BM',
            'persen_bm' => 'Tarif BM (%)',
            'total_bm' => 'Total BM',
            'harga_pph' => 'Harga Barang PPH',
            'persen_pph' => 'Tarif PPH (%)',
            'total_pph' => 'Total PPH',
            'harga_ppn' => 'Harga Barang PPN',
            'persen_ppn' => 'Tarif PPN (%)',
            'total_ppn' => 'Total PPN Pabean',
        ];
    }

    /**
     * Hitung daftar field yang berubah antara data lama vs data baru
     */
    public static function computeFieldDiffs(array $oldData, array $newData): array
    {
        $diffs = [];
        $numericFields = [
            'total_pcs', 'total_berat', 'total_volume', 'jumlah_kontainer',
            'tarif_freight', 'jasa_dokumen', 'dpp', 'ppn', 'total_tarif',
            'harga_bm', 'persen_bm', 'total_bm',
            'harga_pph', 'persen_pph', 'total_pph',
            'harga_ppn', 'persen_ppn', 'total_ppn',
        ];
        $dateFields = ['etd', 'eta', 'tanggal_jatuh_tempo'];

        foreach (self::trackedFieldLabels() as $field => $label) {
            if (!array_key_exists($field, $newData)) {
                continue;
            }

            $oldVal = $oldData[$field] ?? null;
            $newVal = $newData[$field] ?? null;

            if ($field === 'fasilitas_ftz' || $field === 'is_vendor') {
                $oldBool = (bool)$oldVal;
                $newBool = (bool)$newVal;
                if ($oldBool !== $newBool) {
                    $diffs[] = [
                        'field' => $field,
                        'label' => $label,
                        'old' => $oldBool ? 'Ya' : 'Tidak',
                        'new' => $newBool ? 'Ya' : 'Tidak',
                    ];
                }
                continue;
            }

            if (in_array($field, $numericFields, true)) {
                $oNum = round((float)$oldVal, 3);
                $nNum = round((float)$newVal, 3);
                if (abs($oNum - $nNum) > 0.0001) {
                    $diffs[] = [
                        'field' => $field,
                        'label' => $label,
                        'old' => (string)$oNum,
                        'new' => (string)$nNum,
                    ];
                }
                continue;
            }

            if (in_array($field, $dateFields, true)) {
                $oDate = $oldVal ? substr((string)$oldVal, 0, 10) : '';
                $nDate = $newVal ? substr((string)$newVal, 0, 10) : '';
                if ($oDate !== $nDate) {
                    $diffs[] = [
                        'field' => $field,
                        'label' => $label,
                        'old' => $oDate ?: '-',
                        'new' => $nDate ?: '-',
                    ];
                }
                continue;
            }

            $oStr = trim(strip_tags((string)$oldVal));
            $nStr = trim(strip_tags((string)$newVal));
            if ($oStr !== $nStr) {
                $diffs[] = [
                    'field' => $field,
                    'label' => $label,
                    'old' => $oStr !== '' ? (mb_strlen($oStr) > 250 ? mb_substr($oStr, 0, 247) . '...' : $oStr) : '-',
                    'new' => $nStr !== '' ? (mb_strlen($nStr) > 250 ? mb_substr($nStr, 0, 247) . '...' : $nStr) : '-',
                ];
            }
        }

        return $diffs;
    }
}
