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
    public function __construct(
        protected \App\Services\ShipmentService $shipmentService,
        protected \App\Services\ApprovalWorkflowService $approvalWorkflow
    ) {
    }
    /**
     * Dashboard Pelanggan: Statistik & Daftar Pengajuan Pengiriman.
     */
    public function index(Request $request): View
    {
        return view('customer.dashboard', $this->getOrdersData($request));
    }

    /**
     * Halaman Daftar Pengajuan Pengiriman Pelanggan.
     */
    public function orders(Request $request): View
    {
        return view('customer.orders.index', $this->getOrdersData($request));
    }

    /**
     * Ambil data pengajuan pengiriman pelanggan beserta statistik statusnya.
     *
     * @return array<string, mixed>
     */
    private function getOrdersData(Request $request): array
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
            } elseif ($status === 'revision_needed') {
                $query->where('status', 'revision_needed');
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

        // Stats (1 query agregasi tunggal)
        $agg = \Illuminate\Support\Facades\DB::selectOne("
            SELECT
                COUNT(*) AS total_count,
                SUM(CASE WHEN co.status = 'menunggu_cs' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN co.status = 'revision_needed' THEN 1 ELSE 0 END) AS revision_count,
                SUM(CASE WHEN co.status IN ('diproses', 'booking_dibuat') THEN 1 ELSE 0 END) AS processed_count,
                SUM(CASE WHEN co.status = 'selesai' OR s.status IN ('Selesai', 'Terkirim', 'Selesai / Terkirim') THEN 1 ELSE 0 END) AS completed_count
            FROM customer_orders co
            LEFT JOIN shipments s ON s.id = co.shipment_id
            WHERE co.user_id = ?
        ", [$user->id]);

        $pendingCount   = (int) ($agg->pending_count ?? 0);
        $revisionCount  = (int) ($agg->revision_count ?? 0);
        $processedCount = (int) ($agg->processed_count ?? 0);
        $completedCount = (int) ($agg->completed_count ?? 0);
        $totalCount     = (int) ($agg->total_count ?? 0);

        return compact(
            'orders',
            'pendingCount',
            'revisionCount',
            'processedCount',
            'completedCount',
            'totalCount',
            'status',
            'search'
        );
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
            'file_penawaran'     => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
            'nomor_po'           => ['required', 'string', 'max:100'],
            'file_po'            => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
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
            'file_penawaran.max'       => 'Ukuran berkas Dokumen Penawaran maksimal 10MB.',
            'file_po.max'              => 'Ukuran berkas Dokumen PO maksimal 10MB.',
            'penerima_nama.required'   => 'Nama Konsinyee / Perusahaan Penerima wajib diisi.',
            'penerima_telepon.required'=> 'Nomor Telepon / WhatsApp penerima wajib diisi.',
            'penerima_alamat.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'penerima_provinsi.required' => 'Provinsi tujuan wajib dipilih.',
            'penerima_kota.required'     => 'Kota/Kabupaten tujuan wajib dipilih.',
            'penerima_kecamatan.required'=> 'Kecamatan tujuan wajib dipilih.',
        ]);

        $filePenawaranPath = null;
        if ($request->hasFile('file_penawaran')) {
            $filePenawaranPath = $request->file('file_penawaran')->store('documents/penawaran', 'public');
        }

        $filePoPath = null;
        if ($request->hasFile('file_po')) {
            $filePoPath = $request->file('file_po')->store('documents/po', 'public');
        }

        $order = CustomerOrder::create([
            'user_id'            => Auth::id(),
            'nomor_penawaran'    => strip_tags($validated['nomor_penawaran']),
            'file_penawaran'     => $filePenawaranPath,
            'nomor_po'           => strip_tags($validated['nomor_po']),
            'file_po'            => $filePoPath,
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

    /**
     * Form Edit Pengajuan Pengiriman oleh Pelanggan (hanya jika belum diproses ke booking).
     */
    public function editOrder(int $id): View|RedirectResponse
    {
        $order = CustomerOrder::where('user_id', Auth::id())->findOrFail($id);

        if ($order->status === 'booking_dibuat' || $order->shipment_id) {
            return redirect()->route('dashboard.customer.orders.show', $order->id)
                ->with('error', 'Pengajuan ini sudah diproses ke nomor resi resmi dan tidak dapat diubah lagi.');
        }

        $provincesList = config('wilayah.provinces', []);

        return view('customer.orders.edit', compact('order', 'provincesList'));
    }

    /**
     * Perbarui Data Pengajuan Pengiriman dari Pelanggan.
     */
    public function updateOrder(Request $request, int $id): RedirectResponse
    {
        $order = CustomerOrder::where('user_id', Auth::id())->findOrFail($id);

        if ($order->status === 'booking_dibuat' || $order->shipment_id) {
            return redirect()->route('dashboard.customer.orders.show', $order->id)
                ->with('error', 'Pengajuan ini sudah diproses dan tidak dapat diedit lagi.');
        }

        $validated = $request->validate([
            'nomor_penawaran'    => ['required', 'string', 'max:100'],
            'file_penawaran'     => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
            'nomor_po'           => ['required', 'string', 'max:100'],
            'file_po'            => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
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
        ]);

        $updateData = [
            'nomor_penawaran'    => strip_tags($validated['nomor_penawaran']),
            'nomor_po'           => strip_tags($validated['nomor_po']),
            'penerima_nama'      => strip_tags($validated['penerima_nama']),
            'penerima_pic'       => !empty($validated['penerima_pic']) ? strip_tags($validated['penerima_pic']) : null,
            'penerima_telepon'   => strip_tags($validated['penerima_telepon']),
            'penerima_alamat'    => strip_tags($validated['penerima_alamat']),
            'penerima_lat'       => $validated['penerima_lat'] ?? $order->penerima_lat,
            'penerima_lng'       => $validated['penerima_lng'] ?? $order->penerima_lng,
            'penerima_provinsi'  => strip_tags($validated['penerima_provinsi']),
            'penerima_kota'      => strip_tags($validated['penerima_kota']),
            'penerima_kecamatan' => strip_tags($validated['penerima_kecamatan']),
            'penerima_kelurahan' => !empty($validated['penerima_kelurahan']) ? strip_tags($validated['penerima_kelurahan']) : null,
            'penerima_kode_pos'  => !empty($validated['penerima_kode_pos']) ? strip_tags($validated['penerima_kode_pos']) : null,
            'catatan'            => !empty($validated['catatan']) ? strip_tags($validated['catatan']) : null,
            'status'             => 'menunggu_cs', // Kembalikan ke antrean CS setelah direvisi
        ];

        if ($request->hasFile('file_penawaran')) {
            $updateData['file_penawaran'] = $request->file('file_penawaran')->store('documents/penawaran', 'public');
        }

        if ($request->hasFile('file_po')) {
            $updateData['file_po'] = $request->file('file_po')->store('documents/po', 'public');
        }

        $order->update($updateData);

        return redirect()->route('dashboard.customer.orders.show', $order->id)
            ->with('success', "Pengajuan untuk PO {$order->nomor_po} berhasil diperbarui dan siap ditinjau kembali oleh Customer Service!");
    }

    /**
     * Batalkan Pengajuan Pengiriman oleh Pelanggan (hanya jika belum diproses ke booking).
     */
    public function destroyOrder(int $id): RedirectResponse
    {
        $order = CustomerOrder::where('user_id', Auth::id())->findOrFail($id);

        if ($order->status === 'booking_dibuat' || $order->shipment_id) {
            return redirect()->route('dashboard.customer.orders.show', $order->id)
                ->with('error', 'Pengajuan ini sudah diproses ke booking resmi dan tidak dapat dibatalkan.');
        }

        $po = $order->nomor_po;
        $order->delete();

        return redirect()->route('dashboard.customer')
            ->with('success', "Pengajuan untuk PO {$po} berhasil dibatalkan dan dihapus.");
    }

    /**
     * Menu Khusus Lacak Barang Milik Pelanggan (Internal Portal).
     */
    public function tracking(Request $request): View
    {
        $user = Auth::user();

        // Ambil semua order pelanggan yang sudah memiliki shipment_id
        $myOrders = CustomerOrder::where('user_id', $user->id)
            ->whereNotNull('shipment_id')
            ->with(['shipment.payment', 'shipment.legs', 'shipment.checkpoints'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $selectedResi = trim((string) $request->input('resi', ''));

        // Jika tidak ada resi yang dipilih via URL query, pilih order pertama secara default
        if (empty($selectedResi) && $myOrders->isNotEmpty()) {
            $selectedResi = $myOrders->first()->shipment?->no_resi ?? '';
        }

        $shipmentData = null;
        if (!empty($selectedResi)) {
            // Validasi kepemilikan: resi harus berasal dari pesanan milik pelanggan ini
            $hasAccess = $myOrders->contains(function ($ord) use ($selectedResi) {
                return $ord->shipment && $ord->shipment->no_resi === $selectedResi;
            });

            if ($hasAccess) {
                $lookup = $this->shipmentService->smartTrackingLookup($selectedResi, false);
                $shipmentData = $lookup['shipment'] ?? null;
            }
        }

        return view('customer.tracking.tracking', compact('myOrders', 'selectedResi', 'shipmentData'));
    }

    /**
     * Akses Cetak/Unduh Surat Jalan & Resi Resmi Milik Pelanggan.
     */
    public function printResi(Request $request, int $id): View|RedirectResponse
    {
        $order = CustomerOrder::where('user_id', Auth::id())
            ->whereNotNull('shipment_id')
            ->findOrFail($id);

        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $order->shipment_id,
            $request->query('rev'),
            ['items', 'creator']
        );

        return view('print.resi.resi', compact('shipment', 'revisionInfo'));
    }

    /**
     * Akses Cetak/Unduh Invoice Tagihan Milik Pelanggan.
     */
    public function printInvoice(Request $request, int $id): View|RedirectResponse
    {
        $order = CustomerOrder::where('user_id', Auth::id())
            ->whereNotNull('shipment_id')
            ->findOrFail($id);

        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $order->shipment_id,
            $request->query('rev'),
            ['items', 'payment', 'creator', 'changeRequests']
        );

        if (strtolower((string) ($shipment->billing_term ?? 'prepaid')) === 'collect') {
            abort(403, 'Invoice dengan skema penagihan Collect (ditagihkan ke Penerima) tidak tersedia untuk Pengirim.');
        }

        $isApproved = ($shipment->invoice_status ?? 'approved') === 'approved';
        $user = auth()->user();
        $isStaffApprover = $user && in_array($user->role, ['admin', 'manager']);

        // Jika invoice belum diterbitkan secara resmi:
        if (!$isApproved && !$isStaffApprover) {
            return view('print.invoice.pending-approval', compact('shipment'));
        }

        return view('print.invoice.invoice', compact('shipment', 'revisionInfo', 'isApproved', 'isStaffApprover'));
    }
}
