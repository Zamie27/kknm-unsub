<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CashDue;
use App\Models\CashDueUser;
use App\Models\Event;
use App\Models\Finance;
use App\Models\Logbook;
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

        $daftarPosko = $user->daftarPoskoYangDiakses(['id', 'nama_posko', 'desa', 'kecamatan', 'radius_meter', 'dpl_id']);
        $daftarPosko->load('dpl:id,name');
        $daftarPosko->loadCount(['anggota', 'programKerjas']);
        $poskoIds = $daftarPosko->pluck('id')->all();

        $hariIni = now()->toDateString();

        if ($poskoIds === []) {
            $totalPemasukan = 0;
            $totalPengeluaran = 0;
            $presensiHariIni = 0;
            $logbookMenunggu = 0;
            $tagihanBelumLunas = 0;
            $rataProgresProker = 0;
            $agendaMendatang = collect();
        } else {
            $rekapKas = Finance::query()
                ->whereIn('posko_id', $poskoIds)
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_pemasukan, COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_pengeluaran")
                ->first();

            $totalPemasukan = (int) ($rekapKas?->getAttribute('total_pemasukan') ?? 0);
            $totalPengeluaran = (int) ($rekapKas?->getAttribute('total_pengeluaran') ?? 0);

            $presensiHariIni = Attendance::query()
                ->whereIn('posko_id', $poskoIds)
                ->padaTanggal($hariIni)
                ->count();

            $logbookMenunggu = Logbook::query()
                ->whereIn('posko_id', $poskoIds)
                ->where('verification_status', 'pending')
                ->count();

            $tagihanBelumLunas = $user->adalahMahasiswa()
                ? CashDueUser::query()->where('user_id', $user->id)->where('status', '!=', 'paid')->count()
                : CashDueUser::query()
                    ->whereIn('cash_due_id', CashDue::query()->whereIn('posko_id', $poskoIds)->select('id'))
                    ->where('status', '!=', 'paid')
                    ->count();

            $rataProgresProker = (int) round((float) ProgramKerja::query()->whereIn('posko_id', $poskoIds)->avg('progress_percent'));

            $agendaMendatang = Event::query()
                ->with(['posko:id,nama_posko', 'division:id,name'])
                ->whereIn('posko_id', $poskoIds)
                ->where('end_datetime', '>=', now())
                ->orderBy('start_datetime')
                ->limit(5)
                ->get(['id', 'posko_id', 'division_id', 'title', 'location', 'start_datetime', 'end_datetime']);
        }

        $presensiSayaHariIni = $user->adalahDpl()
            ? null
            : Attendance::query()
                ->where('user_id', $user->id)
                ->padaTanggal($hariIni)
                ->first(['id', 'check_in_at', 'check_out_at', 'distance_meter', 'status']);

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
