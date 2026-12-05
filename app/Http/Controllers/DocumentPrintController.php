<?php

namespace App\Http\Controllers;

use App\Models\CustomerOrder;
use App\Models\Shipment;
use App\Services\ApprovalWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DocumentPrintController extends Controller
{
    public function __construct(protected ApprovalWorkflowService $approvalWorkflow)
    {
    }

    /**
     * Cetak Resi / Surat Jalan (mendukung pratinjau arsip revisi ?rev={id}).
     */
    public function printResi(Request $request, int $id): Response
    {
        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'creator']
        );

        $this->authorizeCustomerShipment($shipment);

        $filename = 'Resi-' . ($shipment->no_resi ?? $id) . '.pdf';

        return $this->renderPdfResponse($request, 'print.resi.resi', compact('shipment', 'revisionInfo'), $filename);
    }

    /**
     * Cetak Commercial Invoice (mendukung pratinjau arsip revisi ?rev={id}).
     * Memeriksa alur approval berjenjang (CS -> Admin -> Manager) sebelum penerbitan resmi.
     */
    public function printInvoice(Request $request, int $id): View|Response
    {
        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'payment', 'creator', 'changeRequests']
        );

        $this->authorizeCustomerShipment($shipment, requirePrepaidForCustomer: true);

        $isApproved = ($shipment->invoice_status ?? 'approved') === 'approved';
        $user = auth()->user();
        $isStaffApprover = $user && in_array($user->role, ['admin', 'manager']);

        // Jika invoice belum approved dan pengakses bukan staf verifikator/approver:
        if (!$isApproved && !$isStaffApprover) {
            return view('print.invoice.pending-approval', compact('shipment'));
        }

        $billTo = $request->query('bill_to') === 'vendor' ? 'Vendor' : 'Klien';
        $filename = "Invoice-{$billTo}-" . ($shipment->no_resi ?? $id) . '.pdf';

        return $this->renderPdfResponse($request, 'print.invoice.invoice', compact('shipment', 'revisionInfo', 'isApproved', 'isStaffApprover'), $filename);
    }

    /**
     * Cetak Lembar Pungutan Kepabeanan & Pajak Pabean (BM, PPH, PPN).
     * Hanya dapat diakses oleh staf internal (CS, Admin, Manager).
     */
    public function printCustoms(Request $request, int $id): Response
    {
        $user = auth()->user();
        if (!$user || !in_array($user->role, ['cs', 'admin', 'manager'], true)) {
            abort(403, 'Dokumen kepabeanan hanya dapat diakses oleh staf internal.');
        }

        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'payment', 'creator']
        );

        $filename = 'Kepabeanan-' . ($shipment->no_resi ?? $id) . '.pdf';

        return $this->renderPdfResponse($request, 'print.kepabeanan.kepabeanan', compact('shipment', 'revisionInfo'), $filename);
    }

    /**
     * Render view Blade menjadi stream/download PDF A4 via DomPDF.
     *
     * @param  array<string, mixed>  $data
     */
    protected function renderPdfResponse(Request $request, string $view, array $data, string $filename): Response
    {
        if (!extension_loaded('gd')) {
            return response()->view($view, array_merge($data, ['isPdfRender' => false]));
        }

        $pdf = Pdf::loadView($view, array_merge($data, ['isPdfRender' => true]))
            ->setOption([
                'isRemoteEnabled' => true,
                'chroot'          => public_path(),
            ])
            ->setPaper('a4', 'portrait');

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Memastikan customer hanya bisa mengakses shipment milik CustomerOrder-nya sendiri.
     */
    protected function authorizeCustomerShipment(Shipment $shipment, bool $requirePrepaidForCustomer = false): void
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'customer') {
            return;
        }

        $ownsShipment = CustomerOrder::where('user_id', $user->id)
            ->where('shipment_id', $shipment->id)
            ->exists();

        if (!$ownsShipment) {
            abort(403, 'Anda tidak memiliki akses ke dokumen pengiriman ini.');
        }

        if ($requirePrepaidForCustomer && strtolower((string) ($shipment->billing_term ?? 'prepaid')) === 'collect') {
            abort(403, 'Invoice dengan skema penagihan Collect (ditagihkan ke Penerima) tidak tersedia untuk Pengirim.');
        }
    }
}
