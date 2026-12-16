<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\PoskoSetting;
use App\Models\ProgramKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KelolaProgramKerjaController extends Controller
{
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

        $daftarDivisi = $poskoAktifId
            ? Division::query()->where('posko_id', $poskoAktifId)->orderBy('name')->get(['id', 'name'])
            : collect();

        $daftarProker = $poskoAktifId
            ? ProgramKerja::query()
                ->with(['division:id,name'])
                ->withCount('documents')
                ->where('posko_id', $poskoAktifId)
                ->orderBy('start_date')
                ->orderBy('title')
                ->get()
            : collect();

        return Inertia::render('programKerja/HalamanProgramKerja', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'daftarDivisi' => $daftarDivisi,
            'daftarProker' => $daftarProker,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'target_output' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'string', 'in:planned,in_progress,completed'],
        ]);

        ProgramKerja::query()->create($validated);

        return back()->with('sukses', 'Program kerja berhasil ditambahkan.');
    }

    public function perbarui(Request $request, ProgramKerja $programKerja): RedirectResponse
    {
        $validated = $request->validate([
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'target_output' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'string', 'in:planned,in_progress,completed'],
        ]);

        $programKerja->update($validated);

        return back()->with('sukses', 'Program kerja berhasil diperbarui.');
    }

    public function hapus(ProgramKerja $programKerja): RedirectResponse
    {
        $programKerja->delete();

        return back()->with('sukses', 'Program kerja berhasil dihapus.');
    }
}
