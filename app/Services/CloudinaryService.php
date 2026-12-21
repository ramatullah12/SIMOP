<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Integrasi penyimpanan media (foto survei, tanda tangan digital, dokumentasi lapangan, dokumen)
 * ke Cloudinary menggunakan REST API resmi (tanpa dependency tambahan) dengan fallback lokal otomatis.
 */
class CloudinaryService
{
    private ?string $cloudName = null;
    private ?string $apiKey = null;
    private ?string $apiSecret = null;
    private string $baseFolder;

    public function __construct()
    {
        $this->baseFolder = trim((string) config('services.cloudinary.folder', 'simop'), '/');
        $this->parseCredentials();
    }

    private function parseCredentials(): void
    {
        $url = (string) config('services.cloudinary.url', '');

        if ($url !== '' && str_starts_with($url, 'cloudinary://')) {
            $parsed = parse_url($url);
            $this->apiKey = isset($parsed['user']) ? urldecode($parsed['user']) : null;
            $this->apiSecret = isset($parsed['pass']) ? urldecode($parsed['pass']) : null;
            $this->cloudName = $parsed['host'] ?? null;
        }

        $this->cloudName = $this->cloudName ?: (config('services.cloudinary.cloud_name') ?: null);
        $this->apiKey = $this->apiKey ?: (config('services.cloudinary.api_key') ?: null);
        $this->apiSecret = $this->apiSecret ?: (config('services.cloudinary.api_secret') ?: null);
    }

    public function isConfigured(): bool
    {
        return ! empty($this->cloudName) && ! empty($this->apiKey) && ! empty($this->apiSecret);
    }

    public static function isRemoteUrl(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        return str_starts_with($path, 'https://') || str_starts_with($path, 'http://');
    }

