<?php

namespace App\Http\Controllers\Nalog;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Nalog\Concerns\VlasnickiSadrzaj;
use App\Http\Requests\AdRequest;
use App\Models\Ad;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BiznisAdController extends Controller
{
    use VlasnickiSadrzaj;

    public function index(): Response
    {
        $oglasi = Ad::where('user_id', auth()->id())
            ->latest()
            ->get()
            ->map(function (Ad $a) {
                $isteklo = $a->status === ContentStatus::Objavljeno && $a->rok && $a->rok->endOfDay()->isPast();

                return [
                    'id' => $a->id,
                    'naslov' => $a->naslov,
                    'meta' => null,
                    'rokStanje' => $a->status === ContentStatus::Nacrt ? 'nacrt' : ($isteklo ? 'isteklo' : ($a->rok ? 'rok' : null)),
                    'rok' => $a->rok?->format('d.m.Y.'),
                    'status' => $isteklo ? 'isteklo' : $a->status->badge(),
                    'thumb' => $a->getFirstMediaUrl('naslovna') ?: null,
                    'reason' => in_array($a->status, [ContentStatus::Odbijeno, ContentStatus::Nacrt], true) ? $a->rejection_reason : null,
                    'reasonTip' => $a->status === ContentStatus::Odbijeno ? 'odbijeno' : 'vraceno',
                    'pendingStanje' => $a->pending === null ? null : ($a->pending_reason ? 'vraceno' : 'na_cekanju'),
                    'pendingRazlog' => $a->pending_reason,
                    'editUrl' => "/nalog/biznis/oglasi/{$a->id}/uredi",
                    'deleteUrl' => "/nalog/biznis/oglasi/{$a->id}",
                ];
            });

        return Inertia::render('account/BiznisOglasi', ['oglasi' => $oglasi]);
    }

    public function create(): Response
    {
        $u = auth()->user();
        $biznis = \App\Models\Business::where('user_id', $u->id)->oldest()->first();

        return Inertia::render('account/BiznisOglasForm', [
            'oglas' => null,
            'predlozi' => [
                'izdavac' => $biznis?->naslov ?: $u->name,
                'lokacija' => $biznis?->lokacija,
                'kontakt' => ['telefon' => $biznis?->kontakt['telefon'] ?? $u->telefon, 'email' => $biznis?->kontakt['email'] ?? $u->email],
            ],
            'vrste' => $this->vrste(),
        ]);
    }

    public function edit(Ad $ad): Response
    {
        $this->authorizeOwner($ad);

        $data = $ad->pending ?? [
            'naslov' => $ad->naslov,
            'category_id' => $ad->category_id,
            'izdavac' => $ad->izdavac,
            'lokacija' => $ad->lokacija,
            'rok' => $ad->rok?->format('Y-m-d'),
            'opis_dug' => $ad->opis_dug,
            'kontakt' => $ad->kontakt ?? [],
        ];

        return Inertia::render('account/BiznisOglasForm', [
            'oglas' => array_merge($data, ['id' => $ad->id], $this->medijiPodaci($ad)),
            'vrste' => $this->vrste(),
        ]);
    }

    public function store(AdRequest $request): RedirectResponse
    {
        $ad = new Ad(['user_id' => auth()->id()]);
        $this->sacuvajSadrzaj($ad, $request->validated(), $request, 'Oglas');

        return $this->done($ad);
    }

    public function update(AdRequest $request, Ad $ad): RedirectResponse
    {
        $this->authorizeOwner($ad);
        $this->sacuvajSadrzaj($ad, $request->validated(), $request, 'Oglas');

        return $this->done($ad);
    }

    public function destroy(Ad $ad): RedirectResponse
    {
        $this->authorizeOwner($ad);
        $ad->delete();

        return redirect('/nalog/biznis/oglasi')->with('status', 'Oglas je obrisan.');
    }

    public function destroyMedia(Media $media): RedirectResponse
    {
        return $this->obrisiMedij($media, Ad::class);
    }

    protected function done(Ad $ad): RedirectResponse
    {
        $poruka = match (true) {
            $ad->pending !== null => 'Izmjene su poslane na odobrenje. Trenutni oglas ostaje aktivan.',
            $ad->status === ContentStatus::Poslano => 'Oglas je poslan na odobrenje.',
            default => 'Oglas je sačuvan kao nacrt.',
        };

        return redirect('/nalog/biznis/oglasi')->with('status', $poruka);
    }

    protected function vrste(): array
    {
        return Category::where('type', 'oglasi')
            ->orderBy('label')
            ->get()
            ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->label])
            ->all();
    }

    protected function authorizeOwner(Ad $ad): void
    {
        abort_unless($ad->user_id === auth()->id(), 403);
    }
}
