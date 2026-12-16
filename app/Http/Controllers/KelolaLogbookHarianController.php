<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class KelolaLogbookHarianController extends Controller
{
    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $daftarLogbook = Logbook::query()
            ->with('verifikator:id,name')
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('kelolaLogbook/HalamanLogbook', [
            'daftarLogbook' => $daftarLogbook,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        if (! $user->posko_id) {
            return back()->with('galat', 'Akun Anda belum terhubung ke posko.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'activity_description' => ['required', 'string', 'min:10'],
        ]);

        Logbook::query()->create([
            ...$validated,
            'user_id' => $user->id,
            'posko_id' => $user->posko_id,
            'verification_status' => 'pending',
        ]);

        return back()->with('sukses', 'Logbook harian berhasil disimpan.');
    }

    public function perbarui(Request $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $logbook->user_id !== $user->id, 403);

        if ($logbook->verification_status === 'approved') {
            return back()->with('galat', 'Logbook yang sudah disetujui DPL tidak dapat diubah.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'activity_description' => ['required', 'string', 'min:10'],
        ]);

        $logbook->update([
            ...$validated,
            'verification_status' => 'pending',
        ]);

        return back()->with('sukses', 'Logbook harian berhasil diperbarui.');
    }

    public function hapus(Request $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $logbook->user_id !== $user->id, 403);

        if ($logbook->verification_status === 'approved') {
            return back()->with('galat', 'Logbook yang sudah disetujui DPL tidak dapat dihapus.');
        }

        $logbook->delete();

        return back()->with('sukses', 'Logbook harian berhasil dihapus.');
    }

    public function eksporPdf(Request $request): HttpResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);
        $user->loadMissing('posko');

        $daftarLogbook = Logbook::query()
            ->with('verifikator:id,name')
            ->where('user_id', $user->id)
            ->orderBy('date')
            ->get();

        $pdf = Pdf::loadView('pdf.logbook-harian', [
            'user' => $user,
            'daftarLogbook' => $daftarLogbook,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ]);

        return $pdf->download('logbook-harian-kknm.pdf');
    }
}
