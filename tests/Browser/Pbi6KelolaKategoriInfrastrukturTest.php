<?php

namespace Tests\Browser;

use App\Models\DeviceType;
use App\Models\InfrastructureCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

#[Group('pbi6')]
class Pbi6KelolaKategoriInfrastrukturTest extends DuskTestCase
{
    /**
     * PBI 6: Admin dapat melihat daftar, menambah, mencari, mengubah, dan menghapus kategori infrastruktur.
     */
    public function test_admin_dapat_mengelola_kategori_infrastruktur(): void
    {
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $suffix = (string) time();
        $namaAwal = 'Kategori Dusk '.$suffix;
        $namaUbah = 'Kategori Dusk Diubah '.$suffix;

        try {
            $this->browse(function (Browser $browser) use ($admin, $namaAwal, $namaUbah) {
                $browser->loginAs($admin)
                    ->visit('/categories')
                    ->assertSee('Kategori Infrastruktur')
                    ->visit('/categories/create')
                    ->type('nama_kategori', $namaAwal)
                    ->press('Simpan')
                    ->waitForLocation('/categories')
                    ->assertPathIs('/categories')
                    ->assertSee('Kategori infrastruktur berhasil ditambahkan.')
                    ->type('q', $namaAwal)
                    ->press('Cari')
                    ->assertSee($namaAwal);

                $category = InfrastructureCategory::where('nama_kategori', $namaAwal)->firstOrFail();

                $browser->visit('/categories/'.$category->id_kategori.'/edit')
                    ->type('nama_kategori', $namaUbah)
                    ->press('Simpan')
                    ->waitForLocation('/categories')
                    ->assertPathIs('/categories')
                    ->assertSee('Kategori infrastruktur berhasil diperbarui.')
                    ->type('q', $namaUbah)
                    ->press('Cari')
                    ->assertSee($namaUbah)
                    ->click('button[aria-label="Hapus kategori '.$namaUbah.'"]')
                    ->acceptDialog()
                    ->waitForText('Kategori infrastruktur berhasil dihapus.')
                    ->assertSee('Kategori infrastruktur berhasil dihapus.');
            });
        } finally {
            InfrastructureCategory::whereIn('nama_kategori', [$namaAwal, $namaUbah])->delete();
        }
    }

    /**
     * PBI 6: Kategori yang masih digunakan oleh jenis perangkat tidak dapat dihapus melalui browser.
     */
    public function test_kategori_dengan_jenis_perangkat_tidak_dapat_dihapus_melalui_browser(): void
    {
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $suffix = (string) time();
        $category = InfrastructureCategory::create(['nama_kategori' => 'Kategori Terkunci '.$suffix]);
        $deviceType = DeviceType::create([
            'id_kategori' => $category->id_kategori,
            'nama_jenis' => 'Jenis Uji Dusk '.$suffix,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $category) {
                $browser->loginAs($admin)
                    ->visit('/categories?q='.urlencode($category->nama_kategori))
                    ->assertSee($category->nama_kategori)
                    ->click('button[aria-label="Hapus kategori '.$category->nama_kategori.'"]')
                    ->acceptDialog()
                    ->waitForText('Kategori tidak dapat dihapus karena masih digunakan oleh jenis perangkat.')
                    ->assertSee('Kategori tidak dapat dihapus karena masih digunakan oleh jenis perangkat.');
            });

            $this->assertNotNull(InfrastructureCategory::find($category->id_kategori));
            $this->assertNotNull(DeviceType::find($deviceType->id_jenis));
        } finally {
            DeviceType::where('id_jenis', $deviceType->id_jenis)->delete();
            InfrastructureCategory::where('id_kategori', $category->id_kategori)->delete();
        }
    }
}
