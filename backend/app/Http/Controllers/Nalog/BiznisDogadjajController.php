<?php

namespace App\Http\Controllers\Nalog;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Nalog\Concerns\VlasnickiSadrzaj;
use App\Http\Requests\BiznisDogadjajRequest;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BiznisDogadjajController extends Controller
{
    use VlasnickiSadrzaj;

    public function index(): Response
    {
        $dogadjaji = Event::where('user_id', auth()->id())
            ->with('category')
            ->latest()
            ->get()
            ->map(function (Event $e) {
                $zavrseno = $e->status === ContentStatus::Objavljeno && $e->datum && $e->datum->endOfDay()->isPast();

                return [
                    'id' => $e->id,
                    'naslov' => $e->naslov,
                    'vrsta' => $e->category?->label,
                    'datum' => $e->datum?->format('d.m.Y.'),
                    'vrijeme' => $e->vrijeme,
                    'zavrseno' => $zavrseno,
                    'status' => $zavrseno ? 'zavrseno' : $e->status->badge(),
                    'thumb' => $e->getFirstMediaUrl('naslovna') ?: null,
                    'reason' => in_array($e->status, [ContentStatus::Odbijeno, ContentStatus::Nacrt], true) ? $e->rejection_reason : null,
                    'reasonTip' => $e->status === ContentStatus::Odbijeno ? 'odbijeno' : 'vraceno',
                    'pendingStanje' => $e->pending === null ? null : ($e->pending_reason ? 'vraceno' : 'na_cekanju'),
                    'pendingRazlog' => $e->pending_reason,
                    'editUrl' => "/nalog/biznis/dogadjaji/{$e->id}/uredi",
                    'deleteUrl' => "/nalog/biznis/dogadjaji/{$e->id}",
                ];
            });

        return Inertia::render('account/BiznisDogadjaji', ['dogadjaji' => $dogadjaji]);
    }

    public function create(): Response
    {
        $biznis = \App\Models\Business::where('user_id', auth()->id())->oldest()->first();

        return Inertia::render('account/BiznisDogadjajForm', [
            'dogadjaj' => null,
            'predlozi' => [
                'organizator' => $biznis?->naslov ?: auth()->user()->name,
                'lokacija' => $biznis?->lokacija,
                'lat' => $biznis?->lat,
                'lng' => $biznis?->lng,
            ],
            'vrste' => $this->vrste(),
        ]);
    }

    public function edit(Event $event): Response
    {
        $this->authorizeOwner($event);

        $data = $event->pending ?? [
            'naslov' => $event->naslov,
            'category_id' => $event->category_id,
            'datum' => $event->datum?->format('Y-m-d'),
            'vrijeme' => $event->vrijeme,
            'lokacija' => $event->lokacija,
            'organizator' => $event->organizator,
            'opis_dug' => $event->opis_dug,
            'lat' => $event->lat,
            'lng' => $event->lng,
        ];

        return Inertia::render('account/BiznisDogadjajForm', [
            'dogadjaj' => array_merge($data, ['id' => $event->id], $this->medijiPodaci($event)),
            'vrste' => $this->vrste(),
        ]);
    }

    public function store(BiznisDogadjajRequest $request): RedirectResponse
    {
        $event = new Event(['user_id' => auth()->id()]);
        $this->sacuvajSadrzaj($event, $request->validated(), $request, 'Događaj');

        return $this->done($event);
    }

    public function update(BiznisDogadjajRequest $request, Event $event): RedirectResponse
    {
        $this->authorizeOwner($event);
        $this->sacuvajSadrzaj($event, $request->validated(), $request, 'Događaj');

        return $this->done($event);
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->authorizeOwner($event);
        $event->delete();

        return redirect('/nalog/biznis/dogadjaji')->with('status', 'Događaj je obrisan.');
    }

    public function destroyMedia(Media $media): RedirectResponse
    {
        return $this->obrisiMedij($media, Event::class);
    }

    protected function done(Event $event): RedirectResponse
    {
        $poruka = match (true) {
            $event->pending !== null => 'Izmjene su poslane na odobrenje. Trenutna najava ostaje aktivna.',
            $event->status === ContentStatus::Poslano => 'Događaj je poslan na odobrenje.',
            default => 'Događaj je sačuvan kao nacrt.',
        };

        return redirect('/nalog/biznis/dogadjaji')->with('status', $poruka);
    }

    protected function vrste(): array
    {
        return Category::where('type', 'dogadjaj')
            ->orderBy('label')
            ->get()
            ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->label])
            ->all();
    }

    protected function authorizeOwner(Event $event): void
    {
        abort_unless($event->user_id === auth()->id(), 403);
    }
}
