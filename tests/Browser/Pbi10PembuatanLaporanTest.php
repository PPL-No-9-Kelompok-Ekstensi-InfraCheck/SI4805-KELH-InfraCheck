<?php

namespace Tests\Browser;

use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\Room;
use App\Models\UrgencyLevel;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

#[Group('pbi10')]
class Pbi10PembuatanLaporanTest extends DuskTestCase
{
    /**
     * PBI 10: Pelapor dapat membuat laporan kerusakan melalui browser.
     */
    public function test_pelapor_dapat_membuat_laporan_kerusakan(): void
    {
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();
        $device = Device::create([
            'id_jenis' => DeviceType::firstOrFail()->id_jenis,
            'id_ruangan' => Room::firstOrFail()->id_ruangan,
            'kode_aset' => 'LP-DSK-'.time(),
            'nama_perangkat' => 'Proyektor Dusk Uji',
            'kondisi' => 'Rusak Ringan',
        ]);
        $deskripsi = 'Kerusakan uji Dusk '.time();

        try {
            $this->browse(function (Browser $browser) use ($pelapor, $device, $urgensi, $deskripsi) {
                $browser->loginAs($pelapor)
                    ->visit('/laporan/buat')
                    ->select('id_perangkat', (string) $device->id_perangkat)
                    ->click("label:has(input[name='id_urgensi'][value='{$urgensi->id_urgensi}'])")
                    ->type('deskripsi_kerusakan', $deskripsi)
                    ->press('Kirim Laporan')
                    ->waitForLocation('/laporan/buat')
                    ->assertPathIs('/laporan/buat')
                    ->assertSee('Laporan');
            });

            $this->assertDatabaseHas('reports', [
                'id_perangkat' => $device->id_perangkat,
                'deskripsi_kerusakan' => $deskripsi,
            ]);
        } finally {
            foreach (Report::where('id_perangkat', $device->id_perangkat)->get() as $r) {
                $r->statusHistories()->delete();
                $r->delete();
            }
            $device->delete();
        }
    }

    /**
     * PBI 10: Memilih perangkat dengan laporan aktif menampilkan peringatan ganda
     * dan menonaktifkan tombol kirim hingga perangkat aman dipilih.
     */
    public function test_peringatan_laporan_ganda_tampil_dan_menonaktifkan_tombol_kirim(): void
    {
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $statusAktif = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();
        $jenis = DeviceType::firstOrFail();
        $ruangan = Room::firstOrFail();
        $cap = time() . '_' . random_int(100, 999);

        $perangkatAktif = Device::create([
            'id_jenis' => $jenis->id_jenis,
            'id_ruangan' => $ruangan->id_ruangan,
            'kode_aset' => 'LP-DUP-A-' . $cap,
            'nama_perangkat' => 'Perangkat Duplikat Dusk',
            'kondisi' => 'Rusak Berat',
        ]);
        $perangkatAman = Device::create([
            'id_jenis' => $jenis->id_jenis,
            'id_ruangan' => $ruangan->id_ruangan,
            'kode_aset' => 'LP-DUP-B-' . $cap,
            'nama_perangkat' => 'Perangkat Aman Dusk',
            'kondisi' => 'Rusak Ringan',
        ]);
        $laporanAktif = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $perangkatAktif->id_perangkat,
            'id_ruangan' => $perangkatAktif->id_ruangan,
            'id_status' => $statusAktif->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Laporan aktif uji deteksi duplikat Dusk ' . $cap,
            'waktu_laporan' => now(),
        ]);

        try {
            $this->browse(function (Browser $browser) use ($pelapor, $perangkatAktif, $perangkatAman, $laporanAktif) {
                $browser->loginAs($pelapor)
                    ->visit('/laporan/buat')
                    ->assertSee('0 / 5 foto dipilih')
                    ->select('id_perangkat', (string) $perangkatAktif->id_perangkat)
                    ->waitForText('Laporan ganda terdeteksi.')
                    ->assertVisible('#peringatanDuplikat')
                    ->assertSeeIn('#peringatanDuplikat', $laporanAktif->nomor_laporan)
                    ->assertSeeIn('#peringatanDuplikat', 'Menunggu Verifikasi')
                    ->assertDisabled('#tombolKirimLaporan')
                    ->select('id_perangkat', (string) $perangkatAman->id_perangkat)
                    ->waitForText('Aman — belum ada laporan aktif pada perangkat ini.')
                    ->assertVisible('#budPerangkatAman')
                    ->assertAttributeContains('#peringatanDuplikat', 'class', 'hidden')
                    ->assertEnabled('#tombolKirimLaporan');
            });
        } finally {
            $laporanAktif->statusHistories()->delete();
            $laporanAktif->delete();
            $perangkatAktif->delete();
            $perangkatAman->delete();
        }
    }

    /**
     * PBI 10: Pengajuan dengan deskripsi terlalu pendek menampilkan pesan validasi Bahasa Indonesia.
     */
    public function test_validasi_deskripsi_pendek_menampilkan_pesan_kesalahan(): void
    {
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();
        $cap = time() . '_' . random_int(100, 999);

        $device = Device::create([
            'id_jenis' => DeviceType::firstOrFail()->id_jenis,
            'id_ruangan' => Room::firstOrFail()->id_ruangan,
            'kode_aset' => 'LP-VAL-' . $cap,
            'nama_perangkat' => 'Perangkat Validasi Dusk',
            'kondisi' => 'Rusak Ringan',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($pelapor, $device, $urgensi) {
                $browser->loginAs($pelapor)
                    ->visit('/laporan/buat')
                    ->select('id_perangkat', (string) $device->id_perangkat)
                    ->waitFor('#budPerangkatAman')
                    ->click("label:has(input[name='id_urgensi'][value='{$urgensi->id_urgensi}'])")
                    ->type('deskripsi_kerusakan', 'pendek')
                    ->press('Kirim Laporan')
                    ->waitForText('Deskripsi kerusakan minimal 10 karakter.')
                    ->assertPathIs('/laporan/buat')
                    ->assertSee('Deskripsi kerusakan minimal 10 karakter.');
            });

            $this->assertDatabaseMissing('reports', [
                'id_perangkat' => $device->id_perangkat,
            ]);
        } finally {
            foreach (Report::where('id_perangkat', $device->id_perangkat)->get() as $r) {
                $r->statusHistories()->delete();
                $r->delete();
            }
            $device->delete();
        }
    }
}
