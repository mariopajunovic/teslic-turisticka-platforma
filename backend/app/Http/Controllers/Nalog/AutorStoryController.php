<?php

namespace App\Http\Controllers\Nalog;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Nalog\Concerns\VlasnickiSadrzaj;
use App\Http\Requests\StoryRequest;
use App\Models\Business;
use App\Models\Category;
use App\Models\Event;
use App\Models\Location;
use App\Models\Story;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AutorStoryController extends Controller
{
    use VlasnickiSadrzaj;

    public function index(): Response
    {
        return Inertia::render('account/AutorPrice', ['price' => $this->redovi()]);
    }

    public function pregled(): Response
    {
        $redovi = collect($this->redovi());

        return Inertia::render('account/AutorPregled', [
            'korisnik' => auth()->user()->name,
            'stats' => [
                'objavljeno' => $redovi->where('stanje', 'objavljeno')->count(),
                'naCekanju' => $redovi->where('stanje', 'na_cekanju')->count(),
                'paznja' => $redovi->where('stanje', 'paznja')->count(),
                'nacrt' => $redovi->where('stanje', 'nacrt')->count(),
            ],
            'paznja' => $redovi->where('stanje', 'paznja')->values()->all(),
        ]);
    }

    protected function redovi(): array
    {
        return Story::where('user_id', auth()->id())
            ->latest('updated_at')
            ->get()
            ->map(function (Story $s) {
                $vraceno = $s->pending !== null && $s->pending_reason;

                return [
                    'id' => $s->id,
                    'naslov' => (string) $s->naslov,
                    'tip' => $s->status === ContentStatus::Nacrt ? 'acc.statDraft' : 'acc.typeStory',
                    'datum' => $s->updated_at?->format('d.m.Y.'),
                    'stanje' => match (true) {
                        $s->status === ContentStatus::Odbijeno || $vraceno || ($s->status === ContentStatus::Nacrt && filled($s->rejection_reason)) => 'paznja',
                        $s->status === ContentStatus::Poslano || $s->pending !== null => 'na_cekanju',
                        $s->status === ContentStatus::Nacrt => 'nacrt',
                        default => 'objavljeno',
                    },
                    'status' => $s->status->badge(),
                    'thumb' => $s->getFirstMediaUrl('naslovna') ?: null,
                    'reason' => in_array($s->status, [ContentStatus::Odbijeno, ContentStatus::Nacrt], true) ? $s->rejection_reason : null,
                    'reasonTip' => $s->status === ContentStatus::Odbijeno ? 'odbijeno' : 'vraceno',
                    'pendingStanje' => $s->pending === null ? null : ($s->pending_reason ? 'vraceno' : 'na_cekanju'),
                    'pendingRazlog' => $s->pending_reason,
                    'editUrl' => "/nalog/autor/price/{$s->id}/uredi",
                    'deleteUrl' => "/nalog/autor/price/{$s->id}",
                ];
            })
            ->all();
    }

    public function create(): Response
    {
        return Inertia::render('account/AutorNovaPrica', [
            'story' => null,
            'kategorije' => $this->categories(),
            'opcije' => $this->opcije(),
        ]);
    }

    public function edit(Story $story): Response
    {
        $this->authorizeOwner($story);

        $data = $story->pending ?? [
            'naslov' => $story->naslov,
            'category_id' => $story->category_id,
            'izvod' => $story->izvod,
            'sadrzaj' => $story->sadrzaj,
            'veze' => $story->veze(),
        ];
        $data['veze'] ??= $story->veze();

        return Inertia::render('account/AutorNovaPrica', [
            'story' => array_merge($data, ['id' => $story->id], $this->medijiPodaci($story)),
            'kategorije' => $this->categories(),
            'opcije' => $this->opcije(),
        ]);
    }

    public function store(StoryRequest $request): RedirectResponse
    {
        $story = new Story(['user_id' => auth()->id(), 'autor' => auth()->user()->name]);
        $this->fill($story, $request);

        return redirect('/nalog/autor/price')->with('status', $this->message($story));
    }

    public function update(StoryRequest $request, Story $story): RedirectResponse
    {
        $this->authorizeOwner($story);
        $this->fill($story, $request);

        return redirect('/nalog/autor/price')->with('status', $this->message($story));
    }

    public function destroy(Story $story): RedirectResponse
    {
        $this->authorizeOwner($story);
        $story->delete();

        return redirect('/nalog/autor/price')->with('status', 'Priča je obrisana.');
    }

    public function destroyMedia(Media $media): RedirectResponse
    {
        return $this->obrisiMedij($media, Story::class);
    }

    protected function fill(Story $story, StoryRequest $request): void
    {
        $data = $request->validated();
        $veze = $data['veze'] ?? [];

        if ($story->exists && $story->status === ContentStatus::Objavljeno) {
            $story->pending = collect($data)->only(['naslov', 'category_id', 'izvod', 'sadrzaj'])->put('veze', $veze)->all();
            $story->pending_reason = null;
            $story->save();
            $this->dodajMedije($story, $request, '_pending');
            $this->obavijestiOrg($story, 'Priča', true);

            return;
        }

        $story->popuniIz($data);
        $story->status = $data['action'] === 'posalji' ? ContentStatus::Poslano : ContentStatus::Nacrt;
        if ($data['action'] === 'posalji') {
            $story->rejection_reason = null;
        }
        $story->datum ??= now();
        $story->save();
        $story->sinhronizujVeze($veze);
        $this->dodajMedije($story, $request, '');

        if ($story->status === ContentStatus::Poslano) {
            $this->obavijestiOrg($story, 'Priča', false);
        }
    }

    protected function message(Story $story): string
    {
        if ($story->pending !== null) {
            return 'Izmjene su poslane na odobrenje. Trenutna priča ostaje objavljena.';
        }

        return $story->status === ContentStatus::Poslano
            ? 'Priča je poslana na odobrenje.'
            : 'Priča je sačuvana kao nacrt.';
    }

    protected function categories(): array
    {
        return Category::where('type', 'price')
            ->orderBy('label')
            ->get()
            ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->label])
            ->all();
    }

    protected function opcije(): array
    {
        $lista = fn ($upit) => $upit->get()->map(fn ($m) => ['value' => $m->id, 'label' => (string) $m->naslov])->sortBy('label')->values()->all();

        return [
            'biznisi' => $lista(Business::where('status', ContentStatus::Objavljeno)),
            'lokacije' => $lista(Location::where('status', ContentStatus::Objavljeno)),
            'dogadjaji' => $lista(Event::where('status', ContentStatus::Objavljeno)->whereDate('datum', '>=', now()->subMonths(6))),
        ];
    }

    protected function authorizeOwner(Story $story): void
    {
        abort_unless($story->user_id === auth()->id(), 403);
    }
}
