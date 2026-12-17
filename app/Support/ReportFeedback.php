<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Tanggapan pelapor atas hasil penanganan (PBI 20): kesesuaian, rating, dan komentar.
 * Menggantikan array hasil validasi agar format teks tanggapan dan catatan riwayat
 * disusun di satu tempat.
 */
final class ReportFeedback
{
    public const SUDAH_SESUAI = 'sudah_sesuai';

    public const BELUM_SESUAI = 'belum_sesuai';

    private const MAX_RATING = 5;

    private function __construct(
        public readonly bool $sudahSesuai,
        public readonly int $rating,
        public readonly string $komentar,
    ) {}

    /**
     * Validasi input formulir tanggapan lalu bentuk objek tanggapan.
     */
    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'kesesuaian' => ['required', 'in:'.self::SUDAH_SESUAI.','.self::BELUM_SESUAI],
            'rating' => ['required', 'integer', 'min:1', 'max:'.self::MAX_RATING],
            'komentar' => ['required', 'string', 'max:2000'],
        ], [
            'kesesuaian.required' => 'Pilih konfirmasi apakah perbaikan sudah sesuai atau belum.',
            'kesesuaian.in' => 'Pilihan kesesuaian tidak valid.',
            'rating.required' => 'Pilih penilaian layanan berupa rating bintang 1–5.',
            'rating.integer' => 'Nilai rating tidak valid.',
            'rating.min' => 'Rating layanan minimal 1 bintang.',
            'rating.max' => 'Rating layanan maksimal 5 bintang.',
            'komentar.required' => 'Komentar masukan wajib diisi.',
            'komentar.max' => 'Komentar maksimal 2.000 karakter.',
        ]);

        return new self(
            $validated['kesesuaian'] === self::SUDAH_SESUAI,
            (int) $validated['rating'],
            trim($validated['komentar']),
        );
    }

    /**
     * Label kesesuaian untuk teks tanggapan: "Sudah Sesuai" / "Belum Sesuai".
     */
    public function label(): string
    {
        return $this->sudahSesuai ? 'Sudah Sesuai' : 'Belum Sesuai';
    }

    /**
     * Isi tanggapan berformat terstruktur. Format ini dibaca kembali oleh
     * Comment::getParsedDataAttribute(), jadi jangan diubah tanpa menyesuaikannya.
     */
    public function isiTanggapan(): string
    {
        $bintang = str_repeat('★', $this->rating).str_repeat('☆', self::MAX_RATING - $this->rating);

        return sprintf("[%s] Penilaian: %s (%d/5)\n%s", $this->label(), $bintang, $this->rating, $this->komentar);
    }

    /**
     * Catatan riwayat status saat tanggapan pertama kali dikirim.
     */
    public function catatanKirim(): string
    {
        $format = $this->sudahSesuai
            ? 'Pelapor mengonfirmasi hasil perbaikan sudah sesuai (Rating: %d/5): "%s". Laporan ditutup.'
            : 'Pelapor menyatakan perbaikan belum sesuai (Rating: %d/5): "%s". Laporan dibuka kembali untuk verifikasi ulang admin.';

        return sprintf($format, $this->rating, $this->komentar);
    }

    /**
     * Catatan riwayat status saat tanggapan diperbarui.
     */
    public function catatanPerbarui(): string
    {
        return sprintf(
            'Pelapor memperbarui tanggapan penanganan (%s, Rating: %d/5): "%s".',
            $this->label(),
            $this->rating,
            $this->komentar
        );
    }

    /**
     * Pesan sukses setelah tanggapan pertama kali dikirim.
     */
    public function pesanSukses(): string
    {
        return $this->sudahSesuai
            ? 'Tanggapan dan penilaian Anda berhasil disimpan. Terima kasih atas kerja samanya!'
            : 'Tanggapan berhasil dikirim. Laporan telah dikembalikan ke antrean Admin untuk verifikasi dan tindak lanjut perbaikan.';
    }
}
