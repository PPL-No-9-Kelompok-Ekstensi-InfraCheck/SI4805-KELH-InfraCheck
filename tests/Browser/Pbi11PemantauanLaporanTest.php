<?php

namespace Tests\Browser;

use App\Models\Assignment;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\RepairProgress;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\Room;
use App\Models\StatusHistory;
use App\Models\UrgencyLevel;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

#[Group('pbi11')]
class Pbi11PemantauanLaporanTest extends DuskTestCase
{
    /**
     * PBI 11: Pelapor dapat memantau daftar dan detail laporan miliknya melalui browser.
     */
    public function test_pelapor_dapat_memantau_laporan_miliknya(): void
    {
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $device = Device::firstOrFail();
        $status = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();

        $report = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Pantau laporan Dusk '.time(),
            'waktu_laporan' => now(),
        ]);

        try {
            $this->browse(function (Browser $browser) use ($pelapor, $report) {
                $browser->loginAs($pelapor)
                    ->visit('/laporan')
                    ->assertSee($report->nomor_laporan)
                    ->visit('/laporan/'.$report->id_laporan)
                    ->assertSee($report->nomor_laporan)
                    ->assertSee($report->deskripsi_kerusakan);
            });
        } finally {
            $report->statusHistories()->delete();
            $report->delete();
        }
    }

    /**
     * PBI 11: Pelapor dapat menyaring berdasarkan status & urgensi serta mencari laporan pada halaman daftar.
     */
    public function test_pelapor_dapat_menyaring_dan_mencari_laporan_di_daftar(): void
    {
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $statusMenunggu = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $statusSelesai = ReportStatus::where('nama_status', 'Selesai')->firstOrFail();
        $urgensiRendah = UrgencyLevel::where('nama_urgensi', 'Rendah')->firstOrFail();
        $urgensiKritis = UrgencyLevel::where('nama_urgensi', 'Kritis')->firstOrFail();
        $jenis = DeviceType::firstOrFail();
        $ruangan = Room::firstOrFail();

        $cap = time();
        $perangkatSwitch = Device::create([
            'id_jenis' => $jenis->id_jenis,
            'id_ruangan' => $ruangan->id_ruangan,
            'kode_aset' => 'PBI11-SW-'.$cap,
            'nama_perangkat' => 'Switch Jaringan Dusk '.$cap,
            'kondisi' => 'Rusak Ringan',
        ]);
        $perangkatProyektor = Device::create([
            'id_jenis' => $jenis->id_jenis,
            'id_ruangan' => $ruangan->id_ruangan,
            'kode_aset' => 'PBI11-PRJ-'.$cap,
            'nama_perangkat' => 'Proyektor Aula Dusk '.$cap,
            'kondisi' => 'Rusak Berat',
        ]);

        $laporanMenunggu = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $perangkatSwitch->id_perangkat,
            'id_ruangan' => $perangkatSwitch->id_ruangan,
            'id_status' => $statusMenunggu->id_status,
            'id_urgensi' => $urgensiRendah->id_urgensi,
            'deskripsi_kerusakan' => 'Port switch bermasalah Dusk '.$cap,
            'waktu_laporan' => now(),
        ]);
        $laporanSelesai = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $perangkatProyektor->id_perangkat,
            'id_ruangan' => $perangkatProyektor->id_ruangan,
            'id_status' => $statusSelesai->id_status,
            'id_urgensi' => $urgensiKritis->id_urgensi,
            'deskripsi_kerusakan' => 'Lampu proyektor selesai diganti Dusk '.$cap,
            'waktu_laporan' => now(),
        ]);

        try {
            $this->browse(function (Browser $browser) use ($pelapor, $laporanMenunggu, $laporanSelesai, $perangkatProyektor, $cap) {
                $browser->loginAs($pelapor)
                    ->visit('/laporan')
                    ->assertSee($laporanMenunggu->nomor_laporan)
                    ->assertSee($laporanSelesai->nomor_laporan)
                    ->type('cari', $perangkatProyektor->nama_perangkat)
                    ->select('status', 'Selesai')
                    ->select('urgensi', 'Kritis')
                    ->press('Terapkan')
                    ->assertQueryStringHas('status', 'Selesai')
                    ->assertQueryStringHas('urgensi', 'Kritis')
                    ->assertSee($laporanSelesai->nomor_laporan)
                    ->assertDontSee($laporanMenunggu->nomor_laporan)
                    ->clickLink('Reset')
                    ->assertPathIs('/laporan')
                    ->assertQueryStringMissing('status')
                    ->assertQueryStringMissing('urgensi')
                    ->assertQueryStringMissing('cari')
                    ->assertSee($laporanMenunggu->nomor_laporan)
                    ->assertSee($laporanSelesai->nomor_laporan)
                    ->type('cari', 'TidakAdaLaporanDusk'.$cap)
                    ->press('Terapkan')
                    ->assertSee('Tidak ada laporan yang cocok dengan filter atau pencarian Anda.')
                    ->assertSee('Reset Filter');
            });
        } finally {
            $laporanMenunggu->statusHistories()->delete();
            $laporanMenunggu->delete();
            $laporanSelesai->statusHistories()->delete();
            $laporanSelesai->delete();
            $perangkatSwitch->delete();
            $perangkatProyektor->delete();
        }
    }

    /**
     * PBI 11: Halaman detail menampilkan progres teknisi, riwayat status, dan akses tanggapan saat selesai.
     */
    public function test_detail_pemantauan_menampilkan_progres_riwayat_status_dan_tanggapan(): void
    {
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $teknisi = User::where('email', 'teknisi@infracheck.ac.id')->firstOrFail();
        $statusDikerjakan = ReportStatus::where('nama_status', 'Sedang Dikerjakan')->firstOrFail();
        $statusSelesai = ReportStatus::where('nama_status', 'Selesai')->firstOrFail();
        $urgensiTinggi = UrgencyLevel::where('nama_urgensi', 'Tinggi')->firstOrFail();
        $perangkat = Device::firstOrFail();

        $cap = time();
        $catatanProgres = 'Penggantian komponen daya berlangsung Dusk '.$cap;
        $catatanRiwayatBerjalan = 'Teknisi mulai mengerjakan perbaikan Dusk '.$cap;
        $catatanRiwayatSelesai = 'Perbaikan telah selesai divalidasi Dusk '.$cap;

        $laporanBerjalan = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $perangkat->id_perangkat,
            'id_ruangan' => $perangkat->id_ruangan,
            'id_status' => $statusDikerjakan->id_status,
            'id_urgensi' => $urgensiTinggi->id_urgensi,
            'deskripsi_kerusakan' => 'Pemantauan progres teknisi Dusk '.$cap,
            'waktu_laporan' => now(),
        ]);

        $penugasan = Assignment::create([
            'id_laporan' => $laporanBerjalan->id_laporan,
            'id_teknisi' => $teknisi->id_pengguna,
            'id_admin_penugas' => $admin->id_pengguna,
            'waktu_penugasan' => now(),
            'status_penugasan' => 'aktif',
        ]);

        RepairProgress::create([
            'id_penugasan' => $penugasan->id_penugasan,
            'persentase' => 80,
            'catatan_progres' => $catatanProgres,
            'waktu_progres' => now(),
        ]);

        StatusHistory::create([
            'id_laporan' => $laporanBerjalan->id_laporan,
            'id_status' => $statusDikerjakan->id_status,
            'id_pengubah' => $admin->id_pengguna,
            'waktu_perubahan' => now(),
            'catatan_perubahan' => $catatanRiwayatBerjalan,
        ]);

        $laporanSelesai = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $perangkat->id_perangkat,
            'id_ruangan' => $perangkat->id_ruangan,
            'id_status' => $statusSelesai->id_status,
            'id_urgensi' => $urgensiTinggi->id_urgensi,
            'deskripsi_kerusakan' => 'Pemantauan laporan selesai Dusk '.$cap,
            'waktu_laporan' => now(),
        ]);

        StatusHistory::create([
            'id_laporan' => $laporanSelesai->id_laporan,
            'id_status' => $statusSelesai->id_status,
            'id_pengubah' => $admin->id_pengguna,
            'waktu_perubahan' => now(),
            'catatan_perubahan' => $catatanRiwayatSelesai,
        ]);

        try {
            $this->browse(function (Browser $browser) use (
                $pelapor,
                $teknisi,
                $laporanBerjalan,
                $laporanSelesai,
                $catatanProgres,
                $catatanRiwayatBerjalan,
                $catatanRiwayatSelesai
            ) {
                $browser->loginAs($pelapor)
                    ->visit('/laporan/'.$laporanBerjalan->id_laporan)
                    ->assertSee($laporanBerjalan->nomor_laporan)
                    ->assertSee('80%')
                    ->assertSee($teknisi->nama)
                    ->assertSee($catatanProgres)
                    ->assertSee($catatanRiwayatBerjalan)
                    ->assertDontSee('Beri / Kelola Tanggapan')
                    ->visit('/laporan/'.$laporanSelesai->id_laporan)
                    ->assertSee($laporanSelesai->nomor_laporan)
                    ->assertSee('100%')
                    ->assertSee($catatanRiwayatSelesai)
                    ->assertSee('Beri / Kelola Tanggapan');
            });
        } finally {
            $penugasan->progressUpdates()->delete();
            $laporanBerjalan->assignments()->delete();
            $laporanBerjalan->statusHistories()->delete();
            $laporanBerjalan->delete();
            $laporanSelesai->statusHistories()->delete();
            $laporanSelesai->delete();
        }
    }
}
