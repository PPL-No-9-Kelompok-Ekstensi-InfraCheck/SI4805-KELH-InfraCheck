<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Assignment;
use App\Models\Device;
use App\Models\RepairProgress;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\ReportStatus;
use App\Models\StatusHistory;
use App\Models\UrgencyLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;

class MonitorReportTest extends TestCase
{
    use RefreshDatabase;

    private User $pelapor;

    private User $admin;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $this->admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $this->teknisi = User::where('email', 'teknisi@infracheck.ac.id')->firstOrFail();
    }

    /**
     * Membuat laporan kerusakan langsung lewat model untuk kebutuhan pengujian.
     */
    private function buatLaporan(
        User $pelapor,
        string $namaStatus = 'Menunggu Verifikasi',
        ?string $namaUrgensi = null,
        ?Device $perangkat = null,
        string $deskripsi = 'Proyektor tidak menyala dan lampu indikator berkedip merah.',
    ): Report {
        $perangkat ??= Device::firstOrFail();
        $status = ReportStatus::where('nama_status', $namaStatus)->firstOrFail();
        $urgensi = $namaUrgensi !== null
            ? UrgencyLevel::where('nama_urgensi', $namaUrgensi)->firstOrFail()
            : UrgencyLevel::firstOrFail();

        return Report::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'id_perangkat' => $perangkat->id_perangkat,
            'id_ruangan' => $perangkat->id_ruangan,
            'id_status' => $status->id_status,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => $deskripsi,
            'waktu_laporan' => now(),
        ]);
    }

    public function test_tamu_tidak_dapat_mengakses_daftar_laporan(): void
    {
        $response = $this->get('/laporan');

        $response->assertRedirect('/login');
    }

    public function test_pelapor_hanya_melihat_laporan_miliknya_sendiri(): void
    {
        $milikSendiri = $this->buatLaporan($this->pelapor, 'Menunggu Verifikasi');
        $milikOrangLain = $this->buatLaporan($this->admin, 'Diverifikasi');

        $response = $this->actingAs($this->pelapor)->get('/laporan');

        $response->assertStatus(200);
        $response->assertSee('Laporan Kerusakan Saya');
        $response->assertSee($milikSendiri->nomor_laporan);
        $response->assertDontSee($milikOrangLain->nomor_laporan);
    }

    public function test_pelapor_dapat_membuka_detail_laporan_miliknya(): void
    {
        $laporan = $this->buatLaporan($this->pelapor);

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(200);
        $response->assertSee($laporan->nomor_laporan);
        $response->assertSee('Detail Laporan');
        $response->assertSee('Progres Penanganan');
        $response->assertSee('Riwayat Status');
        $response->assertSee('Proyektor tidak menyala');
        $response->assertSee($laporan->device->nama_perangkat);
    }

    public function test_pelapor_tidak_dapat_membuka_laporan_milik_pengguna_lain(): void
    {
        $laporan = $this->buatLaporan($this->admin);

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(403);
    }

    public function test_detail_menampilkan_indikator_progres_sesuai_status(): void
    {
        $laporan = $this->buatLaporan($this->pelapor, 'Sedang Dikerjakan');

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(200);
        $response->assertSee('70%');
    }

    public function test_detail_menampilkan_progres_terakhir_dari_teknisi(): void
    {
        $laporan = $this->buatLaporan($this->pelapor, 'Sedang Dikerjakan');

        $penugasan = Assignment::create([
            'id_laporan' => $laporan->id_laporan,
            'id_teknisi' => $this->teknisi->id_pengguna,
            'id_admin_penugas' => $this->admin->id_pengguna,
            'waktu_penugasan' => now(),
            'status_penugasan' => 'aktif',
        ]);

        RepairProgress::create([
            'id_penugasan' => $penugasan->id_penugasan,
            'persentase' => 85,
            'catatan_progres' => 'Penggantian modul lampu proyektor sedang dilakukan.',
            'waktu_progres' => now(),
        ]);

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(200);
        $response->assertSee('85%');
        $response->assertSee($this->teknisi->nama);
        $response->assertSee('Penggantian modul lampu proyektor sedang dilakukan.');

        // Progres pada daftar laporan harus konsisten dengan halaman detail
        $daftar = $this->actingAs($this->pelapor)->get('/laporan');
        $daftar->assertStatus(200);
        $daftar->assertSee('85%');
    }

    public function test_detail_menampilkan_keterangan_laporan_ditolak(): void
    {
        $laporan = $this->buatLaporan($this->pelapor, 'Ditolak');

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(200);
        $response->assertSee('ditolak oleh Admin Unit IT');
        $response->assertSee('0%');
    }

    public function test_detail_menampilkan_riwayat_status_laporan(): void
    {
        $laporan = $this->buatLaporan($this->pelapor, 'Diverifikasi');

        StatusHistory::create([
            'id_laporan' => $laporan->id_laporan,
            'id_status' => $laporan->id_status,
            'id_pengubah' => $this->admin->id_pengguna,
            'waktu_perubahan' => now(),
            'catatan_perubahan' => 'Laporan telah diverifikasi dan akan segera ditugaskan.',
        ]);

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(200);
        $response->assertSee('Laporan telah diverifikasi dan akan segera ditugaskan.');
        $response->assertSee($this->admin->nama);
    }

    public function test_daftar_laporan_dapat_disaring_berdasarkan_status(): void
    {
        $menunggu = $this->buatLaporan($this->pelapor, 'Menunggu Verifikasi');
        $selesai = $this->buatLaporan($this->pelapor, 'Selesai');

        $response = $this->actingAs($this->pelapor)->get('/laporan?status=Selesai');

        $response->assertStatus(200);
        $response->assertSee($selesai->nomor_laporan);
        $response->assertDontSee($menunggu->nomor_laporan);
    }

    public function test_daftar_laporan_dapat_dicari_berdasarkan_nama_perangkat_kode_aset_dan_nomor_laporan(): void
    {
        $perangkatAp = Device::where('kode_aset', 'AST-AP-001')->firstOrFail();
        $perangkatProyektor = Device::where('kode_aset', 'AST-PRJ-001')->firstOrFail();

        $laporanAp = $this->buatLaporan(
            $this->pelapor,
            'Menunggu Verifikasi',
            'Tinggi',
            $perangkatAp,
            'Koneksi Wi-Fi terputus total di ruang kuliah.'
        );
        $laporanProyektor = $this->buatLaporan(
            $this->pelapor,
            'Diverifikasi',
            'Sedang',
            $perangkatProyektor,
            'Lensa proyektor buram dan kabel HDMI longgar.'
        );

        // Cari berdasarkan nama perangkat
        $cariNama = $this->actingAs($this->pelapor)->get('/laporan?cari=Epson');
        $cariNama->assertStatus(200);
        $cariNama->assertSee($laporanProyektor->nomor_laporan);
        $cariNama->assertDontSee($laporanAp->nomor_laporan);

        // Cari berdasarkan kode aset
        $cariKodeAset = $this->actingAs($this->pelapor)->get('/laporan?cari=AST-AP-001');
        $cariKodeAset->assertStatus(200);
        $cariKodeAset->assertSee($laporanAp->nomor_laporan);
        $cariKodeAset->assertDontSee($laporanProyektor->nomor_laporan);

        // Cari berdasarkan nomor laporan lengkap
        $cariNomor = $this->actingAs($this->pelapor)->get('/laporan?cari=' . $laporanProyektor->nomor_laporan);
        $cariNomor->assertStatus(200);
        $cariNomor->assertSee($laporanProyektor->nomor_laporan);
        $cariNomor->assertDontSee($laporanAp->nomor_laporan);

        // Cari berdasarkan angka ID laporan (termasuk format 4 digit nol di depan)
        $cariId = $this->actingAs($this->pelapor)->get('/laporan?cari=' . $laporanProyektor->id_laporan);
        $cariId->assertStatus(200);
        $cariId->assertSee($laporanProyektor->nomor_laporan);
        $cariId->assertDontSee($laporanAp->nomor_laporan);

        $cariIdPadded = $this->actingAs($this->pelapor)->get('/laporan?cari=' . sprintf('%04d', $laporanAp->id_laporan));
        $cariIdPadded->assertStatus(200);
        $cariIdPadded->assertSee($laporanAp->nomor_laporan);
        $cariIdPadded->assertDontSee($laporanProyektor->nomor_laporan);

        // Cari berdasarkan deskripsi kerusakan
        $cariDeskripsi = $this->actingAs($this->pelapor)->get('/laporan?cari=HDMI+longgar');
        $cariDeskripsi->assertStatus(200);
        $cariDeskripsi->assertSee($laporanProyektor->nomor_laporan);
        $cariDeskripsi->assertDontSee($laporanAp->nomor_laporan);
    }

    public function test_daftar_laporan_dapat_disaring_berdasarkan_urgensi_dan_kombinasi_filter(): void
    {
        $perangkatAp = Device::where('kode_aset', 'AST-AP-001')->firstOrFail();
        $perangkatProyektor = Device::where('kode_aset', 'AST-PRJ-001')->firstOrFail();
        $perangkatPc = Device::where('kode_aset', 'AST-PC-LAB-01')->firstOrFail();

        $laporanKritisDikerjakan = $this->buatLaporan(
            $this->pelapor,
            'Sedang Dikerjakan',
            'Kritis',
            $perangkatProyektor,
            'Proyektor mati total sebelum perkuliahan dimulai.'
        );
        $laporanRendahDikerjakan = $this->buatLaporan(
            $this->pelapor,
            'Sedang Dikerjakan',
            'Rendah',
            $perangkatAp,
            'Sinyal Wi-Fi melemah di sudut ruangan.'
        );
        $laporanKritisSelesai = $this->buatLaporan(
            $this->pelapor,
            'Selesai',
            'Kritis',
            $perangkatPc,
            'PC Lab tidak bisa menyala karena catu daya rusak.'
        );

        // Filter urgensi tunggal
        $filterUrgensi = $this->actingAs($this->pelapor)->get('/laporan?urgensi=Kritis');
        $filterUrgensi->assertStatus(200);
        $filterUrgensi->assertSee($laporanKritisDikerjakan->nomor_laporan);
        $filterUrgensi->assertSee($laporanKritisSelesai->nomor_laporan);
        $filterUrgensi->assertDontSee($laporanRendahDikerjakan->nomor_laporan);
        $filterUrgensi->assertSee('Reset');

        // Kombinasi filter status + urgensi + cari
        $kombinasi = $this->actingAs($this->pelapor)->get('/laporan?status=Sedang+Dikerjakan&urgensi=Kritis&cari=Epson');
        $kombinasi->assertStatus(200);
        $kombinasi->assertSee($laporanKritisDikerjakan->nomor_laporan);
        $kombinasi->assertDontSee($laporanRendahDikerjakan->nomor_laporan);
        $kombinasi->assertDontSee($laporanKritisSelesai->nomor_laporan);

        // Kombinasi filter yang tidak menghasilkan data menampilkan keadaan kosong informatif
        $kosong = $this->actingAs($this->pelapor)->get('/laporan?status=Selesai&urgensi=Rendah&cari=TidakDitemukan');
        $kosong->assertStatus(200);
        $kosong->assertSee('Tidak ada laporan yang cocok dengan filter atau pencarian Anda.');
        $kosong->assertSee('Reset Filter');
    }

    public function test_kartu_ringkasan_tetap_menampilkan_total_keseluruhan_saat_filter_aktif(): void
    {
        $this->buatLaporan($this->pelapor, 'Menunggu Verifikasi', 'Rendah');
        $this->buatLaporan($this->pelapor, 'Sedang Dikerjakan', 'Tinggi');
        $laporanSelesai = $this->buatLaporan($this->pelapor, 'Selesai', 'Kritis');
        $this->buatLaporan($this->pelapor, 'Ditolak', 'Sedang');

        // Laporan milik pengguna lain tidak boleh ikut terhitung pada ringkasan pelapor
        $this->buatLaporan($this->admin, 'Selesai', 'Kritis');

        $response = $this->actingAs($this->pelapor)->get('/laporan?status=Selesai&urgensi=Kritis');

        $response->assertStatus(200);
        $response->assertSee($laporanSelesai->nomor_laporan);
        $response->assertViewHas('ringkasan', [
            'total' => 4,
            'aktif' => 2,
            'selesai' => 1,
            'ditolak' => 1,
        ]);
    }

    public function test_detail_pelapor_menampilkan_tautan_tanggapan_hanya_saat_status_selesai(): void
    {
        $laporanSelesai = $this->buatLaporan($this->pelapor, 'Selesai');
        $laporanBerjalan = $this->buatLaporan($this->pelapor, 'Sedang Dikerjakan');

        $responSelesai = $this->actingAs($this->pelapor)->get('/laporan/' . $laporanSelesai->id_laporan);
        $responSelesai->assertStatus(200);
        $responSelesai->assertSee('Beri / Kelola Tanggapan');
        $responSelesai->assertSee(route('reports.comments.create', $laporanSelesai), false);

        $responBerjalan = $this->actingAs($this->pelapor)->get('/laporan/' . $laporanBerjalan->id_laporan);
        $responBerjalan->assertStatus(200);
        $responBerjalan->assertDontSee('Beri / Kelola Tanggapan');
        $responBerjalan->assertDontSee(route('reports.comments.create', $laporanBerjalan), false);
    }

    public function test_detail_pelapor_menampilkan_ringkasan_jumlah_foto_dokumentasi(): void
    {
        $laporan = $this->buatLaporan($this->pelapor, 'Menunggu Verifikasi');

        ReportPhoto::create([
            'id_laporan' => $laporan->id_laporan,
            'lokasi_berkas' => 'uploads/laporan/foto-uji-1.jpg',
            'waktu_unggah' => now(),
        ]);
        ReportPhoto::create([
            'id_laporan' => $laporan->id_laporan,
            'lokasi_berkas' => 'uploads/laporan/foto-uji-2.jpg',
            'waktu_unggah' => now(),
        ]);

        $response = $this->actingAs($this->pelapor)->get('/laporan/' . $laporan->id_laporan);

        $response->assertStatus(200);
        $response->assertSee('Foto Dokumentasi Kerusakan');
        $response->assertSee('2 foto terlampir');
    }
}
