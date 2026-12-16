<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LayananMinio
{
    public function unggah(UploadedFile $file, string $prefix): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $namaBerkas = Str::uuid()->toString().($ext !== '' ? ".{$ext}" : '');
        $objectKey = trim($prefix, '/').'/'.$namaBerkas;

        $stream = fopen($file->getRealPath() ?: $file->getPathname(), 'r');
        if ($stream === false) {
            throw new \RuntimeException('Gagal membuka berkas untuk diunggah ke MinIO.');
        }

        try {
            $ok = Storage::disk('s3')->put($objectKey, $stream);
            if (! $ok) {
                throw new \RuntimeException('Gagal menyimpan berkas ke MinIO.');
            }
        } finally {
            fclose($stream);
        }

        return $objectKey;
    }

    public function unduh(string $objectKey, ?string $namaUnduhan = null): StreamedResponse
    {
        if (! Storage::disk('s3')->exists($objectKey)) {
            abort(404, 'Berkas tidak ditemukan di MinIO.');
        }

        return Storage::disk('s3')->download($objectKey, $namaUnduhan ?? basename($objectKey));
    }

    public function buatUrlSementara(string $objectKey, int $menit = 15): ?string
    {
        try {
            return Storage::disk('s3')->temporaryUrl($objectKey, now()->addMinutes($menit));
        } catch (\Throwable) {
            return null;
        }
    }

    public function hapus(?string $objectKey): void
    {
        if (! $objectKey) {
            return;
        }

        if (Storage::disk('s3')->exists($objectKey)) {
            Storage::disk('s3')->delete($objectKey);
        }
    }
}
