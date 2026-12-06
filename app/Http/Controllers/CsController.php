<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\ChangeRequest;
use App\Models\Shipment;
use App\Models\User;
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
        $agg = Shipment::query()->selectRaw("
            COUNT(*) as total_shipments,
            COALESCE(SUM(CASE WHEN status IN ('Diproses', 'Dalam Perjalanan') THEN 1 ELSE 0 END), 0) as in_progress,
            COALESCE(SUM(CASE WHEN status = 'Terkirim' THEN 1 ELSE 0 END), 0) as delivered,
            COALESCE(SUM(CASE WHEN status = 'Booking' THEN 1 ELSE 0 END), 0) as new_booking
        ")->first();

        $stats = [
            'total_shipments' => (int) ($agg->total_shipments ?? 0),
            'in_progress'     => (int) ($agg->in_progress ?? 0),
            'delivered'       => (int) ($agg->delivered ?? 0),
            'new_booking'     => (int) ($agg->new_booking ?? 0),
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

        $query = \App\Models\CustomerOrder::with(['user:id,name,email', 'shipment:id,no_resi,status,current_step_label']);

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
        $orderAgg = \App\Models\CustomerOrder::query()->selectRaw("
            COUNT(*) as total_count,
            COALESCE(SUM(CASE WHEN status = 'menunggu_cs' THEN 1 ELSE 0 END), 0) as pending_count
        ")->first();
        $pendingCount = (int) ($orderAgg->pending_count ?? 0);
        $totalCount = (int) ($orderAgg->total_count ?? 0);

        return view('cs.customer-orders.customer-orders', compact('orders', 'pendingCount', 'totalCount', 'status', 'search'));
    }

    /**
     * Menu: Minta Revisi Dokumen / Pengajuan kepada Pelanggan.
     */
    public function requestOrderRevision(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'cs_notes' => ['required', 'string', 'max:1000'],
        ], [
            'cs_notes.required' => 'Catatan alasan revisi wajib diisi untuk pelanggan.',
        ]);

        $order = \App\Models\CustomerOrder::findOrFail($id);
        if ($order->status === 'booking_dibuat' || $order->shipment_id) {
            return redirect()->back()->with('error', 'Pengajuan ini sudah diproses ke booking resmi dan tidak dapat diminta revisi.');
        }

        $order->update([
            'status'   => 'revision_needed',
            'cs_notes' => strip_tags($request->input('cs_notes')),
        ]);

        return redirect()->route('dashboard.cs.customer-orders')
            ->with('success', "Permintaan revisi berhasil dikirim ke pelanggan untuk PO: {$order->nomor_po}.");
    }

    /**
     * Menu 2: Simpan Booking Baru melalui ShipmentService (DB Transaction).
     */
    public function storeBooking(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $data = $request->validated();

            // Simpan file penawaran jika diunggah oleh CS
            if ($request->hasFile('file_penawaran')) {
                $data['file_penawaran'] = $request->file('file_penawaran')->store('documents/penawaran', 'public');
            }

            // Simpan file PO jika diunggah oleh CS
            if ($request->hasFile('file_po_pelanggan')) {
                $data['file_po_pelanggan'] = $request->file('file_po_pelanggan')->store('documents/po', 'public');
            }

            // Jika berasal dari customer order dan CS belum upload file baru, wariskan dokumen dari pelanggan
            if (!empty($data['customer_order_id'])) {
                $prefillOrder = \App\Models\CustomerOrder::find($data['customer_order_id']);
                if ($prefillOrder) {
                    if (empty($data['file_penawaran']) && !empty($prefillOrder->file_penawaran)) {
                        $data['file_penawaran'] = $prefillOrder->file_penawaran;
                    }
                    if (empty($data['file_po_pelanggan']) && !empty($prefillOrder->file_po)) {
                        $data['file_po_pelanggan'] = $prefillOrder->file_po;
                    }
                }
            }

            $shipment = $this->shipmentService->createBooking($data);

            return redirect()->route('dashboard.cs.shipments')
                ->with('success', "Booking baru berhasil disimpan! No. Resi resmi: {$shipment->no_resi}. Dokumen Resi & Pajak siap dicetak, dan pengajuan Commercial Invoice diteruskan ke Admin Operasional untuk verifikasi penagihan.");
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
     * Tambah Checkpoint / Update Status Pelacakan Kargo (Multimodal & Foto Awal/Akhir).
     */
    public function storeCheckpoint(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'macro_status'   => 'required|string|max:100',
            'title'          => 'required|string|max:255',
            'location_name'  => 'required|string|max:255',
            'description'    => 'nullable|string|max:1000',
            'active_leg_id'  => 'nullable|integer',
            'pickup_photo'   => 'nullable|image|mimes:jpeg,png,jpg,webp|mimetypes:image/jpeg,image/png,image/webp|max:10240',
            'pod_photo'      => 'nullable|image|mimes:jpeg,png,jpg,webp|mimetypes:image/jpeg,image/png,image/webp|max:10240',
            'pod_penerima'   => 'nullable|string|max:150',
            'happened_at'    => 'nullable|date',
        ]);

        try {
            $actor = auth()->user()?->name ?: 'Customer Service (DTS)';
            $this->shipmentService->addCheckpoint($id, $validated, $actor);

            return redirect()->back()->with('success', 'Checkpoint aktivitas pelacakan kargo berhasil diperbarui!');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui checkpoint: ' . $e->getMessage());
        }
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

    /**
     * Menu: Verifikasi & Pengajuan Pendaftaran Akun Pelanggan oleh CS.
     */
    public function customerApprovals(Request $request): View
    {
        $status = $request->input('status', 'pending');
        $search = $request->input('search');

        $query = User::whereIn('role', ['customer', 'pelanggan']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $customers = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $pendingCsCount = User::whereIn('role', ['customer', 'pelanggan'])->where('status', 'pending')->count();
        $pendingManagerCount = User::whereIn('role', ['customer', 'pelanggan'])->where('status', 'pending_manager')->count();
        $approvedCount = User::whereIn('role', ['customer', 'pelanggan'])->where('status', 'approved')->count();
        $rejectedCount = User::whereIn('role', ['customer', 'pelanggan'])->where('status', 'rejected')->count();
        $totalCount = User::whereIn('role', ['customer', 'pelanggan'])->count();

        return view('cs.customer-approvals.customer-approvals', compact(
            'customers',
            'pendingCsCount',
            'pendingManagerCount',
            'approvedCount',
            'rejectedCount',
            'totalCount',
            'status',
            'search'
        ));
    }

    /**
     * CS Mengajukan Pendaftaran Akun Pelanggan ke General Manager.
     */
    public function forwardCustomerToManager(Request $request, int $id): RedirectResponse
    {
        $user = User::whereIn('role', ['customer', 'pelanggan'])->findOrFail($id);
        $user->update([
            'status' => 'pending_manager',
        ]);

        return redirect()->back()->with('success', "Akun pelanggan {$user->name} ({$user->email}) berhasil diverifikasi CS dan diajukan ke General Manager untuk konfirmasi persetujuan akhir!");
    }

    /**
     * CS Menolak Pendaftaran Akun Pelanggan (Spam / Tidak Valid).
     */
    public function rejectCustomerByCs(Request $request, int $id): RedirectResponse
    {
        $user = User::whereIn('role', ['customer', 'pelanggan'])->findOrFail($id);
        $user->update([
            'status' => 'rejected',
            'is_active' => false,
        ]);

        return redirect()->back()->with('success', "Pendaftaran akun pelanggan {$user->name} ({$user->email}) telah ditolak.");
    }
}
