<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Device;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\UrgencyLevel;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;

class CreateReportTest extends TestCase
{
    use RefreshDatabase;

    private User $pelapor;

    /**
     * Berkas foto yang dihasilkan selama pengujian untuk dibersihkan.
     *
     * @var list<string>
     */
    private static array $berkasFoto = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->pelapor = User::where('email', 'pelapor@infracheck.ac.id')->first();
    }

    /**
     * Menghapus berkas foto yang dihasilkan selama pengujian.
     */
    protected function tearDown(): void
    {
        foreach (self::$berkasFoto as $lokasi) {
            $jalur = public_path($lokasi);
            if (is_file($jalur)) {
                @unlink($jalur);
            }
        }
        self::$berkasFoto = [];

        parent::tearDown();
    }

    public function test_tamu_tidak_dapat_mengakses_formulir_laporan(): void
    {
        $response = $this->get('/laporan/buat');
        $response->assertRedirect('/login');
    }

    public function test_formulir_laporan_dapat_ditampilkan(): void
    {
        $response = $this->actingAs($this->pelapor)->get('/laporan/buat');

        $response->assertStatus(200);
        $response->assertSee('Formulir Pengajuan Laporan Kerusakan');
        $response->assertSee('AST-AP-001');
    }

    public function test_pelapor_dapat_mengajukan_laporan_tanpa_foto(): void
    {
        $device = Device::where('kode_aset', 'AST-AP-001')->first();
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Tinggi')->first();
        $statusAwal = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->first();

        $response = $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Access point tidak mengeluarkan sinyal wifi sejak tadi pagi.',
        ]);

        $response->assertRedirect('/laporan/buat');
        $response->assertSessionHas('status', 'Laporan kerusakan berhasil diajukan.');

        $laporan = Report::where('id_perangkat', $device->id_perangkat)->first();
        $this->assertNotNull($laporan);
        $this->assertSame($this->pelapor->id_pengguna, $laporan->id_pelapor);
        $this->assertSame($device->id_ruangan, $laporan->id_ruangan);
        $this->assertSame($statusAwal->id_status, $laporan->id_status);
        $this->assertNull($laporan->id_prioritas);
        $this->assertNull($laporan->id_admin_verifikator);
    }

    public function test_pelapor_dapat_mengunggah_foto_dokumentasi(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Kritis')->first();

        $response = $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Proyektor tidak menyala sama sekali dan layar mati.',
            'foto' => [
                UploadedFile::fake()->image('bukti1.png'),
                UploadedFile::fake()->image('bukti2.png'),
            ],
        ]);

        $response->assertRedirect();

        $laporan = Report::where('id_perangkat', $device->id_perangkat)->firstOrFail();

        $this->assertSame(2, $laporan->photos()->count());
        $laporan->photos->each(function ($foto) {
            $this->assertStringStartsWith('uploads/laporan/', $foto->lokasi_berkas);
            $this->assertFileExists(public_path($foto->lokasi_berkas));

            // Catat berkas agar dibersihkan setelah pengujian
            self::$berkasFoto[] = $foto->lokasi_berkas;
        });
    }

    public function test_laporan_ganda_pada_perangkat_aktif_ditolak(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Sedang')->first();

        // Buat laporan pertama (masih aktif: Menunggu Verifikasi)
        $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Perangkat mati total dan tidak mau menyala sama sekali.',
        ]);

        // Pengajuan kedua untuk perangkat yang sama harus ditolak
        $response = $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Perangkat masih rusak, melaporkan kembali kerusakan itu.',
        ]);

        $response->assertSessionHasErrors('id_perangkat');

        $this->assertSame(1, Report::where('id_perangkat', $device->id_perangkat)->count());
    }

    public function test_data_laporan_tidak_valid_ditolak_validasi(): void
    {
        $device = Device::firstOrFail();

        $response = $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => '',
            'deskripsi_kerusakan' => 'pendek',
        ]);

        $response->assertSessionHasErrors(['id_urgensi', 'deskripsi_kerusakan']);
        $this->assertSame(0, Report::count());
    }

    public function test_endpoint_cek_duplikat_mengenali_laporan_aktif(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();

        $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => 'Perangkat error dan layar menampilkan kode kesalahan.',
        ]);

        $response = $this->actingAs($this->pelapor)->getJson(
            '/laporan/cek-duplikat?id_perangkat=' . $device->id_perangkat
        );

        $response->assertStatus(200)
            ->assertJson([
                'duplikat' => true,
                'nama_status' => 'Menunggu Verifikasi',
            ]);
    }

    public function test_endpoint_cek_duplikat_tanpa_laporan_aktif(): void
    {
        $device = Device::whereDoesntHave('reports')->firstOrFail();

        $response = $this->actingAs($this->pelapor)->getJson(
            '/laporan/cek-duplikat?id_perangkat=' . $device->id_perangkat
        );

        $response->assertStatus(200)
            ->assertJson(['duplikat' => false]);
    }

    public function test_unggah_lebih_dari_lima_foto_ditolak(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Tinggi')->firstOrFail();

        $enamFoto = [];
        for ($i = 1; $i <= 6; $i++) {
            $enamFoto[] = UploadedFile::fake()->image('bukti_' . $i . '.png');
        }

        $response = $this->actingAs($this->pelapor)
            ->from('/laporan/buat')
            ->post('/laporan', [
                'id_perangkat' => $device->id_perangkat,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => 'Mencoba mengunggah lebih dari lima foto dokumentasi sekaligus.',
                'foto' => $enamFoto,
            ]);

        $response->assertRedirect('/laporan/buat');
        $response->assertSessionHasErrors('foto');
        $this->assertSame(0, Report::count());
    }

    public function test_unggah_format_non_gambar_dan_ukuran_lebih_dari_dua_mb_ditolak(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Sedang')->firstOrFail();

        // Format berkas non-gambar (PDF) ditolak
        $responPdf = $this->actingAs($this->pelapor)
            ->from('/laporan/buat')
            ->post('/laporan', [
                'id_perangkat' => $device->id_perangkat,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => 'Melampirkan berkas PDF yang bukan gambar sebagai bukti kerusakan.',
                'foto' => [
                    UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                ],
            ]);

        $responPdf->assertRedirect('/laporan/buat');
        $responPdf->assertSessionHasErrors('foto.0');

        // Ukuran foto melebihi 2 MB (2048 KB) ditolak
        $responBesar = $this->actingAs($this->pelapor)
            ->from('/laporan/buat')
            ->post('/laporan', [
                'id_perangkat' => $device->id_perangkat,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => 'Melampirkan foto dokumentasi dengan ukuran melebihi batas dua megabita.',
                'foto' => [
                    UploadedFile::fake()->image('foto_besar.jpg')->size(2500),
                ],
            ]);

        $responBesar->assertRedirect('/laporan/buat');
        $responBesar->assertSessionHasErrors('foto.0');
        $this->assertSame(0, Report::count());
    }

    public function test_pengajuan_ulang_pada_perangkat_dengan_laporan_selesai_ditolak_atau_dibatalkan_diizinkan(): void
    {
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Tinggi')->firstOrFail();
        $statusAwal = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $daftarPerangkat = Device::orderBy('id_perangkat')->take(3)->get()->values();
        $statusPenutup = ['Selesai', 'Ditolak', 'Dibatalkan'];

        foreach ($statusPenutup as $indeks => $namaStatus) {
            $device = $daftarPerangkat[$indeks];
            $statusLama = ReportStatus::where('nama_status', $namaStatus)->firstOrFail();

            // Buat laporan sebelumnya yang sudah berstatus penutup
            Report::create([
                'id_pelapor' => $this->pelapor->id_pengguna,
                'id_perangkat' => $device->id_perangkat,
                'id_ruangan' => $device->id_ruangan,
                'id_status' => $statusLama->id_status,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => 'Laporan terdahulu yang sudah berstatus ' . $namaStatus . '.',
                'waktu_laporan' => now()->subDay(),
            ]);

            // Endpoint cek duplikat tidak menandai perangkat ini sebagai duplikat
            $this->actingAs($this->pelapor)
                ->getJson('/laporan/cek-duplikat?id_perangkat=' . $device->id_perangkat)
                ->assertStatus(200)
                ->assertJson(['duplikat' => false]);

            // Pengajuan ulang harus berhasil
            $response = $this->actingAs($this->pelapor)->post('/laporan', [
                'id_perangkat' => $device->id_perangkat,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => 'Perangkat kembali mengalami gangguan setelah laporan sebelumnya ' . $namaStatus . '.',
            ]);

            $response->assertRedirect('/laporan/buat');
            $response->assertSessionHas('status', 'Laporan kerusakan berhasil diajukan.');

            $this->assertSame(2, Report::where('id_perangkat', $device->id_perangkat)->count());
            $this->assertTrue(
                Report::where('id_perangkat', $device->id_perangkat)
                    ->where('id_status', $statusAwal->id_status)
                    ->exists()
            );
        }
    }

    public function test_deskripsi_kerusakan_ditrim_dan_hanya_spasi_ditolak(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::where('nama_urgensi', 'Rendah')->firstOrFail();

        // Deskripsi hanya berisi spasi harus ditolak
        $responSpasi = $this->actingAs($this->pelapor)
            ->from('/laporan/buat')
            ->post('/laporan', [
                'id_perangkat' => $device->id_perangkat,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => '               ',
            ]);

        $responSpasi->assertRedirect('/laporan/buat');
        $responSpasi->assertSessionHasErrors('deskripsi_kerusakan');

        // Deskripsi yang panjangnya < 10 karakter setelah di-trim harus ditolak
        $responPendek = $this->actingAs($this->pelapor)
            ->from('/laporan/buat')
            ->post('/laporan', [
                'id_perangkat' => $device->id_perangkat,
                'id_urgensi' => $urgensi->id_urgensi,
                'deskripsi_kerusakan' => '     rusak     ',
            ]);

        $responPendek->assertRedirect('/laporan/buat');
        $responPendek->assertSessionHasErrors('deskripsi_kerusakan');
        $this->assertSame(0, Report::count());

        // Deskripsi valid dengan spasi di awal dan akhir tersimpan bersih tanpa spasi berlebih
        $responValid = $this->actingAs($this->pelapor)->post('/laporan', [
            'id_perangkat' => $device->id_perangkat,
            'id_urgensi' => $urgensi->id_urgensi,
            'deskripsi_kerusakan' => "   Access point tidak merespons dan lampu indikator mati total.   \n",
        ]);

        $responValid->assertRedirect('/laporan/buat');
        $this->assertDatabaseHas('reports', [
            'id_perangkat' => $device->id_perangkat,
            'deskripsi_kerusakan' => 'Access point tidak merespons dan lampu indikator mati total.',
        ]);
    }

    public function test_role_tanpa_permission_reports_create_ditolak_403(): void
    {
        $device = Device::firstOrFail();
        $urgensi = UrgencyLevel::firstOrFail();
        $teknisi = User::where('email', 'teknisi@infracheck.ac.id')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@infracheck.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();

        foreach ([$teknisi, $pimpinan] as $penggunaTanpaIzin) {
            $this->actingAs($penggunaTanpaIzin)
                ->get('/laporan/buat')
                ->assertStatus(403);

            $this->actingAs($penggunaTanpaIzin)
                ->post('/laporan', [
                    'id_perangkat' => $device->id_perangkat,
                    'id_urgensi' => $urgensi->id_urgensi,
                    'deskripsi_kerusakan' => 'Percobaan pengajuan laporan dari role tanpa hak akses reports.create.',
                ])
                ->assertStatus(403);

            $this->actingAs($penggunaTanpaIzin)
                ->getJson('/laporan/cek-duplikat?id_perangkat=' . $device->id_perangkat)
                ->assertStatus(403);
        }

        $this->assertSame(0, Report::count());

        // Role yang memiliki permission reports.create (mis. Admin) tetap diizinkan
        $this->actingAs($admin)
            ->get('/laporan/buat')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->getJson('/laporan/cek-duplikat?id_perangkat=' . $device->id_perangkat)
            ->assertStatus(200)
            ->assertJson(['duplikat' => false]);
    }
}
