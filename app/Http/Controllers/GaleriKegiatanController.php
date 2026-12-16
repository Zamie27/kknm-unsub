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

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        $daftarPosko = PoskoSetting::query()
            ->whereIn('id', $poskoIds)
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko']);

        $poskoAktifId = $request->integer('posko_id') ?: ($user->posko_id ?? $daftarPosko->first()?->id);
        if ($poskoAktifId && ! in_array($poskoAktifId, $poskoIds, true)) {
            abort(403);
        }

        $poskoAktif = $daftarPosko->firstWhere('id', $poskoAktifId);
        $namaAlbum = $poskoAktif ? "KKNM - {$poskoAktif->nama_posko}" : null;

        $daftarMedia = [];
        $galatImmich = null;

        if ($namaAlbum !== null) {
            if (! $this->immich->terkonfigurasi()) {
                $galatImmich = 'Konfigurasi server Immich belum diatur.';
            } else {
                try {
                    $daftarMedia = $this->immich->daftarAsetAlbum($namaAlbum);
                } catch (\Throwable) {
                    $galatImmich = 'Gagal terhubung ke server galeri Immich.';
                }
            }
        }

        return Inertia::render('galeriKegiatan/HalamanGaleri', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'namaAlbum' => $namaAlbum,
            'daftarMedia' => $daftarMedia,
            'galatImmich' => $galatImmich,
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

        $posko = PoskoSetting::query()->findOrFail((int) $validated['posko_id']);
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

    public function thumbnail(string $assetId): HttpResponse
    {
        $response = $this->immich->ambilThumbnail($assetId);
        abort_if($response === null, 404);

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function asli(string $assetId): HttpResponse
    {
        $response = $this->immich->ambilAsli($assetId);
        abort_if($response === null, 404);

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function hapus(string $assetId): RedirectResponse
    {
        $berhasil = $this->immich->hapusAset($assetId);

        if (! $berhasil) {
            return back()->with('galat', 'Gagal menghapus media dari server Immich.');
        }

        return back()->with('sukses', 'Media berhasil dihapus dari galeri Immich.');
    }
}
