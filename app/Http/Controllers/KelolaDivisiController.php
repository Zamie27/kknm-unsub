<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\PoskoSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KelolaDivisiController extends Controller
{
    public function tampilkan(Request $request): Response
    {
        $poskoId = $request->integer('posko_id') ?: null;

        $daftarDivisi = Division::query()
            ->with('posko:id,nama_posko')
            ->withCount(['users', 'programKerjas'])
            ->when($poskoId, fn ($q) => $q->where('posko_id', $poskoId))
            ->orderBy('posko_id')
            ->orderBy('name')
            ->get();

        $daftarPosko = PoskoSetting::query()
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko']);

        return Inertia::render('kelolaDivisi/HalamanDivisi', [
            'daftarDivisi' => $daftarDivisi,
            'daftarPosko' => $daftarPosko,
            'filterPoskoId' => $poskoId,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Division::query()->create($validated);

        return back()->with('sukses', 'Divisi berhasil ditambahkan.');
    }

    public function perbarui(Request $request, Division $divisi): RedirectResponse
    {
        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $divisi->update($validated);

        return back()->with('sukses', 'Divisi berhasil diperbarui.');
    }

    public function hapus(Division $divisi): RedirectResponse
    {
        $divisi->delete();

        return back()->with('sukses', 'Divisi berhasil dihapus.');
    }
}
