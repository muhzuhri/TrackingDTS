<?php

namespace App\Http\Controllers;

use App\Services\ApprovalWorkflowService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentPrintController extends Controller
{
    public function __construct(protected ApprovalWorkflowService $approvalWorkflow)
    {
    }

    /**
     * Cetak Resi / Surat Jalan (mendukung pratinjau arsip revisi ?rev={id}).
     */
    public function printResi(Request $request, int $id): View
    {
        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'creator']
        );

        return view('print.resi.resi', compact('shipment', 'revisionInfo'));
    }

    /**
     * Cetak Commercial Invoice (mendukung pratinjau arsip revisi ?rev={id}).
     * Memeriksa alur approval berjenjang (CS -> Admin -> Manager) sebelum penerbitan resmi.
     */
    public function printInvoice(Request $request, int $id): View
    {
        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'payment', 'creator', 'changeRequests']
        );

        $isApproved = ($shipment->invoice_status ?? 'approved') === 'approved';
        $user = auth()->user();
        $isStaffApprover = $user && in_array($user->role, ['admin', 'manager']);

        // Jika invoice belum approved dan pengakses bukan staf verifikator/approver:
        if (!$isApproved && !$isStaffApprover) {
            return view('print.invoice.pending-approval', compact('shipment'));
        }

        return view('print.invoice.invoice', compact('shipment', 'revisionInfo', 'isApproved', 'isStaffApprover'));
    }

    /**
     * Cetak Lembar Pungutan Kepabeanan & Pajak Pabean (BM, PPH, PPN).
     */
    public function printCustoms(Request $request, int $id): View
    {
        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'payment', 'creator']
        );

        return view('print.kepabeanan.kepabeanan', compact('shipment', 'revisionInfo'));
    }
}
