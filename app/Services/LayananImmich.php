<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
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
            $response = Http::timeout(120)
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
            Http::timeout(30)
                ->withHeaders([
                    'x-api-key' => $this->apiKey(),
                    'Accept' => 'application/json',
                ])
                ->put($this->baseUrl()."/api/albums/{$albumId}/assets", [
                    'assetIds' => [$assetId],
                ]);
        }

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

        $albumId = $this->cariAlbum($namaAlbum);
        if ($albumId === null) {
            return [];
        }

        $response = Http::timeout(20)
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
    }

    public function ambilThumbnail(string $assetId): ?Response
    {
        if (! $this->terkonfigurasi()) {
            return null;
        }

        $response = Http::timeout(20)
            ->withHeaders(['x-api-key' => $this->apiKey()])
            ->get($this->baseUrl()."/api/assets/{$assetId}/thumbnail", ['size' => 'preview']);

        return $response->successful() ? $response : null;
    }

    public function ambilAsli(string $assetId): ?Response
    {
        if (! $this->terkonfigurasi()) {
            return null;
        }

        $response = Http::timeout(60)
            ->withHeaders(['x-api-key' => $this->apiKey()])
            ->get($this->baseUrl()."/api/assets/{$assetId}/original");

        return $response->successful() ? $response : null;
    }

    public function hapusAset(string $assetId): bool
    {
        if (! $this->terkonfigurasi()) {
            return false;
        }

        $response = Http::timeout(20)
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
                'Accept' => 'application/json',
            ])
            ->delete($this->baseUrl().'/api/assets', [
                'ids' => [$assetId],
            ]);

        return $response->successful();
    }

    private function cariAlbum(string $namaAlbum): ?string
    {
        $response = Http::timeout(15)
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
                return (string) $album['id'];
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

        $response = Http::timeout(15)
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
                'Accept' => 'application/json',
            ])
            ->post($this->baseUrl().'/api/albums', [
                'albumName' => $namaAlbum,
            ]);

        return $response->successful() ? (string) $response->json('id') : null;
    }
}
