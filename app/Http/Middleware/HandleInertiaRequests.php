<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function shareOnce(Request $request): array
    {
        return [
            'name' => fn (): mixed => config('app.name'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => function () use ($request): array {
                $user = $request->user();
                if ($user) {
                    $user->loadMissing([
                        'customRole:id,name,display_name',
                        'posko:id,nama_posko',
                        'division:id,name',
                    ]);
                }

                return [
                    'user' => $user,
                    'peran' => $user?->namaPeran(),
                ];
            },
            'flash' => [
                'sukses' => fn () => $request->session()->get('sukses'),
                'galat' => fn () => $request->session()->get('galat'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
