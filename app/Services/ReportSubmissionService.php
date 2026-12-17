<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportSubmissionService
{
    public function __construct(
        private readonly ReportPhotoService $photoService,
    ) {}

    /**
     * Membuat laporan kerusakan baru beserta foto dokumentasinya dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $daftarFoto
     */
    public function buatLaporan(User $pelapor, array $data, array $daftarFoto): Report
    {
        $statusAwal = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $perangkat = Device::findOrFail($data['id_perangkat']);

        return DB::transaction(function () use ($pelapor, $data, $perangkat, $statusAwal, $daftarFoto): Report {
            $laporan = Report::create([
                'id_pelapor' => $pelapor->id_pengguna,
                'id_perangkat' => $perangkat->id_perangkat,
                'id_ruangan' => $perangkat->id_ruangan,
                'id_status' => $statusAwal->id_status,
                'id_urgensi' => $data['id_urgensi'],
                'deskripsi_kerusakan' => $data['deskripsi_kerusakan'],
                'waktu_laporan' => now(),
            ]);

            $this->photoService->simpanDaftarFoto($laporan, $daftarFoto);

            return $laporan;
        });
    }

    /**
     * Memperbarui informasi laporan serta foto dokumentasinya.
     * Mengembalikan pesan galat jika kuota foto terlampaui, atau null jika berhasil.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $idFotoDihapus
     * @param  array<int, UploadedFile>  $fotoBaru
     */
    public function perbaruiLaporan(
        Report $laporan,
        array $data,
        array $idFotoDihapus,
        array $fotoBaru,
    ): ?string {
        $fotoYangDihapus = $this->photoService->ambilFotoUntukDihapus($laporan, $idFotoDihapus);
        $galatKuota = $this->photoService->periksaKuotaFoto(
            $laporan,
            $fotoYangDihapus->count(),
            count($fotoBaru),
        );

        if ($galatKuota !== null) {
            return $galatKuota;
        }

        $perangkat = Device::findOrFail($data['id_perangkat']);
        $berkasLama = $this->simpanPerubahan($laporan, $perangkat, $data, $fotoYangDihapus, $fotoBaru);
        $this->photoService->hapusBerkasFisik($berkasLama);

        return null;
    }

    /**
     * Menyimpan perubahan laporan dan catatan fotonya dalam satu transaksi basis data.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $fotoBaru
     * @return array<int, string>
     */
    private function simpanPerubahan(
        Report $laporan,
        Device $perangkat,
        array $data,
        Collection $fotoYangDihapus,
        array $fotoBaru,
    ): array {
        return DB::transaction(function () use ($laporan, $perangkat, $data, $fotoYangDihapus, $fotoBaru): array {
            $laporan->update([
                'id_perangkat' => $perangkat->id_perangkat,
                'id_ruangan' => $perangkat->id_ruangan,
                'id_urgensi' => $data['id_urgensi'],
                'deskripsi_kerusakan' => $data['deskripsi_kerusakan'],
            ]);

            $berkasLama = $this->photoService->hapusCatatanFoto($laporan, $fotoYangDihapus);
            $this->photoService->simpanDaftarFoto($laporan, $fotoBaru);

            return $berkasLama;
        });
    }
}
