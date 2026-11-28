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
     */
    public function printInvoice(Request $request, int $id): View
    {
        [$shipment, $revisionInfo] = $this->approvalWorkflow->resolveRevisionSnapshot(
            $id,
            $request->query('rev'),
            ['items', 'payment', 'creator', 'changeRequests']
        );

        return view('print.invoice.invoice', compact('shipment', 'revisionInfo'));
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
