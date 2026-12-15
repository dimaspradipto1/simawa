<?php

namespace Tests\Feature;

use App\Models\PrestasiMandiri;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoogleDriveUploadTest extends TestCase
{
    public function test_google_drive_service_extracts_folder_ids_correctly()
    {
        $service = app(GoogleDriveService::class);

        // URL format 1: /folders/ID?usp=sharing
        $id1 = $service->extractFolderId('https://drive.google.com/drive/folders/1ohk-0KQOG7uVv-tAyaHwCmmsoYh4kCIZ?usp=sharing');
        $this->assertEquals('1ohk-0KQOG7uVv-tAyaHwCmmsoYh4kCIZ', $id1);

        // URL format 2: id=ID
        $id2 = $service->extractFolderId('https://drive.google.com/open?id=1oNOjROyglalRn38O7dJHYRordqoZfZtk');
        $this->assertEquals('1oNOjROyglalRn38O7dJHYRordqoZfZtk', $id2);

        // Raw ID format
        $id3 = $service->extractFolderId('1HxvdtB1bzNgP8XrEF-xVpllip5KTqoS_');
        $this->assertEquals('1HxvdtB1bzNgP8XrEF-xVpllip5KTqoS_', $id3);
    }

    public function test_google_drive_status_endpoint_returns_json()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@uis.ac.id'],
            [
                'name' => 'Admin Test',
                'password' => bcrypt('password'),
                'role' => 'superadmin',
            ]
        );

        $response = $this->actingAs($admin)->get('/google-drive/status');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'is_configured',
            'client_id_set',
            'client_secret_set',
            'refresh_token_valid',
            'folders',
        ]);
    }

    public function test_prestasi_mandiri_stores_files_with_graceful_fallback_when_drive_offline()
    {
        Storage::fake('public');

        $user = User::firstOrCreate(
            ['email' => 'mhs_drive_test@uis.ac.id'],
            [
                'name' => 'Mahasiswa Test Drive',
                'password' => bcrypt('password'),
                'role' => 'mahasiswa',
            ]
        );

        $fakeFile = UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)->post(route('prestasi-mandiri.store'), [
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Pekan Olahraga Mahasiswa',
            'nama_cabang' => 'Futsal',
            'peringkat' => 'Juara I',
            'nama_penyelenggara' => 'BAPOMI',
            'jumlah_pt_peserta' => 10,
            'kepesertaan' => 'Kelompok',
            'bentuk' => 'Luring',
            'url_kompetisi' => 'https://example.com/lomba',
            'tanggal_sertifikat' => '2026-05-10',
            'link_foto_upp' => 'https://example.com/upp',
            'link_dokumen_undangan' => 'https://example.com/undangan',
            'file_dokumen_sertifikat' => $fakeFile,
            'no_hp' => '081234567890',
            'data_mahasiswa' => [
                ['nim' => '210101001', 'nama' => 'Mahasiswa Test Drive'],
            ],
        ]);

        $response->assertRedirect(route('prestasi-mandiri.index'));
        $response->assertSessionHas('success');

        $record = PrestasiMandiri::where('nama_kompetisi', 'Pekan Olahraga Mahasiswa')->first();
        $this->assertNotNull($record);
        $this->assertNotEmpty($record->file_dokumen_sertifikat);

        // Clean up
        $record->delete();
    }

    public function test_download_file_redirects_for_google_drive_urls()
    {
        $user = User::firstOrCreate(
            ['email' => 'mhs_drive_test@uis.ac.id'],
            [
                'name' => 'Mahasiswa Test Drive',
                'password' => bcrypt('password'),
                'role' => 'mahasiswa',
            ]
        );

        $record = PrestasiMandiri::create([
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Kompetisi Drive Test',
            'nama_cabang' => 'Badminton',
            'peringkat' => 'Juara I',
            'nama_penyelenggara' => 'PBSI',
            'kepesertaan' => 'Individu',
            'bentuk' => 'Luring',
            'file_dokumen_sertifikat' => 'https://drive.google.com/file/d/1234567890abcdef/view',
            'data_mahasiswa' => [
                ['nim' => '210101001', 'nama' => 'Mahasiswa Test Drive'],
            ],
            'pt' => 'Universitas Ibnu Sina',
            'status' => 'Submitted',
        ]);

        $response = $this->actingAs($user)->get(route('prestasi-mandiri.download-file', [$record->id, 'sertifikat']));
        $response->assertRedirect('https://drive.google.com/file/d/1234567890abcdef/view');

        // Clean up
        $record->delete();
    }

    public function test_google_drive_naming_format_is_user_date_filename()
    {
        $service = app(GoogleDriveService::class);
        $res = $service->formatFileName('nama_file.pdf', 'admin', '2026_11_06');

        $this->assertEquals('2026_11_06_admin_nama_file.pdf', $res);

        $res2 = $service->formatFileName('sertifikat.pdf', 'Budi Santoso', '2026-11-06');
        $this->assertEquals('2026_11_06_budi_santoso_sertifikat.pdf', $res2);
    }

    public function test_destroy_deletes_files_via_drive_service()
    {
        $mockService = \Mockery::mock(GoogleDriveService::class);
        $mockService->shouldReceive('deleteFile')
            ->times(6)
            ->andReturn(true);
        $mockService->shouldReceive('isConfigured')
            ->andReturn(true);

        $this->app->instance(GoogleDriveService::class, $mockService);

        $user = User::firstOrCreate(
            ['email' => 'mhs_drive_test@uis.ac.id'],
            [
                'name' => 'Mahasiswa Test Drive',
                'password' => bcrypt('password'),
                'role' => 'mahasiswa',
            ]
        );

        $record = PrestasiMandiri::create([
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Kompetisi Delete Test',
            'nama_cabang' => 'Renang',
            'peringkat' => 'Juara I',
            'nama_penyelenggara' => 'PRSI',
            'kepesertaan' => 'Individu',
            'bentuk' => 'Luring',
            'file_dokumen_sertifikat' => 'https://drive.google.com/file/d/file1/view',
            'file_dokumen_lpj' => 'https://drive.google.com/file/d/file2/view',
            'file_ktm' => 'https://drive.google.com/file/d/file3/view',
            'file_pengajuan_reward' => 'https://drive.google.com/file/d/file4/view',
            'file_surat_tugas' => 'https://drive.google.com/file/d/file5/view',
            'file_foto_upp' => 'https://drive.google.com/file/d/file6/view',
            'data_mahasiswa' => [
                ['nim' => '210101001', 'nama' => 'Mahasiswa Test Drive'],
            ],
            'pt' => 'Universitas Ibnu Sina',
            'status' => 'Submitted',
        ]);

        $response = $this->actingAs($user)->delete(route('prestasi-mandiri.destroy', $record->id));
        $response->assertRedirect(route('prestasi-mandiri.index'));

        $this->assertNull(PrestasiMandiri::find($record->id));
    }

    public function test_foto_upp_png_upload_and_download_redirect()
    {
        Storage::fake('public');

        $user = User::firstOrCreate(
            ['email' => 'mhs_drive_test@uis.ac.id'],
            [
                'name' => 'Mahasiswa Test Drive',
                'password' => bcrypt('password'),
                'role' => 'mahasiswa',
            ]
        );

        $fakePng = UploadedFile::fake()->image('foto_upp.png', 800, 600);

        $response = $this->actingAs($user)->post(route('prestasi-mandiri.store'), [
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Pekan Olahraga Mahasiswa Foto',
            'nama_cabang' => 'Karate',
            'peringkat' => 'Juara I',
            'nama_penyelenggara' => 'FORKI',
            'jumlah_pt_peserta' => 5,
            'kepesertaan' => 'Individu',
            'bentuk' => 'Luring',
            'url_kompetisi' => 'https://example.com/karate',
            'tanggal_sertifikat' => '2026-06-01',
            'file_foto_upp' => $fakePng,
            'no_hp' => '081234567890',
            'data_mahasiswa' => [
                ['nim' => '210101001', 'nama' => 'Mahasiswa Test Drive'],
            ],
        ]);

        $response->assertRedirect(route('prestasi-mandiri.index'));

        $record = PrestasiMandiri::where('nama_kompetisi', 'Pekan Olahraga Mahasiswa Foto')->first();
        $this->assertNotNull($record);
        $this->assertNotEmpty($record->file_foto_upp ?? $record->link_foto_upp);

        // Test download / view redirect
        $dlResponse = $this->actingAs($user)->get(route('prestasi-mandiri.download-file', [$record->id, 'foto-upp']));
        $this->assertTrue(in_array($dlResponse->getStatusCode(), [200, 302]));

        $record->delete();
    }

    public function test_bulk_destroy_deletes_selected_prestasi_mandiri_and_blocks_readonly_roles()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_bulk_test@uis.ac.id'],
            [
                'name' => 'Admin Bulk Test',
                'password' => bcrypt('password'),
                'role' => 'superadmin',
            ]
        );

        $kabid = User::firstOrCreate(
            ['email' => 'kabid_bulk_test@uis.ac.id'],
            [
                'name' => 'Kabid Bulk Test',
                'password' => bcrypt('password'),
                'role' => 'kabid',
            ]
        );

        $r1 = PrestasiMandiri::create([
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Bulk Delete Item 1',
            'nama_cabang' => 'Futsal',
            'peringkat' => 'Juara I',
            'nama_penyelenggara' => 'UIS',
            'kepesertaan' => 'Individu',
            'bentuk' => 'Luring',
            'data_mahasiswa' => [['nim' => '210101001', 'nama' => 'Mhs 1']],
            'pt' => 'Universitas Ibnu Sina',
            'status' => 'Terverifikasi',
        ]);

        $r2 = PrestasiMandiri::create([
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Bulk Delete Item 2',
            'nama_cabang' => 'Badminton',
            'peringkat' => 'Juara II',
            'nama_penyelenggara' => 'UIS',
            'kepesertaan' => 'Individu',
            'bentuk' => 'Luring',
            'data_mahasiswa' => [['nim' => '210101002', 'nama' => 'Mhs 2']],
            'pt' => 'Universitas Ibnu Sina',
            'status' => 'Terverifikasi',
        ]);

        $r3 = PrestasiMandiri::create([
            'level' => 'Nasional',
            'kategori' => 'Olahraga',
            'nama_kompetisi' => 'Bulk Delete Keep Item 3',
            'nama_cabang' => 'Catur',
            'peringkat' => 'Juara III',
            'nama_penyelenggara' => 'UIS',
            'kepesertaan' => 'Individu',
            'bentuk' => 'Luring',
            'data_mahasiswa' => [['nim' => '210101003', 'nama' => 'Mhs 3']],
            'pt' => 'Universitas Ibnu Sina',
            'status' => 'Terverifikasi',
        ]);

        // Read-only role (kabid) cannot bulk delete
        $forbidden = $this->actingAs($kabid)->deleteJson(route('prestasi-mandiri.bulk-destroy'), [
            'ids' => [$r1->id, $r2->id],
        ]);
        $forbidden->assertStatus(403);

        // Admin bulk deletes selected items (r1 & r2), keeping r3 intact
        $response = $this->actingAs($admin)->deleteJson(route('prestasi-mandiri.bulk-destroy'), [
            'ids' => [$r1->id, $r2->id],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted_count' => 2,
            ]);

        $this->assertNull(PrestasiMandiri::find($r1->id));
        $this->assertNull(PrestasiMandiri::find($r2->id));
        $this->assertNotNull(PrestasiMandiri::find($r3->id));

        $r3->delete();
    }
}
