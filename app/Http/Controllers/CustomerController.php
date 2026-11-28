<?php

namespace App\Http\Controllers;

use App\Models\CustomerOrder;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Dashboard Pelanggan: Statistik & Daftar Pengajuan Pengiriman.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $query = CustomerOrder::where('user_id', $user->id)
            ->with(['shipment.payment', 'shipment.trackingHistory']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_penawaran', 'like', "%{$search}%")
                  ->orWhere('nomor_po', 'like', "%{$search}%")
                  ->orWhere('penerima_nama', 'like', "%{$search}%")
                  ->orWhereHas('shipment', function ($sq) use ($search) {
                      $sq->where('no_resi', 'like', "%{$search}%");
                  });
            });
        }

        if ($status && $status !== 'all') {
            if ($status === 'menunggu_cs') {
                $query->where('status', 'menunggu_cs');
            } elseif ($status === 'diproses') {
                $query->whereIn('status', ['diproses', 'booking_dibuat']);
            } elseif ($status === 'selesai') {
                $query->where(function ($q) {
                    $q->where('status', 'selesai')
                      ->orWhereHas('shipment', function ($sq) {
                          $sq->whereIn('status', ['Selesai', 'Terkirim', 'Selesai / Terkirim']);
                      });
                });
            }
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(10);

        // Stats
        $pendingCount = CustomerOrder::where('user_id', $user->id)->where('status', 'menunggu_cs')->count();
        $processedCount = CustomerOrder::where('user_id', $user->id)->whereIn('status', ['diproses', 'booking_dibuat'])->count();
        $completedCount = CustomerOrder::where('user_id', $user->id)
            ->where(function ($q) {
                $q->where('status', 'selesai')
                  ->orWhereHas('shipment', function ($sq) {
                      $sq->whereIn('status', ['Selesai', 'Terkirim', 'Selesai / Terkirim']);
                  });
            })->count();
        $totalCount = CustomerOrder::where('user_id', $user->id)->count();

        return view('customer.dashboard', compact(
            'orders',
            'pendingCount',
            'processedCount',
            'completedCount',
            'totalCount',
            'status',
            'search'
        ));
    }

    /**
     * Form Pengajuan Pengiriman Baru oleh Pelanggan.
     */
    public function createOrder(): View
    {
        $provincesList = config('wilayah.provinces', []);

        return view('customer.orders.create', compact('provincesList'));
    }

    /**
     * Simpan Pengajuan Pengiriman Baru dari Pelanggan.
     */
    public function storeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_penawaran'    => ['required', 'string', 'max:100'],
            'nomor_po'           => ['required', 'string', 'max:100'],
            'penerima_nama'      => ['required', 'string', 'max:255'],
            'penerima_pic'       => ['nullable', 'string', 'max:255'],
            'penerima_telepon'   => ['required', 'string', 'max:50'],
            'penerima_alamat'    => ['required', 'string'],
            'penerima_lat'       => ['nullable', 'numeric'],
            'penerima_lng'       => ['nullable', 'numeric'],
            'penerima_provinsi'  => ['required', 'string', 'max:100'],
            'penerima_kota'      => ['required', 'string', 'max:100'],
            'penerima_kecamatan' => ['required', 'string', 'max:100'],
            'penerima_kelurahan' => ['nullable', 'string', 'max:100'],
            'penerima_kode_pos'  => ['nullable', 'string', 'max:10'],
            'catatan'            => ['nullable', 'string'],
        ], [
            'nomor_penawaran.required' => 'Nomor Penawaran wajib diisi sesuai penawaran dari DTS.',
            'nomor_po.required'        => 'Nomor PO (Purchase Order) wajib diisi.',
            'penerima_nama.required'   => 'Nama Konsinyee / Perusahaan Penerima wajib diisi.',
            'penerima_telepon.required'=> 'Nomor Telepon / WhatsApp penerima wajib diisi.',
            'penerima_alamat.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'penerima_provinsi.required' => 'Provinsi tujuan wajib dipilih.',
            'penerima_kota.required'     => 'Kota/Kabupaten tujuan wajib dipilih.',
            'penerima_kecamatan.required'=> 'Kecamatan tujuan wajib dipilih.',
        ]);

        $order = CustomerOrder::create([
            'user_id'            => Auth::id(),
            'nomor_penawaran'    => strip_tags($validated['nomor_penawaran']),
            'nomor_po'           => strip_tags($validated['nomor_po']),
            'penerima_nama'      => strip_tags($validated['penerima_nama']),
            'penerima_pic'       => !empty($validated['penerima_pic']) ? strip_tags($validated['penerima_pic']) : null,
            'penerima_telepon'   => strip_tags($validated['penerima_telepon']),
            'penerima_alamat'    => strip_tags($validated['penerima_alamat']),
            'penerima_lat'       => $validated['penerima_lat'] ?? null,
            'penerima_lng'       => $validated['penerima_lng'] ?? null,
            'penerima_provinsi'  => strip_tags($validated['penerima_provinsi']),
            'penerima_kota'      => strip_tags($validated['penerima_kota']),
            'penerima_kecamatan' => strip_tags($validated['penerima_kecamatan']),
            'penerima_kelurahan' => !empty($validated['penerima_kelurahan']) ? strip_tags($validated['penerima_kelurahan']) : null,
            'penerima_kode_pos'  => !empty($validated['penerima_kode_pos']) ? strip_tags($validated['penerima_kode_pos']) : null,
            'catatan'            => !empty($validated['catatan']) ? strip_tags($validated['catatan']) : null,
            'status'             => 'menunggu_cs',
        ]);

        return redirect()->route('dashboard.customer')
            ->with('success', "Pengajuan pengiriman untuk PO: {$order->nomor_po} berhasil dikirim! Tim Customer Service DTS akan memproses pembuatan Booking & Nomor Resi.");
    }

    /**
     * Detail Pengajuan & Lacak Status Pengiriman untuk Pelanggan.
     */
    public function showOrder(int $id): View
    {
        $order = CustomerOrder::where('user_id', Auth::id())
            ->with(['shipment.payment', 'shipment.trackingHistory', 'shipment.items'])
            ->findOrFail($id);

        return view('customer.orders.show', compact('order'));
    }
}
