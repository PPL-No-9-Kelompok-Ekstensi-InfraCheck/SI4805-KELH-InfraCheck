<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Report;
use App\Models\StatusHistory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReportDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->seed(ReportDemoSeeder::class);
    }

    private function userByRole(string $role): User
    {
        return User::query()
            ->whereHas('role', fn ($query) => $query->where('nama_peran', $role))
            ->firstOrFail();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/riwayat-penanganan');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_report_history_index_page(): void
    {
        $admin = $this->userByRole('Admin');
        $response = $this->actingAs($admin)->get('/riwayat-penanganan');

        $response->assertOk();
        $response->assertSee('Riwayat Penanganan');
        $response->assertSee('Per Laporan');
        $response->assertSee('Per Perangkat');
        $response->assertSee('LP-2026-');
        $this->assertGreaterThan(0, $response->viewData('reports')->total());
    }

    public function test_pimpinan_can_view_report_history_index_page(): void
    {
        $pimpinan = $this->userByRole('Pimpinan');
        $response = $this->actingAs($pimpinan)->get('/riwayat-penanganan');

        $response->assertOk();
        $response->assertSee('Riwayat Penanganan');
        $this->assertGreaterThan(0, $response->viewData('reports')->total());
    }

    public function test_teknisi_only_sees_assigned_reports_in_history(): void
    {
        $teknisi = $this->userByRole('Teknisi');
        $response = $this->actingAs($teknisi)->get('/riwayat-penanganan');

        $response->assertOk();
        $reports = $response->viewData('reports');

        foreach ($reports as $report) {
            $this->assertTrue(
                $report->assignments()->where('id_teknisi', $teknisi->id_pengguna)->exists(),
                'Teknisi tidak boleh melihat laporan yang tidak ditugaskan kepadanya.'
            );
        }
    }

    public function test_pelapor_can_only_view_own_report_detail(): void
    {
        $pelapor = $this->userByRole('Pelapor');
        $ownReport = Report::where('id_pelapor', $pelapor->id_pengguna)->firstOrFail();
        $otherReport = Report::where('id_pelapor', '!=', $pelapor->id_pengguna)->firstOrFail();

        // Bisa buka laporannya sendiri
        $responseOwn = $this->actingAs($pelapor)->get('/riwayat-penanganan/' . $ownReport->id_laporan);
        $responseOwn->assertOk();
        $responseOwn->assertSee($ownReport->nomor_laporan);
        $responseOwn->assertSee('Ringkasan Penanganan');

        // Forbidden buka laporan orang lain
        $responseOther = $this->actingAs($pelapor)->get('/riwayat-penanganan/' . $otherReport->id_laporan);
        $responseOther->assertForbidden();
    }

    public function test_admin_can_view_detail_timeline_of_any_report(): void
    {
        $admin = $this->userByRole('Admin');
        $report = Report::firstOrFail();

        $response = $this->actingAs($admin)->get('/riwayat-penanganan/' . $report->id_laporan);

        $response->assertOk();
        $response->assertSee($report->nomor_laporan);
        $response->assertSee('Ringkasan Penanganan');
        $response->assertSee('Riwayat Perangkat Ini');
        $response->assertSee('Durasi penanganan');
    }

    public function test_devices_tab_displays_devices_with_report_count(): void
    {
        $admin = $this->userByRole('Admin');
        $response = $this->actingAs($admin)->get('/riwayat-penanganan?tab=perangkat');

        $response->assertOk();
        $response->assertSee('Kode Aset');
        $response->assertSee('Nama Perangkat');
        $response->assertSee('Kerusakan 12 Bln');
        $this->assertGreaterThan(0, $response->viewData('devices')->total());
    }

    public function test_devices_tab_links_only_to_accessible_report_for_teknisi(): void
    {
        $teknisis = User::query()
            ->whereHas('role', fn ($query) => $query->where('nama_peran', 'Teknisi'))
            ->get();
        $this->assertGreaterThanOrEqual(2, $teknisis->count());

        $teknisiA = $teknisis[0];
        $teknisiB = $teknisis[1];
        $admin = $this->userByRole('Admin');
        $pelapor = $this->userByRole('Pelapor');
        $device = Device::firstOrFail();
        $status = \App\Models\ReportStatus::firstOrFail();
        $urgensi = \App\Models\UrgencyLevel::firstOrFail();

        // Laporan lebih lama ditugaskan ke Teknisi A
        $reportA = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Laporan Teknisi A',
            'waktu_laporan' => now()->subDays(2),
        ]);
        \App\Models\Assignment::create([
            'id_laporan' => $reportA->id_laporan,
            'id_teknisi' => $teknisiA->id_pengguna,
            'id_admin_penugas' => $admin->id_pengguna,
            'waktu_penugasan' => now()->subDays(2),
            'status_penugasan' => 'aktif',
        ]);

        // Laporan lebih baru pada perangkat yang sama ditugaskan ke Teknisi B
        $reportB = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Laporan Teknisi B',
            'waktu_laporan' => now()->subDay(),
        ]);
        \App\Models\Assignment::create([
            'id_laporan' => $reportB->id_laporan,
            'id_teknisi' => $teknisiB->id_pengguna,
            'id_admin_penugas' => $admin->id_pengguna,
            'waktu_penugasan' => now()->subDay(),
            'status_penugasan' => 'aktif',
        ]);

        $response = $this->actingAs($teknisiA)->get('/riwayat-penanganan?tab=perangkat&cari=' . $device->kode_aset);

        $response->assertOk();
        $response->assertSee('/riwayat-penanganan/' . $reportA->id_laporan);
        $response->assertDontSee('/riwayat-penanganan/' . $reportB->id_laporan);
    }

    public function test_detail_device_history_card_only_shows_accessible_reports_for_teknisi(): void
    {
        $teknisis = User::query()
            ->whereHas('role', fn ($query) => $query->where('nama_peran', 'Teknisi'))
            ->get();
        $this->assertGreaterThanOrEqual(2, $teknisis->count());

        $teknisiA = $teknisis[0];
        $teknisiB = $teknisis[1];
        $admin = $this->userByRole('Admin');
        $pelapor = $this->userByRole('Pelapor');
        $device = Device::firstOrFail();
        $status = \App\Models\ReportStatus::firstOrFail();
        $urgensi = \App\Models\UrgencyLevel::firstOrFail();

        $reportA = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Kerusakan unik Teknisi A',
            'waktu_laporan' => now()->subDays(2),
        ]);
        \App\Models\Assignment::create([
            'id_laporan' => $reportA->id_laporan,
            'id_teknisi' => $teknisiA->id_pengguna,
            'id_admin_penugas' => $admin->id_pengguna,
            'waktu_penugasan' => now()->subDays(2),
            'status_penugasan' => 'aktif',
        ]);

        $reportB = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Kerusakan unik Teknisi B',
            'waktu_laporan' => now()->subDay(),
        ]);
        \App\Models\Assignment::create([
            'id_laporan' => $reportB->id_laporan,
            'id_teknisi' => $teknisiB->id_pengguna,
            'id_admin_penugas' => $admin->id_pengguna,
            'waktu_penugasan' => now()->subDay(),
            'status_penugasan' => 'aktif',
        ]);

        $responseTeknisi = $this->actingAs($teknisiA)->get('/riwayat-penanganan/' . $reportA->id_laporan);
        $responseTeknisi->assertOk();
        $responseTeknisi->assertSee($reportA->nomor_laporan);
        $responseTeknisi->assertDontSee($reportB->nomor_laporan);

        $responseAdmin = $this->actingAs($admin)->get('/riwayat-penanganan/' . $reportA->id_laporan);
        $responseAdmin->assertOk();
        $responseAdmin->assertSee($reportA->nomor_laporan);
        $responseAdmin->assertSee($reportB->nomor_laporan);
    }

    public function test_filter_by_search_query(): void
    {
        $admin = $this->userByRole('Admin');
        $report = Report::with('device')->firstOrFail();

        $response = $this->actingAs($admin)->get('/riwayat-penanganan?cari=' . $report->nomor_laporan);

        $response->assertOk();
        $response->assertSee($report->nomor_laporan);
    }

    public function test_filter_by_period_range_and_rejects_invalid_period(): void
    {
        $admin = $this->userByRole('Admin');
        $report = Report::firstOrFail();
        $tanggal = $report->waktu_laporan->timezone('Asia/Jakarta')->format('Y-m-d');

        $responseValid = $this->actingAs($admin)->get('/riwayat-penanganan?periode_mulai=' . $tanggal . '&periode_selesai=' . $tanggal);
        $responseValid->assertOk();
        $responseValid->assertSee('periode_selesai');
        $responseValid->assertSee($report->nomor_laporan);

        $responseInvalid = $this->actingAs($admin)->get('/riwayat-penanganan?periode_mulai=2026-10-10&periode_selesai=2026-10-05');
        $responseInvalid->assertSessionHasErrors('periode_selesai');
    }

    public function test_summary_handles_long_duration_ongoing_status_and_latest_rating(): void
    {
        $admin = $this->userByRole('Admin');
        $pelapor = $this->userByRole('Pelapor');
        $device = Device::firstOrFail();
        $urgensi = \App\Models\UrgencyLevel::firstOrFail();
        $statusAwal = \App\Models\ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $statusVerif = \App\Models\ReportStatus::where('nama_status', 'Diverifikasi')->firstOrFail();
        $statusSelesai = \App\Models\ReportStatus::where('nama_status', 'Selesai')->firstOrFail();

        // 1. Laporan masih berjalan (2 riwayat status, tapi belum status akhir) -> "Sedang berlangsung"
        $ongoingReport = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $statusVerif->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Laporan masih berjalan',
            'waktu_laporan' => now()->subDays(5),
        ]);
        StatusHistory::create([
            'id_laporan' => $ongoingReport->id_laporan,
            'id_status' => $statusAwal->id_status,
            'id_pengubah' => $pelapor->id_pengguna,
            'waktu_perubahan' => now()->subDays(5),
        ]);
        StatusHistory::create([
            'id_laporan' => $ongoingReport->id_laporan,
            'id_status' => $statusVerif->id_status,
            'id_pengubah' => $admin->id_pengguna,
            'waktu_perubahan' => now()->subDays(3),
        ]);

        $responseOngoing = $this->actingAs($admin)->get('/riwayat-penanganan/' . $ongoingReport->id_laporan);
        $responseOngoing->assertOk();
        $responseOngoing->assertSee('Sedang berlangsung');

        // 2. Laporan selesai dengan durasi > 1 bulan (35 hari 3 jam) dan beberapa komentar rating
        $finishedReport = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $statusSelesai->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Laporan selesai lebih dari sebulan',
            'waktu_laporan' => now()->subDays(35)->subHours(3),
        ]);
        $start = now()->subDays(35)->subHours(3);
        StatusHistory::create([
            'id_laporan' => $finishedReport->id_laporan,
            'id_status' => $statusAwal->id_status,
            'id_pengubah' => $pelapor->id_pengguna,
            'waktu_perubahan' => $start,
        ]);
        StatusHistory::create([
            'id_laporan' => $finishedReport->id_laporan,
            'id_status' => $statusSelesai->id_status,
            'id_pengubah' => $admin->id_pengguna,
            'waktu_perubahan' => $start->copy()->addDays(35)->addHours(3),
        ]);
        \App\Models\Comment::create([
            'id_laporan' => $finishedReport->id_laporan,
            'id_pengguna' => $pelapor->id_pengguna,
            'isi_tanggapan' => "[Belum Sesuai] Penilaian: ★★☆☆☆ (2/5)\nPerlu perbaikan ulang.",
            'waktu_tanggapan' => now()->subDays(2),
        ]);
        \App\Models\Comment::create([
            'id_laporan' => $finishedReport->id_laporan,
            'id_pengguna' => $pelapor->id_pengguna,
            'isi_tanggapan' => "[Sudah Sesuai] Penilaian: ★★★★★ (5/5)\nSudah normal.",
            'waktu_tanggapan' => now()->subDay(),
        ]);

        $responseFinished = $this->actingAs($admin)->get('/riwayat-penanganan/' . $finishedReport->id_laporan);
        $responseFinished->assertOk();
        $responseFinished->assertSee('35 hari 3 jam');
        $responseFinished->assertSee('5 / 5');
    }
}
