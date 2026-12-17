<?php

namespace Tests\Browser;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

#[Group('pbi4')]
class Pbi4KelolaGedungTest extends DuskTestCase
{
    /**
     * PBI 4: Admin dapat melihat daftar, menambah, dan mengubah data gedung melalui browser.
     */
    public function test_admin_dapat_mengelola_data_gedung(): void
    {
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $kode = 'GD-DSK-'.time();

        try {
            $this->browse(function (Browser $browser) use ($admin, $kode) {
                $browser->loginAs($admin)
                    ->visit('/buildings')
                    ->assertSee('Gedung')
                    ->visit('/buildings/create')
                    ->type('kode_gedung', $kode)
                    ->type('nama_gedung', 'Gedung Uji Dusk')
                    ->press('Simpan')
                    ->waitForLocation('/buildings')
                    ->assertPathIs('/buildings')
                    ->assertSee('Gedung Uji Dusk');

                $building = Building::where('kode_gedung', $kode)->firstOrFail();

                $browser->visit('/buildings/'.$building->id_gedung.'/edit')
                    ->type('nama_gedung', 'Gedung Uji Dusk Diubah')
                    ->press('Simpan')
                    ->waitForLocation('/buildings')
                    ->assertPathIs('/buildings')
                    ->assertSee('Gedung Uji Dusk Diubah');
            });
        } finally {
            Building::where('kode_gedung', $kode)->delete();
        }
    }

    /**
     * PBI 4: Admin dapat mencari gedung dan gedung yang memiliki ruangan terlindungi dari penghapusan.
     */
    public function test_admin_dapat_mencari_dan_proteksi_hapus_gedung_berisi_ruangan(): void
    {
        $admin = User::where('email', 'admin@infracheck.ac.id')->firstOrFail();
        $suffix = (string) time();
        $building = Building::create([
            'kode_gedung' => 'GD-LOCK-'.$suffix,
            'nama_gedung' => 'Gedung Terkunci '.$suffix,
        ]);
        $room = Room::create([
            'id_gedung' => $building->id_gedung,
            'kode_ruangan' => 'RL-'.$suffix,
            'nama_ruangan' => 'Ruang Pengunci '.$suffix,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $building) {
                $browser->loginAs($admin)
                    ->visit('/buildings')
                    ->type('q', $building->kode_gedung)
                    ->press('Cari')
                    ->assertSee($building->nama_gedung)
                    ->click('button[aria-label="Hapus gedung '.$building->kode_gedung.'"]')
                    ->acceptDialog()
                    ->waitForText('Gedung tidak dapat dihapus karena masih memiliki ruangan.')
                    ->assertSee('Gedung tidak dapat dihapus karena masih memiliki ruangan.');
            });

            $this->assertNotNull(Building::find($building->id_gedung));
        } finally {
            Room::where('id_ruangan', $room->id_ruangan)->delete();
            Building::where('id_gedung', $building->id_gedung)->delete();
        }
    }
}
