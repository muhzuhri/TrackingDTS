<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\ChangeRequest;
use App\Models\Shipment;
use App\Services\ApprovalWorkflowService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CsController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected ApprovalWorkflowService $approvalWorkflow
    ) {
    }

    /**
     * Menu 1: Dashboard Utama Customer Service.
     */
    public function index(): View
    {
        $stats = [
            'total_shipments' => Shipment::count(),
            'in_progress'     => Shipment::whereIn('status', ['Diproses', 'Dalam Perjalanan'])->count(),
            'delivered'       => Shipment::where('status', 'Terkirim')->count(),
            'new_booking'     => Shipment::where('status', 'Booking')->count(),
        ];

        $recentShipments = Shipment::with(['items', 'payment'])->latest()->take(10)->get();

        return view('cs.dashboard.dashboard', compact('stats', 'recentShipments'));
    }

    /**
     * Menu 2: Tampilkan Formulir Input Booking Baru.
     */
    public function createBooking(Request $request): View
    {
        $nextResi = $this->shipmentService->generateNoResi();
        $provincesList = config('wilayah.provinces', []);

        $prefillOrder = null;
        if ($request->has('from_order')) {
            $prefillOrder = \App\Models\CustomerOrder::with('user')->find($request->input('from_order'));
        }

        return view('cs.input-booking.input-booking', compact('nextResi', 'provincesList', 'prefillOrder'));
    }

    /**
     * Menu: Daftar Pengajuan dari Pelanggan.
     */
    public function customerOrders(Request $request): View
    {
        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $query = \App\Models\CustomerOrder::with(['user', 'shipment']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_penawaran', 'like', "%{$search}%")
                  ->orWhere('nomor_po', 'like', "%{$search}%")
                  ->orWhere('penerima_nama', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(15);
        $pendingCount = \App\Models\CustomerOrder::where('status', 'menunggu_cs')->count();
        $totalCount = \App\Models\CustomerOrder::count();

        return view('cs.customer-orders.customer-orders', compact('orders', 'pendingCount', 'totalCount', 'status', 'search'));
    }

    /**
     * Menu 2: Simpan Booking Baru melalui ShipmentService (DB Transaction).
     */
    public function storeBooking(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $shipment = $this->shipmentService->createBooking($request->all());

            return redirect()->route('dashboard.cs.shipments')
                ->with('success', "Booking baru berhasil disimpan! No. Resi resmi: {$shipment->no_resi}. Menyiapkan dokumen...");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan booking: ' . $e->getMessage());
        }
    }

    /**
     * Menu 3: Lacak Resi Internal CS.
     */
    public function tracking(Request $request): View
    {
        $search = trim((string) ($request->input('resi') ?: $request->input('q') ?: ''));
        $result = $this->shipmentService->smartTrackingLookup($search, false);

        return view('cs.lacak-resi.lacak-resi', [
            'shipment'       => $result['shipment'],
            'search'         => $search,
            'sampleResiList' => $result['sampleResiList'],
            'trackingNumber' => $result['trackingNumber'],
        ]);
    }

    /**
     * Menu 4: Daftar Pengiriman Lengkap (Filter & Paginasi).
     */
    public function shipments(Request $request): View
    {
        $shipments = $this->shipmentService->paginateForCs($request->only(['q', 'status']));

        return view('cs.pengiriman.pengiriman', compact('shipments'));
    }

    /**
     * Edit Pengiriman (terkunci untuk CS — wajib lewat alur Pengajuan Perubahan).
     */
    public function editShipment($id): never
    {
        abort(403, 'Akses Ditolak. Data pengiriman telah terkunci permanen bagi Customer Service. Silakan gunakan tombol Ajukan Perubahan untuk diteruskan ke Admin & Manager.');
    }

    /**
     * Update Pengiriman (terkunci untuk CS).
     */
    public function updateShipment(Request $request, $id): never
    {
        abort(403, 'Akses Ditolak. Customer Service tidak memiliki otoritas mengubah data pengiriman secara langsung. Silakan gunakan alur Pengajuan Perubahan.');
    }

    /**
     * Hapus Pengiriman (terkunci untuk CS).
     */
    public function destroyShipment($id): never
    {
        abort(403, 'Akses Ditolak. Customer Service tidak diizinkan menghapus data pengiriman secara langsung. Silakan ajukan permohonan pembatalan/hapus kargo.');
    }

    /**
     * Update Nominal Invoice (terkunci untuk CS).
     */
    public function updatePrice(Request $request, $id): never
    {
        abort(403, 'Akses Ditolak. Perubahan nominal tarif tagihan wajib diajukan melalui persetujuan berjenjang Admin & Manager.');
    }

    /**
     * Menu 5: Ajukan Perubahan Data atau Pembatalan Booking oleh CS.
     */
    public function storeChangeRequest(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'cs_request_type' => 'required|in:update,delete',
            'cs_message'      => 'required|string|max:2000',
        ]);

        $changeRequest = $this->approvalWorkflow->submitChangeRequest($id, $validated);
        $noResi = $changeRequest->shipment?->no_resi ?? '-';

        return redirect()->back()
            ->with('success', "Pengajuan perubahan untuk Resi {$noResi} berhasil dikirim ke Admin Operasional untuk diverifikasi!");
    }

    /**
     * Menu 5: Daftar & Status Pengajuan Perubahan CS.
     */
    public function changeRequests(): View
    {
        $changeRequests = ChangeRequest::with([
            'shipment.items',
            'shipment.payment',
            'shipment.creator',
            'requester',
            'reviewer',
            'approver',
        ])
            ->latest()
            ->paginate(10);

        return view('cs.pengajuan-perubahan.pengajuan-perubahan', compact('changeRequests'));
    }
}
