<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DropboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DropboxIntegrationTest extends TestCase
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

        Config::set('services.dropbox.client_id', 'test-dropbox-client-id');
        Config::set('services.dropbox.client_secret', 'test-dropbox-client-secret');
        Config::set('services.dropbox.redirect_uri', 'http://localhost/dropbox/callback');
        Config::set('services.dropbox.base_folder', '/SIMAWA');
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

    public function test_admin_is_redirected_to_dropbox_oauth_on_connect(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($admin)->get('/dropbox/connect');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://www.dropbox.com/oauth2/authorize?', $location);
        $this->assertStringContainsString('client_id=test-dropbox-client-id', $location);
        $this->assertStringContainsString('token_access_type=offline', $location);
        $this->assertStringContainsString('response_type=code', $location);
    }

    public function test_non_admin_cannot_connect_dropbox(): void
    {
        $mhs = User::factory()->create(['role' => 'mahasiswa']);

        $response = $this->actingAs($mhs)->get('/dropbox/connect');
        $response->assertStatus(403);
    }

    public function test_dropbox_callback_exchanges_code_and_stores_tokens(): void
    {
        Http::fake([
            'https://api.dropboxapi.com/oauth2/token' => Http::response([
                'access_token'  => 'sl.fake-access-token',
                'refresh_token' => 'fake-refresh-token',
                'expires_in'    => 14400,
                'account_id'    => 'dbid:12345',
            ], 200),
            'https://api.dropboxapi.com/2/users/get_current_account' => Http::response([
                'account_id' => 'dbid:12345',
                'email'      => 'admin@uis.ac.id',
                'name'       => ['display_name' => 'Admin SIMAWA'],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($admin)
            ->withSession(['dropbox_oauth_state' => 'valid-state-123'])
            ->get('/dropbox/callback?code=auth-code-xyz&state=valid-state-123');

        $response->assertRedirect(route('database-backup.index'));

        $service = app(DropboxService::class);
        $stored = $service->getStoredTokenData();
        $this->assertEquals('sl.fake-access-token', $stored['access_token']);
        $this->assertEquals('fake-refresh-token', $stored['refresh_token']);
    }

    public function test_dropbox_status_endpoint_returns_json(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($admin)->get('/dropbox/status');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'is_configured',
            'is_connected',
            'is_token_valid',
            'client_id_set',
            'client_secret_set',
            'redirect_uri',
            'base_folder',
            'account',
        ]);
    }

    public function test_dropbox_service_uploads_file_and_creates_shared_link(): void
    {
        Http::fake([
            'https://content.dropboxapi.com/2/files/upload' => Http::response([
                'name'         => '2026_12_15_admin_sertifikat.pdf',
                'path_display' => '/SIMAWA/Prestasi_Mandiri/2026/Sertifikat/2026_12_15_admin_sertifikat.pdf',
            ], 200),
            'https://api.dropboxapi.com/2/sharing/create_shared_link_with_settings' => Http::response([
                'url' => 'https://www.dropbox.com/scl/fi/abc123/sertifikat.pdf?dl=0',
            ], 200),
        ]);

        $service = app(DropboxService::class);
        $service->saveTokenData([
            'access_token'  => 'sl.valid-token',
            'refresh_token' => 'valid-refresh',
            'expires_in'    => 14400,
        ]);

        $file = UploadedFile::fake()->create('sertifikat.pdf', 50, 'application/pdf');
        $result = $service->upload($file, 'sertifikat', 'admin', '2026_12_15_admin_sertifikat.pdf', 2026);

        $this->assertTrue($result['dropbox']);
        $this->assertEquals('/SIMAWA/Prestasi_Mandiri/2026/Sertifikat/2026_12_15_admin_sertifikat.pdf', $result['path']);
        $this->assertEquals('https://www.dropbox.com/scl/fi/abc123/sertifikat.pdf?dl=0', $result['url']);
    }

    public function test_dropbox_menu_folder_hierarchy_resolves_opsi_a_correctly(): void
    {
        $service = app(DropboxService::class);

        $this->assertEquals('Prestasi_Mandiri/2026/Sertifikat', $service->resolveMenuSubdir('sertifikat', 2026));
        $this->assertEquals('Prestasi_Mandiri/2026/Dokumen_LPJ', $service->resolveMenuSubdir('dokumen_lpj', 2026));
        $this->assertEquals('Prestasi_Mandiri/2026/KTM', $service->resolveMenuSubdir('ktm', 2026));
        $this->assertEquals('Prestasi_Mandiri/2026/Surat_Reward', $service->resolveMenuSubdir('surat_reward', 2026));
        $this->assertEquals('Prestasi_Mandiri/2026/Surat_Tugas', $service->resolveMenuSubdir('surat_tugas', 2026));
        $this->assertEquals('Prestasi_Mandiri/2026/Upacara_Penyerahan_Penghargaan', $service->resolveMenuSubdir('foto_upp', 2026));
        $this->assertEquals('SKP_Mahasiswa/2026/Bukti_Kegiatan', $service->resolveMenuSubdir('skp_bukti', 2026));
        $this->assertEquals('Template_LPJ', $service->resolveMenuSubdir('template_lpj', 2026));
        $this->assertEquals('Logo_Ormawa', $service->resolveMenuSubdir('logo_ormawa', 2026));
    }

    public function test_sweetalert_renders_unwrapped_title_text_and_icon(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        \RealRashid\SweetAlert\Facades\Alert::success('Test Upload Dropbox Berhasil!', 'Berkas uji berhasil masuk ke Dropbox.');

        $response = $this->actingAs($admin)->get(route('database-backup.index'));
        $response->assertStatus(200);
        $response->assertSee('"title":"Test Upload Dropbox Berhasil!"', false);
        $response->assertSee('"text":"Berkas uji berhasil masuk ke Dropbox."', false);
        $response->assertSee('"icon":"success"', false);
        $response->assertDontSee('"type":"config"', false);
    }
}
