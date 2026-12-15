<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DropboxService
{
    private const TOKEN_CACHE_KEY = 'dropbox_token_valid';
    private const ACCOUNT_CACHE_KEY = 'dropbox_account_info';
    private const LAST_ERROR_CACHE_KEY = 'dropbox_last_error';

    public function getLastError(): ?string
    {
        return Cache::get(self::LAST_ERROR_CACHE_KEY);
    }

    protected function setLastError(?string $message): void
    {
        if ($message === null) {
            Cache::forget(self::LAST_ERROR_CACHE_KEY);
        } else {
            Cache::put(self::LAST_ERROR_CACHE_KEY, $message, 3600);
        }
    }

    /**
     * Path to persistent runtime token file (works seamlessly even when config is cached).
     */
    public function tokenFilePath(): string
    {
        return storage_path('app/dropbox_token.json');
    }

    public function getClientId(): ?string
    {
        return config('services.dropbox.client_id') ?: null;
    }

    public function getClientSecret(): ?string
    {
        return config('services.dropbox.client_secret') ?: null;
    }

    public function getRedirectUri(): string
    {
        return config('services.dropbox.redirect_uri') ?: url('/dropbox/callback');
    }

    public function getBaseFolder(): string
    {
        $folder = trim((string) config('services.dropbox.base_folder', '/SIMAWA'));
        if ($folder === '' || $folder === '/') {
            return '';
        }

        return '/' . trim($folder, '/');
    }

    /**
     * Check if Dropbox app credentials (client_id & client_secret) are configured.
     */
    public function isConfigured(): bool
    {
        return !empty($this->getClientId()) && !empty($this->getClientSecret());
    }

    /**
     * Read stored tokens from dropbox_token.json with fallback to config/env.
     *
     * @return array{access_token?: string, refresh_token?: string, expires_at?: int, account_id?: string}
     */
    public function getStoredTokenData(): array
    {
        $file = $this->tokenFilePath();
        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $data = [];
        $accessToken = config('services.dropbox.access_token');
        $refreshToken = config('services.dropbox.refresh_token');

        if (!empty($accessToken) && $accessToken !== 'xxx') {
            $data['access_token'] = $accessToken;
        }
        if (!empty($refreshToken) && $refreshToken !== 'xxx') {
            $data['refresh_token'] = $refreshToken;
        }

        return $data;
    }

    /**
     * Persist token data to storage/app/dropbox_token.json and .env.
     */
    public function saveTokenData(array $tokenResponse): void
    {
        $existing = $this->getStoredTokenData();

        $accessToken = $tokenResponse['access_token'] ?? ($existing['access_token'] ?? null);
        $refreshToken = $tokenResponse['refresh_token'] ?? ($existing['refresh_token'] ?? null);
        $expiresIn = isset($tokenResponse['expires_in']) ? (int) $tokenResponse['expires_in'] : null;

        $payload = [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at'    => $expiresIn ? (time() + $expiresIn - 60) : ($existing['expires_at'] ?? null),
            'account_id'    => $tokenResponse['account_id'] ?? ($existing['account_id'] ?? null),
            'updated_at'    => now()->toIso8601String(),
        ];

        $file = $this->tokenFilePath();
        File::ensureDirectoryExists(dirname($file));
        file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if (!app()->runningUnitTests()) {
            if (!empty($refreshToken)) {
                GoogleDriveService::updateEnvKey('DROPBOX_REFRESH_TOKEN', $refreshToken);
            }
            if (!empty($accessToken)) {
                GoogleDriveService::updateEnvKey('DROPBOX_ACCESS_TOKEN', $accessToken);
            }
        }

        Cache::forget(self::TOKEN_CACHE_KEY);
        Cache::forget(self::ACCOUNT_CACHE_KEY);
        Cache::forget(self::LAST_ERROR_CACHE_KEY);
    }

    /**
     * Remove stored Dropbox tokens and clear caches.
     */
    public function disconnect(): void
    {
        $file = $this->tokenFilePath();
        if (is_file($file)) {
            @unlink($file);
        }

        if (!app()->runningUnitTests()) {
            GoogleDriveService::updateEnvKey('DROPBOX_ACCESS_TOKEN', '');
            GoogleDriveService::updateEnvKey('DROPBOX_REFRESH_TOKEN', '');
        }

        Cache::forget(self::TOKEN_CACHE_KEY);
        Cache::forget(self::ACCOUNT_CACHE_KEY);
        Cache::forget(self::LAST_ERROR_CACHE_KEY);
    }

    /**
     * Check if Dropbox has stored credentials and tokens.
     */
    public function hasToken(): bool
    {
        $data = $this->getStoredTokenData();
        return !empty($data['access_token']) || !empty($data['refresh_token']);
    }

    public function isConnected(): bool
    {
        return $this->isConfigured() && $this->hasToken();
    }

    /**
     * Build Dropbox OAuth 2.0 authorization URL with offline access (refresh token).
     */
    public function getAuthUrl(?string $state = null): string
    {
        $params = [
            'client_id'         => $this->getClientId(),
            'redirect_uri'      => $this->getRedirectUri(),
            'response_type'     => 'code',
            'token_access_type' => 'offline',
        ];

        if (!empty($state)) {
            $params['state'] = $state;
        }

        return 'https://www.dropbox.com/oauth2/authorize?' . http_build_query($params);
    }

    /**
     * Create an HTTP client configured with proper SSL CA bundle (Windows/Laragon safe).
     */
    protected function httpClient(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withOptions([
            'verify' => GoogleDriveService::getCaBundlePath(),
        ])->timeout(60);
    }

    /**
     * Exchange OAuth authorization code for access_token & refresh_token.
     */
    public function exchangeCodeForToken(string $code): array
    {
        $response = $this->httpClient()
            ->asForm()
            ->post('https://api.dropboxapi.com/oauth2/token', [
                'code'          => $code,
                'grant_type'    => 'authorization_code',
                'client_id'     => $this->getClientId(),
                'client_secret' => $this->getClientSecret(),
                'redirect_uri'  => $this->getRedirectUri(),
            ]);

        if ($response->failed()) {
            $body = $response->json();
            $message = $body['error_description'] ?? ($body['error'] ?? $response->body());
            throw new \RuntimeException("Dropbox OAuth token exchange failed: {$message}");
        }

        $tokenData = $response->json();
        $this->saveTokenData($tokenData);

        return $tokenData;
    }

    /**
     * Refresh short-lived Dropbox access token using stored refresh_token.
     */
    public function refreshAccessToken(): ?string
    {
        $data = $this->getStoredTokenData();
        $refreshToken = $data['refresh_token'] ?? null;

        if (empty($refreshToken) || !$this->isConfigured()) {
            return null;
        }

        try {
            $response = $this->httpClient()
                ->asForm()
                ->post('https://api.dropboxapi.com/oauth2/token', [
                    'grant_type'    => 'refresh_token',
                    'refresh_token' => $refreshToken,
                    'client_id'     => $this->getClientId(),
                    'client_secret' => $this->getClientSecret(),
                ]);

            if ($response->failed()) {
                Log::error('Dropbox refresh token failed: ' . $response->body());
                return null;
            }

            $tokenData = $response->json();
            if (!empty($tokenData['access_token'])) {
                $this->saveTokenData($tokenData);
                return $tokenData['access_token'];
            }
        } catch (Throwable $e) {
            Log::error('Dropbox refresh token exception: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Get a currently valid Dropbox access token, refreshing automatically if expired.
     */
    public function getValidAccessToken(): ?string
    {
        $data = $this->getStoredTokenData();
        $accessToken = $data['access_token'] ?? null;
        $expiresAt = $data['expires_at'] ?? null;

        if (!empty($accessToken) && (empty($expiresAt) || time() < (int) $expiresAt)) {
            return $accessToken;
        }

        if (!empty($data['refresh_token'])) {
            return $this->refreshAccessToken();
        }

        return $accessToken;
    }

    /**
     * Verify whether the Dropbox token is valid and active.
     */
    public function isTokenValid(bool $forceRefresh = false): bool
    {
        if (!$this->isConnected()) {
            return false;
        }

        if ($forceRefresh) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            Cache::forget(self::ACCOUNT_CACHE_KEY);
        }

        return Cache::remember(self::TOKEN_CACHE_KEY, 300, function () {
            $info = $this->fetchCurrentAccount();
            return $info !== null;
        });
    }

    /**
     * Get connected Dropbox account details (name & email).
     */
    public function getAccountInfo(): ?array
    {
        if (!$this->isConnected()) {
            return null;
        }

        return Cache::remember(self::ACCOUNT_CACHE_KEY, 300, function () {
            return $this->fetchCurrentAccount();
        });
    }

    protected function fetchCurrentAccount(): ?array
    {
        try {
            $token = $this->getValidAccessToken();
            if (empty($token)) {
                return null;
            }

            $response = $this->httpClient()
                ->withToken($token)
                ->withBody('null', 'application/json')
                ->post('https://api.dropboxapi.com/2/users/get_current_account');

            if ($response->status() === 401) {
                $token = $this->refreshAccessToken();
                if (empty($token)) {
                    return null;
                }

                $response = $this->httpClient()
                    ->withToken($token)
                    ->withBody('null', 'application/json')
                    ->post('https://api.dropboxapi.com/2/users/get_current_account');
            }

            if ($response->successful()) {
                $json = $response->json();
                return [
                    'account_id' => $json['account_id'] ?? null,
                    'name'       => $json['name']['display_name'] ?? null,
                    'email'      => $json['email'] ?? null,
                ];
            }
        } catch (Throwable $e) {
            Log::warning('Dropbox get_current_account failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Map internal upload subdir keys to structured Dropbox menu folders (Opsi A).
     * Example:
     *   'sertifikat' -> 'Prestasi_Mandiri/2026/Sertifikat'
     *   'foto_upp'   -> 'Prestasi_Mandiri/2026/Upacara_Penyerahan_Penghargaan'
     *   'skp_bukti'  -> 'SKP_Mahasiswa/2026/Bukti_Kegiatan'
     */
    public function resolveMenuSubdir(string $subdir, int|string|null $year = null): string
    {
        $clean = trim($subdir, '/');
        if ($clean === '' || str_contains($clean, '/')) {
            return $clean;
        }

        $y = !empty($year) ? (string) $year : date('Y');

        return match (strtolower($clean)) {
            'sertifikat'   => "Prestasi_Mandiri/{$y}/Sertifikat",
            'dokumen_lpj'  => "Prestasi_Mandiri/{$y}/Dokumen_LPJ",
            'ktm'          => "Prestasi_Mandiri/{$y}/KTM",
            'surat_reward' => "Prestasi_Mandiri/{$y}/Surat_Reward",
            'surat_tugas'  => "Prestasi_Mandiri/{$y}/Surat_Tugas",
            'foto_upp'     => "Prestasi_Mandiri/{$y}/Upacara_Penyerahan_Penghargaan",
            'skp_bukti'    => "SKP_Mahasiswa/{$y}/Bukti_Kegiatan",
            'template_lpj' => 'Template_LPJ',
            'logo_ormawa', 'logo_prodi' => 'Logo_Ormawa',
            default        => $clean,
        };
    }

    /**
     * Upload a file (UploadedFile or local path) to Dropbox.
     *
     * @param UploadedFile|string $file
     * @param string $subdir Subfolder key or explicit path inside Dropbox base folder
     * @param string|null $userName Owner name for filename formatting
     * @param string|null $customFileName Optional pre-formatted filename
     * @param int|string|null $year Optional year for annual menu subfolders (defaults to current year)
     * @return array{dropbox: bool, path: ?string, url: ?string, name: string}
     */
    public function upload($file, string $subdir = 'uploads', ?string $userName = null, ?string $customFileName = null, int|string|null $year = null): array
    {
        $originalName = ($file instanceof UploadedFile)
            ? $file->getClientOriginalName()
            : basename((string) $file);

        $safeFilename = $customFileName ?: app(GoogleDriveService::class)->formatFileName($originalName, $userName);

        if (!$this->isConnected()) {
            return [
                'dropbox' => false,
                'path'    => null,
                'url'     => null,
                'name'    => $safeFilename,
            ];
        }

        try {
            $token = $this->getValidAccessToken();
            if (empty($token)) {
                return [
                    'dropbox' => false,
                    'path'    => null,
                    'url'     => null,
                    'name'    => $safeFilename,
                ];
            }

            if ($file instanceof UploadedFile) {
                $filePath = $file->getRealPath();
            } else {
                $filePath = app(GoogleDriveService::class)->resolveLocalFilePath((string) $file);
            }

            if (!$filePath || !is_file($filePath)) {
                Log::warning("Dropbox: Berkas lokal tidak ditemukan untuk upload: {$originalName}");
                return [
                    'dropbox' => false,
                    'path'    => null,
                    'url'     => null,
                    'name'    => $safeFilename,
                ];
            }

            $cleanSubdir = $this->resolveMenuSubdir($subdir, $year);
            $dropboxPath = $this->getBaseFolder() . ($cleanSubdir !== '' ? "/{$cleanSubdir}" : '') . "/{$safeFilename}";

            $content = File::get($filePath);
            $apiArg = json_encode([
                'path'       => $dropboxPath,
                'mode'       => 'overwrite',
                'autorename' => true,
                'mute'       => false,
            ], JSON_UNESCAPED_SLASHES);

            $response = $this->httpClient()
                ->withToken($token)
                ->withHeaders([
                    'Dropbox-API-Arg' => $apiArg,
                ])
                ->withBody($content, 'application/octet-stream')
                ->post('https://content.dropboxapi.com/2/files/upload');

            if ($response->status() === 401) {
                $token = $this->refreshAccessToken();
                if (!empty($token)) {
                    $response = $this->httpClient()
                        ->withToken($token)
                        ->withHeaders([
                            'Dropbox-API-Arg' => $apiArg,
                        ])
                        ->withBody($content, 'application/octet-stream')
                        ->post('https://content.dropboxapi.com/2/files/upload');
                }
            }

            if ($response->failed()) {
                $err = $response->body();
                $this->setLastError("Upload gagal (HTTP {$response->status()}): {$err}");
                Log::error('Dropbox upload failed: ' . $err);
                return [
                    'dropbox' => false,
                    'path'    => null,
                    'url'     => null,
                    'name'    => $safeFilename,
                    'error'   => $this->getLastError(),
                ];
            }

            $this->setLastError(null);
            $uploaded = $response->json();
            $pathDisplay = $uploaded['path_display'] ?? $dropboxPath;
            $sharedUrl = $this->createOrGetSharedLink($pathDisplay, $token);

            Log::info("Dropbox: Berhasil mengunggah file ke {$pathDisplay}");

            return [
                'dropbox' => true,
                'path'    => $pathDisplay,
                'url'     => $sharedUrl,
                'name'    => $safeFilename,
                'error'   => null,
            ];
        } catch (Throwable $e) {
            $this->setLastError('Dropbox Upload Exception: ' . $e->getMessage());
            Log::error('Dropbox Upload Error: ' . $e->getMessage());
            return [
                'dropbox' => false,
                'path'    => null,
                'url'     => null,
                'name'    => $safeFilename,
                'error'   => $this->getLastError(),
            ];
        }
    }

    /**
     * Create a public shared link for an uploaded Dropbox file (or retrieve existing link).
     */
    public function createOrGetSharedLink(string $dropboxPath, ?string $token = null): ?string
    {
        $token = $token ?: $this->getValidAccessToken();
        if (empty($token)) {
            return null;
        }

        try {
            $response = $this->httpClient()
                ->withToken($token)
                ->post('https://api.dropboxapi.com/2/sharing/create_shared_link_with_settings', [
                    'path'     => $dropboxPath,
                    'settings' => [
                        'requested_visibility' => 'public',
                    ],
                ]);

            if ($response->successful()) {
                return $response->json('url');
            }

            // If link already exists, retrieve it
            if ($response->status() === 409) {
                $list = $this->httpClient()
                    ->withToken($token)
                    ->post('https://api.dropboxapi.com/2/sharing/list_shared_links', [
                        'path'        => $dropboxPath,
                        'direct_only' => true,
                    ]);

                if ($list->successful()) {
                    return $list->json('links.0.url');
                }
            }
        } catch (Throwable $e) {
            Log::warning("Dropbox shared link error for {$dropboxPath}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Delete a file from Dropbox by its path.
     */
    public function deleteFile(string $dropboxPath): bool
    {
        if (!$this->isConnected() || empty($dropboxPath)) {
            return false;
        }

        try {
            $token = $this->getValidAccessToken();
            if (empty($token)) {
                return false;
            }

            $response = $this->httpClient()
                ->withToken($token)
                ->post('https://api.dropboxapi.com/2/files/delete_v2', [
                    'path' => $dropboxPath,
                ]);

            return $response->successful();
        } catch (Throwable $e) {
            Log::error('Dropbox delete error: ' . $e->getMessage());
            return false;
        }
    }
}