    /**
     * Unggah UploadedFile ke Cloudinary (atau fallback ke disk lokal jika Cloudinary belum diatur).
     */
    public function uploadFile(UploadedFile $file, string $subFolder, string $localDisk = 'public'): string
    {
        if (! $this->isConfigured()) {
            return $file->store(trim($subFolder, '/'), $localDisk);
        }

        $folder = $this->buildFolder($subFolder);
        $timestamp = time();
        $params = [
            'folder' => $folder,
            'timestamp' => $timestamp,
        ];
        $signature = $this->sign($params);

        $endpoint = "https://api.cloudinary.com/v1_1/{$this->cloudName}/auto/upload";

        $response = Http::timeout(30)
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($endpoint, [
                'api_key' => $this->apiKey,
                'timestamp' => $timestamp,
                'folder' => $folder,
                'signature' => $signature,
            ]);

        if (! $response->successful() || ! $response->json('secure_url')) {
            Log::error('Cloudinary uploadFile failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('Gagal mengunggah berkas ke Cloudinary. Silakan coba lagi.');
        }

        return (string) $response->json('secure_url');
    }

    /**
     * Unggah gambar biner (misal PNG tanda tangan digital) ke Cloudinary atau disk lokal.
     */
    public function uploadBinary(string $binary, string $filename, string $subFolder, string $mime = 'image/png', string $localDisk = 'local'): string
    {
        if (! $this->isConfigured()) {
            $path = trim($subFolder, '/') . '/' . ltrim($filename, '/');
            Storage::disk($localDisk)->put($path, $binary);

            return $path;
        }

        $folder = $this->buildFolder($subFolder);
        $publicId = pathinfo($filename, PATHINFO_FILENAME);
        $timestamp = time();
        $params = [
            'folder' => $folder,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        $signature = $this->sign($params);

        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($binary);
        $endpoint = "https://api.cloudinary.com/v1_1/{$this->cloudName}/image/upload";

        $response = Http::timeout(30)->asForm()->post($endpoint, [
            'file' => $dataUri,
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'folder' => $folder,
            'public_id' => $publicId,
            'signature' => $signature,
        ]);

        if (! $response->successful() || ! $response->json('secure_url')) {
            Log::error('Cloudinary uploadBinary failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('Gagal menyimpan tanda tangan ke Cloudinary. Silakan coba lagi.');
        }

        return (string) $response->json('secure_url');
    }

    public function exists(?string $path, string $localDisk = 'local'): bool
    {
        if (! $path) {
            return false;
        }

        if (self::isRemoteUrl($path)) {
            return true;
        }

        return Storage::disk($localDisk)->exists($path);
    }

    /**
     * Ambil konten biner (dipakai untuk menyematkan foto & tanda tangan ke PDF Dompdf).
     */
    public function getBytes(?string $path, string $localDisk = 'local'): ?string
    {
        if (! $path) {
            return null;
        }

        if (self::isRemoteUrl($path)) {
            try {
                $response = Http::timeout(15)->get($path);

                return $response->successful() ? $response->body() : null;
            } catch (\Throwable $e) {
                Log::warning('Failed to fetch remote media bytes', ['url' => $path, 'error' => $e->getMessage()]);

                return null;
            }
        }

        return Storage::disk($localDisk)->exists($path)
            ? Storage::disk($localDisk)->get($path)
            : null;
    }

    /**
     * Ambil Data URI gambar yang aman dirender Dompdf, baik saat ekstensi GD aktif
     * maupun pada environment tanpa GD (seperti Vercel php runtime) dengan transformasi JPEG Cloudinary.
     */
    public function getPdfImageDataUri(?string $path, string $localDisk = 'local', bool $trimTransparent = false): ?string
    {
        if (! $path) {
            return null;
        }

        $hasGd = extension_loaded('gd');
        $bytes = null;

        if (self::isRemoteUrl($path)) {
            $candidateUrls = [];
            if (! $hasGd) {
                if ($trimTransparent) {
                    $trimmedUrl = $this->cloudinaryJpegUrl($path, true);
                    if ($trimmedUrl !== $path) {
                        $candidateUrls[] = $trimmedUrl;
                    }
                }
                $jpegUrl = $this->cloudinaryJpegUrl($path, false);
                if (! in_array($jpegUrl, $candidateUrls, true)) {
                    $candidateUrls[] = $jpegUrl;
                }
            }
            if (! in_array($path, $candidateUrls, true)) {
                $candidateUrls[] = $path;
            }

            foreach ($candidateUrls as $fetchUrl) {
                try {
                    $response = Http::timeout(15)->get($fetchUrl);
                    if ($response->successful() && $response->body() !== '') {
                        $bytes = $response->body();
                        break;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Failed to fetch remote media bytes for PDF', ['url' => $fetchUrl, 'error' => $e->getMessage()]);
                }
            }
        } elseif (Storage::disk($localDisk)->exists($path)) {
            $bytes = Storage::disk($localDisk)->get($path);
        }

        if ($bytes === null || $bytes === '') {
            return null;
        }

        if ($trimTransparent && $hasGd) {
            $bytes = self::trimTransparentPngWithGd($bytes);
        }

        return self::bytesToPdfDataUri($bytes, $this->getMimeType($path, $localDisk, 'image/jpeg'));
    }

    /**
     * Pangkas margin transparan di sekitar goresan PNG menggunakan GD (saat GD tersedia).
     */
    private static function trimTransparentPngWithGd(string $bytes): string
    {
        if (! extension_loaded('gd') || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return $bytes;
        }

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return $bytes;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($src, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha < 120) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($src);

            return $bytes;
        }

        $pad = 10;
        $sx = max(0, $minX - $pad);
        $sy = max(0, $minY - $pad);
        $ex = min($w - 1, $maxX + $pad);
        $ey = min($h - 1, $maxY + $pad);
        $cropW = $ex - $sx + 1;
        $cropH = $ey - $sy + 1;

        $dst = imagecreatetruecolor($cropW, $cropH);
        if (! $dst) {
            imagedestroy($src);

            return $bytes;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $cropW - 1, $cropH - 1, $transparent);
        imagecopy($dst, $src, 0, 0, $sx, $sy, $cropW, $cropH);

        ob_start();
        imagepng($dst);
        $trimmed = ob_get_clean();

        imagedestroy($dst);
        imagedestroy($src);

        return is_string($trimmed) && $trimmed !== '' ? $trimmed : $bytes;
    }

    /**
     * Ubah berkas gambar lokal (misal public/images/...) menjadi Data URI yang kompatibel dengan Dompdf.
     */
    public static function localFileToPdfDataUri(?string $absolutePath): ?string
    {
        if (! $absolutePath || ! is_file($absolutePath)) {
            return null;
        }

        $bytes = @file_get_contents($absolutePath);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $ext = strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION));
        $fallbackMime = match ($ext) {
            'png' => 'image/png',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        return self::bytesToPdfDataUri($bytes, $fallbackMime);
    }

    public static function bytesToPdfDataUri(string $bytes, string $fallbackMime = 'image/jpeg'): ?string
    {
        $mime = self::detectImageMime($bytes) ?? $fallbackMime;
        $hasGd = extension_loaded('gd');

        // Dompdf dapat merender JPEG dan SVG secara native tanpa ekstensi PHP GD.
        if (! $hasGd && ! in_array($mime, ['image/jpeg', 'image/svg+xml'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    private static function detectImageMime(string $bytes): ?string
    {
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }
        if (str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a')) {
            return 'image/gif';
        }
        if (strlen($bytes) >= 12 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if (str_contains(ltrim(substr($bytes, 0, 512)), '<svg')) {
            return 'image/svg+xml';
        }

        return null;
    }

    private function cloudinaryJpegUrl(string $url, bool $trimTransparent = false): string
    {
        if (! str_contains($url, 'res.cloudinary.com') || ! str_contains($url, '/image/upload/')) {
            return $url;
        }

        // Ubah PNG transparan menjadi JPEG berlatar putih on-the-fly agar Dompdf tanpa GD tetap bisa merender.
        $transform = $trimTransparent ? 'e_trim:5/b_white,f_jpg,q_95/' : 'b_white,f_jpg,q_95/';

        return preg_replace(
            '#(/image/upload/)(?!e_trim|b_white,f_jpg)#',
            '$1' . $transform,
            $url,
            1
        ) ?: $url;
    }

    public function getMimeType(?string $path, string $localDisk = 'local', string $default = 'image/jpeg'): string
    {
        if (! $path) {
            return $default;
        }

        if (self::isRemoteUrl($path)) {
            $ext = strtolower((string) pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));

            return match ($ext) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                'pdf' => 'application/pdf',
                default => $default,
            };
        }

        return Storage::disk($localDisk)->mimeType($path) ?: $default;
    }

    /**
     * Tampilkan inline atau unduh berkas, mendukung Cloudinary URL maupun disk lokal.
     */
    public function serveResponse(?string $path, string $localDisk = 'local', ?string $downloadName = null, bool $inline = true, array $headers = []): Response
    {
        abort_unless($this->exists($path, $localDisk), 404);

        if (self::isRemoteUrl($path)) {
            if ($inline) {
                return redirect()->away($path);
            }

            $bytes = $this->getBytes($path, $localDisk);
            abort_if($bytes === null, 404);

            $name = $downloadName ?: basename((string) parse_url($path, PHP_URL_PATH));
            $mime = $this->getMimeType($path, $localDisk, 'application/octet-stream');

            return response($bytes, 200, array_merge([
                'Content-Type' => $mime,
                'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $name) . '"',
            ], $headers));
        }

        if ($inline) {
            return Storage::disk($localDisk)->response($path, $downloadName, $headers);
        }

        return Storage::disk($localDisk)->download($path, $downloadName ?? basename($path), $headers);
    }

    /**
     * Hapus berkas dari Cloudinary atau disk lokal.
     */
    public function delete(?string $path, string $localDisk = 'local'): void
    {
        if (! $path) {
            return;
        }

        if (! self::isRemoteUrl($path)) {
            if (Storage::disk($localDisk)->exists($path)) {
                Storage::disk($localDisk)->delete($path);
            }

            return;
        }

        if (! $this->isConfigured()) {
            return;
        }

        // Ekstrak resource_type & public_id dari URL Cloudinary:
        // https://res.cloudinary.com/<cloud>/<resource_type>/upload/v12345/<public_id>.<ext>
        $urlPath = (string) parse_url($path, PHP_URL_PATH);
        if (! preg_match('#/' . preg_quote($this->cloudName, '#') . '/(image|video|raw)/upload/(?:v\d+/)?(.+)$#', $urlPath, $m)) {
            return;
        }

        $resourceType = $m[1];
        $publicId = $resourceType === 'raw'
            ? $m[2]
            : preg_replace('/\.[^.\/]+$/', '', $m[2]);

        $timestamp = time();
        $params = [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];

        try {
            Http::timeout(15)->asForm()->post(
                "https://api.cloudinary.com/v1_1/{$this->cloudName}/{$resourceType}/destroy",
                [
                    'public_id' => $publicId,
                    'api_key' => $this->apiKey,
                    'timestamp' => $timestamp,
                    'signature' => $this->sign($params),
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Cloudinary destroy failed', ['public_id' => $publicId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * URL publik untuk tag <img> di Blade (mendukung URL Cloudinary maupun asset('storage/...')).
     */
    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (self::isRemoteUrl($path)) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    private function buildFolder(string $subFolder): string
    {
        $clean = trim($subFolder, '/');

        return $this->baseFolder !== '' ? "{$this->baseFolder}/{$clean}" : $clean;
    }

    private function sign(array $params): string
    {
        ksort($params);
        $parts = [];
        foreach ($params as $key => $value) {
            if ($value !== null && $value !== '') {
                $parts[] = "{$key}={$value}";
            }
        }

        return sha1(implode('&', $parts) . $this->apiSecret);
    }
}
