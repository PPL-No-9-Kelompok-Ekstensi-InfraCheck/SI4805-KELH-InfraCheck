<?php

namespace Tests\Browser;

use App\Models\Assignment;
use App\Models\Device;
use App\Models\RepairDocument;
use App\Models\RepairProgress;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\UrgencyLevel;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

#[Group('pbi18')]
class Pbi18DokumentasiPerbaikanTest extends DuskTestCase
{
    /**
     * PBI 18: Teknisi dapat mengunggah dokumentasi sebelum & sesudah perbaikan melalui browser.
     */
    public function test_teknisi_dapat_mengunggah_dokumentasi_hasil_perbaikan(): void
    {
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $teknisi = User::where('email', 'teknisi@infracheck.ac.id')->firstOrFail();
        $device = Device::firstOrFail();
        $kondisiAwal = $device->kondisi?->value ?? 'Baik';
        $status = ReportStatus::where('nama_status', 'Ditugaskan')->firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();

        $report = Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $device->id_perangkat,
            'id_ruangan' => $device->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'id_admin_verifikator' => $admin->id_pengguna,
            'deskripsi_kerusakan' => 'Dokumentasi uji Dusk ' . time(),
            'waktu_laporan' => now(),
            'waktu_verifikasi' => now(),
        ]);

        $assignment = Assignment::create([
            'id_laporan' => $report->id_laporan,
            'id_teknisi' => $teknisi->id_pengguna,
            'id_admin_penugas' => $admin->id_pengguna,
            'waktu_penugasan' => now(),
            'status_penugasan' => 'aktif',
        ]);

        // Buat berkas gambar PNG valid 1x1 sementara untuk unggah via browser
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $fotoSebelumPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dusk_sebelum_' . time() . '.png';
        $fotoSesudahPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dusk_sesudah_' . time() . '.png';
        file_put_contents($fotoSebelumPath, $pngBytes);
        file_put_contents($fotoSesudahPath, $pngBytes);

        $tindakan = 'Penggantian kabel dan pengujian perangkat uji Dusk ' . time();

        try {
            $this->browse(function (Browser $browser) use ($teknisi, $assignment, $fotoSebelumPath, $fotoSesudahPath, $tindakan) {
                $browser->loginAs($teknisi)
                    ->visit('/dokumentasi-perbaikan/' . $assignment->id_penugasan)
                    ->assertSee('Dokumentasi Hasil Perbaikan')
                    ->attach('input[name="foto_sebelum[]"]', $fotoSebelumPath)
                    ->attach('input[name="foto_sesudah[]"]', $fotoSesudahPath)
                    ->type('tindakan', $tindakan)
                    ->type('suku_cadang', 'Kabel HDMI (1 unit)')
                    ->select('kondisi_perangkat', 'Baik')
                    ->press('Simpan & Tandai Selesai')
                    ->waitForLocation('/dokumentasi-perbaikan/' . $assignment->id_penugasan)
                    ->assertSee('Dokumentasi perbaikan berhasil disimpan')
                    ->assertSee('Foto Sebelum Perbaikan')
                    ->assertSee('Foto Sesudah Perbaikan')
                    ->assertSee('Menunggu Validasi');
            });
        } finally {
            @unlink($fotoSebelumPath);
            @unlink($fotoSesudahPath);

            $progressIds = RepairProgress::where('id_penugasan', $assignment->id_penugasan)->pluck('id_progres');
            $docs = RepairDocument::whereIn('id_progres', $progressIds)->get();

            foreach ($docs as $doc) {
                $lokasi = $doc->ambilLokasiBerkas();
                if ($lokasi !== '' && Storage::disk(RepairDocument::DISK)->exists($lokasi)) {
                    Storage::disk(RepairDocument::DISK)->delete($lokasi);
                }
            }

            RepairDocument::whereIn('id_progres', $progressIds)->delete();
            RepairProgress::where('id_penugasan', $assignment->id_penugasan)->delete();
            $assignment->delete();
            $report->statusHistories()->delete();
            $report->delete();
            $device->update(['kondisi' => $kondisiAwal]);
        }
    }
}
