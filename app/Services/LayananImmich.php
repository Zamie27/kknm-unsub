<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LayananImmich
{
    private function baseUrl(): string
    {
        return rtrim((string) config('services.immich.url', ''), '/');
    }

    private function apiKey(): string
    {
        return (string) config('services.immich.api_key', '');
    }

    public function terkonfigurasi(): bool
    {
        return $this->baseUrl() !== '' && $this->apiKey() !== '';
    }

    /**
     * @return array{id: string, album_id: string|null}|null
     */
    public function unggahKeAlbum(UploadedFile $file, string $namaAlbum): ?array
    {
        if (! $this->terkonfigurasi()) {
            return null;
        }

        $stream = fopen($file->getRealPath() ?: $file->getPathname(), 'r');
        if ($stream === false) {
            return null;
        }

        $now = now()->toIso8601String();

        try {
            $response = Http::connectTimeout(5)
                ->timeout(120)
                ->withHeaders([
                    'x-api-key' => $this->apiKey(),
                    'Accept' => 'application/json',
                ])
                ->attach('assetData', $stream, $file->getClientOriginalName())
                ->post($this->baseUrl().'/api/assets', [
                    'deviceId' => 'KKNM-UNSUB-Web',
                    'deviceAssetId' => Str::uuid()->toString(),
                    'fileCreatedAt' => $now,
                    'fileModifiedAt' => $now,
                    'isFavorite' => 'false',
                ]);
        } finally {
            fclose($stream);
        }

        if (! $response->successful()) {
            return null;
        }

        $assetId = (string) $response->json('id', '');
        if ($assetId === '') {
            return null;
        }

        $albumId = $this->ambilAtauBuatAlbum($namaAlbum);
        if ($albumId !== null) {
            Http::connectTimeout(5)
                ->timeout(30)
                ->withHeaders([
                    'x-api-key' => $this->apiKey(),
                    'Accept' => 'application/json',
                ])
                ->put($this->baseUrl()."/api/albums/{$albumId}/assets", [
                    'assetIds' => [$assetId],
                ]);
        }

        $this->hapusCacheAlbum($namaAlbum);

        return [
            'id' => $assetId,
            'album_id' => $albumId,
        ];
    }

    /**
     * @return list<array{id: string, originalFileName: string, type: string, fileCreatedAt: string|null}>
     */
    public function daftarAsetAlbum(string $namaAlbum): array
    {
        if (! $this->terkonfigurasi()) {
            return [];
        }

        return Cache::remember($this->kunciCacheAset($namaAlbum), 60, function () use ($namaAlbum): array {
            $albumId = $this->cariAlbum($namaAlbum);
            if ($albumId === null) {
                return [];
            }

            $response = Http::connectTimeout(3)
                ->timeout(15)
                ->withHeaders([
                    'x-api-key' => $this->apiKey(),
                    'Accept' => 'application/json',
                ])
                ->get($this->baseUrl()."/api/albums/{$albumId}");

            if (! $response->successful()) {
                return [];
            }

            /** @var array<int, array<string, mixed>> $assets */
            $assets = $response->json('assets', []);

            return array_values(array_map(static fn (array $asset): array => [
                'id' => (string) ($asset['id'] ?? ''),
                'originalFileName' => (string) ($asset['originalFileName'] ?? 'media'),
                'type' => (string) ($asset['type'] ?? 'IMAGE'),
                'fileCreatedAt' => isset($asset['fileCreatedAt']) ? (string) $asset['fileCreatedAt'] : null,
            ], $assets));
        });
    }

    public function ambilThumbnail(string $assetId): ?Response
    {
        if (! $this->terkonfigurasi()) {
            return null;
        }

        $response = Http::connectTimeout(3)
            ->timeout(20)
            ->withHeaders(['x-api-key' => $this->apiKey()])
            ->get($this->baseUrl()."/api/assets/{$assetId}/thumbnail", ['size' => 'preview']);

        return $response->successful() ? $response : null;
    }

    public function ambilAsli(string $assetId): ?Response
    {
        if (! $this->terkonfigurasi()) {
            return null;
        }

        $response = Http::connectTimeout(3)
            ->timeout(60)
            ->withHeaders(['x-api-key' => $this->apiKey()])
            ->get($this->baseUrl()."/api/assets/{$assetId}/original");

        return $response->successful() ? $response : null;
    }

    public function hapusAset(string $assetId, ?string $namaAlbum = null): bool
    {
        if (! $this->terkonfigurasi()) {
            return false;
        }

        $response = Http::connectTimeout(3)
            ->timeout(20)
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
                'Accept' => 'application/json',
            ])
            ->delete($this->baseUrl().'/api/assets', [
                'ids' => [$assetId],
            ]);

        if ($response->successful() && $namaAlbum !== null) {
            $this->hapusCacheAlbum($namaAlbum);
        }

        return $response->successful();
    }

    public function hapusCacheAlbum(string $namaAlbum): void
    {
        Cache::forget($this->kunciCacheAset($namaAlbum));
        Cache::forget($this->kunciCacheAlbum($namaAlbum));
    }

    private function cariAlbum(string $namaAlbum): ?string
    {
        $cached = Cache::get($this->kunciCacheAlbum($namaAlbum));
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::connectTimeout(3)
            ->timeout(15)
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
                'Accept' => 'application/json',
            ])
            ->get($this->baseUrl().'/api/albums');

        if (! $response->successful()) {
            return null;
        }

        /** @var array<int, array<string, mixed>> $albums */
        $albums = $response->json();
        foreach ($albums as $album) {
            if (($album['albumName'] ?? '') === $namaAlbum) {
                $albumId = (string) $album['id'];
                Cache::put($this->kunciCacheAlbum($namaAlbum), $albumId, 300);

                return $albumId;
            }
        }

        return null;
    }

    private function ambilAtauBuatAlbum(string $namaAlbum): ?string
    {
        $existing = $this->cariAlbum($namaAlbum);
        if ($existing !== null) {
            return $existing;
        }

        $response = Http::connectTimeout(3)
            ->timeout(15)
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
                'Accept' => 'application/json',
            ])
            ->post($this->baseUrl().'/api/albums', [
                'albumName' => $namaAlbum,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $albumId = (string) $response->json('id');
        if ($albumId !== '') {
            Cache::put($this->kunciCacheAlbum($namaAlbum), $albumId, 300);
        }

        return $albumId !== '' ? $albumId : null;
    }

    private function kunciCacheAlbum(string $namaAlbum): string
    {
        return 'immich:album_id:'.md5($namaAlbum);
    }

    private function kunciCacheAset(string $namaAlbum): string
    {
        return 'immich:album_assets:'.md5($namaAlbum);
    }
}
