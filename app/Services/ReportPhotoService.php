<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ReportPhotoService
{
    public const MAKSIMAL_FOTO = 5;

    /**
     * Mengambil daftar foto milik laporan tertentu yang ditandai untuk dihapus.
     *
     * @param  array<int, int>  $idFoto
     */
    public function ambilFotoUntukDihapus(Report $laporan, array $idFoto): Collection
    {
        if ($idFoto === []) {
            return collect();
        }

        $relasiFoto = $laporan->photos();
        $relasiFoto->whereIn('id_foto', $idFoto);

        return $relasiFoto->get();
    }

    /**
     * Memeriksa apakah total foto setelah penghapusan dan penambahan melebihi batas maksimal.
     */
    public function periksaKuotaFoto(Report $laporan, int $jumlahDihapus, int $jumlahBaru): ?string
    {
        $jumlahSaatIni = $laporan->photos()->count();
        $jumlahFotoTersisa = $jumlahSaatIni - $jumlahDihapus;

        if (($jumlahFotoTersisa + $jumlahBaru) <= self::MAKSIMAL_FOTO) {
            return null;
        }

        $sisaSlot = max(0, self::MAKSIMAL_FOTO - $jumlahFotoTersisa);

        return 'Total foto dokumentasi pada laporan maksimal ' . self::MAKSIMAL_FOTO
            . ' foto. Anda masih memiliki ' . $jumlahFotoTersisa
            . ' foto, sehingga hanya dapat mengunggah maksimal ' . $sisaSlot . ' foto tambahan.';
    }

    /**
     * Menghapus catatan foto dari basis data dan mengembalikan jalur berkas fisiknya.
     *
     * @return array<int, string>
     */
    public function hapusCatatanFoto(Report $laporan, Collection $fotoYangDihapus): array
    {
        if ($fotoYangDihapus->isEmpty()) {
            return [];
        }

        $idDihapus = $fotoYangDihapus->pluck('id_foto')->all();
        $lokasiBerkas = $fotoYangDihapus->pluck('lokasi_berkas')->all();

        $relasiFoto = $laporan->photos();
        $relasiFoto->whereIn('id_foto', $idDihapus);
        $relasiFoto->delete();

        return $lokasiBerkas;
    }

    /**
     * Menyimpan daftar foto dokumentasi laporan ke direktori publik dan mencatatnya di basis data.
     *
     * @param  array<int, UploadedFile>  $daftarFoto
     */
    public function simpanDaftarFoto(Report $laporan, array $daftarFoto): void
    {
        if ($daftarFoto === []) {
            return;
        }

        $direktori = $this->pastikanDirektoriUnggah();

        foreach ($daftarFoto as $foto) {
            if ($foto instanceof UploadedFile) {
                $this->simpanSatuFoto($laporan, $foto, $direktori);
            }
        }
    }

    /**
     * Menghapus berkas fisik foto lama dari direktori publik.
     *
     * @param  array<int, ?string>  $daftarLokasi
     */
    public function hapusBerkasFisik(array $daftarLokasi): void
    {
        foreach ($daftarLokasi as $lokasi) {
            if (! $lokasi) {
                continue;
            }

            $jalurBerkas = public_path($lokasi);
            if (is_file($jalurBerkas)) {
                @unlink($jalurBerkas);
            }
        }
    }

    /**
     * Memastikan direktori unggahan foto laporan tersedia.
     */
    private function pastikanDirektoriUnggah(): string
    {
        $direktori = public_path('uploads/laporan');

        if (! is_dir($direktori)) {
            mkdir($direktori, 0755, true);
        }

        return $direktori;
    }

    /**
     * Menyimpan satu berkas foto ke disk dan membuat catatan ReportPhoto.
     */
    private function simpanSatuFoto(Report $laporan, UploadedFile $foto, string $direktori): void
    {
        $namaBerkas = $this->buatNamaBerkas($laporan, $foto);
        $foto->move($direktori, $namaBerkas);

        ReportPhoto::create([
            'id_laporan' => $laporan->id_laporan,
            'lokasi_berkas' => 'uploads/laporan/' . $namaBerkas,
            'waktu_unggah' => now(),
        ]);
    }

    /**
     * Menghasilkan nama berkas foto yang aman dan unik.
     */
    private function buatNamaBerkas(Report $laporan, UploadedFile $foto): string
    {
        $namaAsli = preg_replace('/[^A-Za-z0-9\.\-_]/', '', $foto->getClientOriginalName());

        if ($namaAsli === '' || $namaAsli === null) {
            $ekstensi = $foto->guessExtension() ?: 'jpg';
            $namaAsli = 'foto.' . $ekstensi;
        }

        return time() . '_' . $laporan->id_laporan . '_' . Str::random(8) . '_' . $namaAsli;
    }
}
