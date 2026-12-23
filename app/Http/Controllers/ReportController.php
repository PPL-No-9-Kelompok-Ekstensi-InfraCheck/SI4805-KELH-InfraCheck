<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Models\Report;
use App\Services\ReportProgressService;
use App\Services\ReportQueryService;
use App\Services\ReportSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportQueryService $queryService,
        private readonly ReportProgressService $progressService,
        private readonly ReportSubmissionService $submissionService,
    ) {}

    /**
     * Menampilkan daftar laporan kerusakan milik Pelapor yang sedang login.
     */
    public function index(Request $request)
    {
        $pelapor = Auth::user();
        $filterStatus = trim((string) $request->query('status', ''));
        $filterUrgensi = trim((string) $request->query('urgensi', ''));
        $kataKunci = trim((string) $request->query('cari', ''));

        $laporan = $this->queryService->daftarUntukPelapor(
            $pelapor->id_pengguna,
            $filterStatus,
            $filterUrgensi,
            $kataKunci,
        );
        $ringkasan = $this->queryService->ringkasanUntukPelapor($pelapor->id_pengguna);
        $opsiFilter = $this->queryService->ambilOpsiFilter();

        return view('reports.index', array_merge($opsiFilter, [
            'laporan' => $laporan,
            'ringkasan' => $ringkasan,
            'filterStatus' => $filterStatus,
            'filterUrgensi' => $filterUrgensi,
            'kataKunci' => $kataKunci,
            'halamanAktif' => 'reports.index',
        ]));
    }

    /**
     * Menampilkan detail laporan kerusakan beserta riwayat status dan progresnya.
     */
    public function show(Report $laporan)
    {
        $pengguna = Auth::user();

        if ($pengguna !== null && $pengguna->hasRole(['Admin', 'Pimpinan'])) {
            $statusController = app(ReportStatusController::class);

            return $statusController->show($laporan);
        }

        $this->pastikanPemilikLaporan($laporan, 'Anda tidak berhak melihat laporan milik pengguna lain.');

        $this->progressService->muatDetailLaporan($laporan);
        $penugasan = $this->progressService->ambilPenugasanTerbaru($laporan);
        $progres = $this->progressService->susunProgres($laporan);

        return view('reports.show', [
            'laporan' => $laporan,
            'penugasan' => $penugasan,
            'progres' => $progres,
            'halamanAktif' => 'reports.show',
        ]);
    }

    /**
     * Menampilkan formulir pengajuan laporan kerusakan oleh Pelapor.
     */
    public function create()
    {
        return view('reports.create', $this->queryService->ambilOpsiFormulir());
    }

    /**
     * Memeriksa apakah perangkat masih memiliki laporan aktif (deteksi laporan ganda).
     * Dipanggil lewat AJAX dari formulir buat maupun edit laporan.
     */
    public function check(Request $request)
    {
        $request->validate([
            'id_perangkat' => ['required', 'integer', 'exists:devices,id_perangkat'],
            'kecualikan_laporan' => ['nullable', 'integer'],
        ]);

        $kecualikanId = $request->filled('kecualikan_laporan')
            ? (int) $request->input('kecualikan_laporan')
            : null;

        $laporanAktif = $this->queryService->cariLaporanAktif(
            (int) $request->input('id_perangkat'),
            $kecualikanId,
        );

        if (! $laporanAktif) {
            return response()->json(['duplikat' => false]);
        }

        $statusAktif = $laporanAktif->status;

        return response()->json([
            'duplikat' => true,
            'id_laporan' => $laporanAktif->id_laporan,
            'nomor_laporan' => $laporanAktif->nomor_laporan,
            'nama_status' => $statusAktif->nama_status,
        ]);
    }

    /**
     * Menampilkan formulir pembaruan informasi laporan kerusakan oleh Pelapor (PBI 12).
     */
    public function edit(Report $laporan)
    {
        $this->pastikanPemilikLaporan($laporan, 'Anda tidak berhak memperbarui laporan milik pengguna lain.');

        $laporan->load(['status', 'photos', 'device.deviceType', 'device.room.building']);

        $penolakan = $this->tolakJikaTidakDapatDiperbarui($laporan);
        if ($penolakan !== null) {
            return $penolakan;
        }

        $opsiFormulir = $this->queryService->ambilOpsiFormulir();

        return view('reports.edit', array_merge($opsiFormulir, [
            'laporan' => $laporan,
            'halamanAktif' => 'reports.edit',
        ]));
    }

    /**
     * Memperbarui informasi laporan kerusakan beserta foto dokumentasinya (PBI 12).
     */
    public function update(UpdateReportRequest $request, Report $laporan)
    {
        $penolakan = $this->tolakJikaTidakDapatDiperbarui($laporan);
        if ($penolakan !== null) {
            return $penolakan;
        }

        $data = $request->validated();
        $idPerangkat = (int) $data['id_perangkat'];

        if ($this->queryService->cariLaporanAktif($idPerangkat, (int) $laporan->id_laporan)) {
            return $this->kembaliDenganError(
                'id_perangkat',
                'Perangkat ini masih memiliki laporan aktif yang sedang ditangani. Silakan pilih perangkat lain.',
            );
        }

        $idFotoDihapus = array_map('intval', $data['hapus_foto'] ?? []);
        $fotoBaru = Arr::wrap($request->file('foto', []));
        $galatFoto = $this->submissionService->perbaruiLaporan($laporan, $data, $idFotoDihapus, $fotoBaru);

        if ($galatFoto !== null) {
            return $this->kembaliDenganError('foto', $galatFoto);
        }

        return $this->keDetailLaporan($laporan, 'success', 'Informasi laporan kerusakan berhasil diperbarui.');
    }

    /**
     * Menyimpan laporan kerusakan baru beserta foto dokumentasinya.
     */
    public function store(StoreReportRequest $request)
    {
        $pelapor = Auth::user();
        $data = $request->validated();

        if ($this->queryService->cariLaporanAktif((int) $data['id_perangkat'])) {
            return $this->kembaliDenganError(
                'id_perangkat',
                'Perangkat ini masih memiliki laporan aktif yang sedang ditangani. Laporan ganda tidak dapat diajukan.',
            );
        }

        $daftarFoto = Arr::wrap($request->file('foto', []));
        $laporan = $this->submissionService->buatLaporan($pelapor, $data, $daftarFoto);

        $redirect = redirect()->route('reports.create');

        return $redirect->with([
            'status' => 'Laporan kerusakan berhasil diajukan.',
            'nomor_laporan' => $laporan->nomor_laporan,
        ]);
    }

    /**
     * Memastikan pengguna yang login adalah pelapor pemilik laporan.
     */
    private function pastikanPemilikLaporan(Report $laporan, string $pesan): void
    {
        abort_unless((int) $laporan->id_pelapor === (int) Auth::id(), 403, $pesan);
    }

    /**
     * Menolak akses pembaruan apabila status laporan bukan lagi Menunggu Verifikasi.
     */
    private function tolakJikaTidakDapatDiperbarui(Report $laporan): ?RedirectResponse
    {
        $laporan->loadMissing('status');

        if ($laporan->dapatDiperbarui()) {
            return null;
        }

        $status = $laporan->status;
        $namaStatus = $status?->nama_status ?? 'diproses';
        $pesan = 'Laporan tidak dapat diperbarui karena statusnya sudah "'
            . $namaStatus
            . '". Pembaruan hanya diizinkan saat status masih Menunggu Verifikasi.';

        return $this->keDetailLaporan($laporan, 'error', $pesan);
    }

    /**
     * Mengembalikan pengguna ke halaman sebelumnya dengan input lama dan satu pesan galat.
     */
    private function kembaliDenganError(string $kolom, string $pesan): RedirectResponse
    {
        $redirect = back()->withInput();

        return $redirect->withErrors([$kolom => $pesan]);
    }

    /**
     * Mengarahkan pengguna ke halaman detail laporan dengan pesan flash.
     */
    private function keDetailLaporan(Report $laporan, string $kunciFlash, string $pesan): RedirectResponse
    {
        $redirect = redirect()->route('reports.show', $laporan->id_laporan);

        return $redirect->with($kunciFlash, $pesan);
    }
}
