<?php

namespace App\Http\Controllers;

use App\Models\CashDueUser;
use App\Services\LayananMinio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BayarKasIuranController extends Controller
{
    public function __construct(
        private readonly LayananMinio $minio,
    ) {}

    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $daftarTagihanSaya = CashDueUser::query()
            ->with('cashDue:id,posko_id,title,amount,due_date,description')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return Inertia::render('bayarKasIuran/HalamanBayarIuran', [
            'daftarTagihanSaya' => $daftarTagihanSaya,
        ]);
    }

    public function unggahBukti(Request $request, CashDueUser $pembayaran): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $pembayaran->user_id !== $user->id, 403);

        $request->validate([
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $buktiFile = $request->file('bukti_bayar');
        abort_unless($buktiFile instanceof UploadedFile, 422, 'Berkas bukti pembayaran tidak valid.');

        $this->minio->hapus($pembayaran->proof_object_key);
        $objectKey = $this->minio->unggah($buktiFile, "posko-{$user->posko_id}/bukti-iuran");

        $pembayaran->update([
            'proof_object_key' => $objectKey,
            'status' => 'pending',
        ]);

        return back()->with('sukses', 'Bukti pembayaran berhasil diunggah ke MinIO. Menunggu verifikasi bendahara/admin.');
    }

    public function unduhBukti(Request $request, CashDueUser $pembayaran): StreamedResponse
    {
        $user = $request->user();
        abort_if(! $user || ($pembayaran->user_id !== $user->id && ! $user->adalahAdmin()), 403);
        abort_if(! $pembayaran->proof_object_key, 404, 'Bukti pembayaran belum diunggah.');

        return $this->minio->unduh($pembayaran->proof_object_key);
    }
}
