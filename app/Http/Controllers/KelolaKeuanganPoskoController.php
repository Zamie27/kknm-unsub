<?php

namespace App\Http\Controllers;

use App\Models\Finance;
use App\Models\PoskoSetting;
use App\Services\LayananMinio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaKeuanganPoskoController extends Controller
{
    public function __construct(
        private readonly LayananMinio $minio,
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

        $daftarTransaksi = $poskoAktifId
            ? Finance::query()
                ->with('pembuat:id,name')
                ->where('posko_id', $poskoAktifId)
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $totalPemasukan = (int) $daftarTransaksi->where('type', 'income')->sum('amount');
        $totalPengeluaran = (int) $daftarTransaksi->where('type', 'expense')->sum('amount');

        return Inertia::render('kelolaKeuangan/HalamanKeuanganPosko', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'daftarTransaksi' => $daftarTransaksi,
            'ringkasanKas' => [
                'totalPemasukan' => $totalPemasukan,
                'totalPengeluaran' => $totalPengeluaran,
                'saldoAkhir' => $totalPemasukan - $totalPengeluaran,
            ],
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'type' => ['required', 'string', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['required', 'date'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $receiptKey = null;
        $receiptFile = $request->file('receipt');
        if ($receiptFile instanceof UploadedFile) {
            $receiptKey = $this->minio->unggah($receiptFile, "posko-{$validated['posko_id']}/nota-kas");
        }

        Finance::query()->create([
            'posko_id' => $validated['posko_id'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'transaction_date' => $validated['transaction_date'],
            'receipt_object_key' => $receiptKey,
            'created_by' => $user->id,
        ]);

        return back()->with('sukses', 'Transaksi kas posko berhasil dicatat.');
    }

    public function perbarui(Request $request, Finance $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['required', 'date'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $receiptKey = $transaksi->receipt_object_key;
        $receiptFile = $request->file('receipt');
        if ($receiptFile instanceof UploadedFile) {
            $this->minio->hapus($receiptKey);
            $receiptKey = $this->minio->unggah($receiptFile, "posko-{$transaksi->posko_id}/nota-kas");
        }

        $transaksi->update([
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'transaction_date' => $validated['transaction_date'],
            'receipt_object_key' => $receiptKey,
        ]);

        return back()->with('sukses', 'Transaksi kas posko berhasil diperbarui.');
    }

    public function hapus(Finance $transaksi): RedirectResponse
    {
        $this->minio->hapus($transaksi->receipt_object_key);
        $transaksi->delete();

        return back()->with('sukses', 'Transaksi kas berhasil dihapus.');
    }

    public function unduhNota(Request $request, Finance $transaksi): StreamedResponse
    {
        $user = $request->user();
        abort_if(! $user || ! in_array($transaksi->posko_id, $user->daftarPoskoIdYangDiakses(), true), 403);
        abort_if(! $transaksi->receipt_object_key, 404, 'Transaksi ini tidak memiliki lampiran nota.');

        return $this->minio->unduh($transaksi->receipt_object_key);
    }

    public function eksporPdf(Request $request): HttpResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        $poskoId = $request->integer('posko_id') ?: ($user->posko_id ?? ($poskoIds[0] ?? null));
        abort_if(! $poskoId || ! in_array($poskoId, $poskoIds, true), 403);

        $posko = PoskoSetting::query()->findOrFail($poskoId);
        $daftarTransaksi = Finance::query()
            ->with('pembuat:id,name')
            ->where('posko_id', $poskoId)
            ->orderBy('transaction_date')
            ->get();

        $totalPemasukan = (int) $daftarTransaksi->where('type', 'income')->sum('amount');
        $totalPengeluaran = (int) $daftarTransaksi->where('type', 'expense')->sum('amount');

        $pdf = Pdf::loadView('pdf.laporan-kas', [
            'posko' => $posko,
            'daftarTransaksi' => $daftarTransaksi,
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'saldoAkhir' => $totalPemasukan - $totalPengeluaran,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ]);

        return $pdf->download("laporan-kas-posko-{$posko->id}.pdf");
    }
}
