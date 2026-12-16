<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\PoskoSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KelolaKalenderAgendaController extends Controller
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

        $daftarAgenda = $poskoAktifId
            ? Event::query()
                ->with('pembuat:id,name')
                ->where('posko_id', $poskoAktifId)
                ->orderBy('start_datetime')
                ->get()
            : collect();

        return Inertia::render('kalenderAgenda/HalamanKalenderAgenda', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'daftarAgenda' => $daftarAgenda,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
        ]);

        $bentrok = Event::query()
            ->where('posko_id', $validated['posko_id'])
            ->where('start_datetime', '<', $validated['end_datetime'])
            ->where('end_datetime', '>', $validated['start_datetime'])
            ->exists();

        Event::query()->create([
            ...$validated,
            'created_by' => $user->id,
        ]);

        $pesan = $bentrok
            ? 'Agenda berhasil ditambahkan (perhatian: terdapat jadwal lain yang beririsan pada jam tersebut).'
            : 'Agenda kegiatan berhasil ditambahkan.';

        return back()->with('sukses', $pesan);
    }

    public function perbarui(Request $request, Event $agenda): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
        ]);

        $agenda->update($validated);

        return back()->with('sukses', 'Agenda kegiatan berhasil diperbarui.');
    }

    public function hapus(Event $agenda): RedirectResponse
    {
        $agenda->delete();

        return back()->with('sukses', 'Agenda kegiatan berhasil dihapus.');
    }
}
