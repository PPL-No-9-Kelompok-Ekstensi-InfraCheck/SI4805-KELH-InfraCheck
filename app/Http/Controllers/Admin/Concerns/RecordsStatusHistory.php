<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\StatusHistory;
use Illuminate\Support\Facades\Auth;

/**
 * Pencatatan riwayat perubahan status laporan untuk controller admin.
 */
trait RecordsStatusHistory
{
    protected function catatRiwayatStatus(Report $report, ReportStatus $status, string $catatan): StatusHistory
    {
        return StatusHistory::create([
            'id_laporan' => $report->id_laporan,
            'id_status' => $status->id_status,
            'id_pengubah' => Auth::id(),
            'waktu_perubahan' => now(),
            'catatan_perubahan' => $catatan,
        ]);
    }
}
