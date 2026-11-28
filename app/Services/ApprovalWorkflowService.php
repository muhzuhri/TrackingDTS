<?php

namespace App\Services;

use App\Models\ChangeRequest;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ApprovalWorkflowService
{
    public function __construct(protected ShipmentService $shipmentService)
    {
    }

    /**
     * Ambil daftar pengajuan perubahan beserta statistik ringkas untuk Admin atau Manager.
     *
     * @return array<string, mixed>
     */
    public function getQueueData(string $status = 'all', string $priorityRole = 'admin'): array
    {
        $query = ChangeRequest::with([
            'shipment.items', 'shipment.payment', 'shipment.creator',
            'shipment.changeRequests.requester', 'shipment.changeRequests.reviewer', 'shipment.changeRequests.approver',
            'requester', 'reviewer', 'approver',
        ]);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $orderSql = $priorityRole === 'manager'
            ? "CASE WHEN status = 'pending_manager' THEN 1 WHEN status = 'pending_admin' THEN 2 ELSE 3 END"
            : "CASE WHEN status = 'pending_admin' THEN 1 WHEN status = 'pending_manager' THEN 2 ELSE 3 END";

        $paginated = $query->orderByRaw($orderSql)->latest()->paginate(10)->withQueryString();

        return [
            'items'               => $paginated,
            'pendingAdminCount'   => ChangeRequest::where('status', 'pending_admin')->count(),
            'pendingManagerCount' => ChangeRequest::where('status', 'pending_manager')->count(),
            'approvedCount'       => ChangeRequest::where('status', 'approved')->count(),
            'rejectedCount'       => ChangeRequest::where('status', 'rejected')->count(),
            'status'              => $status,
        ];
    }

    /**
     * Tingkat 1 (CS): Ajukan permohonan perubahan data atau pembatalan kargo ke Admin Operasional.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitChangeRequest(int $shipmentId, array $data, ?int $csUserId = null, ?string $actorName = null): ChangeRequest
    {
        $shipment = Shipment::findOrFail($shipmentId);
        $requesterId = $this->shipmentService->resolveStaffUserId($csUserId, 'cs');

        $cleanCsMessage = strip_tags(trim((string)($data['cs_message'] ?? '')));

        $changeRequest = ChangeRequest::create([
            'shipment_id'     => $shipment->id,
            'requested_by_cs' => $requesterId,
            'cs_request_type' => $data['cs_request_type'],
            'cs_message'      => $cleanCsMessage,
            'status'          => 'pending_admin',
        ]);

        ShipmentHistory::create([
            'shipment_id'       => $shipment->id,
            'status'            => 'Pengajuan ' . ($data['cs_request_type'] === 'delete' ? 'Pembatalan Booking' : 'Perubahan Data'),
            'lokasi'            => 'CS Office Batam',
            'keterangan'        => 'Tiket #' . $changeRequest->id . ': ' . $data['cs_message'],
            'updated_by'        => $actorName ?: session('auth_user.name', 'Customer Service'),
            'is_internal_audit' => true,
        ]);

        return $changeRequest;
    }

    /**
     * Tingkat 2 (Admin): Verifikasi pengajuan CS, susun draft perubahan & snapshot, lalu eskalasi ke Manager.
     *
     * @param  array<string, mixed>  $data
     */
    public function escalateToManager(int $changeRequestId, array $data, ?int $adminId = null, ?string $actorName = null): ChangeRequest
    {
        $changeRequest = ChangeRequest::with(['shipment.items', 'shipment.payment'])->findOrFail($changeRequestId);
        $resolvedAdminId = $this->shipmentService->resolveStaffUserId($adminId, 'admin');

        $shipment = $changeRequest->shipment;
        $previousData = $shipment ? $shipment->toArray() : null;
        $proposedData = null;
        $changedFields = [];

        if ($changeRequest->cs_request_type === 'update' && $shipment) {
            $proposedData = $this->buildProposedPayload($shipment, $data);
            $changedFields = ChangeRequest::computeFieldDiffs($previousData, $proposedData);
        } elseif ($changeRequest->cs_request_type === 'delete' && $shipment) {
            $changedFields = [[
                'field' => 'status',
                'label' => 'Status Booking',
                'old'   => $shipment->status,
                'new'   => 'Dihapus / Dibatalkan',
            ]];
        }

        $changeRequest->update([
            'reviewed_by_admin' => $resolvedAdminId,
            'reviewed_at'       => now(),
            'admin_notes'       => strip_tags(trim((string)($data['admin_notes'] ?? ''))),
            'previous_data'     => $previousData,
            'proposed_data'     => $proposedData,
            'changed_fields'    => $changedFields,
            'status'            => 'pending_manager',
        ]);

        $diffSummary = collect($changedFields)->map(fn ($d) => "{$d['label']}: {$d['old']} -> {$d['new']}")->implode('; ');
        $adminUser = User::find($resolvedAdminId);
        $resolvedAdminName = $actorName ?: session('auth_user.name', $adminUser ? $adminUser->name : 'Admin Operasional');

        ShipmentHistory::create([
            'shipment_id'       => $changeRequest->shipment_id,
            'status'            => 'Diverifikasi Admin & Menunggu Manager',
            'lokasi'            => 'Admin Ops Batu Ampar',
            'keterangan'        => 'Tiket #CR-' . str_pad($changeRequest->id, 4, '0', STR_PAD_LEFT)
                . ' diverifikasi oleh Admin (' . $resolvedAdminName . '). Catatan: ' . $data['admin_notes']
                . ($diffSummary ? ' | Perubahan diusulkan: ' . $diffSummary : ''),
            'updated_by'        => $resolvedAdminName . ' (Admin)',
            'is_internal_audit' => true,
        ]);

        return $changeRequest;
    }

    /**
     * Tingkat 3 (Manager): Setujui draft Admin, terapkan ke database, dan simpan snapshot revisi dalam DB transaction.
     */
    public function approveChangeRequest(int $changeRequestId, ?string $managerNotes = null, ?int $managerId = null, ?string $actorName = null): ChangeRequest
    {
        $changeRequest = ChangeRequest::with(['shipment.items', 'shipment.payment', 'requester', 'reviewer'])
            ->findOrFail($changeRequestId);

        $resolvedManagerId = $this->shipmentService->resolveStaffUserId($managerId, 'manager');
        $managerUser = User::find($resolvedManagerId);
        $resolvedManagerName = $actorName ?: session('auth_user.name', $managerUser ? $managerUser->name : 'General Manager');

        $cleanManagerNotes = $managerNotes !== null ? strip_tags(trim((string)$managerNotes)) : null;

        return DB::transaction(function () use ($changeRequest, $cleanManagerNotes, $resolvedManagerId, $resolvedManagerName) {
            $shipment = $changeRequest->shipment;
            $previousData = $shipment ? $shipment->toArray() : $changeRequest->previous_data;

            if ($changeRequest->cs_request_type === 'delete') {
                $changedFields = [[
                    'field' => 'status',
                    'label' => 'Status Booking',
                    'old'   => $shipment ? $shipment->status : '-',
                    'new'   => 'Dihapus / Dibatalkan',
                ]];

                if ($shipment) {
                    $shipment->delete();
                }

                $changeRequest->update([
                    'previous_data'       => $previousData,
                    'changed_fields'      => $changedFields,
                    'approved_by_manager' => $resolvedManagerId,
                    'approved_at'         => now(),
                    'manager_notes'       => $cleanManagerNotes ?: 'Disetujui untuk pembatalan kargo.',
                    'status'              => 'approved',
                ]);

                return $changeRequest;
            }

            $proposed = $changeRequest->proposed_data;
            $changedFields = $changeRequest->changed_fields ?? [];

            if (is_array($proposed) && $shipment) {
                $changedFields = ChangeRequest::computeFieldDiffs($previousData, $proposed);
                $shipment->update($proposed);

                if (isset($proposed['total_tarif']) && $shipment->payment) {
                    $shipment->payment->update([
                        'jumlah' => $proposed['total_tarif'],
                    ]);
                }

                $diffSummary = collect($changedFields)->map(fn ($d) => "{$d['label']}: {$d['old']} -> {$d['new']}")->implode('; ');

                ShipmentHistory::create([
                    'shipment_id'       => $changeRequest->shipment_id,
                    'status'            => 'Perubahan Data Disetujui Manager',
                    'lokasi'            => 'Head Office Batam',
                    'keterangan'        => 'Tiket #CR-' . str_pad($changeRequest->id, 4, '0', STR_PAD_LEFT)
                        . ' disetujui oleh ' . $resolvedManagerName . ' (Manager)'
                        . ' | Pemohon CS: ' . (optional($changeRequest->requester)->name ?? 'CS')
                        . ' | Pengubah Admin: ' . (optional($changeRequest->reviewer)->name ?? 'Admin')
                        . ($diffSummary ? ' | Detail Perubahan: ' . $diffSummary : '')
                        . ($cleanManagerNotes ? ' | Catatan Manager: ' . $cleanManagerNotes : ''),
                    'updated_by'        => $resolvedManagerName . ' (Manager)',
                    'is_internal_audit' => true,
                ]);
            }

            $changeRequest->update([
                'previous_data'       => $previousData,
                'changed_fields'      => $changedFields,
                'approved_by_manager' => $resolvedManagerId,
                'approved_at'         => now(),
                'manager_notes'       => $cleanManagerNotes ?: 'Disetujui dan diterapkan.',
                'status'              => 'approved',
            ]);

            return $changeRequest;
        });
    }

    /**
     * Tingkat 3 (Manager): Tolak pengajuan perubahan dan catat alasan resmi ke riwayat pengiriman.
     */
    public function rejectChangeRequest(int $changeRequestId, string $managerNotes, ?int $managerId = null, ?string $actorName = null): ChangeRequest
    {
        $changeRequest = ChangeRequest::with(['shipment', 'requester', 'reviewer'])->findOrFail($changeRequestId);
        $resolvedManagerId = $this->shipmentService->resolveStaffUserId($managerId, 'manager');
        $managerUser = User::find($resolvedManagerId);
        $resolvedManagerName = $actorName ?: session('auth_user.name', $managerUser ? $managerUser->name : 'General Manager');

        $changeRequest->update([
            'approved_by_manager' => $resolvedManagerId,
            'approved_at'         => now(),
            'manager_notes'       => strip_tags(trim((string)$managerNotes)),
            'status'              => 'rejected',
        ]);

        if ($changeRequest->shipment) {
            ShipmentHistory::create([
                'shipment_id'       => $changeRequest->shipment_id,
                'status'            => 'Pengajuan Ditolak Manager',
                'lokasi'            => 'Head Office Batam',
                'keterangan'        => 'Tiket #CR-' . str_pad($changeRequest->id, 4, '0', STR_PAD_LEFT)
                    . ' ditolak oleh ' . $resolvedManagerName . ': ' . $managerNotes,
                'updated_by'        => $resolvedManagerName . ' (Manager)',
                'is_internal_audit' => true,
            ]);
        }

        return $changeRequest;
    }

    /**
     * Muat data pengiriman aktif atau rekonstruksi arsip snapshot revisi tertentu (?rev={id}).
     *
     * @param  array<int, string>  $relations
     * @return array{0: Shipment, 1: ?ChangeRequest}
     */
    public function resolveRevisionSnapshot(int $shipmentId, mixed $revisionId = null, array $relations = ['items', 'payment', 'creator']): array
    {
        $shipment = Shipment::with($relations)->findOrFail($shipmentId);
        $revisionInfo = null;

        if ($revisionId) {
            $revision = ChangeRequest::with(['requester', 'reviewer', 'approver'])
                ->where('shipment_id', $shipment->id)
                ->where('id', $revisionId)
                ->firstOrFail();

            if (is_array($revision->previous_data)) {
                $snap = $revision->previous_data;
                $snapItems = $snap['items'] ?? [];
                $snapPayment = $snap['payment'] ?? null;
                unset($snap['items'], $snap['payment'], $snap['creator'], $snap['history'], $snap['change_requests']);

                $histShipment = new Shipment();
                $histShipment->forceFill($snap);
                $histShipment->exists = true;
                $histShipment->id = $shipment->id;

                $itemModels = collect($snapItems)->map(function ($it) {
                    $model = new ShipmentItem();
                    $model->forceFill($it);
                    return $model;
                });
                $histShipment->setRelation('items', $itemModels);

                if (is_array($snapPayment)) {
                    $payModel = new Payment();
                    $payModel->forceFill($snapPayment);
                    $histShipment->setRelation('payment', $payModel);
                } else {
                    $histShipment->setRelation('payment', $shipment->payment);
                }
                $histShipment->setRelation('creator', $shipment->creator);
                if (in_array('changeRequests', $relations, true)) {
                    $histShipment->setRelation('changeRequests', $shipment->changeRequests);
                }

                $shipment = $histShipment;
                $revisionInfo = $revision;
            }
        }

        return [$shipment, $revisionInfo];
    }

    /**
     * Susun payload draft revisi yang diajukan Admin.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildProposedPayload(Shipment $shipment, array $data): array
    {
        $fasilitasFtz = array_key_exists('has_ftz_input', $data)
            ? filter_var($data['fasilitas_ftz'] ?? false, FILTER_VALIDATE_BOOLEAN)
            : (bool) $shipment->fasilitas_ftz;

        $isVendor = array_key_exists('has_vendor_input', $data)
            ? filter_var($data['is_vendor'] ?? false, FILTER_VALIDATE_BOOLEAN)
            : (bool) $shipment->is_vendor;

        $tarifFreight = (float) ($data['tarif_freight'] ?? $shipment->tarif_freight);
        $jasaDokumen = (float) ($data['jasa_dokumen'] ?? $shipment->jasa_dokumen);
        $totalTarif = isset($data['total_tarif']) && $data['total_tarif'] !== ''
            ? (float) $data['total_tarif']
            : ($tarifFreight + $jasaDokumen);
        $dpp = (float) ($data['dpp'] ?? ($tarifFreight + $jasaDokumen));
        $ppn = $fasilitasFtz ? 0.00 : (float) ($data['ppn'] ?? 0);

        $cleanStr = function ($val, $fallback = null) {
            $raw = $val !== null ? (string)$val : ($fallback !== null ? (string)$fallback : null);
            if ($raw === null) {
                return null;
            }
            $clean = trim(strip_tags($raw));
            return $clean === '' ? null : $clean;
        };

        return [
            'pengirim_nama'        => $cleanStr($data['pengirim_nama'] ?? null, $shipment->pengirim_nama),
            'pengirim_telepon'     => $cleanStr($data['pengirim_telepon'] ?? null, $shipment->pengirim_telepon),
            'pengirim_npwp'        => $cleanStr($data['pengirim_npwp'] ?? null, $shipment->pengirim_npwp),
            'pengirim_pic'         => $cleanStr($data['pengirim_pic'] ?? null, $shipment->pengirim_pic),
            'pengirim_alamat'      => $cleanStr($data['pengirim_alamat'] ?? null, $shipment->pengirim_alamat),
            'pengirim_provinsi'    => $cleanStr($data['pengirim_provinsi'] ?? null, $shipment->pengirim_provinsi),
            'pengirim_kota'        => $cleanStr($data['pengirim_kota'] ?? null, $shipment->pengirim_kota),
            'pengirim_kecamatan'   => $cleanStr($data['pengirim_kecamatan'] ?? null, $shipment->pengirim_kecamatan),
            'pengirim_kelurahan'   => $cleanStr($data['pengirim_kelurahan'] ?? null, $shipment->pengirim_kelurahan),
            'pengirim_kodepos'     => $cleanStr($data['pengirim_kodepos'] ?? null, $shipment->pengirim_kodepos),

            'penerima_nama'        => $cleanStr($data['penerima_nama'] ?? null, $shipment->penerima_nama),
            'penerima_telepon'     => $cleanStr($data['penerima_telepon'] ?? null, $shipment->penerima_telepon),
            'penerima_npwp'        => $cleanStr($data['penerima_npwp'] ?? null, $shipment->penerima_npwp),
            'penerima_pic'         => $cleanStr($data['penerima_pic'] ?? null, $shipment->penerima_pic),
            'penerima_alamat'      => $cleanStr($data['penerima_alamat'] ?? null, $shipment->penerima_alamat),
            'penerima_provinsi'    => $cleanStr($data['penerima_provinsi'] ?? null, $shipment->penerima_provinsi),
            'penerima_kota'        => $cleanStr($data['penerima_kota'] ?? null, $shipment->penerima_kota),
            'penerima_kecamatan'   => $cleanStr($data['penerima_kecamatan'] ?? null, $shipment->penerima_kecamatan),
            'penerima_kelurahan'   => $cleanStr($data['penerima_kelurahan'] ?? null, $shipment->penerima_kelurahan),
            'penerima_kodepos'     => $cleanStr($data['penerima_kodepos'] ?? null, $shipment->penerima_kodepos),

            'is_vendor'            => $isVendor,
            'vendor_nama'          => $cleanStr($data['vendor_nama'] ?? null, $shipment->vendor_nama),
            'vendor_npwp'          => $cleanStr($data['vendor_npwp'] ?? null, $shipment->vendor_npwp),
            'vendor_pic'           => $cleanStr($data['vendor_pic'] ?? null, $shipment->vendor_pic),
            'vendor_telepon'       => $cleanStr($data['vendor_telepon'] ?? null, $shipment->vendor_telepon),
            'vendor_alamat'        => $cleanStr($data['vendor_alamat'] ?? null, $shipment->vendor_alamat),
            'vendor_kota'          => $cleanStr($data['vendor_kota'] ?? null, $shipment->vendor_kota),

            'no_po_pelanggan'      => $cleanStr($data['no_po_pelanggan'] ?? null, $shipment->no_po_pelanggan),
            'no_invoice_pelanggan' => $cleanStr($data['no_invoice_pelanggan'] ?? null, $shipment->no_invoice_pelanggan),
            'no_bl'                => $cleanStr($data['no_bl'] ?? null, $shipment->no_bl),
            'no_faktur_pajak'      => $cleanStr($data['no_faktur_pajak'] ?? null, $shipment->no_faktur_pajak),
            'moda_layanan'         => $cleanStr($data['moda_layanan'] ?? null, $shipment->moda_layanan),
            'kota_asal'            => $cleanStr($data['kota_asal'] ?? null, $shipment->kota_asal),
            'kota_tujuan'          => $cleanStr($data['kota_tujuan'] ?? null, $shipment->kota_tujuan),
            'port_of_loading'      => $cleanStr($data['port_of_loading'] ?? null, $shipment->port_of_loading),
            'port_of_discharge'    => $cleanStr($data['port_of_discharge'] ?? null, $shipment->port_of_discharge),
            'nama_kapal'           => $cleanStr($data['nama_kapal'] ?? null, $shipment->nama_kapal),
            'no_voyage'            => $cleanStr($data['no_voyage'] ?? null, $shipment->no_voyage),
            'ukuran_kontainer'     => $cleanStr($data['ukuran_kontainer'] ?? null, $shipment->ukuran_kontainer),
            'jumlah_kontainer'     => (int) ($data['jumlah_kontainer'] ?? $shipment->jumlah_kontainer),
            'no_kontainer'         => $cleanStr($data['no_kontainer'] ?? null, $shipment->no_kontainer),
            'etd'                  => $cleanStr($data['etd'] ?? null, optional($shipment->etd)->format('Y-m-d')),
            'eta'                  => $cleanStr($data['eta'] ?? null, optional($shipment->eta)->format('Y-m-d')),
            'tanggal_jatuh_tempo'  => $cleanStr($data['tanggal_jatuh_tempo'] ?? null, optional($shipment->tanggal_jatuh_tempo)->format('Y-m-d')),

            'total_berat'          => (float) ($data['total_berat'] ?? $shipment->total_berat),
            'total_volume'         => (float) ($data['total_volume'] ?? $shipment->total_volume),
            'total_pcs'            => (int) ($data['total_pcs'] ?? $shipment->total_pcs),

            'fasilitas_ftz'        => $fasilitasFtz,
            'tarif_freight'        => $tarifFreight,
            'jasa_dokumen'         => $jasaDokumen,
            'dpp'                  => $dpp,
            'ppn'                  => $ppn,
            'total_tarif'          => $totalTarif,

            'harga_bm'             => (float) ($data['harga_bm'] ?? $shipment->harga_bm),
            'persen_bm'            => (float) ($data['persen_bm'] ?? $shipment->persen_bm),
            'total_bm'             => (float) ($data['total_bm'] ?? $shipment->total_bm),
            'harga_pph'            => (float) ($data['harga_pph'] ?? $shipment->harga_pph),
            'persen_pph'           => (float) ($data['persen_pph'] ?? $shipment->persen_pph),
            'total_pph'            => (float) ($data['total_pph'] ?? $shipment->total_pph),
            'harga_ppn'            => (float) ($data['harga_ppn'] ?? $shipment->harga_ppn),
            'persen_ppn'           => (float) ($data['persen_ppn'] ?? $shipment->persen_ppn),
            'total_ppn'            => (float) ($data['total_ppn'] ?? $shipment->total_ppn),
        ];
    }
}
