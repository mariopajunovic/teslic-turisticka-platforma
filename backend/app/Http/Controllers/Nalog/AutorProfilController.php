<?php

namespace App\Http\Controllers\Nalog;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SecureMediaController;
use App\Http\Requests\AutorProfilRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AutorProfilController extends Controller
{
    public function edit(): Response
    {
        $user = auth()->user();
        $pending = $user->profil_pending;
        $avatarPending = $user->getFirstMedia('avatar_pending');

        return Inertia::render('account/AutorProfil', [
            'profil' => [
                'name' => $pending['name'] ?? $user->name,
                'bio' => $pending ? ($pending['bio'] ?? '') : $user->bio,
                'avatar' => $avatarPending ? SecureMediaController::url($avatarPending) : ($user->getFirstMediaUrl('avatar') ?: null),
                'stanje' => match (true) {
                    (bool) $user->profil_pending_reason => 'vraceno',
                    $user->profil_pending_status === 'poslano' => 'poslano',
                    $user->profil_pending_status === 'nacrt' => 'nacrt',
                    default => $user->bio || $user->getFirstMedia('avatar') ? 'objavljeno' : null,
                },
                'razlog' => $user->profil_pending_reason,
            ],
        ]);
    }

    public function update(AutorProfilRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $user->profil_pending = ['name' => $data['name'], 'bio' => $data['bio'] ?? null];
        $user->profil_pending_status = $data['action'] === 'posalji' ? 'poslano' : 'nacrt';
        $user->profil_pending_reason = null;
        $user->save();

        if ($request->hasFile('avatar')) {
            $user->addMediaFromRequest('avatar')->toMediaCollection('avatar_pending');
        }

        if ($data['action'] === 'posalji') {
            \App\Support\OrgNotifier::send(new \App\Notifications\OrgSadrzajNaOdobrenju(
                'Autorski profil',
                (string) $data['name'],
                (string) $user->name,
                true,
            ));
        }

        return redirect('/nalog/autor/profil')->with('status', $data['action'] === 'posalji'
            ? 'Profil je poslan na odobrenje. Do odobrenja čitaoci vide trenutnu verziju.'
            : 'Profil je sačuvan kao nacrt.');
    }
}
