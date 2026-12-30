<?php

namespace App\Http\Controllers;

use App\Models\PoskoSetting;
use App\Services\LayananImmich;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class GaleriKegiatanController extends Controller
{
    public function __construct(
        private readonly LayananImmich $immich,
    ) {}

    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $daftarPosko = $user->daftarPoskoYangDiakses(['id', 'nama_posko']);
        $poskoIds = $daftarPosko->pluck('id')->all();

        $poskoAktifId = $request->integer('posko_id') ?: ($user->posko_id ?? $daftarPosko->first()?->id);
        if ($poskoAktifId && ! in_array($poskoAktifId, $poskoIds, true)) {
            abort(403);
        }

        $poskoAktif = $daftarPosko->firstWhere('id', $poskoAktifId);
        $namaAlbum = $poskoAktif ? "KKNM - {$poskoAktif->nama_posko}" : null;

        return Inertia::render('galeriKegiatan/HalamanGaleri', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'namaAlbum' => $namaAlbum,
            'galeri' => Inertia::defer(function () use ($namaAlbum): array {
                if ($namaAlbum === null) {
                    return ['media' => [], 'galat' => null];
                }

                if (! $this->immich->terkonfigurasi()) {
                    return ['media' => [], 'galat' => 'Konfigurasi server Immich belum diatur.'];
                }

                try {
                    return [
                        'media' => $this->immich->daftarAsetAlbum($namaAlbum),
                        'galat' => null,
                    ];
                } catch (\Throwable) {
                    return ['media' => [], 'galat' => 'Gagal terhubung ke server galeri Immich.'];
                }
            }),
        ]);
    }

    public function unggah(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->adalahDpl(), 403);

        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,mp4', 'max:51200'],
        ]);

        if (! in_array((int) $validated['posko_id'], $user->daftarPoskoIdYangDiakses(), true)) {
            abort(403, 'Anda tidak berhak mengunggah media ke posko ini.');
        }

        $file = $request->file('berkas');
        abort_unless($file instanceof UploadedFile, 422, 'Berkas media tidak valid.');

        $posko = PoskoSetting::query()->findOrFail((int) $validated['posko_id'], ['id', 'nama_posko']);
        $namaAlbum = "KKNM - {$posko->nama_posko}";

        try {
            $hasil = $this->immich->unggahKeAlbum($file, $namaAlbum);
        } catch (\Throwable) {
            return back()->with('galat', 'Gagal mengunggah media ke server Immich.');
        }

        if ($hasil === null) {
            return back()->with('galat', 'Server Immich menolak atau gagal memproses unggahan media.');
        }

        return back()->with('sukses', 'Media dokumentasi berhasil diunggah ke galeri Immich.');
    }

    public function thumbnail(Request $request, string $assetId): HttpResponse
    {
        $etag = '"immich-thumb-'.md5($assetId).'"';
        if (in_array($etag, $request->getETags(), true)) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'private, max-age=86400, immutable',
            ]);
        }

        $response = $this->immich->ambilThumbnail($assetId);
        abort_if($response === null, 404);

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'image/jpeg',
            'ETag' => $etag,
            'Cache-Control' => 'private, max-age=86400, immutable',
        ]);
    }

    public function asli(string $assetId): HttpResponse
    {
        $response = $this->immich->ambilAsli($assetId);
        abort_if($response === null, 404);

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=86400, immutable',
        ]);
    }

    public function hapus(Request $request, string $assetId): RedirectResponse
    {
        $poskoId = $request->integer('posko_id') ?: null;
        $namaAlbum = null;
        if ($poskoId) {
            $posko = PoskoSetting::query()->find($poskoId, ['id', 'nama_posko']);
            if ($posko) {
                $namaAlbum = "KKNM - {$posko->nama_posko}";
            }
        }

        $berhasil = $this->immich->hapusAset($assetId, $namaAlbum);

        if (! $berhasil) {
            return back()->with('galat', 'Gagal menghapus media dari server Immich.');
        }

        return back()->with('sukses', 'Media berhasil dihapus dari galeri Immich.');
    }
}
