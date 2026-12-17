<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Permission;
use App\Models\Room;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\UrgencyLevel;
use App\Models\Priority;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Database\Seeders\DatabaseSeeder;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin()
    {
        return User::where('email', 'admin@infracheck.ac.id')->first();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'id_jenis'       => DeviceType::first()->id_jenis,
            'id_ruangan'     => Room::first()->id_ruangan,
            'kode_aset'      => 'AST-NEW-001',
            'nama_perangkat' => 'Perangkat Uji',
            'kondisi'        => 'Baik',
        ], $override);
    }

    public function test_index_can_be_rendered(): void
    {
        $response = $this->actingAs($this->admin())->get(route('devices.index'));

        $response->assertStatus(200);
        $response->assertSee('Access Point Cisco AP-01');
        $response->assertSee('AST-AP-001');
        $response->assertSee('Jaringan & Internet');
        $response->assertSee('Gedung Kuliah Bersama 1');
    }

    public function test_index_membatasi_data_per_halaman(): void
    {
        Device::query()->delete();

        for ($i = 1; $i <= 20; $i++) {
            Device::create($this->payload([
                'kode_aset'      => sprintf('AST-PAGE-%02d', $i),
                'nama_perangkat' => sprintf('Perangkat Halaman %02d', $i),
            ]));
        }

        $response = $this->actingAs($this->admin())->get(route('devices.index'));

        $response->assertOk();
        $response->assertSee('Perangkat Halaman 01');
        $response->assertDontSee('Perangkat Halaman 20');
        $response->assertSee('?page=2');
    }

    public function test_create_page_can_be_rendered(): void
    {
        $response = $this->actingAs($this->admin())->get(route('devices.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Perangkat');
    }

    public function test_edit_page_can_be_rendered(): void
    {
        $device = Device::first();

        $response = $this->actingAs($this->admin())->get(route('devices.edit', $device));

        $response->assertStatus(200);
        $response->assertSee($device->kode_aset);
    }

    public function test_store_creates_device(): void
    {
        $response = $this->actingAs($this->admin())->post(route('devices.store'), $this->payload());

        $response->assertRedirect(route('devices.index'));
        $this->assertDatabaseHas('devices', [
            'kode_aset'      => 'AST-NEW-001',
            'nama_perangkat' => 'Perangkat Uji',
            'kondisi'        => 'Baik',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin())->post(route('devices.store'), [
            'id_jenis'       => '',
            'id_ruangan'     => '',
            'kode_aset'      => '',
            'nama_perangkat' => '',
            'kondisi'        => '',
        ]);

        $response->assertSessionHasErrors(['id_jenis', 'id_ruangan', 'kode_aset', 'nama_perangkat', 'kondisi']);
    }

    public function test_store_validates_unique_kode_aset(): void
    {
        $response = $this->actingAs($this->admin())
            ->post(route('devices.store'), $this->payload(['kode_aset' => 'AST-AP-001']));

        $response->assertSessionHasErrors('kode_aset');
    }

    public function test_store_validates_invalid_kondisi(): void
    {
        $response = $this->actingAs($this->admin())
            ->post(route('devices.store'), $this->payload(['kondisi' => 'Hancur']));

        $response->assertSessionHasErrors('kondisi');
    }

    public function test_store_validates_relations_exist(): void
    {
        $response = $this->actingAs($this->admin())
            ->post(route('devices.store'), $this->payload(['id_jenis' => 99999, 'id_ruangan' => 99999]));

        $response->assertSessionHasErrors(['id_jenis', 'id_ruangan']);
    }

    public function test_update_changes_device(): void
    {
        $device = Device::first();

        $response = $this->actingAs($this->admin())->put(route('devices.update', $device), $this->payload([
            'kode_aset'      => $device->kode_aset,
            'nama_perangkat' => 'Nama Diperbarui',
            'kondisi'        => 'Rusak Ringan',
        ]));

        $response->assertRedirect(route('devices.index'));
        $this->assertDatabaseHas('devices', [
            'id_perangkat'   => $device->id_perangkat,
            'nama_perangkat' => 'Nama Diperbarui',
            'kondisi'        => 'Rusak Ringan',
        ]);
    }

    public function test_update_allows_keeping_own_kode_aset(): void
    {
        $device = Device::first();

        $response = $this->actingAs($this->admin())->put(route('devices.update', $device), $this->payload([
            'kode_aset' => $device->kode_aset,
        ]));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('devices.index'));
    }

    public function test_destroy_deletes_unused_device(): void
    {
        $device = Device::create($this->payload(['kode_aset' => 'AST-DEL-001']));

        $response = $this->actingAs($this->admin())->delete(route('devices.destroy', $device));

        $response->assertRedirect(route('devices.index'));
        $this->assertDatabaseMissing('devices', ['id_perangkat' => $device->id_perangkat]);
    }

    public function test_destroy_is_blocked_when_reports_exist(): void
    {
        $device = Device::first();
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->first();

        Report::create([
            'id_pelapor'           => $pelapor->id_pengguna,
            'id_perangkat'         => $device->id_perangkat,
            'id_ruangan'           => $device->id_ruangan,
            'id_status'            => ReportStatus::first()->id_status,
            'id_urgensi'           => UrgencyLevel::first()->id_urgensi,
            'id_prioritas'         => Priority::first()->id_prioritas,
            'deskripsi_kerusakan'  => 'Lampu indikator mati',
            'waktu_laporan'        => now(),
        ]);

        $response = $this->actingAs($this->admin())->delete(route('devices.destroy', $device));

        $response->assertRedirect(route('devices.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('devices', ['id_perangkat' => $device->id_perangkat]);
    }

    public function test_guest_cannot_access_index(): void
    {
        $response = $this->get(route('devices.index'));
        $response->assertRedirect(route('login'));
    }

    public static function nonAdminEmails(): array
    {
        return [
            'teknisi' => ['teknisi@infracheck.ac.id'],
            'pelapor' => ['pelapor@infracheck.ac.id'],
            'pimpinan' => ['pimpinan@infracheck.ac.id'],
        ];
    }

    #[DataProvider('nonAdminEmails')]
    public function test_non_admin_tidak_boleh_membuka_halaman_kelola(string $email): void
    {
        $user = User::where('email', $email)->firstOrFail();
        $device = Device::firstOrFail();

        $this->actingAs($user)->get(route('devices.index'))->assertForbidden();
        $this->actingAs($user)->get(route('devices.show', $device))->assertForbidden();
        $this->actingAs($user)->get(route('devices.create'))->assertForbidden();
        $this->actingAs($user)->get(route('devices.edit', $device))->assertForbidden();
    }

    #[DataProvider('nonAdminEmails')]
    public function test_non_admin_tidak_boleh_mengubah_data(string $email): void
    {
        $user = User::where('email', $email)->firstOrFail();
        $device = Device::firstOrFail();

        $this->actingAs($user)
            ->post(route('devices.store'), $this->payload(['kode_aset' => 'AST-NONADMIN-001']))
            ->assertForbidden();
        $this->assertDatabaseMissing('devices', ['kode_aset' => 'AST-NONADMIN-001']);

        $this->actingAs($user)
            ->put(route('devices.update', $device), $this->payload([
                'kode_aset'      => $device->kode_aset,
                'nama_perangkat' => 'Diubah Non Admin',
            ]))
            ->assertForbidden();
        $this->assertDatabaseMissing('devices', ['nama_perangkat' => 'Diubah Non Admin']);

        $unused = Device::create($this->payload(['kode_aset' => 'AST-NONADMIN-DEL-001']));

        $this->actingAs($user)->delete(route('devices.destroy', $unused))->assertForbidden();
        $this->assertDatabaseHas('devices', ['id_perangkat' => $unused->id_perangkat]);
    }

    public function test_admin_dapat_membuka_form_tambah_dan_edit(): void
    {
        $device = Device::firstOrFail();

        $this->actingAs($this->admin())
            ->get(route('devices.create'))
            ->assertOk()
            ->assertSee('Tambah Perangkat');

        $this->actingAs($this->admin())
            ->get(route('devices.edit', $device))
            ->assertOk()
            ->assertSee('Edit Perangkat');
    }

    public function test_menu_perangkat_hanya_tampil_untuk_admin(): void
    {
        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertSee(route('devices.index'));

        $this->actingAs(User::where('email', 'teknisi@infracheck.ac.id')->firstOrFail())
            ->get(route('dashboard'))
            ->assertDontSee(route('devices.index'));
    }

    public function test_show_menampilkan_detail_perangkat(): void
    {
        $device = Device::firstOrFail();
        $device->load(['deviceType.category', 'room.building']);

        $response = $this->actingAs($this->admin())->get(route('devices.show', $device));

        $response->assertOk();
        $response->assertSee('Detail Perangkat');
        $response->assertSee($device->kode_aset);
        $response->assertSee($device->nama_perangkat);
        $response->assertSee($device->jenis_label);
        $response->assertSee($device->kategori_label);
        $response->assertSee($device->lokasi_label);
        $response->assertSee($device->gedung_label);
        $response->assertSee($device->kondisi->label());
    }

    public function test_show_menampilkan_laporan_kerusakan_terkait(): void
    {
        $device = Device::firstOrFail();
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->first();

        $report = Report::create([
            'id_pelapor'           => $pelapor->id_pengguna,
            'id_perangkat'         => $device->id_perangkat,
            'id_ruangan'           => $device->id_ruangan,
            'id_status'            => ReportStatus::first()->id_status,
            'id_urgensi'           => UrgencyLevel::first()->id_urgensi,
            'id_prioritas'         => Priority::first()->id_prioritas,
            'deskripsi_kerusakan'  => 'Lampu indikator mati',
            'waktu_laporan'        => now(),
        ]);

        $response = $this->actingAs($this->admin())->get(route('devices.show', $device));

        $response->assertOk();
        $response->assertSee('Laporan Kerusakan Terkait');
        $response->assertSee($report->nomor_laporan);
        $response->assertSee($pelapor->nama);
    }

    public function test_show_menampilkan_pesan_kosong_bila_tidak_ada_laporan(): void
    {
        $device = Device::create($this->payload(['kode_aset' => 'AST-TANPA-LAPORAN']));

        $response = $this->actingAs($this->admin())->get(route('devices.show', $device));

        $response->assertOk();
        $response->assertSee('Belum ada laporan kerusakan untuk perangkat ini.');
    }

    public function test_show_hanya_menampilkan_laporan_sendiri_untuk_pelapor_dengan_hak_lihat_perangkat(): void
    {
        $device = Device::create($this->payload(['kode_aset' => 'AST-RIWAYAT-TERBATAS']));
        $pelapor = User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail();
        $pelapor->role->permissions()->attach(Permission::where('kode', 'devices.view')->firstOrFail());
        $pelaporLain = User::where('email', 'teknisi@infracheck.ac.id')->firstOrFail();
        $data = [
            'id_ruangan'          => $device->id_ruangan,
            'id_status'           => ReportStatus::firstOrFail()->id_status,
            'id_urgensi'          => UrgencyLevel::firstOrFail()->id_urgensi,
            'deskripsi_kerusakan' => 'Lampu indikator mati',
            'waktu_laporan'       => now(),
        ];
        $laporanSendiri = $device->reports()->create(['id_pelapor' => $pelapor->id_pengguna] + $data);
        $laporanLain = $device->reports()->create(['id_pelapor' => $pelaporLain->id_pengguna] + $data);

        $this->actingAs($pelapor->fresh())
            ->get(route('devices.show', $device))
            ->assertOk()
            ->assertSee($laporanSendiri->nomor_laporan)
            ->assertDontSee($laporanLain->nomor_laporan)
            ->assertDontSee($pelaporLain->nama);
    }

    public function test_show_mengembalikan_404_untuk_perangkat_tidak_ada(): void
    {
        $response = $this->actingAs($this->admin())->get('/devices/999999');

        $response->assertNotFound();
    }

    public function test_show_membagi_riwayat_tanpa_mengubah_total_dan_jumlah_aktif(): void
    {
        $device = Device::create($this->payload(['kode_aset' => 'AST-RIWAYAT-HALAMAN']));
        $statusAktif = ReportStatus::where('nama_status', 'Menunggu Verifikasi')->firstOrFail();
        $statusSelesai = ReportStatus::where('nama_status', 'Selesai')->firstOrFail();
        $data = [
            'id_pelapor'          => User::where('email', 'pelapor@infracheck.ac.id')->firstOrFail()->id_pengguna,
            'id_ruangan'          => $device->id_ruangan,
            'id_urgensi'          => UrgencyLevel::firstOrFail()->id_urgensi,
            'deskripsi_kerusakan' => 'Lampu indikator mati',
            'waktu_laporan'       => now(),
        ];

        $laporanTerlama = $device->reports()->create(['id_status' => $statusSelesai->id_status] + $data);
        for ($i = 0; $i < 10; $i++) {
            $device->reports()->create(['id_status' => $statusAktif->id_status] + $data);
        }

        $halamanKedua = route('devices.show', [$device, 'page' => 2]);

        $this->actingAs($this->admin())->get(route('devices.show', $device))
            ->assertOk()
            ->assertSee($halamanKedua)
            ->assertDontSee($laporanTerlama->nomor_laporan);

        $this->get($halamanKedua)
            ->assertOk()
            ->assertSee($laporanTerlama->nomor_laporan)
            ->assertViewHas('reports', fn ($reports) => $reports->total() === 11)
            ->assertViewHas('activeReportCount', 10);
    }

    public function test_guest_cannot_access_show(): void
    {
        $device = Device::firstOrFail();

        $this->get(route('devices.show', $device))->assertRedirect(route('login'));
    }

    public function test_index_menyediakan_tautan_detail(): void
    {
        $device = Device::firstOrFail();

        $this->actingAs($this->admin())
            ->get(route('devices.index'))
            ->assertOk()
            ->assertSee(route('devices.show', $device));
    }

    public function test_pengguna_dengan_hak_lihat_dapat_bernavigasi_tanpa_aksi_kelola(): void
    {
        $device = Device::firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@infracheck.ac.id')->firstOrFail();
        $pimpinan->role->permissions()->attach(Permission::where('kode', 'devices.view')->firstOrFail());
        $this->actingAs($pimpinan->fresh());

        $this->get(route('devices.index'))
            ->assertOk()
            ->assertSee(route('devices.show', $device))
            ->assertDontSee(route('devices.create'))
            ->assertDontSee(route('devices.edit', $device));

        $this->get(route('devices.show', $device))
            ->assertOk()
            ->assertSee(route('devices.index'))
            ->assertDontSee(route('devices.edit', $device));
    }

    public function test_admin_tanpa_izin_tambah_tidak_dapat_membuat_perangkat(): void
    {
        $admin = $this->admin();
        $admin->role->permissions()->detach(Permission::where('kode', 'devices.create')->value('id_hak_akses'));

        $this->actingAs($admin)->get(route('devices.create'))->assertForbidden();
        $this->actingAs($admin)
            ->post(route('devices.store'), $this->payload(['kode_aset' => 'AST-NO-CREATE']))
            ->assertForbidden();

        $this->assertDatabaseMissing('devices', ['kode_aset' => 'AST-NO-CREATE']);
    }

    public function test_normalisasi_spasi_kode_aset_dan_tolak_duplikat(): void
    {
        $response = $this->actingAs($this->admin())->post(route('devices.store'), $this->payload([
            'kode_aset' => '  AST   NORM 01  ',
            'nama_perangkat' => '  Router   Utama  ',
        ]));

        $response->assertRedirect(route('devices.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('devices', [
            'kode_aset' => 'AST NORM 01',
            'nama_perangkat' => 'Router Utama',
        ]);

        $duplicate = $this->actingAs($this->admin())->post(route('devices.store'), $this->payload([
            'kode_aset' => 'AST   NORM   01',
        ]));

        $duplicate->assertSessionHasErrors(['kode_aset' => 'Kode inventaris sudah digunakan perangkat lain.']);
    }

    public function test_admin_tanpa_hak_lihat_diarahkan_ke_halaman_aksesibel_setelah_mutasi(): void
    {
        $admin = $this->admin();
        $admin->role->permissions()->detach(Permission::where('kode', 'devices.view')->value('id_hak_akses'));

        $store = $this->actingAs($admin)->post(route('devices.store'), $this->payload([
            'kode_aset' => 'AST-NO-VIEW',
        ]));
        $store->assertRedirect(route('devices.create'));

        $device = Device::where('kode_aset', 'AST-NO-VIEW')->firstOrFail();

        $update = $this->actingAs($admin)->put(route('devices.update', $device), $this->payload([
            'kode_aset' => 'AST-NO-VIEW',
            'nama_perangkat' => 'Perangkat Tanpa View',
        ]));
        $update->assertRedirect(route('devices.edit', $device));

        $delete = $this->actingAs($admin)->delete(route('devices.destroy', $device));
        $delete->assertRedirect(route('dashboard'));
    }
}
