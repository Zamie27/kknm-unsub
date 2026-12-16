<?php

namespace App\Http\Controllers;

use App\Models\PoskoSetting;
use App\Models\ProgramKerja;
use App\Models\ProkerDocument;
use App\Services\LayananMinio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaDokumenController extends Controller
{
    public function __construct(
        private readonly LayananMinio $minio,
    ) {}

    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        $daftarPosko = PoskoSetting::query()->whereIn('id', $poskoIds)->orderBy('nama_posko')->get(['id', 'nama_posko']);
        $poskoAktifId = $request->integer('posko_id') ?: ($user->posko_id ?? $daftarPosko->first()?->id);
        if ($poskoAktifId && ! in_array($poskoAktifId, $poskoIds, true)) {
            abort(403);
        }

        $daftarProker = $poskoAktifId
            ? ProgramKerja::query()->where('posko_id', $poskoAktifId)->orderBy('title')->get(['id', 'title', 'division_id'])
            : collect();

        $prokerFilter = $request->integer('program_kerja_id') ?: null;

        $daftarDokumen = $poskoAktifId
            ? ProkerDocument::query()
                ->with(['programKerja:id,title,posko_id', 'pengunggah:id,name'])
                ->whereHas('programKerja', fn ($q) => $q->where('posko_id', $poskoAktifId))
                ->when($prokerFilter, fn ($q) => $q->where('program_kerja_id', $prokerFilter))
                ->orderByDesc('created_at')
                ->get()
            : collect();

        return Inertia::render('kelolaDokumen/HalamanDokumen', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'daftarProker' => $daftarProker,
            'filterProkerId' => $prokerFilter,
            'daftarDokumen' => $daftarDokumen,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->adalahDpl(), 403);

        $validated = $request->validate([
            'program_kerja_id' => ['required', 'integer', 'exists:program_kerjas,id'],
            'title' => ['required', 'string', 'max:255'],
            'berkas' => ['required', 'file', 'mimes:pdf,docx,xlsx,pptx', 'max:10240'],
        ]);

        $proker = ProgramKerja::query()->findOrFail((int) $validated['program_kerja_id']);
        if (! in_array($proker->posko_id, $user->daftarPoskoIdYangDiakses(), true)) {
            abort(403, 'Program kerja bukan milik posko Anda.');
        }

        $file = $request->file('berkas');
        abort_unless($file instanceof UploadedFile, 422, 'Berkas tidak valid.');
        $objectKey = $this->minio->unggah($file, "posko-{$proker->posko_id}/dokumen-proker");

        ProkerDocument::query()->create([
            'program_kerja_id' => $proker->id,
            'title' => $validated['title'],
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
            'object_key' => $objectKey,
            'uploaded_by' => $user->id,
        ]);

        return back()->with('sukses', 'Dokumen berhasil diunggah ke MinIO.');
    }

    public function unduh(Request $request, ProkerDocument $dokumen): StreamedResponse
    {
        $user = $request->user();
        $dokumen->loadMissing('programKerja');
        abort_if(! $user || ! $dokumen->programKerja || ! in_array($dokumen->programKerja->posko_id, $user->daftarPoskoIdYangDiakses(), true), 403);

        return $this->minio->unduh($dokumen->object_key, $dokumen->file_name);
    }

    public function hapus(Request $request, ProkerDocument $dokumen): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || ($dokumen->uploaded_by !== $user->id && ! $user->adalahAdmin()), 403);

        $this->minio->hapus($dokumen->object_key);
        $dokumen->delete();

        return back()->with('sukses', 'Dokumen berhasil dihapus dari MinIO.');
    }
}
