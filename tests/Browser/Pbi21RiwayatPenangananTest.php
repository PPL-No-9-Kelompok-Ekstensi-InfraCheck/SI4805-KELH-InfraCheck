<?php

namespace Tests\Browser;

use App\Models\Device;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\StatusHistory;
use App\Models\UrgencyLevel;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

#[Group('pbi21')]
class Pbi21RiwayatPenangananTest extends DuskTestCase
{
    /**
     * PBI 21: Admin dapat melihat daftar riwayat penanganan (Per Laporan & Per Perangkat) dan timeline detail melalui browser.
     */
    public function test_admin_dapat_melihat_riwayat_penanganan(): void
    {
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $device = Device::firstOrFail();
        $status = ReportStatus::where('nama_status', 'Diverifikasi')->firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();

        $report = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Riwayat penanganan uji Dusk '.time(),
            'waktu_laporan' => now()->subHours(2),
        ]);

        StatusHistory::create([
            'id_laporan' => $report->id_laporan,
            'id_status' => $status->id_status,
            'id_pengubah' => $admin->id_pengguna,
            'waktu_perubahan' => now()->subHour(),
            'catatan_perubahan' => 'Diverifikasi untuk pengujian Dusk PBI 21.',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $report) {
                $browser->loginAs($admin)
                    ->visit('/riwayat-penanganan')
                    ->assertSee('Riwayat Penanganan')
                    ->assertSee('Per Laporan')
                    ->assertSee('Per Perangkat')
                    ->visit('/riwayat-penanganan/'.$report->id_laporan)
                    ->assertSee($report->nomor_laporan)
                    ->assertSee('Ringkasan Penanganan')
                    ->assertSee('Riwayat Perangkat Ini')
                    ->assertSee('Diverifikasi untuk pengujian Dusk PBI 21.')
                    ->visit('/riwayat-penanganan?tab=perangkat')
                    ->assertSee('Kode Aset')
                    ->assertSee('Kerusakan 12 Bln');
            });
        } finally {
            $report->statusHistories()->delete();
            $report->delete();
        }
    }
}
