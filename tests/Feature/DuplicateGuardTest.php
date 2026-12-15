<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Kejuaraan;
use App\Models\PrestasiMandiri;
use App\Models\User;
use App\Services\DuplicateGuardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_prestasi_mandiri_is_blocked_with_warning(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $payload = [
            'level'               => 'Nasional',
            'kategori'            => 'Olahraga',
            'nama_kompetisi'      => 'Pekan Olahraga Nasional 2026',
            'nama_cabang'         => 'Badminton',
            'peringkat'           => 'Juara I',
            'nama_penyelenggara'  => 'KONI',
            'jumlah_pt_peserta'   => 12,
            'kepesertaan'         => 'Individu',
            'bentuk'              => 'Luring',
            'url_kompetisi'       => 'https://example.com/pon',
            'tanggal_sertifikat'  => '2026-08-17',
            'no_hp'               => '081234567890',
            'data_mahasiswa'      => [
                ['nim' => '201055201001', 'nama' => 'Budi Santoso'],
            ],
        ];

        // First submission succeeds
        $first = $this->actingAs($admin)->post(route('prestasi-mandiri.store'), $payload);
        $first->assertRedirect(route('prestasi-mandiri.index'));
        $this->assertEquals(1, PrestasiMandiri::count());

        // Second identical submission is blocked with warning & error
        $second = $this->actingAs($admin)->post(route('prestasi-mandiri.store'), $payload);
        $second->assertSessionHasErrors('nama_kompetisi');
        $second->assertSessionHas('alert.config');
        $this->assertEquals(1, PrestasiMandiri::count());
    }

    public function test_duplicate_dosen_is_blocked_with_warning(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        Dosen::create([
            'nidn_nuptk'    => '1012345678',
            'nama_dosen'    => 'Dr. Ahmad, M.Kom.',
            'program_studi' => 'S1 - Teknik Informatika',
            'status'        => 'Aktif',
        ]);

        $response = $this->actingAs($admin)->post(route('dosen.store'), [
            'nidn_nuptk'    => '1012345678',
            'nama_dosen'    => 'Dr. Ahmad, M.Kom.',
            'program_studi' => 'S1 - Teknik Informatika',
            'status'        => 'Aktif',
        ]);

        $response->assertSessionHasErrors('nama_dosen');
        $response->assertSessionHas('alert.config');
        $this->assertEquals(1, Dosen::count());
    }

    public function test_deduplicate_command_removes_existing_duplicates_and_keeps_oldest(): void
    {
        $orig = PrestasiMandiri::create([
            'level'              => 'Nasional',
            'kategori'           => 'Olahraga',
            'nama_kompetisi'     => 'Lomba Duplikat',
            'nama_cabang'        => 'Futsal',
            'peringkat'          => 'Juara I',
            'nama_penyelenggara' => 'UIS',
            'kepesertaan'        => 'Individu',
            'bentuk'             => 'Luring',
            'tahun'              => 2026,
            'data_mahasiswa'     => [['nim' => '201055201099', 'nama' => 'Siti']],
            'pt'                 => 'Universitas Ibnu Sina',
            'status'             => 'Terverifikasi',
        ]);

        $dup = PrestasiMandiri::create([
            'level'              => 'Nasional',
            'kategori'           => 'Olahraga',
            'nama_kompetisi'     => 'lomba   duplikat',
            'nama_cabang'        => 'futsal',
            'peringkat'          => 'Juara I',
            'nama_penyelenggara' => 'UIS',
            'kepesertaan'        => 'Individu',
            'bentuk'             => 'Luring',
            'tahun'              => 2026,
            'data_mahasiswa'     => [['nim' => '201055201099', 'nama' => 'Siti']],
            'pt'                 => 'Universitas Ibnu Sina',
            'status'             => 'Terverifikasi',
        ]);

        $k1 = Kejuaraan::create([
            'nama_ajang'            => 'UIS Cup 2026',
            'jenis_penyelenggaraan' => 'Nasional',
            'tingkat_level'         => 'Nasional',
            'tahun'                 => 2026,
            'status'                => 'Terverifikasi',
        ]);
        $k2 = Kejuaraan::create([
            'nama_ajang'            => 'uis cup 2026',
            'jenis_penyelenggaraan' => 'Nasional',
            'tingkat_level'         => 'Nasional',
            'tahun'                 => 2026,
            'status'                => 'Terverifikasi',
        ]);

        $this->artisan('simawa:deduplicate')->assertExitCode(0);

        $this->assertNotNull(PrestasiMandiri::find($orig->id));
        $this->assertNull(PrestasiMandiri::find($dup->id));
        $this->assertNotNull(Kejuaraan::find($k1->id));
        $this->assertNull(Kejuaraan::find($k2->id));
    }
}
