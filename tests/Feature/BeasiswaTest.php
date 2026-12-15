<?php

namespace Tests\Feature;

use App\Models\Beasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeasiswaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_shows_beasiswa_dropdown_above_prestasi_with_three_submenus(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($admin)->get(route('dashboard.index'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $beasiswaPos = strpos($html, 'id="beasiswa-nav"');
        $prestasiPos = strpos($html, 'id="components-nav"');

        $this->assertNotFalse($beasiswaPos);
        $this->assertNotFalse($prestasiPos);
        $this->assertLessThan($prestasiPos, $beasiswaPos, 'Menu Beasiswa harus berada di atas menu Prestasi');

        $response->assertSee('Beasiswa BAZNAS');
        $response->assertSee('Beasiswa Kepri');
        $response->assertSee('Beasiswa UKT/SPP Bantuan Kementrian');
    }

    public function test_all_three_beasiswa_pages_load_and_support_crud_duplicate_guard_and_bulk_delete(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        foreach (['baznas', 'kepri', 'ukt-kementrian'] as $jenis) {
            $this->actingAs($admin)
                ->get(route('beasiswa.index', ['jenis' => $jenis]))
                ->assertStatus(200);
        }

        $payload = [
            'nama_mahasiswa' => 'Aisyah Rahma',
            'nim'            => '201055201077',
            'program_studi'  => 'S1 - Teknik Informatika',
            'fakultas'       => 'Fakultas Teknik',
            'semester'       => '5',
            'ipk'            => '3.85',
            'tahun'          => 2026,
            'periode'        => 'Ganjil 2026/2027',
            'nominal'        => 3000000,
        ];

        $this->actingAs($admin)
            ->post(route('beasiswa.store', ['jenis' => 'baznas']), $payload)
            ->assertRedirect(route('beasiswa.index', ['jenis' => 'baznas']));

        $this->assertEquals(1, Beasiswa::where('jenis_beasiswa', 'baznas')->count());

        // Duplicate blocked with warning
        $this->actingAs($admin)
            ->post(route('beasiswa.store', ['jenis' => 'baznas']), $payload)
            ->assertSessionHasErrors('nim')
            ->assertSessionHas('alert.config');

        $this->assertEquals(1, Beasiswa::where('jenis_beasiswa', 'baznas')->count());

        // Bulk delete works
        $id = Beasiswa::first()->id;
        $this->actingAs($admin)
            ->deleteJson(route('beasiswa.bulk-destroy', ['jenis' => 'baznas']), ['ids' => [$id]])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'deleted_count' => 1]);

        $this->assertEquals(0, Beasiswa::count());
    }
}
