<?php

namespace Tests\Feature;

use App\Models\BeasiswaBaznas;
use App\Models\User;
use App\Services\DropboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeasiswaBaznasTest extends TestCase
{
    use RefreshDatabase;

    protected ?string $backupTokenContent = null;

    protected function setUp(): void
    {
        parent::setUp();
        $tokenFile = app(DropboxService::class)->tokenFilePath();
        if (is_file($tokenFile)) {
            $this->backupTokenContent = file_get_contents($tokenFile);
        }
    }

    protected function tearDown(): void
    {
        $tokenFile = app(DropboxService::class)->tokenFilePath();
        if ($this->backupTokenContent !== null) {
            file_put_contents($tokenFile, $this->backupTokenContent);
        } elseif (is_file($tokenFile)) {
            @unlink($tokenFile);
        }
        parent::tearDown();
    }

    public function test_beasiswa_baznas_full_crud_multifile_dropbox_sync_duplicate_guard_and_bulk_delete(): void
    {
        Storage::fake('public');

        Config::set('services.dropbox.client_id', 'test-id');
        Config::set('services.dropbox.client_secret', 'test-secret');
        Config::set('services.dropbox.base_folder', '/SIMAWA');

        app(DropboxService::class)->saveTokenData([
            'access_token'  => 'sl.fake-token',
            'refresh_token' => 'fake-refresh',
            'expires_in'    => 14400,
        ]);

        Http::fake([
            'https://content.dropboxapi.com/2/files/upload' => Http::response([
                'path_display' => '/SIMAWA/Beasiswa_BAZNAS/2025/Dokumen_Pendukung_Utama/sample.pdf',
            ], 200),
            'https://api.dropboxapi.com/2/sharing/create_shared_link_with_settings' => Http::response([
                'url' => 'https://www.dropbox.com/scl/fi/test/sample.pdf?dl=0',
            ], 200),
            'https://api.dropboxapi.com/2/files/delete_v2' => Http::response(['metadata' => []], 200),
        ]);

        $admin = User::factory()->create(['role' => 'superadmin']);

        // 1. Index & Create pages load
        $this->actingAs($admin)->get(route('beasiswa-baznas.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('beasiswa-baznas.create'))->assertStatus(200);

        // 2. Store with multi-file uploads
        $payload = [
            'nama'                => 'Muhammad Arif',
            'npm'                 => '201055201088',
            'jurusan'             => 'S1 - Teknik Informatika',
            'pekerjaan_orang_tua' => 'Wiraswasta',
            'tahun'               => 2025,
            'dokumen_pendukung_utama' => [
                UploadedFile::fake()->create('ktp_kk.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('sktm_ukt.pdf', 120, 'application/pdf'),
            ],
            'dokumen_transkrip_foto' => [
                UploadedFile::fake()->create('transkrip.pdf', 80, 'application/pdf'),
            ],
            'dokumen_foto_rumah' => [
                UploadedFile::fake()->create('foto_rumah.pdf', 150, 'application/pdf'),
            ],
            'video_kondisi_rumah' => [
                UploadedFile::fake()->create('video_rumah.mp4', 300, 'video/mp4'),
            ],
            'saran_tanggapan' => '<p><strong>Semoga bermanfaat</strong> untuk kuliah.</p>',
        ];

        $this->actingAs($admin)
            ->post(route('beasiswa-baznas.store'), $payload)
            ->assertRedirect(route('beasiswa-baznas.index'));

        $record = BeasiswaBaznas::first();
        $this->assertNotNull($record);
        $this->assertEquals('Semoga bermanfaat untuk kuliah.', $record->saran_tanggapan);
        $this->assertCount(2, $record->dokumen_pendukung_utama);
        $this->assertCount(1, $record->dokumen_transkrip_foto);
        $this->assertCount(1, $record->dokumen_foto_rumah);
        $this->assertCount(1, $record->video_kondisi_rumah);
        $this->assertNotEmpty($record->dokumen_pendukung_utama[0]['dropbox_path']);

        // 3. Duplicate submission blocked with SweetAlert warning
        $this->actingAs($admin)
            ->post(route('beasiswa-baznas.store'), [
                'nama'                => 'Muhammad Arif',
                'npm'                 => '201055201088',
                'jurusan'             => 'S1 - Teknik Informatika',
                'pekerjaan_orang_tua' => 'Wiraswasta',
                'tahun'               => 2025,
                'dokumen_pendukung_utama' => [UploadedFile::fake()->create('dup.pdf', 50, 'application/pdf')],
                'dokumen_foto_rumah'      => [UploadedFile::fake()->create('dup2.pdf', 50, 'application/pdf')],
                'video_kondisi_rumah'     => [UploadedFile::fake()->create('dup.mp4', 50, 'video/mp4')],
                'pernyataan_siap'         => 'Ya Siap Mengikuti',
            ])
            ->assertSessionHasErrors('npm')
            ->assertSessionHas('alert.config');
        $this->assertEquals(1, BeasiswaBaznas::count());

        // 4. Show & Edit & Update
        $this->actingAs($admin)->get(route('beasiswa-baznas.show', $record->id))->assertStatus(200);
        $this->actingAs($admin)->get(route('beasiswa-baznas.edit', $record->id))->assertStatus(200);

        $this->actingAs($admin)
            ->put(route('beasiswa-baznas.update', $record->id), [
                'nama'                => 'Muhammad Arif Updated',
                'npm'                 => '201055201088',
                'jurusan'             => 'S1 - Sistem Informasi',
                'pekerjaan_orang_tua' => 'Petani',
                'tahun'               => 2025,
                'pernyataan_siap'     => 'Ya Siap Mengikuti',
                'status'              => 'Penerima Aktif',
            ])
            ->assertRedirect(route('beasiswa-baznas.index'));

        $this->assertEquals('Muhammad Arif Updated', $record->fresh()->nama);
        $this->assertEquals('Penerima Aktif', $record->fresh()->status);

        // 5. Bulk delete
        $this->actingAs($admin)
            ->deleteJson(route('beasiswa-baznas.bulk-destroy'), ['ids' => [$record->id]])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'deleted_count' => 1]);

        $this->assertEquals(0, BeasiswaBaznas::count());
    }
}
