<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CashDueUser;
use App\Models\Event;
use App\Models\Finance;
use App\Models\Logbook;
use App\Models\PoskoSetting;
use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DasborSistemController extends Controller
{
    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();

        $totalPemasukan = (int) Finance::query()->whereIn('posko_id', $poskoIds)->where('type', 'income')->sum('amount');
        $totalPengeluaran = (int) Finance::query()->whereIn('posko_id', $poskoIds)->where('type', 'expense')->sum('amount');

        $presensiHariIni = Attendance::query()
            ->whereIn('posko_id', $poskoIds)
            ->whereDate('date', now()->toDateString())
            ->count();

        $logbookMenunggu = Logbook::query()
            ->whereIn('posko_id', $poskoIds)
            ->where('verification_status', 'pending')
            ->count();

        $tagihanBelumLunas = $user->adalahMahasiswa()
            ? CashDueUser::query()->where('user_id', $user->id)->where('status', '!=', 'paid')->count()
            : CashDueUser::query()->whereHas('cashDue', fn ($q) => $q->whereIn('posko_id', $poskoIds))->where('status', '!=', 'paid')->count();

        $rataProgresProker = (int) round((float) ProgramKerja::query()->whereIn('posko_id', $poskoIds)->avg('progress_percent'));

        $agendaMendatang = Event::query()
            ->with(['posko:id,nama_posko', 'division:id,name'])
            ->whereIn('posko_id', $poskoIds)
            ->where('end_datetime', '>=', now())
            ->orderBy('start_datetime')
            ->limit(5)
            ->get();

        $daftarPosko = PoskoSetting::query()
            ->with('dpl:id,name')
            ->withCount(['anggota', 'programKerjas'])
            ->whereIn('id', $poskoIds)
            ->orderBy('nama_posko')
            ->get();

        $presensiSayaHariIni = $user->adalahDpl()
            ? null
            : Attendance::query()->where('user_id', $user->id)->whereDate('date', now()->toDateString())->first();

        return Inertia::render('dasborSistem/HalamanDasbor', [
            'ringkasan' => [
                'saldoKas' => $totalPemasukan - $totalPengeluaran,
                'totalPemasukan' => $totalPemasukan,
                'totalPengeluaran' => $totalPengeluaran,
                'presensiHariIni' => $presensiHariIni,
                'logbookMenunggu' => $logbookMenunggu,
                'tagihanBelumLunas' => $tagihanBelumLunas,
                'rataProgresProker' => $rataProgresProker,
            ],
            'agendaMendatang' => $agendaMendatang,
            'daftarPosko' => $daftarPosko,
            'presensiSayaHariIni' => $presensiSayaHariIni,
        ]);
    }
}
