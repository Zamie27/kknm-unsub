<?php

namespace App\Http\Controllers;

use App\Models\CashDue;
use App\Models\CashDueUser;
use App\Models\CustomRole;
use App\Models\PoskoSetting;
use App\Models\User;
use App\Services\LayananMinio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaTagihanKasController extends Controller
{
    public function __construct(
        private readonly LayananMinio $minio,
    ) {}

    public function tampilkan(Request $request): Response
    {
        $daftarPosko = PoskoSetting::query()->orderBy('nama_posko')->get(['id', 'nama_posko']);
        $poskoAktifId = $request->integer('posko_id') ?: (($request->user()->posko_id ?? null) ?? ($daftarPosko->first()->id ?? null));

        $daftarTagihan = $poskoAktifId
            ? CashDue::query()
                ->with(['pembayaran.user:id,name,npm_or_nidn'])
                ->where('posko_id', $poskoAktifId)
                ->orderByDesc('due_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        return Inertia::render('kelolaTagihanKas/HalamanTagihanKas', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'daftarTagihan' => $daftarTagihan,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1000'],
            'due_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $tagihan = CashDue::query()->create([
            ...$validated,
            'created_by' => $user->id,
        ]);

        $anggotaIds = User::query()
            ->where('posko_id', $validated['posko_id'])
            ->where('is_verified', true)
            ->whereHas('customRole', fn ($q) => $q->whereIn('name', [CustomRole::MAHASISWA, CustomRole::ADMIN]))
            ->pluck('id');

        $now = now();
        $rows = $anggotaIds->map(static fn ($anggotaId): array => [
            'cash_due_id' => $tagihan->id,
            'user_id' => $anggotaId,
            'status' => 'unpaid',
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($rows !== []) {
            CashDueUser::query()->insert($rows);
        }

        return back()->with('sukses', "Tagihan iuran dibuat untuk {$anggotaIds->count()} anggota.");
    }

    public function verifikasiPembayaran(Request $request, CashDueUser $pembayaran): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:paid,unpaid'],
        ]);

        $pembayaran->update([
            'status' => $validated['status'],
            'paid_at' => $validated['status'] === 'paid' ? now() : null,
        ]);

        return back()->with('sukses', 'Status pembayaran iuran berhasil diperbarui.');
    }

    public function unduhBukti(CashDueUser $pembayaran): StreamedResponse
    {
        abort_if(! $pembayaran->proof_object_key, 404, 'Bukti pembayaran belum diunggah.');

        return $this->minio->unduh($pembayaran->proof_object_key);
    }

    public function hapus(CashDue $tagihan): RedirectResponse
    {
        $tagihan->load('pembayaran');
        foreach ($tagihan->pembayaran as $item) {
            $this->minio->hapus($item->proof_object_key);
        }

        $tagihan->delete();

        return back()->with('sukses', 'Tagihan iuran berhasil dihapus.');
    }
}
