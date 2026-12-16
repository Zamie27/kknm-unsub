<?php

namespace App\Http\Controllers;

use App\Models\CustomRole;
use App\Models\PoskoSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AturKonfigurasiPoskoController extends Controller
{
    public function tampilkan(): Response
    {
        $daftarPosko = PoskoSetting::query()
            ->with('dpl:id,name,email,npm_or_nidn')
            ->withCount(['anggota', 'divisions'])
            ->orderBy('nama_posko')
            ->get();

        $daftarDpl = User::query()
            ->whereHas('customRole', fn ($q) => $q->where('name', CustomRole::DPL))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'npm_or_nidn']);

        return Inertia::render('pengaturanPosko/HalamanKonfigurasiPosko', [
            'daftarPosko' => $daftarPosko,
            'daftarDpl' => $daftarDpl,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $this->validasiPosko($request);

        PoskoSetting::query()->create($validated);

        return back()->with('sukses', 'Konfigurasi posko berhasil ditambahkan.');
    }

    public function perbarui(Request $request, PoskoSetting $posko): RedirectResponse
    {
        $validated = $this->validasiPosko($request);

        $posko->update($validated);

        return back()->with('sukses', 'Konfigurasi posko berhasil diperbarui.');
    }

    public function hapus(PoskoSetting $posko): RedirectResponse
    {
        $posko->delete();

        return back()->with('sukses', 'Posko berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiPosko(Request $request): array
    {
        return $request->validate([
            'dpl_id' => ['nullable', 'integer', 'exists:users,id'],
            'nama_posko' => ['required', 'string', 'max:255'],
            'desa' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'min:10', 'max:1000'],
            'jam_masuk' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'jam_pulang' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'toleransi_masuk_sebelum_menit' => ['required', 'integer', 'min:0', 'max:120'],
            'toleransi_masuk_sesudah_menit' => ['required', 'integer', 'min:0', 'max:180'],
            'toleransi_pulang_sesudah_menit' => ['required', 'integer', 'min:0', 'max:180'],
            'batas_akurasi_gps_meter' => ['required', 'integer', 'min:10', 'max:500'],
            'wajib_passkey' => ['boolean'],
        ]);
    }
}
