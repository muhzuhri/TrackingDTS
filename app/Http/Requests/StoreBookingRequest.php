<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna berwenang mengajukan booking baru.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi flag boolean dari input formulir sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        foreach (['is_vendor', 'is_batam_local', 'fasilitas_ftz', 'with_container'] as $flag) {
            if ($this->has($flag)) {
                $this->merge([$flag => $this->boolean($flag)]);
            }
        }
    }

    /**
     * Aturan validasi input booking kargo B2B & FTZ Customer Service.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pengirim_nama'        => 'required|string|max:255',
            'pengirim_telepon'     => 'required|string|max:50',
            'pengirim_alamat'      => 'required|string',
            'pengirim_npwp'        => 'nullable|string|max:50',
            'pengirim_pic'         => 'nullable|string|max:100',
            'pengirim_provinsi'    => 'nullable|string|max:100',
            'pengirim_kota'        => 'nullable|string|max:100',
            'pengirim_kecamatan'   => 'nullable|string|max:100',
            'pengirim_kelurahan'   => 'nullable|string|max:100',
            'pengirim_kodepos'     => 'nullable|string|max:20',
            'origin_lat'           => 'nullable|numeric',
            'origin_lng'           => 'nullable|numeric',

            'penerima_nama'        => 'required|string|max:255',
            'penerima_telepon'     => 'required|string|max:50',
            'penerima_alamat'      => 'required|string',
            'penerima_npwp'        => 'nullable|string|max:50',
            'penerima_pic'         => 'nullable|string|max:100',
            'penerima_provinsi'    => 'nullable|string|max:100',
            'penerima_kota'        => 'nullable|string|max:100',
            'penerima_kecamatan'   => 'nullable|string|max:100',
            'penerima_kelurahan'   => 'nullable|string|max:100',
            'penerima_kodepos'     => 'nullable|string|max:20',
            'dest_lat'             => 'nullable|numeric',
            'dest_lng'             => 'nullable|numeric',

            'moda_layanan'         => 'required|string',
            'kota_asal'            => 'required|string',
            'kota_tujuan'          => 'required|string',
            'port_of_loading'      => 'nullable|string|max:150',
            'port_of_discharge'    => 'nullable|string|max:150',
            'nama_kapal'           => 'nullable|string|max:150',
            'no_voyage'            => 'nullable|string|max:100',
            'no_bl'                => 'nullable|string|max:100',
            'freight_terms'        => 'nullable|string|max:100',
            'etd'                  => 'required|date',
            'eta'                  => 'required|date',
            'tanggal_rencana'      => 'nullable|date',
            'tanggal_jatuh_tempo'  => 'required|date',
            'sistem_pembayaran'    => 'nullable|string|max:100',
            'dp_target'            => 'nullable|in:pengirim,penerima,vendor',
            'dp_percentage'        => 'nullable|numeric|min:0|max:100',
            'dp_amount'            => 'nullable|numeric|min:0',

            'no_po_pelanggan'      => 'nullable|string|max:100',
            'nomor_penawaran'      => 'nullable|string|max:100',
            'file_penawaran'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:10240',
            'file_po_pelanggan'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:10240',
            'no_sipdec'            => 'nullable|string|max:100',
            'no_surat_dishub'      => 'nullable|string|max:100',
            'no_sppb'              => 'nullable|string|max:100',
            'invoice_bill_to'      => 'required|in:pengirim,penerima,vendor',
            'customer_order_id'    => 'nullable|integer',
            'no_invoice_pelanggan' => 'nullable|string|max:100',
            'no_faktur_pajak'      => 'nullable|string|max:100',
            'fasilitas_ftz'        => 'nullable|boolean',
            'with_container'       => 'nullable|boolean',
            'transit_points'       => 'nullable',
            'final_leg_moda'       => 'nullable|string',

            'total_tarif'          => 'nullable|numeric|min:0',
            'dpp'                  => 'nullable|numeric|min:0',
            'ppn'                  => 'nullable|numeric|min:0',
            'jenis_pajak'          => 'nullable|string|max:50',
            'harga_bm'             => 'nullable|numeric|min:0',
            'harga_pph'            => 'nullable|numeric|min:0',
            'harga_ppn'            => 'nullable|numeric|min:0',
            'persen_bm'            => 'nullable|numeric|min:0',
            'persen_ppn'           => 'nullable|numeric|min:0',
            'persen_pph'           => 'nullable|numeric|min:0',
            'total_bm'             => 'nullable|numeric|min:0',
            'total_pph'            => 'nullable|numeric|min:0',
            'total_ppn'            => 'nullable|numeric|min:0',
            'nilai_pajak_bm'       => 'nullable|numeric|min:0',
            'nilai_pajak_pph'      => 'nullable|numeric|min:0',
            'nilai_pajak_ppn'      => 'nullable|numeric|min:0',
            'tarif_freight'        => 'nullable|numeric|min:0',
            'jasa_dokumen'         => 'nullable|numeric|min:0',
            'biaya_bl'             => 'nullable|numeric|min:0',
            'jasa_dokumen_qty'     => 'nullable|integer|min:0',
            'jenis_dokumen'        => 'nullable|in:PPFTZ 01,PPFTZ 02,PPFTZ 03',

            'items'                => 'required|array|min:1',
            'items.*.deskripsi'    => 'required|string|max:255',
            'items.*.jenis_barang' => 'nullable|string|max:50',
            'items.*.dg_class'     => 'nullable|string|max:100',
            'items.*.hs_code'      => 'nullable|string|max:50',
            'items.*.qty'          => 'nullable|integer|min:1',
            'items.*.qty_unit'     => 'nullable|integer|min:0',
            'items.*.qty_pkg'      => 'nullable|integer|min:0',
            'items.*.jenis_kemasan'=> 'nullable|string|max:50',
            'items.*.panjang'      => 'nullable|numeric|min:0',
            'items.*.lebar'        => 'nullable|numeric|min:0',
            'items.*.tinggi'       => 'nullable|numeric|min:0',
            'items.*.berat'        => 'nullable|numeric|min:0',
            'items.*.shipping_marks' => 'nullable|string|max:255',

            'is_vendor'            => 'nullable|boolean',
            'is_batam_local'       => 'nullable|boolean',
            'zona_batam'           => 'nullable|string|max:150|in:Zona 1,Zona 2,Zona 3',
            'vendor_nama'          => 'required_if:is_vendor,1|nullable|string|max:255',
            'vendor_telepon'       => 'nullable|string|max:50',
            'vendor_alamat'        => 'nullable|string',
            'vendor_npwp'          => 'nullable|string|max:50',
            'vendor_pic'           => 'nullable|string|max:100',
            'vendor_provinsi'      => 'nullable|string|max:100',
            'vendor_kota'          => 'nullable|string|max:100',
            'vendor_kecamatan'     => 'nullable|string|max:100',
            'vendor_kelurahan'     => 'nullable|string|max:100',
            'vendor_kodepos'       => 'nullable|string|max:20',

            'no_kontainer'         => 'nullable|string',
            'ukuran_kontainer'     => 'nullable|string|max:100',
            'jumlah_kontainer'     => 'nullable|integer|min:0',
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vendor_nama.required_if'     => 'Nama vendor wajib diisi apabila penagihan melalui vendor/third-party aktif.',
            'items.required'              => 'Minimal harus terdapat 1 rincian barang pada booking kargo.',
            'items.*.deskripsi.required'  => 'Deskripsi barang pada setiap baris wajib diisi.',
        ];
    }
}
