<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MediaStorageService
{
    public function driver(): string
    {
        return strtolower((string) config('media.driver', 'local'));
    }

    public function upload(UploadedFile $file, string $folder): string
    {
        $allowedMimes = config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']);
        $maxSizeBytes = ((int) config('media.max_size_kb', 2048)) * 1024;

        $mimeToExtension = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $detectedMime = strtolower((string) ($file->getMimeType() ?: ''));
        $extension = $mimeToExtension[$detectedMime]
            ?? strtolower((string) ($file->guessExtension() ?: $file->extension() ?: ''));

        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        if (! isset($mimeToExtension[$detectedMime]) || ! in_array($extension, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'photo' => ['Format gambar harus jpg, jpeg, png, atau webp yang valid.'],
            ]);
        }

        if ($file->getSize() === false || $file->getSize() > $maxSizeBytes) {
            throw ValidationException::withMessages([
                'photo' => ['Ukuran gambar maksimal 2 MB.'],
            ]);
        }

        $folder = trim($folder, '/');
        $filename = Str::uuid()->toString() . '.' . $extension;
        $path = "{$folder}/{$filename}";

        if ($this->driver() === 'firebase') {
            $this->uploadToFirebase($file, $path);

            return $path;
        }

        $disk = (string) config('media.local_disk', 'public');
        Storage::disk($disk)->putFileAs($folder, $file, $filename);

        return $path;
    }

    public function delete(?string $path): void
    {
        if (blank($path) || Str::startsWith($path, ['http://', 'https://', 'images/'])) {
            return;
        }

        if ($this->driver() === 'firebase') {
            $this->deleteFromFirebase($path);

            return;
        }

        $disk = (string) config('media.local_disk', 'public');
        Storage::disk($disk)->delete(ltrim($path, '/'));
    }

    public function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        $normalizedPath = ltrim($path, '/');

        if ($this->driver() === 'firebase') {
            $bucket = $this->firebaseBucket();

            return sprintf(
                'https://firebasestorage.googleapis.com/v0/b/%s/o/%s?alt=media',
                $bucket,
                rawurlencode($normalizedPath)
            );
        }

        return asset('storage/' . $normalizedPath);
    }

    private function uploadToFirebase(UploadedFile $file, string $path): void
    {
        $bucket = $this->firebaseBucket();
        $token = $this->getFirebaseAccessToken();
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Gagal membaca file gambar untuk diunggah ke Firebase Storage.');
        }

        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->withToken($token)
            ->withBody($contents, $mimeType)
            ->post(sprintf(
                'https://storage.googleapis.com/upload/storage/v1/b/%s/o?uploadType=media&name=%s',
                rawurlencode($bucket),
                rawurlencode($path)
            ));

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengunggah media ke Firebase Storage: ' . $response->body());
        }
    }

    private function deleteFromFirebase(string $path): void
    {
        $bucket = $this->firebaseBucket();
        $token = $this->getFirebaseAccessToken();

        Http::connectTimeout(5)
            ->timeout(15)
            ->withToken($token)
            ->delete(sprintf(
                'https://storage.googleapis.com/storage/v1/b/%s/o/%s',
                rawurlencode($bucket),
                rawurlencode(ltrim($path, '/'))
            ));
    }

    private function firebaseBucket(): string
    {
        $bucket = trim((string) config('media.firebase.bucket'));
        if ($bucket === '') {
            throw new RuntimeException('FIREBASE_STORAGE_BUCKET belum dikonfigurasi.');
        }

        return $bucket;
    }

    private function getFirebaseAccessToken(): string
    {
        $credentialsPath = (string) config('media.firebase.credentials');
        $resolvedPath = Str::startsWith($credentialsPath, ['/', '\\']) || preg_match('/^[A-Za-z]:[\\\\\/]/', $credentialsPath) === 1
            ? $credentialsPath
            : base_path($credentialsPath);

        if (! is_file($resolvedPath)) {
            throw new RuntimeException("File kredensial Firebase tidak ditemukan di: {$resolvedPath}");
        }

        $cacheKey = 'firebase_oauth_token_' . md5($resolvedPath);

        return Cache::remember($cacheKey, 3000, function () use ($resolvedPath) {
            $json = json_decode((string) file_get_contents($resolvedPath), true);
            if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
                throw new RuntimeException('Format file firebase-service-account.json tidak valid.');
            }

            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode(json_encode([
                'iss' => $json['client_email'],
                'scope' => 'https://www.googleapis.com/auth/devstorage.full_control',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claim}";
            $signature = '';
            $signed = openssl_sign($signingInput, $signature, $json['private_key'], OPENSSL_ALGO_SHA256);
            if (! $signed) {
                throw new RuntimeException('Gagal menandatangani JWT Firebase Service Account.');
            }

            $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->asForm()
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $response->successful() || ! $response->json('access_token')) {
                throw new RuntimeException('Gagal memperoleh OAuth token Firebase: ' . $response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
