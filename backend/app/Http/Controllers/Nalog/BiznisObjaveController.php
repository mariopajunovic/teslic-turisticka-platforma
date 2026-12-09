<?php

namespace App\Http\Controllers\Nalog;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BusinessObjavaRequest;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BiznisObjaveController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('account/BiznisObjave', ['objave' => $this->feed()]);
    }

    public function pregled(): Response
    {
        $feed = collect($this->feed());

        return Inertia::render('account/BiznisPregled', [
            'naziv' => Business::where('user_id', auth()->id())->oldest()->first()?->naslov ?: auth()->user()->name,
            'stats' => [
                'objavljeno' => $feed->where('stanje', 'objavljeno')->count(),
                'naCekanju' => $feed->where('stanje', 'na_cekanju')->count(),
                'paznja' => $feed->where('stanje', 'paznja')->count(),
                'nacrt' => $feed->where('stanje', 'nacrt')->count(),
            ],
            'paznja' => $feed->where('stanje', 'paznja')->values()->all(),
            'imaProfil' => Business::where('user_id', auth()->id())->exists(),
        ]);
    }

    protected function feed(): array
    {
        $uid = auth()->id();
        $red = function ($m, string $tip, string $edit, string $delete) {
            $pending = $m->pending ?? null;
            $vraceno = $pending !== null && ($m->pending_reason ?? null);
            $stanje = match (true) {
                $m->status === ContentStatus::Odbijeno || $vraceno || ($m->status === ContentStatus::Nacrt && filled($m->rejection_reason)) => 'paznja',
                $m->status === ContentStatus::Poslano || $pending !== null => 'na_cekanju',
                $m->status === ContentStatus::Nacrt => 'nacrt',
                default => 'objavljeno',
            };

            return [
                'id' => $tip.'-'.$m->id,
                'naslov' => (string) $m->naslov,
                'tip' => $tip,
                'datum' => $m->updated_at?->format('d.m.Y.'),
                'stanje' => $stanje,
                'status' => $m->status->badge(),
                'thumb' => $m->getFirstMediaUrl('naslovna') ?: null,
                'reason' => in_array($m->status, [ContentStatus::Odbijeno, ContentStatus::Nacrt], true) ? $m->rejection_reason : null,
                    'reasonTip' => $m->status === ContentStatus::Odbijeno ? 'odbijeno' : 'vraceno',
                'pendingStanje' => $pending === null ? null : ($vraceno ? 'vraceno' : 'na_cekanju'),
                'pendingRazlog' => $m->pending_reason ?? null,
                'editUrl' => $edit,
                'deleteUrl' => $delete,
                'sort' => $m->updated_at?->timestamp ?? 0,
            ];
        };

        return collect()
            ->concat(Business::where('user_id', $uid)->get()->map(fn ($b) => $red($b, 'acc.typeProfile', '/nalog/biznis/profil', "/nalog/biznis/objave/{$b->id}")))
            ->concat(\App\Models\Ad::where('user_id', $uid)->get()->map(fn ($a) => $red($a, 'acc.typeAd', "/nalog/biznis/oglasi/{$a->id}/uredi", "/nalog/biznis/oglasi/{$a->id}")))
            ->concat(\App\Models\Event::where('user_id', $uid)->get()->map(fn ($e) => $red($e, 'acc.typeEvent', "/nalog/biznis/dogadjaji/{$e->id}/uredi", "/nalog/biznis/dogadjaji/{$e->id}")))
            ->sortByDesc('sort')
            ->values()
            ->all();
    }

    public function create(): RedirectResponse
    {
        return redirect('/nalog/biznis/profil');
    }

    public function edit(Business $business): RedirectResponse
    {
        $this->authorizeOwner($business);

        return redirect('/nalog/biznis/profil');
    }

    public function profil(): Response
    {
        $business = Business::where('user_id', auth()->id())->oldest()->first();

        return Inertia::render('account/BiznisProfil', [
            'objava' => $business ? $this->podaci($business) : null,
            'kategorije' => $this->categories(),
        ]);
    }

    public function sacuvajProfil(BusinessObjavaRequest $request): RedirectResponse
    {
        $business = Business::where('user_id', auth()->id())->oldest()->first()
            ?? new Business(['user_id' => auth()->id()]);
        $this->fill($business, $request);

        return redirect('/nalog/biznis/profil')->with('status', $this->message($business));
    }

    public function redoslijedGalerije(\Illuminate\Http\Request $request): RedirectResponse
    {
        $business = Business::where('user_id', auth()->id())->oldest()->firstOrFail();
        $ids = collect($request->validate(['redoslijed' => ['required', 'array'], 'redoslijed.*' => ['integer']])['redoslijed']);
        $vlastiti = $business->getMedia('galerija')->pluck('id');

        abort_unless($ids->diff($vlastiti)->isEmpty(), 403);
        Media::setNewOrder($ids->all());

        return back();
    }

    public function mediji(): Response
    {
        $business = Business::where('user_id', auth()->id())->oldest()->first();

        return Inertia::render('account/BiznisMediji', [
            'objava' => $business ? [
                'objavljeno' => $business->status === ContentStatus::Objavljeno,
                'galerija' => $this->podaci($business)['galerija'],
            ] : null,
        ]);
    }

    public function dodajMedije(\Illuminate\Http\Request $request): RedirectResponse
    {
        $business = Business::where('user_id', auth()->id())->oldest()->firstOrFail();
        $request->validate([
            'galerija' => ['required', 'array', 'max:'.max(0, 18 - $business->getMedia('galerija')->count() - $business->getMedia('galerija_pending')->count())],
            'galerija.*' => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $kolekcija = $business->status === ContentStatus::Objavljeno ? 'galerija_pending' : 'galerija';
        foreach ($request->file('galerija') as $file) {
            $business->addMedia($file)->toMediaCollection($kolekcija);
        }

        if ($kolekcija === 'galerija_pending' && $business->pending === null) {
            $business->pending = $this->pendingPayload($this->podaci($business));
            $business->save();
            $this->obavijestiOrg($business, true);
        }

        return back()->with('status', $kolekcija === 'galerija_pending'
            ? 'Fotografije su poslane na odobrenje.'
            : 'Fotografije su dodane u galeriju.');
    }

    protected function podaci(Business $business): array
    {
        $imaPending = $business->pending !== null;

        $data = $business->pending ?? [
            'naslov' => $business->naslov,
            'category_id' => $business->category_id,
            'opis' => $business->opis,
            'opis_dug' => $business->opis_dug,
            'lokacija' => $business->lokacija,
            'kontakt' => $business->kontakt ?? [],
            'drustvene' => $business->drustvene ?? [],
            'usluge' => implode("\n", $business->getTranslations('usluge')['sr'] ?? []),
            'nacin_placanja' => $business->nacin_placanja ?? [],
            'cijena_raspon' => $business->cijena_raspon,
            'godina_osnivanja' => $business->godina_osnivanja,
            'jib' => $business->jib,
            'radno_vrijeme' => $business->radno_vrijeme ?: [],
            'lat' => $business->lat,
            'lng' => $business->lng,
        ];

        $url = fn (Media $m) => str_ends_with($m->collection_name, '_pending')
            ? \App\Http\Controllers\SecureMediaController::url($m)
            : $m->getUrl();

        return array_merge($data, [
            'id' => $business->id,
            'status' => $business->status->badge(),
            'statusLabel' => $business->status->getLabel(),
            'objavljeno' => $business->status === ContentStatus::Objavljeno,
            'imaPending' => $imaPending,
            'vraceno' => $business->pending_reason,
            'razlogOdbijanja' => in_array($business->status, [ContentStatus::Odbijeno, ContentStatus::Nacrt], true) ? $business->rejection_reason : null,
            'razlogTip' => $business->status === ContentStatus::Odbijeno ? 'odbijeno' : 'vraceno',
            'objavljenoDatum' => $business->published_at?->format('d.m.Y.'),
            'izmijenjeno' => $business->updated_at?->format('d.m.Y.'),
            'javniUrl' => $business->status === ContentStatus::Objavljeno ? \App\Support\ResourceUrls::detail($business) : null,
            'logo' => ($ml = $business->getFirstMedia('logo_pending')) ? $url($ml) : ($business->getFirstMediaUrl('logo') ?: null),
            'naslovna' => ($mp = $business->getFirstMedia('naslovna_pending')) ? $url($mp) : ($business->getFirstMediaUrl('naslovna') ?: null),
            'galerija' => $business->getMedia('galerija')->map(fn (Media $m) => ['id' => $m->id, 'src' => $m->getUrl(), 'naCekanju' => false])
                ->concat($business->getMedia('galerija_pending')->map(fn (Media $m) => ['id' => $m->id, 'src' => $url($m), 'naCekanju' => true]))
                ->values()->all(),
        ]);
    }

    public function store(BusinessObjavaRequest $request): RedirectResponse
    {
        $business = new Business(['user_id' => auth()->id()]);
        $this->fill($business, $request);

        return redirect("/nalog/biznis/objave/{$business->id}/uredi")
            ->with('status', $this->message($business));
    }

    public function update(BusinessObjavaRequest $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($business);
        $this->fill($business, $request);

        return redirect("/nalog/biznis/objave/{$business->id}/uredi")
            ->with('status', $this->message($business));
    }

    public function destroyMedia(Media $media): RedirectResponse
    {
        abort_unless(
            $media->model_type === Business::class
            && Business::where('id', $media->model_id)->where('user_id', auth()->id())->exists(),
            403
        );

        $media->delete();

        return back()->with('status', 'Fotografija je uklonjena.');
    }

    protected function fill(Business $business, BusinessObjavaRequest $request): void
    {
        $data = $request->validated();

        // Izmjena već objavljenog listinga -> ide na moderaciju; živa verzija ostaje aktivna.
        if ($business->exists && $business->status === ContentStatus::Objavljeno) {
            $business->pending = $this->pendingPayload($data);
            $business->pending_reason = null;
            $business->save();
            $this->stageMedia($business, $request);
            $this->obavijestiOrg($business, true);

            return;
        }

        $business->popuniIz($data);
        $business->status = $data['action'] === 'posalji' ? ContentStatus::Poslano : ContentStatus::Nacrt;
        if ($data['action'] === 'posalji') {
            $business->rejection_reason = null;
        }
        $business->save();

        if ($request->hasFile('naslovna')) {
            $business->addMediaFromRequest('naslovna')->toMediaCollection('naslovna');
        }

        if ($request->hasFile('logo')) {
            $business->addMediaFromRequest('logo')->toMediaCollection('logo');
        }

        foreach ($request->file('galerija', []) as $file) {
            $business->addMedia($file)->toMediaCollection('galerija');
        }

        if ($business->status === ContentStatus::Poslano) {
            $this->obavijestiOrg($business, false);
        }
    }

    protected function obavijestiOrg(Business $business, bool $izmjena): void
    {
        \App\Support\OrgNotifier::send(new \App\Notifications\OrgSadrzajNaOdobrenju(
            'Biznis',
            (string) $business->naslov,
            (string) (auth()->user()->name ?? ''),
            $izmjena,
        ));
    }

    protected function pendingPayload(array $data): array
    {
        return collect($data)->only([
            'naslov', 'category_id', 'opis', 'opis_dug', 'lokacija', 'kontakt',
            'drustvene', 'usluge', 'nacin_placanja', 'cijena_raspon',
            'godina_osnivanja', 'jib', 'radno_vrijeme', 'lat', 'lng',
        ])->all();
    }

    protected function stageMedia(Business $business, BusinessObjavaRequest $request): void
    {
        if ($request->hasFile('naslovna')) {
            $business->addMediaFromRequest('naslovna')->toMediaCollection('naslovna_pending');
        }

        if ($request->hasFile('logo')) {
            $business->addMediaFromRequest('logo')->toMediaCollection('logo_pending');
        }

        foreach ($request->file('galerija', []) as $file) {
            $business->addMedia($file)->toMediaCollection('galerija_pending');
        }
    }


    protected function message(Business $business): string
    {
        if ($business->pending !== null) {
            return 'Izmjene su poslane na odobrenje. Trenutna objava ostaje aktivna.';
        }

        return $business->status === ContentStatus::Poslano
            ? 'Objava je poslana na odobrenje.'
            : 'Objava je sačuvana kao nacrt.';
    }

    protected function categories(): array
    {
        return Category::where('type', 'domace')
            ->orderBy('label')
            ->get()
            ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->label, 'icon' => $c->icon])
            ->all();
    }

    public function destroy(Business $business): RedirectResponse
    {
        $this->authorizeOwner($business);
        $business->delete();

        return redirect('/nalog/biznis/objave')->with('status', 'Objava je obrisana.');
    }

    protected function authorizeOwner(Business $business): void
    {
        abort_unless($business->user_id === auth()->id(), 403);
    }
}
