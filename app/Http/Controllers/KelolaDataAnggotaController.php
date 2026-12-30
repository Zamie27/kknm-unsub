<?php

namespace App\Http\Controllers;

use App\Models\CustomRole;
use App\Models\Division;
use App\Models\PoskoSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KelolaDataAnggotaController extends Controller
{
    public function tampilkan(Request $request): Response
    {
        $poskoId = $request->integer('posko_id') ?: null;
        $peranFilter = $request->string('peran')->toString() ?: null;

        $daftarAnggota = User::query()
            ->with(['customRole:id,name,display_name', 'posko:id,nama_posko', 'division:id,name,posko_id'])
            ->withCount('passkeys')
            ->when($poskoId, fn ($q) => $q->where('posko_id', $poskoId))
            ->when($peranFilter, fn ($q) => $q->whereHas('customRole', fn ($r) => $r->where('name', $peranFilter)))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'npm_or_nidn', 'custom_role_id', 'posko_id', 'division_id', 'is_verified', 'device_id']);

        $daftarPeran = CustomRole::query()->orderBy('id')->get(['id', 'name', 'display_name']);
        $daftarPosko = PoskoSetting::query()->orderBy('nama_posko')->get(['id', 'nama_posko']);
        $daftarDivisi = Division::query()->orderBy('name')->get(['id', 'posko_id', 'name']);

        return Inertia::render('kelolaAnggota/HalamanAnggota', [
            'daftarAnggota' => $daftarAnggota,
            'daftarPeran' => $daftarPeran,
            'daftarPosko' => $daftarPosko,
            'daftarDivisi' => $daftarDivisi,
            'filterPoskoId' => $poskoId,
            'filterPeran' => $peranFilter,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'npm_or_nidn' => ['nullable', 'string', 'max:50', 'unique:users,npm_or_nidn'],
            'password' => ['required', 'string', 'min:8'],
            'custom_role_id' => ['required', 'integer', 'exists:custom_roles,id'],
            'posko_id' => ['nullable', 'integer', 'exists:posko_settings,id'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'is_verified' => ['boolean'],
        ]);

        $role = CustomRole::query()->findOrFail((int) $validated['custom_role_id']);
        if ($role->name === CustomRole::MAHASISWA && empty($validated['posko_id'])) {
            return back()->withErrors(['posko_id' => 'Mahasiswa wajib terikat pada 1 posko.']);
        }

        if ($role->name === CustomRole::DPL) {
            $validated['posko_id'] = null;
            $validated['division_id'] = null;
        }

        User::query()->create([
            ...$validated,
            'is_verified' => $validated['is_verified'] ?? true,
            'email_verified_at' => now(),
        ]);

        return back()->with('sukses', 'Akun pengguna berhasil dibuat.');
    }

    public function perbarui(Request $request, User $anggota): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($anggota->id)],
            'npm_or_nidn' => ['nullable', 'string', 'max:50', Rule::unique('users', 'npm_or_nidn')->ignore($anggota->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'custom_role_id' => ['required', 'integer', 'exists:custom_roles,id'],
            'posko_id' => ['nullable', 'integer', 'exists:posko_settings,id'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'is_verified' => ['boolean'],
        ]);

        $role = CustomRole::query()->findOrFail((int) $validated['custom_role_id']);
        if ($role->name === CustomRole::MAHASISWA && empty($validated['posko_id'])) {
            return back()->withErrors(['posko_id' => 'Mahasiswa wajib terikat pada 1 posko.']);
        }

        if ($role->name === CustomRole::DPL) {
            $validated['posko_id'] = null;
            $validated['division_id'] = null;
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $anggota->update($validated);

        return back()->with('sukses', 'Data anggota berhasil diperbarui.');
    }

    public function ubahStatusAktif(Request $request, User $anggota): RedirectResponse
    {
        if ($request->user()?->id === $anggota->id) {
            return back()->with('galat', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $anggota->update(['is_verified' => ! $anggota->is_verified]);

        return back()->with('sukses', 'Status aktif akun berhasil diperbarui.');
    }

    public function resetPerangkat(User $anggota): RedirectResponse
    {
        $anggota->update(['device_id' => null]);

        return back()->with('sukses', "Ikatan perangkat {$anggota->name} berhasil direset.");
    }

    public function hapus(Request $request, User $anggota): RedirectResponse
    {
        if ($request->user()?->id === $anggota->id) {
            return back()->with('galat', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $anggota->delete();

        return back()->with('sukses', 'Akun pengguna berhasil dihapus.');
    }
}
